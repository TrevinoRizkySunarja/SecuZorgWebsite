<x-layouts.app title="Accounts">
    <x-page-header eyebrow="Beheer" title="Accounts" subtitle="Alle gebruikers van het portaal. Hier wijzig je rollen en verwijder je accounts.">
        <x-slot:actions>
            <a href="{{ route('admin.accounts.create') }}" class="btn-primary"><x-icon name="plus" :size="18" /> Account</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid grid-cols-3 gap-3">
        @foreach (\App\Enums\Role::cases() as $r)
            <a href="{{ route('admin.accounts.index', ['rol' => $r->value]) }}" class="rounded-xl px-4 py-3 ring-1 transition {{ $role === $r->value ? 'bg-ink-900 text-white ring-ink-900' : 'bg-white ring-ink-100 hover:ring-ink-300' }}">
                <p class="text-sm font-semibold {{ $role === $r->value ? 'text-ink-200' : 'text-ink-500' }}">{{ $r->label() }}</p>
                <p class="num font-display text-2xl font-semibold">{{ $counts[$r->value] ?? 0 }}</p>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.accounts.index') }}" class="card mb-5 grid gap-3 p-4 sm:grid-cols-[1fr_auto_auto]" role="search">
        <div class="relative">
            <label for="zoek" class="sr-only">Zoeken</label>
            <x-icon name="search" :size="18" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400" />
            <input id="zoek" type="search" name="zoek" value="{{ $search }}" placeholder="Zoek op naam, e-mail of nummer" class="field-input pl-10">
        </div>
        <div>
            <label for="rol" class="sr-only">Rol</label>
            <select id="rol" name="rol" data-autosubmit class="field-input">
                <option value="">Alle rollen</option>
                @foreach ($roles as $key => $label)
                    <option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="sr-only">Status</label>
            <select id="status" name="status" data-autosubmit class="field-input">
                <option value="">Actief + inactief</option>
                <option value="actief" @selected($status === 'actief')>Actief</option>
                <option value="inactief" @selected($status === 'inactief')>Inactief</option>
            </select>
        </div>
    </form>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th scope="col">Naam</th><th scope="col">Rol</th><th scope="col" class="hidden md:table-cell">Laatst ingelogd</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Acties</span></th></tr></thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr class="hover:bg-ink-50/60">
                            <td>
                                <span class="flex items-center gap-3">
                                    <x-avatar :user="$account" size="sm" />
                                    <span class="min-w-0"><span class="block truncate font-semibold text-ink-900">{{ $account->name }} @if ($account->is(auth()->user()))<span class="text-sm font-normal text-ink-500">(jij)</span>@endif</span><span class="block truncate text-sm text-ink-500">{{ $account->email }}</span></span>
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ match ($account->role) { \App\Enums\Role::Admin => 'bg-violet-50 text-violet-800', \App\Enums\Role::Manager => 'bg-brand-50 text-brand-700', default => 'bg-ink-100 text-ink-700' } }}">{{ $account->role->label() }}</span>
                            </td>
                            <td class="hidden text-sm text-ink-600 md:table-cell">{{ $account->last_login_at?->diffForHumans() ?? 'Nog nooit' }}</td>
                            <td>
                                <span class="badge {{ $account->active ? 'bg-care-50 text-care-700' : 'bg-ink-100 text-ink-600' }}">{{ $account->active ? 'Actief' : 'Inactief' }}</span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.accounts.edit', $account) }}" class="btn-ghost btn-sm" aria-label="{{ $account->name }} bewerken"><x-icon name="pencil" :size="16" /> <span class="hidden lg:inline">Bewerken</span></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty title="Geen accounts gevonden" icon="users" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $accounts->links() }}</div>
</x-layouts.app>
