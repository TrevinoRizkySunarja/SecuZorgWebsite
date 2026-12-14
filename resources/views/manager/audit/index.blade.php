<x-layouts.app title="Logboek">
    <x-page-header title="Logboek" subtitle="Wie deed wat en wanneer. Kan niet worden aangepast of verwijderd vanuit het portaal." />

    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <x-stat label="Mislukte inlogpogingen (24 uur)" :value="$failedLast24h" icon="lock" :tone="$failedLast24h > 10 ? 'amber' : 'ink'" />
        <x-stat label="Geweigerde toegang (24 uur)" :value="$deniedLast24h" icon="shield" :tone="$deniedLast24h > 0 ? 'amber' : 'ink'" />
    </div>

    <nav aria-label="Filter" class="mb-4 flex flex-wrap gap-2">
        @foreach ([null => 'Alles', 'beveiliging' => 'Beveiliging', 'rooster' => 'Rooster', 'medewerkers' => 'Medewerkers', 'loonstroken' => 'Loonstroken', 'verlof' => 'Verlof'] as $key => $label)
            <a href="{{ route('manager.audit.index', $key ? ['filter' => $key] : []) }}"
               class="rounded-full px-4 py-1.5 text-sm font-semibold {{ $filter === ($key ?: null) ? 'bg-ink-900 text-white' : 'bg-white text-ink-700 ring-1 ring-ink-200 hover:bg-ink-50' }}"
               @if ($filter === ($key ?: null)) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="card overflow-hidden">
        @if ($logs->isEmpty())
            <x-empty title="Nog geen activiteiten" icon="list" />
        @else
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th scope="col">Tijdstip</th><th scope="col">Gebruiker</th><th scope="col">Actie</th><th scope="col" class="hidden lg:table-cell">IP-adres</th></tr></thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="num whitespace-nowrap text-sm text-ink-600">{{ $log->created_at->format('d-m-Y H:i:s') }}</td>
                                <td class="whitespace-nowrap font-semibold text-ink-900">{{ $log->user?->name ?? 'Onbekend' }}</td>
                                <td>
                                    <span class="badge {{ $log->isSecurityEvent() ? 'bg-red-50 text-red-800' : 'bg-ink-100 text-ink-700' }}">{{ $log->label() }}</span>
                                    <span class="mt-1 block text-sm text-ink-600">{{ $log->description }}</span>
                                </td>
                                <td class="num hidden text-sm text-ink-500 lg:table-cell">{{ $log->ip_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-5">{{ $logs->links() }}</div>
</x-layouts.app>
