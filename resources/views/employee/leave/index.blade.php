@php($h = fn ($v) => \App\Models\LeaveRequest::formatHours($v))
<x-layouts.app title="Verlof">
    <x-page-header title="Verlof" subtitle="Vraag verlof aan en volg de status van je aanvragen.">
        <x-slot:actions>
            <nav aria-label="Jaar kiezen" class="flex items-center gap-1 rounded-xl border border-ink-200 bg-white p-1 shadow-sm">
                <a href="{{ route('employee.leave.index', ['jaar' => $year - 1]) }}" class="grid h-9 w-9 place-items-center rounded-lg text-ink-700 hover:bg-ink-100" aria-label="Vorig jaar"><x-icon name="chevron-left" /></a>
                <span class="num px-2 text-sm font-semibold text-ink-900">{{ $year }}</span>
                <a href="{{ route('employee.leave.index', ['jaar' => $year + 1]) }}" class="grid h-9 w-9 place-items-center rounded-lg text-ink-700 hover:bg-ink-100" aria-label="Volgend jaar"><x-icon name="chevron-right" /></a>
            </nav>
            <a href="{{ route('employee.leave.create') }}" class="btn-primary"><x-icon name="plus" :size="18" /> Verlof aanvragen</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Saldo --}}
    <section class="card mb-6 p-6" aria-labelledby="saldo">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-center">
            <div class="lg:w-64">
                <h2 id="saldo" class="text-sm font-semibold text-ink-500">Vakantiesaldo {{ $year }}</h2>
                <p class="num mt-1 font-display text-4xl font-semibold text-ink-900">{{ $h($balance->remaining()) }} <span class="text-xl text-ink-500">uur over</span></p>
                @if ($balance->pending > 0)
                    <p class="num mt-1 text-sm text-amber-800">Na openstaande aanvragen: {{ $h($balance->remainingAfterPending()) }} uur</p>
                @endif
            </div>
            <div class="flex-1">
                <svg class="h-3 w-full overflow-hidden rounded-full" role="img" aria-label="{{ $balance->usedPercentage() }}% van je vakantieverlof is opgenomen" preserveAspectRatio="none">
                    <rect width="100%" height="100%" rx="6" class="fill-ink-100" />
                    <rect width="{{ $balance->entitlement > 0 ? min(100, ($balance->used + $balance->pending) / $balance->entitlement * 100) : 0 }}%" height="100%" rx="6" class="fill-amber-300" />
                    <rect width="{{ $balance->usedPercentage() }}%" height="100%" rx="6" class="fill-care-600" />
                </svg>
                <dl class="mt-4 grid grid-cols-3 gap-4 text-sm">
                    <div><dt class="flex items-center gap-1.5 text-ink-500"><span class="h-2.5 w-2.5 rounded-full bg-ink-200"></span> Recht</dt><dd class="num mt-0.5 font-semibold text-ink-900">{{ $h($balance->entitlement) }} uur</dd></div>
                    <div><dt class="flex items-center gap-1.5 text-ink-500"><span class="h-2.5 w-2.5 rounded-full bg-care-600"></span> Opgenomen</dt><dd class="num mt-0.5 font-semibold text-ink-900">{{ $h($balance->used) }} uur</dd></div>
                    <div><dt class="flex items-center gap-1.5 text-ink-500"><span class="h-2.5 w-2.5 rounded-full bg-amber-300"></span> Aangevraagd</dt><dd class="num mt-0.5 font-semibold text-ink-900">{{ $h($balance->pending) }} uur</dd></div>
                </dl>
            </div>
        </div>
        @if ($upcoming)
            <p class="mt-5 flex items-center gap-2 rounded-xl bg-care-50 px-4 py-3 text-[0.9375rem] text-care-700">
                <x-icon name="check" /> Je volgende verlof: <strong>{{ $upcoming->periodLabel() }}</strong>
            </p>
        @endif
    </section>

    {{-- Aanvragen --}}
    <section class="card overflow-hidden" aria-labelledby="aanvragen">
        <h2 id="aanvragen" class="border-b border-ink-100 px-6 py-4 text-lg font-semibold">Mijn aanvragen {{ $year }}</h2>
        @forelse ($requests as $leave)
            <article class="flex flex-col gap-3 border-b border-ink-100 px-6 py-4 last:border-0 sm:flex-row sm:items-start sm:gap-6">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-display font-semibold text-ink-900">{{ $leave->type->label() }}</h3>
                        <span class="badge {{ $leave->status->badgeClass() }}">{{ $leave->status->label() }}</span>
                    </div>
                    <p class="mt-1 text-[0.9375rem] text-ink-700">{{ $leave->periodLabel() }} · <span class="num">{{ $h($leave->hours) }} uur</span></p>
                    @if ($leave->reason)
                        <p class="mt-1 text-sm text-ink-500">Reden: {{ $leave->reason }}</p>
                    @endif
                    @if ($leave->review_note)
                        <p class="mt-2 rounded-lg bg-ink-50 px-3 py-2 text-sm text-ink-700"><strong>{{ $leave->reviewer?->firstName() ?? 'Leidinggevende' }}:</strong> {{ $leave->review_note }}</p>
                    @endif
                    <p class="mt-1 text-xs text-ink-400">Aangevraagd {{ $leave->created_at->translatedFormat('j M Y, H:i') }}@if ($leave->reviewed_at) · beoordeeld {{ $leave->reviewed_at->translatedFormat('j M Y') }}@endif</p>
                </div>
                @can('cancel', $leave)
                    <form method="POST" action="{{ route('employee.leave.cancel', $leave) }}" data-confirm="Deze verlofaanvraag intrekken?">
                        @csrf
                        <button class="btn-secondary btn-sm">Intrekken</button>
                    </form>
                @endcan
            </article>
        @empty
            <x-empty title="Geen aanvragen in {{ $year }}" icon="moon">
                <a href="{{ route('employee.leave.create') }}" class="font-semibold text-brand-600">Vraag je eerste verlof aan</a>.
            </x-empty>
        @endforelse
    </section>

    <p class="mt-4 flex items-start gap-2 text-sm text-ink-500"><x-icon name="info" :size="16" class="mt-0.5" /> Ziek? Meld je dan telefonisch af bij je leidinggevende, niet via verlof. Een goedgekeurde aanvraag intrekken kan alleen via je leidinggevende.</p>
</x-layouts.app>
