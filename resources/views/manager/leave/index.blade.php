@php($h = fn ($v) => \App\Models\LeaveRequest::formatHours($v))
<x-layouts.app title="Verlof">
    <x-page-header title="Verlof" subtitle="Beoordeel aanvragen en houd overzicht over wie er afwezig is." />

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-stat label="Te beoordelen" :value="$pendingCount" icon="moon" :tone="$pendingCount ? 'amber' : 'ink'" />
        <div class="card p-5">
            <p class="text-sm font-semibold text-ink-500">Nu met verlof</p>
            @forelse ($awayNow as $leave)
                <a href="{{ route('manager.leave.show', $leave) }}" class="mt-2 flex items-center gap-2 text-[0.9375rem] hover:text-brand-700">
                    <x-avatar :user="$leave->user" size="sm" /> <span class="truncate font-semibold text-ink-900">{{ $leave->user->name }}</span> <span class="ml-auto shrink-0 text-sm text-ink-500">t/m {{ $leave->lastDay()->translatedFormat('j M') }}</span>
                </a>
            @empty
                <p class="mt-2 text-ink-500">Niemand</p>
            @endforelse
        </div>
        <div class="card p-5">
            <p class="text-sm font-semibold text-ink-500">Komende 14 dagen</p>
            @forelse ($awaySoon->take(4) as $leave)
                <a href="{{ route('manager.leave.show', $leave) }}" class="mt-2 flex items-center gap-2 text-[0.9375rem] hover:text-brand-700">
                    <span class="truncate font-semibold text-ink-900">{{ $leave->user->name }}</span> <span class="ml-auto shrink-0 text-sm capitalize text-ink-500">{{ $leave->starts_at->translatedFormat('D j M') }}</span>
                </a>
            @empty
                <p class="mt-2 text-ink-500">Geen gepland verlof</p>
            @endforelse
        </div>
    </div>

    <nav aria-label="Status" class="mb-4 flex flex-wrap gap-2">
        @foreach (['pending' => 'Te beoordelen', 'approved' => 'Goedgekeurd', 'rejected' => 'Afgewezen', 'cancelled' => 'Ingetrokken', 'alle' => 'Alles'] as $key => $label)
            <a href="{{ route('manager.leave.index', array_filter(['status' => $key, 'soort' => $type, 'zoek' => $search])) }}"
               class="rounded-full px-4 py-1.5 text-sm font-semibold {{ $status === $key ? 'bg-ink-900 text-white' : 'bg-white text-ink-700 ring-1 ring-ink-200 hover:bg-ink-50' }}"
               @if ($status === $key) aria-current="page" @endif>
                {{ $label }}@if ($key === 'pending' && $pendingCount) <span class="num ml-1 rounded-full bg-sky-400 px-1.5 text-xs text-ink-950">{{ $pendingCount }}</span>@endif
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('manager.leave.index') }}" class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_16rem]" role="search">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="relative">
            <label for="zoek" class="sr-only">Zoek medewerker</label>
            <x-icon name="search" :size="18" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400" />
            <input id="zoek" type="search" name="zoek" value="{{ $search }}" placeholder="Zoek op naam of personeelsnummer" class="field-input pl-10">
        </div>
        <div>
            <label for="soort" class="sr-only">Soort verlof</label>
            <select id="soort" name="soort" data-autosubmit class="field-input">
                <option value="">Alle soorten</option>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <div class="card overflow-hidden">
        @if ($requests->isEmpty())
            <x-empty :title="$status === 'pending' ? 'Alles is beoordeeld' : 'Geen aanvragen gevonden'" :icon="$status === 'pending' ? 'check' : 'moon'" />
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr><th scope="col">Medewerker</th><th scope="col">Soort</th><th scope="col">Periode</th><th scope="col" class="text-right">Uren</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actie</span></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $leave)
                            <tr class="hover:bg-ink-50/60">
                                <td>
                                    <span class="flex items-center gap-3">
                                        <x-avatar :user="$leave->user" size="sm" />
                                        <span class="min-w-0"><span class="block truncate font-semibold text-ink-900">{{ $leave->user->name }}</span><span class="block text-sm text-ink-500">aangevraagd {{ $leave->created_at->diffForHumans() }}</span></span>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap">{{ $leave->type->label() }}</td>
                                <td class="whitespace-nowrap">{{ $leave->periodLabel() }}</td>
                                <td class="num text-right font-semibold text-ink-900">{{ $h($leave->hours) }}</td>
                                <td><span class="badge {{ $leave->status->badgeClass() }}">{{ $leave->status->label() }}</span></td>
                                <td class="text-right">
                                    <a href="{{ route('manager.leave.show', $leave) }}" class="{{ $leave->isPending() ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ $leave->isPending() ? 'Beoordelen' : 'Bekijken' }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-5">{{ $requests->links() }}</div>
</x-layouts.app>
