<x-layouts.app title="Loonstroken">
    <x-page-header title="Loonstroken" subtitle="Je loonstroken worden versleuteld bewaard. Alleen jij en je leidinggevende kunnen ze openen." />

    @if ($latest)
        <section class="mb-8 grid gap-4 sm:grid-cols-3" aria-label="Laatste loonstrook">
            <x-stat :label="'Netto · '.$latest->periodLabel()" :value="\App\Models\Payslip::money($latest->net_amount)" icon="wallet" tone="care" />
            <x-stat label="Bruto" :value="\App\Models\Payslip::money($latest->gross_amount)" icon="file" />
            <x-stat label="Gewerkte uren" :value="$latest->hours !== null ? str_replace('.', ',', (string) (float) $latest->hours) : '—'" icon="clock" tone="ink" />
        </section>
    @endif

    @forelse ($byYear as $year => $payslips)
        <section class="mb-8" aria-labelledby="jaar-{{ $year }}">
            <h2 id="jaar-{{ $year }}" class="mb-3 text-lg font-semibold">{{ $year }}</h2>
            <div class="card overflow-hidden">
                <ul class="divide-y divide-ink-100">
                    @foreach ($payslips as $payslip)
                        <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:gap-6 sm:px-6">
                            <div class="flex flex-1 items-center gap-4">
                                <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="file" /></span>
                                <div>
                                    <p class="font-semibold text-ink-900">{{ $payslip->periodLabel() }}
                                        @if ($payslip->viewed_at === null) <span class="badge ml-1 bg-brand-50 text-brand-700">Nieuw</span> @endif
                                    </p>
                                    <p class="num text-sm text-ink-500">Netto {{ \App\Models\Payslip::money($payslip->net_amount) }} · Bruto {{ \App\Models\Payslip::money($payslip->gross_amount) }}</p>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <a href="{{ route('payslips.file', $payslip) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm"><x-icon name="eye" :size="16" /> Bekijken</a>
                                <a href="{{ route('payslips.file', [$payslip, 'download' => 1]) }}" class="btn-secondary btn-sm"><x-icon name="download" :size="16" /> PDF</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @empty
        <div class="card"><x-empty title="Nog geen loonstroken" icon="wallet">Zodra je leidinggevende een loonstrook uploadt, vind je hem hier.</x-empty></div>
    @endforelse
</x-layouts.app>
