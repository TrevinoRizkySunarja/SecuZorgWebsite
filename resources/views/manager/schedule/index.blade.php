@php($fmtHours = fn (int $m) => str_replace('.', ',', (string) round($m / 60, 1)))
<x-layouts.app title="Rooster">
    <x-page-header title="Rooster" :subtitle="$week->label().' · '.$shiftCount.' diensten · '.$fmtHours($totalMinutes).' uur'">
        <x-slot:actions>
            @include('manager.schedule.view-toggle', ['active' => 'week', 'date' => $week->isCurrent() ? now()->format('Y-m-d') : $week->start->format('Y-m-d')])
            @include('partials.week-nav', ['week' => $week, 'route' => 'manager.schedule.index', 'extra' => $locationId ? ['locatie' => $locationId] : []])
        </x-slot:actions>
    </x-page-header>

    {{-- Werkbalk --}}
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <form method="GET" action="{{ route('manager.schedule.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="week" value="{{ $week->key() }}">
            <label for="locatie" class="sr-only">Locatie</label>
            <select id="locatie" name="locatie" data-autosubmit class="field-input !py-2 sm:w-64">
                <option value="">Alle locaties</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected($locationId === $location->id)>{{ $location->name }}</option>
                @endforeach
            </select>
            <noscript><button class="btn-secondary btn-sm">Filter</button></noscript>
        </form>

        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('manager.schedule.copy') }}" data-confirm="Alle diensten van week {{ $week->previous()->number() }} als concept naar deze week kopiëren?">
                @csrf <input type="hidden" name="week" value="{{ $week->key() }}">
                <button class="btn-secondary btn-sm"><x-icon name="copy" :size="16" /> Kopieer vorige week</button>
            </form>
            <a href="{{ route('manager.shifts.create', ['datum' => $week->start->format('Y-m-d')]) }}" class="btn-secondary btn-sm"><x-icon name="plus" :size="16" /> Dienst</a>
            <form method="POST" action="{{ route('manager.schedule.publish') }}" data-confirm="{{ $draftCount }} conceptdienst(en) publiceren? Medewerkers zien ze daarna in hun rooster.">
                @csrf <input type="hidden" name="week" value="{{ $week->key() }}">
                <button class="btn-primary btn-sm" @disabled($draftCount === 0)><x-icon name="send" :size="16" /> Publiceer week{{ $draftCount ? ' ('.$draftCount.')' : '' }}</button>
            </form>
        </div>
    </div>

    {{-- Drag & drop: sleep een dienst naar een andere dag/medewerker, of naar vorige/volgende week --}}
    <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <p class="flex items-center gap-2 text-sm text-ink-500"><x-icon name="info" :size="16" /> Sleep een dienst naar een andere dag of medewerker. Tijden per halfuur aanpassen? Open een dag (klik op de datum).</p>
        <div class="flex gap-2">
            <div data-drop-days="-7" class="roster-dropzone">← Vorige week</div>
            <div data-drop-days="7" class="roster-dropzone">Volgende week →</div>
        </div>
    </div>

    {{-- Weekraster: horizontaal scrollbaar op kleine schermen, eerste kolom blijft staan --}}
    <div class="card overflow-hidden" data-roster="week">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[60rem] border-collapse text-left">
                <caption class="sr-only">Weekrooster {{ $week->label() }}</caption>
                <thead>
                    <tr class="border-b border-ink-100 bg-ink-50/60">
                        <th scope="col" class="sticky left-0 z-10 w-40 bg-ink-50 sm:w-56 px-4 py-3 text-xs font-semibold uppercase tracking-wider text-ink-500">Medewerker</th>
                        @foreach ($days as $day)
                            <th scope="col" class="px-2 py-2 text-center {{ $day->isToday() ? 'bg-brand-50' : '' }}">
                                <a href="{{ route('manager.schedule.day', array_filter(['datum' => $day->format('Y-m-d'), 'locatie' => $locationId])) }}" class="block rounded-lg py-1 hover:bg-white" title="Open de tijdlijn van {{ $day->translatedFormat('l j F') }}">
                                    <span class="block text-xs font-semibold uppercase tracking-wider {{ $day->isToday() ? 'text-brand-700' : 'text-ink-500' }}">{{ $day->translatedFormat('D') }}</span>
                                    <span class="num block font-display text-lg font-semibold {{ $day->isToday() ? 'text-brand-700' : 'text-ink-900' }}">{{ $day->format('j') }}</span>
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    {{-- Open diensten --}}
                    <tr class="border-b-2 border-ink-100 bg-amber-50/40">
                        <th scope="row" class="sticky left-0 z-10 bg-amber-50 px-4 py-3 text-left">
                            <span class="flex items-center gap-2 font-semibold text-amber-900"><x-icon name="alert" :size="18" /> Open diensten</span>
                            <span class="text-sm font-normal text-amber-800">{{ $openShifts->count() }} niet bezet</span>
                        </th>
                        @foreach ($days as $day)
                            <td class="h-20 min-w-[7.5rem] border-l border-ink-100 p-1.5 align-top" data-drop-date="{{ $day->format('Y-m-d') }}" data-drop-user="">
                                @foreach ($openShifts->filter(fn ($s) => $s->starts_at->isSameDay($day)) as $shift)
                                    @include('manager.schedule.chip', ['shift' => $shift])
                                @endforeach
                            </td>
                        @endforeach
                    </tr>

                    @forelse ($rows as $row)
                        <tr class="border-b border-ink-100 last:border-0">
                            <th scope="row" class="sticky left-0 z-10 bg-white px-4 py-3 text-left font-normal">
                                <a href="{{ route('manager.employees.show', $row['user']) }}" class="flex items-center gap-2.5">
                                    <x-avatar :user="$row['user']" size="sm" />
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold text-ink-900">{{ $row['user']->name }}</span>
                                        <span data-row-hours data-contract="{{ $row['user']->contract_hours }}" class="num block text-sm {{ $row['user']->contract_hours && $row['minutes'] / 60 > $row['user']->contract_hours ? 'font-semibold text-amber-700' : 'text-ink-500' }}">
                                            {{ $fmtHours($row['minutes']) }}{{ $row['user']->contract_hours ? ' / '.$row['user']->contract_hours : '' }} uur
                                        </span>
                                    </span>
                                </a>
                            </th>
                            @foreach ($days as $day)
                                @php($dayShifts = $row['shifts']->filter(fn ($s) => $s->starts_at->isSameDay($day)))
                                @php($dayLeave = $row['leaves']->first(fn ($l) => $l->coversDay($day)))
                                <td class="group h-20 min-w-[7.5rem] border-l border-ink-100 p-1.5 align-top {{ $day->isToday() ? 'bg-brand-50/30' : '' }}" data-drop-date="{{ $day->format('Y-m-d') }}" data-drop-user="{{ $row['user']->id }}">
                                    @if ($dayLeave)
                                        <a href="{{ route('manager.leave.show', $dayLeave) }}"
                                           class="mb-1 block rounded-lg px-2 py-1.5 text-xs leading-tight {{ $dayLeave->isApproved() ? 'bg-ink-100 text-ink-700' : 'border border-dashed border-amber-500 bg-amber-50 text-amber-900' }}"
                                           title="{{ $dayLeave->type->label() }} · {{ $dayLeave->periodLabel() }}">
                                            <span class="flex items-center gap-1 font-semibold"><x-icon name="moon" :size="12" /> {{ $dayLeave->isApproved() ? 'Verlof' : 'Verlof aangevraagd' }}</span>
                                            <span class="block truncate">{{ $dayLeave->all_day ? $dayLeave->type->label() : $dayLeave->starts_at->format('H:i').' – '.$dayLeave->ends_at->format('H:i') }}</span>
                                        </a>
                                    @endif
                                    @foreach ($dayShifts as $shift)
                                        @include('manager.schedule.chip', ['shift' => $shift])
                                    @endforeach
                                    <a data-add-link href="{{ route('manager.shifts.create', ['datum' => $day->format('Y-m-d'), 'medewerker' => $row['user']->id]) }}"
                                       class="flex h-8 items-center justify-center rounded-lg text-ink-300 opacity-0 transition hover:bg-ink-50 hover:text-brand-600 focus:opacity-100 group-hover:opacity-100 {{ $dayShifts->isEmpty() ? 'h-full min-h-[3.5rem]' : '' }}"
                                       aria-label="Dienst toevoegen voor {{ $row['user']->name }} op {{ $day->translatedFormat('l j F') }}">
                                        <x-icon name="plus" :size="18" />
                                    </a>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-empty title="Nog geen actieve medewerkers" icon="users">Voeg medewerkers toe of importeer ze eerst.</x-empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Legenda --}}
    <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-ink-600">
        @foreach ($locations->where('active', true) as $location)
            <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full dot-{{ $location->colorKey() }}"></span>{{ $location->name }}</span>
        @endforeach
        <span class="inline-flex items-center gap-2"><span class="rounded border border-dashed border-amber-600 px-1.5 text-xs font-semibold text-amber-800">Concept</span> nog niet zichtbaar voor medewerker</span>
        <span class="inline-flex items-center gap-2"><span class="rounded bg-ink-100 px-1.5 text-xs font-semibold text-ink-700">Verlof</span> goedgekeurd</span>
        <span class="inline-flex items-center gap-2"><span class="rounded border border-dashed border-amber-500 bg-amber-50 px-1.5 text-xs font-semibold text-amber-900">Verlof aangevraagd</span> nog te beoordelen</span>
    </div>
</x-layouts.app>
