@php
    $hours = fn (int $minutes) => str_replace('.', ',', (string) round($minutes / 60, 1));
    $greeting = match (true) { now()->hour < 12 => 'Goedemorgen', now()->hour < 18 => 'Goedemiddag', default => 'Goedenavond' };
@endphp
<x-layouts.app title="Overzicht">
    <x-page-header :title="$greeting.', '.$user->firstName()" :subtitle="ucfirst(now()->translatedFormat('l j F Y'))" />

    @php($unreadMessages = $user->unreadMessageCount())
    @if ($unreadMessages)
        <a href="{{ route('inbox.index', ['filter' => 'ongelezen']) }}" class="mb-6 flex items-center justify-between gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-4 text-brand-900 hover:bg-brand-100">
            <span class="flex items-center gap-3"><x-icon name="mail" /> Je hebt <strong>{{ $unreadMessages }}</strong> {{ $unreadMessages === 1 ? 'nieuw bericht' : 'nieuwe berichten' }} van je leidinggevende.</span>
            <x-icon name="arrow-right" :size="18" />
        </a>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Huidige of volgende dienst --}}
        <section class="relative overflow-hidden rounded-3xl bg-ink-950 p-7 text-white lg:col-span-2" aria-labelledby="volgende-dienst">
            <div class="bg-grid-dark absolute inset-0" aria-hidden="true"></div>
            <div class="relative">
                @if ($current)
                    <p id="volgende-dienst" class="inline-flex items-center gap-2 text-sm font-semibold text-care-500"><span class="h-2 w-2 animate-pulse rounded-full bg-care-500"></span> Je bent nu in dienst</p>
                    @php($focus = $current)
                @elseif ($next)
                    <p id="volgende-dienst" class="text-sm font-semibold uppercase tracking-[0.14em] text-sky-300">Je volgende dienst</p>
                    @php($focus = $next)
                @else
                    <p id="volgende-dienst" class="text-sm font-semibold uppercase tracking-[0.14em] text-sky-300">Je volgende dienst</p>
                    <p class="mt-4 font-display text-2xl font-semibold">Er staan nog geen diensten voor je gepubliceerd.</p>
                    <p class="mt-2 text-ink-300">Zodra je leidinggevende het rooster publiceert, zie je het hier.</p>
                @endif

                @isset($focus)
                    <p class="mt-4 font-display text-3xl font-semibold sm:text-4xl">{{ ucfirst($focus->starts_at->isToday() ? 'vandaag' : ($focus->starts_at->isTomorrow() ? 'morgen' : $focus->starts_at->translatedFormat('l j F'))) }}</p>
                    <p class="num mt-1 font-display text-2xl text-sky-300">{{ $focus->timeRange() }}</p>
                    <dl class="mt-6 grid gap-4 sm:grid-cols-3">
                        <div><dt class="text-sm text-ink-400">Locatie</dt><dd class="font-semibold">{{ $focus->location->name }}</dd></div>
                        <div><dt class="text-sm text-ink-400">Post</dt><dd class="font-semibold">{{ $focus->post ?? '—' }}</dd></div>
                        <div><dt class="text-sm text-ink-400">Pauze</dt><dd class="num font-semibold">{{ $focus->break_minutes }} min</dd></div>
                    </dl>
                    @if ($focus->location->address)
                        <p class="mt-5 flex items-center gap-2 text-sm text-ink-300"><x-icon name="map-pin" :size="16" /> {{ $focus->location->address }}, {{ $focus->location->city }}</p>
                    @endif
                    @if ($focus->notes)
                        <p class="mt-4 rounded-xl bg-white/5 p-3 text-sm text-ink-200"><strong class="text-white">Let op:</strong> {{ $focus->notes }}</p>
                    @endif
                @endisset
            </div>
        </section>

        <div class="grid gap-6">
            <x-stat label="Uren deze week" :value="$hours($weekMinutes)" icon="clock" :hint="$user->contract_hours ? 'van '.$user->contract_hours.' contracturen' : null" />
            <a href="{{ route('employee.leave.index') }}" class="block rounded-2xl transition-shadow hover:shadow-lift">
                <x-stat label="Verlofsaldo {{ $leaveBalance->year }}" :value="\App\Models\LeaveRequest::formatHours($leaveBalance->remaining()).' uur'" icon="moon" tone="care"
                        :hint="$pendingLeave ? $pendingLeave.' aanvraag in behandeling' : 'Verlof aanvragen →'" />
            </a>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card p-6 lg:col-span-2" aria-labelledby="komend">
            <div class="mb-5 flex items-center justify-between">
                <h2 id="komend" class="text-lg font-semibold">Komende diensten</h2>
                <a href="{{ route('employee.schedule') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Volledig rooster</a>
            </div>
            @forelse ($upcoming as $shift)
                <div class="mb-2.5 last:mb-0">@include('partials.shift-card', ['shift' => $shift])</div>
            @empty
                <x-empty title="Geen komende diensten" icon="calendar">Er zijn (nog) geen gepubliceerde diensten.</x-empty>
            @endforelse
        </section>

        <section class="card flex flex-col p-6" aria-labelledby="loonstrook">
            <h2 id="loonstrook" class="text-lg font-semibold">Laatste loonstrook</h2>
            @if ($latestPayslip)
                <div class="mt-5 flex-1">
                    <p class="text-ink-500">{{ $latestPayslip->periodLabel() }}</p>
                    <p class="num mt-1 font-display text-3xl font-semibold text-ink-900">{{ \App\Models\Payslip::money($latestPayslip->net_amount) }}</p>
                    <p class="text-sm text-ink-500">netto uitbetaald</p>
                    @if ($latestPayslip->viewed_at === null)
                        <span class="badge mt-3 bg-brand-50 text-brand-700">Nieuw</span>
                    @endif
                </div>
                <div class="mt-6 grid grid-cols-2 gap-2">
                    <a href="{{ route('payslips.file', $latestPayslip) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm"><x-icon name="eye" :size="16" /> Bekijken</a>
                    <a href="{{ route('payslips.file', [$latestPayslip, 'download' => 1]) }}" class="btn-primary btn-sm"><x-icon name="download" :size="16" /> Download</a>
                </div>
            @else
                <x-empty title="Nog geen loonstroken" icon="wallet" class="!py-8" />
            @endif
            <a href="{{ route('employee.payslips') }}" class="mt-4 text-center text-sm font-semibold text-brand-600 hover:text-brand-700">Alle loonstroken</a>
        </section>
    </div>
</x-layouts.app>
