<x-layouts.app :title="$location->name.' bewerken'">
    <a href="{{ route('manager.locations.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Locaties</a>
    <x-page-header :title="$location->name.' bewerken'" />

    <form method="POST" action="{{ route('manager.locations.update', $location) }}" class="card max-w-2xl p-6 sm:p-8">
        @csrf @method('PUT')
        @include('manager.locations.fields')

        <label class="mt-5 flex items-center gap-3">
            <input type="checkbox" name="active" value="1" @checked(old('active', $location->active)) class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
            <span class="font-semibold text-ink-900">Actief (beschikbaar bij nieuwe diensten)</span>
        </label>

        <div class="mt-8 flex gap-3 border-t border-ink-100 pt-6">
            <button type="submit" class="btn-primary">Opslaan</button>
            <a href="{{ route('manager.locations.index') }}" class="btn-ghost">Annuleren</a>
        </div>
    </form>

    @if (auth()->user()->isAdmin())
        <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" class="card mt-6 max-w-2xl border-red-200 p-6"
              data-confirm="Locatie {{ $location->name }} definitief verwijderen?">
            @csrf @method('DELETE')
            <h2 class="font-semibold text-red-800">Locatie verwijderen</h2>
            <p class="mt-1 text-sm text-ink-600">Alleen mogelijk als er nog nooit diensten op deze locatie zijn gepland. Anders: zet de locatie op inactief.</p>
            <x-input-error :messages="$errors->get('location')" />
            <button class="btn-danger btn-sm mt-4"><x-icon name="trash" :size="16" /> Verwijderen</button>
        </form>
    @endif
</x-layouts.app>
