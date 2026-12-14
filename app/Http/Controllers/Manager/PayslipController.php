<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Payslip;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayslipController extends Controller
{
    public function index(Request $request): View
    {
        $period = $this->period($request->query('periode')) ?? [now()->subMonth()->year, now()->subMonth()->month];
        [$year, $month] = $period;

        $employees = User::employees()
            ->where(fn ($q) => $q->where('active', true)->orWhereHas('payslips', fn ($p) => $p->where('year', $year)->where('month', $month)))
            ->with(['payslips' => fn ($q) => $q->where('year', $year)->where('month', $month)])
            ->orderBy('name')
            ->get();

        return view('manager.payslips.index', [
            'employees' => $employees,
            'year' => $year,
            'month' => $month,
            'periodKey' => sprintf('%04d-%02d', $year, $month),
            'periodLabel' => ucfirst(now()->setDate($year, $month, 1)->translatedFormat('F Y')),
            'uploaded' => $employees->filter(fn ($e) => $e->payslips->isNotEmpty())->count(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('manager.payslips.create', [
            'employees' => User::employees()->active()->orderBy('name')->get(['id', 'name', 'employee_number']),
            'selected' => $request->integer('medewerker') ?: null,
            'periodKey' => $this->period($request->query('periode'))
                ? $request->query('periode')
                : now()->subMonth()->format('Y-m'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'employee')],
            'period' => ['required', 'date_format:Y-m'],
            'gross_amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'net_amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'hours' => ['nullable', 'numeric', 'min:0', 'max:400'],
            // Alleen PDF, max 5 MB. Extensie, MIME-type én magic bytes worden gecontroleerd (OWASP A04/A08).
            'file' => ['required', 'file', 'max:5120', 'extensions:pdf', 'mimetypes:application/pdf'],
        ], [
            'file.extensions' => 'Upload een PDF-bestand.',
            'file.mimetypes' => 'Upload een PDF-bestand.',
        ], ['user_id' => 'medewerker', 'period' => 'periode', 'file' => 'loonstrook']);

        [$year, $month] = $this->period($data['period']);
        $contents = (string) file_get_contents($request->file('file')->getRealPath());

        if (! str_starts_with($contents, '%PDF-')) {
            throw ValidationException::withMessages(['file' => 'Dit bestand is geen geldige PDF.']);
        }

        $existing = Payslip::where('user_id', $data['user_id'])->where('year', $year)->where('month', $month)->first();
        if ($existing && ! $request->boolean('replace')) {
            throw ValidationException::withMessages([
                'period' => 'Er staat al een loonstrook voor deze periode. Vink "vervangen" aan om hem te overschrijven.',
            ]);
        }

        // Willekeurige bestandsnaam (nooit de naam van de uploader) op de privé-disk, versleuteld at rest.
        $path = 'payslips/'.$data['user_id'].'/'.Str::uuid().'.pdf.enc';
        Storage::disk('local')->put($path, Crypt::encryptString($contents));

        if ($existing) {
            Storage::disk('local')->delete($existing->file_path);
        }

        $payslip = Payslip::updateOrCreate(
            ['user_id' => $data['user_id'], 'year' => $year, 'month' => $month],
            [
                'gross_amount' => $data['gross_amount'] ?? null,
                'net_amount' => $data['net_amount'] ?? null,
                'hours' => $data['hours'] ?? null,
                'file_path' => $path,
                'file_hash' => hash('sha256', $contents),
                'uploaded_by' => $request->user()->id,
            ]
        );
        $payslip->forceFill(['viewed_at' => null])->save();

        $payslip->load('user');
        Audit::log('payslip_uploaded', 'Loonstrook '.$payslip->periodLabel().' voor '.$payslip->user->name, $payslip);

        return redirect()
            ->route('manager.payslips.index', ['periode' => sprintf('%04d-%02d', $year, $month)])
            ->with('success', 'Loonstrook '.$payslip->periodLabel().' voor '.$payslip->user->name.' staat klaar.');
    }

    public function destroy(Payslip $payslip): RedirectResponse
    {
        $payslip->load('user');
        $label = 'Loonstrook '.$payslip->periodLabel().' van '.$payslip->user->name;

        Storage::disk('local')->delete($payslip->file_path);
        $payslip->delete();

        Audit::log('payslip_deleted', $label.' verwijderd');

        return back()->with('success', $label.' is verwijderd.');
    }

    /** @return array{int, int}|null */
    private function period(mixed $value): ?array
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})$/', $value, $m)) {
            return null;
        }

        $year = (int) $m[1];
        $month = (int) $m[2];

        return ($year >= 2020 && $year <= 2100 && $month >= 1 && $month <= 12) ? [$year, $month] : null;
    }
}
