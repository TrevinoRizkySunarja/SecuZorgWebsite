<x-layouts.app title="Loonstroken">
    <x-page-header title="Loonstroken" :subtitle="$periodLabel.' · '.$uploaded.' van '.$employees->count().' geüpload'">
        <x-slot:actions>
            <form method="GET" action="{{ route('manager.payslips.index') }}" class="flex items-center gap-2">
                <label for="periode" class="sr-only">Periode</label>
                <input id="periode" type="month" name="periode" value="{{ $periodKey }}" data-autosubmit class="field-input num !py-2">
                <noscript><button class="btn-secondary btn-sm">Toon</button></noscript>
            </form>
            <a href="{{ route('manager.payslips.create', ['periode' => $periodKey]) }}" class="btn-primary"><x-icon name="upload" :size="18" /> Uploaden</a>
        </x-slot:actions>
    </x-page-header>

    @php($progress = $employees->count() ? round($uploaded / $employees->count() * 100) : 0)
    <div class="mb-6 card p-5">
        <div class="flex items-center justify-between text-sm font-semibold">
            <span class="text-ink-700">Voortgang {{ $periodLabel }}</span>
            <span class="num text-ink-900">{{ $progress }}%</span>
        </div>
        {{-- SVG i.p.v. inline style: de strikte CSP staat geen style-attributen toe. --}}
        <svg class="mt-2 h-2.5 w-full overflow-hidden rounded-full" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="Voortgang loonstroken" preserveAspectRatio="none">
            <rect width="100%" height="100%" rx="5" class="fill-ink-100" />
            <rect width="{{ $progress }}%" height="100%" rx="5" class="fill-care-600" />
        </svg>
    </div>

    <div class="card overflow-hidden">
        @if ($employees->isEmpty())
            <x-empty title="Geen medewerkers" icon="users" />
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr><th scope="col">Medewerker</th><th scope="col">Status</th><th scope="col" class="text-right">Bruto</th><th scope="col" class="text-right">Netto</th><th scope="col"><span class="sr-only">Acties</span></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            @php($payslip = $employee->payslips->first())
                            <tr>
                                <td>
                                    <span class="flex items-center gap-3">
                                        <x-avatar :user="$employee" size="sm" />
                                        <span><span class="block font-semibold text-ink-900">{{ $employee->name }}</span><span class="num block text-sm text-ink-500">{{ $employee->employee_number ?? '—' }}</span></span>
                                    </span>
                                </td>
                                <td>
                                    @if (! $payslip)
                                        <span class="badge bg-amber-50 text-amber-800">Ontbreekt</span>
                                    @elseif ($payslip->viewed_at)
                                        <span class="badge bg-care-50 text-care-700"><x-icon name="check" :size="14" /> Bekeken {{ $payslip->viewed_at->format('d-m') }}</span>
                                    @else
                                        <span class="badge bg-brand-50 text-brand-700">Klaargezet</span>
                                    @endif
                                </td>
                                <td class="num text-right">{{ $payslip ? \App\Models\Payslip::money($payslip->gross_amount) : '—' }}</td>
                                <td class="num text-right font-semibold text-ink-900">{{ $payslip ? \App\Models\Payslip::money($payslip->net_amount) : '—' }}</td>
                                <td class="whitespace-nowrap text-right">
                                    @if ($payslip)
                                        <a href="{{ route('payslips.file', $payslip) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm" aria-label="Bekijk loonstrook van {{ $employee->name }}"><x-icon name="eye" :size="16" /></a>
                                        <form method="POST" action="{{ route('manager.payslips.destroy', $payslip) }}" class="inline" data-confirm="Loonstrook {{ $periodLabel }} van {{ $employee->name }} verwijderen?">
                                            @csrf @method('DELETE')
                                            <button class="btn-ghost btn-sm text-red-700" aria-label="Verwijder loonstrook van {{ $employee->name }}"><x-icon name="trash" :size="16" /></button>
                                        </form>
                                    @else
                                        <a href="{{ route('manager.payslips.create', ['medewerker' => $employee->id, 'periode' => $periodKey]) }}" class="btn-secondary btn-sm"><x-icon name="upload" :size="16" /> Upload</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.app>
