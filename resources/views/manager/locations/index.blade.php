<x-layouts.app title="Locaties">
    <x-page-header title="Locaties" subtitle="Zorginstellingen en afdelingen waar je beveiligers inroostert." />

    <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <div class="card overflow-hidden">
            @if ($locations->isEmpty())
                <x-empty title="Nog geen locaties" icon="building">Voeg rechts je eerste locatie toe.</x-empty>
            @else
                <ul class="divide-y divide-ink-100">
                    @foreach ($locations as $location)
                        <li class="flex items-center gap-4 px-5 py-4 {{ $location->active ? '' : 'opacity-60' }}">
                            <span class="h-10 w-1.5 rounded-full dot-{{ $location->colorKey() }}" aria-hidden="true"></span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-ink-900">{{ $location->name }} @unless ($location->active) <span class="badge ml-1 bg-ink-100 text-ink-600">Inactief</span> @endunless</p>
                                <p class="truncate text-sm text-ink-500">{{ collect([$location->client, $location->address, $location->city])->filter()->implode(' · ') ?: 'Geen adres' }}</p>
                            </div>
                            <span class="num hidden text-sm text-ink-500 sm:block">{{ $location->upcoming_shifts_count }} komende diensten</span>
                            <a href="{{ route('manager.locations.edit', $location) }}" class="btn-ghost btn-sm" aria-label="{{ $location->name }} bewerken"><x-icon name="pencil" :size="16" /></a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <form method="POST" action="{{ route('manager.locations.store') }}" class="card h-fit p-6">
            @csrf
            <h2 class="text-lg font-semibold">Locatie toevoegen</h2>
            @include('manager.locations.fields', ['location' => new \App\Models\Location(['color' => 'blue'])])
            <button type="submit" class="btn-primary mt-6 w-full"><x-icon name="plus" :size="18" /> Toevoegen</button>
        </form>
    </div>
</x-layouts.app>
