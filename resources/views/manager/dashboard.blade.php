@php($greeting = match (true) { now()->hour < 12 => 'Goedemorgen', now()->hour < 18 => 'Goedemiddag', default => 'Goedenavond' })
<x-layouts.app title="Overzicht">
    <x-page-header eyebrow="Leidinggevende" :title="$greeting.', '.auth()->user()->firstName()" :subtitle="ucfirst(now()->translatedFormat('l j F Y')).' · '.$week->label()">
        <x-slot:actions>
            <a href="{{ route('manager.employees.import') }}" class="btn-secondary"><x-icon name="upload" :size="18" /> Importeren</a>
            <a href="{{ route('manager.shifts.create') }}" class="btn-primary"><x-icon name="plus" :size="18" /> Dienst</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Nu in dienst" :value="$onDutyNow->count()" icon="shield-check" tone="care" :hint="'van '.$activeEmployees.' actieve medewerkers'" />
        <x-stat label="Diensten deze week" :value="$weekShiftCount" icon="calendar" :hint="$draftCount ? $draftCount.' nog niet gepubliceerd' : 'Alles gepubliceerd'" />
        <x-stat label="Open diensten" :value="$openShifts->count()" icon="alert" :tone="$openShifts->count() ? 'amber' : 'ink'" hint="Nog niemand ingeroosterd" />
        <x-stat label="Uren ingepland" :value="$weekHours" icon="clock" tone="ink" hint="Netto, deze week" />
    </div>

    @if ($pendingLeaveCount)
        <div class="mt-6 flex flex-col gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-start gap-3 text-brand-900"><x-icon name="moon" class="mt-0.5" />
                <span><strong>{{ $pendingLeaveCount }}</strong> verlofaanvra{{ $pendingLeaveCount === 1 ? 'ag wacht' : 'gen wachten' }} op beoordeling.
                    <span class="text-brand-800">Eerstvolgende: {{ $pendingLeave->first()->user->name }}, {{ $pendingLeave->first()->periodLabel() }}.</span></span>
            </p>
            <a href="{{ route('manager.leave.index') }}" class="btn-primary btn-sm shrink-0">Beoordelen</a>
        </div>
    @endif

    @if ($draftCount || $nextWeekDrafts)
        <div class="mt-6 flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="flex items-start gap-3 text-amber-900"><x-icon name="info" class="mt-0.5" />
                <span>Er staan <strong>{{ $draftCount + $nextWeekDrafts }}</strong> conceptdiensten klaar die medewerkers nog niet zien.</span>
            </p>
            <a href="{{ route('manager.schedule.index', ['week' => $draftCount ? $week->key() : $week->next()->key()]) }}" class="btn-secondary btn-sm shrink-0">Naar rooster</a>
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <section class="card" aria-labelledby="vandaag">
            <div class="flex items-center justify-between border-b border-ink-100 px-6 py-4">
                <h2 id="vandaag" class="text-lg font-semibold">Vandaag</h2>
                <a href="{{ route('manager.schedule.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Weekrooster</a>
            </div>
            @if ($today->isEmpty())
                <x-empty title="Geen diensten vandaag" icon="calendar" />
            @else
                <ul class="divide-y divide-ink-100">
                    @foreach ($today as $shift)
                        <li class="flex items-center gap-4 px-6 py-3.5">
                            <span class="h-10 w-1 rounded-full dot-{{ $shift->location->colorKey() }}" aria-hidden="true"></span>
                            @if ($shift->user)
                                <x-avatar :user="$shift->user" size="sm" />
                            @else
                                <span class="grid h-8 w-8 place-items-center rounded-full bg-amber-100 text-amber-700"><x-icon name="alert" :size="16" /></span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-ink-900">{{ $shift->user?->name ?? 'Open dienst' }}</p>
                                <p class="truncate text-sm text-ink-500">{{ $shift->location->name }}@if ($shift->post) · {{ $shift->post }}@endif</p>
                            </div>
                            <p class="num text-sm font-semibold text-ink-700">{{ $shift->timeRange() }}</p>
                            @if ($shift->isNow() && $shift->user)
                                <span class="badge hidden bg-care-50 text-care-700 sm:inline-flex"><span class="h-1.5 w-1.5 rounded-full bg-care-600"></span> In dienst</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="space-y-6">
            <section class="card p-6" aria-labelledby="open">
                <h2 id="open" class="text-lg font-semibold">Open diensten deze week</h2>
                @forelse ($openShifts->take(5) as $shift)
                    <a href="{{ route('manager.shifts.edit', $shift) }}" class="mt-3 flex items-center justify-between rounded-xl border border-ink-100 px-4 py-3 hover:border-brand-300">
                        <span>
                            <span class="block font-semibold capitalize text-ink-900">{{ $shift->starts_at->translatedFormat('l j M') }}</span>
                            <span class="block text-sm text-ink-500">{{ $shift->location->name }}</span>
                        </span>
                        <span class="num text-sm font-semibold text-ink-700">{{ $shift->timeRange() }}</span>
                    </a>
                @empty
                    <p class="mt-3 flex items-center gap-2 text-care-700"><x-icon name="check" /> Alle diensten zijn bezet.</p>
                @endforelse
            </section>

            <section class="card p-6" aria-labelledby="afwezig">
                <h2 id="afwezig" class="text-lg font-semibold">Vandaag met verlof</h2>
                @forelse ($awayToday as $leave)
                    <a href="{{ route('manager.leave.show', $leave) }}" class="mt-3 flex items-center gap-3 rounded-xl px-2 py-1.5 hover:bg-ink-50">
                        <x-avatar :user="$leave->user" size="sm" />
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-ink-900">{{ $leave->user->name }}</span>
                            <span class="block truncate text-sm text-ink-500">{{ $leave->type->label() }} · t/m {{ $leave->lastDay()->translatedFormat('j M') }}</span>
                        </span>
                    </a>
                @empty
                    <p class="mt-3 text-ink-500">Niemand heeft vandaag verlof.</p>
                @endforelse
            </section>

            <section class="card p-6" aria-labelledby="berichten">
                <div class="flex items-center justify-between">
                    <h2 id="berichten" class="text-lg font-semibold">Berichten</h2>
                    @if ($unreadMessages)
                        <span class="badge bg-sky-400 text-ink-950">{{ $unreadMessages }} nieuw</span>
                    @endif
                </div>
                @forelse ($recentMessages as $message)
                    <a href="{{ route('manager.messages.show', $message) }}" class="mt-3 block rounded-xl px-3 py-2 hover:bg-ink-50">
                        <span class="flex items-center gap-2 font-semibold text-ink-900">
                            @if (! $message->read_at) <span class="h-2 w-2 rounded-full bg-sky-400" aria-label="Ongelezen"></span> @endif
                            {{ $message->name }}
                        </span>
                        <span class="block truncate text-sm text-ink-500">{{ $message->subjectLabel() }} · {{ $message->created_at->diffForHumans() }}</span>
                    </a>
                @empty
                    <p class="mt-3 text-ink-500">Nog geen berichten via de website.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
