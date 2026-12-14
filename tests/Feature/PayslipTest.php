<?php

namespace Tests\Feature;

use App\Models\Payslip;
use App\Models\User;
use App\Support\SimplePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayslipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function upload(User $manager, User $employee, array $extra = [])
    {
        $pdf = SimplePdf::make([[50, 770, 14, 'Loonstrook test']]);

        return $this->actingAs($manager)->post(route('manager.payslips.store'), array_merge([
            'user_id' => $employee->id,
            'period' => '2026-11',
            'gross_amount' => '2500.00',
            'net_amount' => '1950.50',
            'hours' => '138.5',
            'file' => UploadedFile::fake()->createWithContent('strook.pdf', $pdf),
        ], $extra));
    }

    public function test_upload_is_encrypted_at_rest_and_owner_can_open_it(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->create();

        $this->upload($manager, $employee)->assertSessionHasNoErrors()->assertRedirect();

        $payslip = Payslip::sole();
        $stored = Storage::disk('local')->get($payslip->file_path);
        $this->assertStringNotContainsString('%PDF', $stored, 'PDF moet versleuteld opgeslagen zijn');
        $this->assertSame('1950.50', $payslip->net_amount);
        $this->assertStringNotContainsString('1950', (string) $payslip->getRawOriginal('net_amount'));

        $response = $this->actingAs($employee)->get(route('payslips.file', $payslip));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertNotNull($payslip->fresh()->viewed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payslip_downloaded']);
    }

    public function test_employee_cannot_open_someone_elses_payslip(): void
    {
        $manager = User::factory()->manager()->create();
        $owner = User::factory()->create();
        $snoop = User::factory()->create();
        $this->upload($manager, $owner);

        $this->actingAs($snoop)->get(route('payslips.file', Payslip::sole()))->assertNotFound();
        $this->assertDatabaseHas('audit_logs', ['user_id' => $snoop->id, 'action' => 'access_denied']);
    }

    public function test_fake_pdf_is_refused(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->create();

        $this->upload($manager, $employee, ['file' => UploadedFile::fake()->createWithContent('strook.pdf', '<?php echo "hack"; ?>')])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Payslip::count());
    }

    public function test_duplicate_period_requires_explicit_replace(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->create();

        $this->upload($manager, $employee);
        $this->upload($manager, $employee)->assertSessionHasErrors('period');
        $this->upload($manager, $employee, ['replace' => 1, 'net_amount' => '2000'])->assertSessionHasNoErrors();

        $this->assertSame('2000', Payslip::sole()->net_amount);
        $this->assertCount(1, Storage::disk('local')->allFiles('payslips'));
    }

    public function test_employee_sees_only_own_payslips_in_list(): void
    {
        $manager = User::factory()->manager()->create();
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->upload($manager, $me, ['net_amount' => '1111.11']);
        $this->upload($manager, $other, ['net_amount' => '2222.22']);

        $this->actingAs($me)->get(route('employee.payslips'))
            ->assertOk()->assertSee('1.111,11')->assertDontSee('2.222,22');
    }
}
