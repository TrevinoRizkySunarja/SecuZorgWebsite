<x-layouts.app title="Medewerkers">
    <x-page-header title="Medewerkers" subtitle="Gesorteerd op het actuele rooster: wie nu in dienst is staat bovenaan, daarna wie het eerst aan de beurt is.">
        <x-slot:actions>
            <a href="{{ route('manager.employees.import') }}" class="btn-secondary"><x-icon name="upload" :size="18" /> Importeren</a>
            <a href="{{ route('manager.employees.create') }}" class="btn-primary"><x-icon name="plus" :size="18" /> Medewerker</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid grid-cols-3 gap-3">
        <div class="rounded-xl bg-care-50 px-4 py-3"><p class="text-sm font-semibold text-care-700">Nu in dienst</p><p class="num font-display text-2xl font-semibold text-care-700">{{ $counts['now'] }}</p></div>
        <div class="rounded-xl bg-brand-50 px-4 py-3"><p class="text-sm font-semibold text-brand-700">Ingeroosterd deze week</p><p class="num font-display text-2xl font-semibold text-brand-700">{{ $counts['week'] }}</p></div>
        <div class="rounded-xl bg-ink-100 px-4 py-3"><p class="text-sm font-semibold text-ink-600">Niets gepland</p><p class="num font-display text-2xl font-semibold text-ink-700">{{ $counts['none'] }}</p></div>
    </div>

    <form method="GET" action="{{ route('manager.employees.index') }}" class="card mb-5 grid gap-3 p-4 sm:grid-cols-[1fr_auto_auto]" role="search">
        <div class="relative">
            <label for="zoek" class="sr-only">Zoeken</label>
            <x-icon name="search" :size="18" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400" />
            <input id="zoek" type="search" name="zoek" value="{{ $search }}" placeholder="Zoek op naam, e-mail, nummer of functie" class="field-input pl-10">
        </div>
        <div>
            <label for="sorteer" class="sr-only">Sorteren</label>
            <select id="sorteer" name="sorteer" data-autosubmit class="field-input">
                @foreach ($sorts as $key => $label)
                    <option value="{{ $key }}" @selected($sort === $key)>Sorteer: {{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="sr-only">Status</label>
            <select id="status" name="status" data-autosubmit class="field-input">
                <option value="actief" @selected($status === 'actief')>Actief</option>
                <option value="inactief" @selected($status === 'inactief')>Inactief</option>
                <option value="alle" @selected($status === 'alle')>Alle</option>
            </select>
        </div>
        <noscript><button class="btn-secondary">Toepassen</button></noscript>
    </form>

    <div class="card overflow-hidden">
        @if ($employees->isEmpty())
            <x-empty title="Geen medewerkers gevonden" icon="users">
                Pas je zoekopdracht aan of <a href="{{ route('manager.employees.import') }}" class="font-semibold text-brand-600">importeer medewerkers</a>.
            </x-empty>
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th scope="col">Medewerker</th>
                            <th scope="col">Roosterstatus</th>
                            <th scope="col" class="hidden md:table-cell">Volgende dienst</th>
                            <th scope="col" class="text-right">Week</th>
                            <th scope="col"><span class="sr-only">Acties</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            <tr class="{{ in_array($employee->id, $highlight, true) ? 'bg-sky-300/10' : '' }} hover:bg-ink-50/60">
                                <td>
                                    <a href="{{ route('manager.employees.show', $employee) }}" class="flex items-center gap-3">
                                        <x-avatar :user="$employee" size="sm" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-semibold text-ink-900">{{ $employee->name }}
                                                @if (in_array($employee->id, $highlight, true)) <span class="badge ml-1 bg-sky-400 text-ink-950">Geïmporteerd</span> @endif
                                            </span>
                                            <span class="num block truncate text-sm text-ink-500">{{ $employee->employee_number ?? '—' }} · {{ $employee->job_title ?? 'Geen functie' }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td>
                                    @if (! $employee->active)
                                        <span class="badge bg-ink-100 text-ink-600">Inactief</span>
                                    @elseif ($employee->roster_now)
                                        <span class="badge bg-care-50 text-care-700"><span class="h-1.5 w-1.5 rounded-full bg-care-600"></span> In dienst tot {{ $employee->roster_now->ends_at->format('H:i') }}</span>
                                    @elseif ($employee->roster_leave)
                                        <span class="badge bg-ink-100 text-ink-700"><x-icon name="moon" :size="12" /> Verlof t/m {{ $employee->roster_leave->lastDay()->translatedFormat('j M') }}</span>
                                    @elseif ($employee->roster_next && $employee->roster_next->starts_at->isToday())
                                        <span class="badge bg-brand-50 text-brand-700">Vandaag vanaf {{ $employee->roster_next->starts_at->format('H:i') }}</span>
                                    @elseif ($employee->roster_next)
                                        <span class="badge bg-brand-50 text-brand-700">Ingepland</span>
                                    @else
                                        <span class="badge bg-amber-50 text-amber-800">Niets gepland</span>
                                    @endif
                                </td>
                                <td class="hidden md:table-cell">
                                    @if ($employee->roster_next)
                                        <span class="num block font-semibold capitalize text-ink-800">{{ $employee->roster_next->starts_at->translatedFormat('D j M') }} · {{ $employee->roster_next->timeRange() }}</span>
                                        <span class="block truncate text-sm text-ink-500">{{ $employee->roster_next->location->name }}</span>
                                    @else
                                        <span class="text-ink-400">—</span>
                                    @endif
                                </td>
                                <td class="num whitespace-nowrap text-right font-semibold text-ink-800">
                                    {{ str_replace('.', ',', round($employee->roster_week_minutes / 60, 1)) }}<span class="text-ink-400">{{ $employee->contract_hours ? ' / '.$employee->contract_hours : '' }} u</span>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('manager.shifts.create', ['medewerker' => $employee->id]) }}" class="btn-ghost btn-sm" aria-label="Dienst inplannen voor {{ $employee->name }}"><x-icon name="plus" :size="16" /><span class="hidden lg:inline">Inplannen</span></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="mt-5">{{ $employees->links() }}</div>
</x-layouts.app>
