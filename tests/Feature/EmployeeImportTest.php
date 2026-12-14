<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $content, string $name = 'medewerkers.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_manager_can_import_semicolon_csv_from_excel(): void
    {
        Notification::fake();
        $manager = User::factory()->manager()->create();

        $file = $this->csv("\xEF\xBB\xBFNaam;E-mail;Personeelsnummer;Functie;Telefoon;Contracturen\r\n"
            ."Sanne de Vries;SANNE@voorbeeld.nl;SZ-2001;Zorgbeveiliger;0612345678;32\r\n"
            ."Mo el Amrani;mo@voorbeeld.nl;SZ-2002;=HYPERLINK(\"http://evil\");;36\r\n");

        $this->actingAs($manager)->post(route('manager.employees.import.store'), ['file' => $file, 'sort' => 'rooster', 'send_invites' => 1])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('manager.employees.index', ['sorteer' => 'rooster', 'status' => 'alle']));

        $sanne = User::where('email', 'sanne@voorbeeld.nl')->firstOrFail();
        $this->assertTrue($sanne->isEmployee());
        $this->assertSame('0612345678', $sanne->phone);
        $this->assertSame(32, $sanne->contract_hours);

        // Formule-injectie is verwijderd.
        $mo = User::where('email', 'mo@voorbeeld.nl')->firstOrFail();
        $this->assertStringStartsNotWith('=', (string) $mo->job_title);

        Notification::assertSentTo([$sanne, $mo], ResetPassword::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'employees_imported']);
    }

    public function test_invalid_rows_are_skipped_and_reported(): void
    {
        $manager = User::factory()->manager()->create();
        User::factory()->create(['email' => 'bestaat@voorbeeld.nl']);

        $file = $this->csv("naam,email\nGoed Persoon,goed@voorbeeld.nl\nGeen Mail,geen-email\nDubbel,bestaat@voorbeeld.nl\n,leeg@voorbeeld.nl\n");

        $this->actingAs($manager)->post(route('manager.employees.import.store'), ['file' => $file, 'sort' => 'naam']);

        $this->assertDatabaseHas('users', ['email' => 'goed@voorbeeld.nl']);
        $this->assertDatabaseMissing('users', ['email' => 'geen-email']);
        $this->assertDatabaseMissing('users', ['email' => 'leeg@voorbeeld.nl']);
        $this->assertCount(3, session('import_report')['failures']);
    }

    public function test_existing_manager_cannot_be_overwritten_by_import(): void
    {
        $manager = User::factory()->manager()->create(['name' => 'Baas']);

        $file = $this->csv("naam;email\nGehackt;{$manager->email}\n");
        $this->actingAs($manager)->post(route('manager.employees.import.store'), ['file' => $file, 'sort' => 'naam', 'update_existing' => 1]);

        $this->assertSame('Baas', $manager->fresh()->name);
        $this->assertTrue($manager->fresh()->isManager());
    }

    public function test_file_without_required_columns_is_refused(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->post(route('manager.employees.import.store'), ['file' => $this->csv("voornaam;achternaam\nA;B\n"), 'sort' => 'naam'])
            ->assertSessionHasErrors('file');
    }

    public function test_non_csv_upload_is_refused(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->post(route('manager.employees.import.store'), [
            'file' => UploadedFile::fake()->create('virus.php', 5, 'application/x-php'),
            'sort' => 'naam',
        ])->assertSessionHasErrors('file');

        $this->assertSame(1, User::count());
    }

    public function test_template_can_be_downloaded(): void
    {
        $this->actingAs(User::factory()->manager()->create())
            ->get(route('manager.employees.import.template'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
