{{--
    Dag-tijdlijn per halfuur. 1 slot = 30 minuten = 28px (zie .tl-track in app.css en SLOT_PX in roster-dnd.js).
    Posities worden door JavaScript gezet (CSSOM); de strikte CSP staat geen style-attributen toe.
--}}
@php
    $hours = intdiv($slots, 2);
    $prevDay = $day->subDay()->format('Y-m-d');
    $nextDay = $day->addDay()->format('Y-m-d');
    $extra = $locationId ? ['locatie' => $locationId] : [];
@endphp
<x-layouts.app title="Rooster · dag">
    <x-page-header :title="ucfirst($day->translatedFormat('l j F Y'))" subtitle="Sleep diensten per halfuur. Randen slepen = korter of langer. Naar een andere rij = andere medewerker.">
        <x-slot:actions>
            @include('manager.schedule.view-toggle', ['active' => 'day', 'date' => $day->format('Y-m-d')])
            <nav aria-label="Dag kiezen" class="flex items-center gap-1 rounded-xl border border-ink-200 bg-white p-1 shadow-sm">
                <a href="{{ route('manager.schedule.day', ['datum' => $prevDay] + $extra) }}" class="grid h-9 w-9 place-items-center rounded-lg text-ink-700 hover:bg-ink-100" aria-label="Vorige dag"><x-icon name="chevron-left" /></a>
                <a href="{{ route('manager.schedule.day', ['datum' => now()->format('Y-m-d')] + $extra) }}" class="rounded-lg px-3 py-1.5 text-sm font-semibold {{ $day->isToday() ? 'bg-brand-50 text-brand-700' : 'text-ink-700 hover:bg-ink-100' }}">Vandaag</a>
                <a href="{{ route('manager.schedule.day', ['datum' => $nextDay] + $extra) }}" class="grid h-9 w-9 place-items-center rounded-lg text-ink-700 hover:bg-ink-100" aria-label="Volgende dag"><x-icon name="chevron-right" /></a>
            </nav>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-3 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <form method="GET" action="{{ route('manager.schedule.day') }}" class="flex items-center gap-2">
            <input type="hidden" name="datum" value="{{ $day->format('Y-m-d') }}">
            <label for="locatie" class="sr-only">Locatie</label>
            <select id="locatie" name="locatie" data-autosubmit class="field-input !py-2 sm:w-64">
                <option value="">Alle locaties</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected($locationId === $location->id)>{{ $location->name }}</option>
                @endforeach
            </select>
            <a href="{{ route('manager.shifts.create', ['datum' => $day->format('Y-m-d')]) }}" class="btn-secondary btn-sm shrink-0"><x-icon name="plus" :size="16" /> Dienst</a>
        </form>
        {{-- Drop zones: verplaats een dienst een dag of week (tijd blijft gelijk) --}}
        <div class="flex flex-wrap gap-2" aria-label="Sleep een dienst hierheen om hem te verplaatsen">
            <div data-drop-days="-7" class="roster-dropzone">← Week</div>
            <div data-drop-days="-1" class="roster-dropzone">← Vorige dag</div>
            <div data-drop-days="1" class="roster-dropzone">Volgende dag →</div>
            <div data-drop-days="7" class="roster-dropzone">Week →</div>
        </div>
    </div>

    <div class="card overflow-hidden" data-roster="timeline" data-window-start="{{ $windowStart->format('Y-m-d H:i') }}" data-slots="{{ $slots }}"
         @if ($day->isToday()) data-now="{{ now()->format('Y-m-d H:i') }}" @endif>
        <div class="overflow-x-auto" data-timeline-scroll>
            <div class="w-max min-w-full">
                {{-- Uren-kop --}}
                <div class="sticky top-0 z-20 flex border-b border-ink-100 bg-ink-50">
                    <div class="sticky left-0 z-30 w-44 shrink-0 border-r border-ink-100 bg-ink-50 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-ink-500 sm:w-52">Medewerker</div>
                    <div class="flex">
                        @for ($h = 0; $h < $hours; $h++)
                            <div class="tl-hour {{ $h >= 24 ? 'bg-ink-100/70' : '' }}">
                                <span class="num">{{ sprintf('%02d', $h % 24) }}:00</span>
                                @if ($h === 24)<span class="block text-[0.65rem] font-semibold uppercase text-ink-500">{{ $day->addDay()->translatedFormat('D') }}</span>@endif
                            </div>
                        @endfor
                    </div>
                </div>

                {{-- Open diensten --}}
                <div class="tl-row border-b-2 border-ink-100 bg-amber-50/40" data-row-user="">
                    <div class="tl-label bg-amber-50">
                        <span class="flex items-center gap-2 font-semibold text-amber-900"><x-icon name="alert" :size="16" /> Open diensten</span>
                    </div>
                    <div class="tl-track" data-track>
                        @foreach ($openShifts as $shift)
                            @include('manager.schedule.bar', ['shift' => $shift])
                        @endforeach
                    </div>
                </div>

                @forelse ($rows as $row)
                    <div class="tl-row border-b border-ink-100 last:border-0" data-row-user="{{ $row['user']->id }}">
                        <div class="tl-label bg-white">
                            <a href="{{ route('manager.employees.show', $row['user']) }}" class="flex min-w-0 items-center gap-2">
                                <x-avatar :user="$row['user']" size="sm" />
                                <span class="truncate text-[0.9375rem] font-semibold text-ink-900">{{ $row['user']->name }}</span>
                            </a>
                        </div>
                        <div class="tl-track" data-track>
                            @foreach ($row['leaves'] as $leave)
                                <a href="{{ route('manager.leave.show', $leave) }}" class="tl-leave {{ $leave->isApproved() ? 'tl-leave-approved' : 'tl-leave-pending' }}"
                                   data-start="{{ $leave->starts_at->format('Y-m-d H:i') }}" data-end="{{ $leave->ends_at->format('Y-m-d H:i') }}"
                                   title="{{ $leave->type->label() }} ({{ mb_strtolower($leave->status->label()) }})">
                                    <x-icon name="moon" :size="12" /> {{ $leave->isApproved() ? 'Verlof' : 'Verlof aangevraagd' }}
                                </a>
                            @endforeach
                            @foreach ($row['shifts'] as $shift)
                                @include('manager.schedule.bar', ['shift' => $shift])
                            @endforeach
                        </div>
                    </div>
                @empty
                    <x-empty title="Nog geen actieve medewerkers" icon="users" />
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-2 text-sm text-ink-600 sm:grid-cols-2 lg:grid-cols-4">
        <p class="flex items-center gap-2"><kbd class="rounded border border-ink-200 bg-white px-1.5 font-mono text-xs">← →</kbd> halfuur eerder/later</p>
        <p class="flex items-center gap-2"><kbd class="rounded border border-ink-200 bg-white px-1.5 font-mono text-xs">Shift + ← →</kbd> halfuur korter/langer</p>
        <p class="flex items-center gap-2"><kbd class="rounded border border-ink-200 bg-white px-1.5 font-mono text-xs">↑ ↓</kbd> andere medewerker</p>
        <p class="flex items-center gap-2"><kbd class="rounded border border-ink-200 bg-white px-1.5 font-mono text-xs">Enter</kbd> dienst openen</p>
    </div>
    <noscript><p class="mt-4 text-amber-800">Drag & drop werkt alleen met JavaScript. Gebruik anders "Dienst bewerken".</p></noscript>
</x-layouts.app>
