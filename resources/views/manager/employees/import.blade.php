<x-layouts.app title="Medewerkers importeren">
    <a href="{{ route('manager.employees.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Medewerkers</a>
    <x-page-header title="Medewerkers importeren" subtitle="Upload een CSV-bestand (bijv. export uit Excel of je salarispakket). Na het importeren staan de medewerkers direct gesorteerd op het rooster van nu." />

    @if ($report)
        <section class="card mb-6 p-6" aria-labelledby="resultaat">
            <h2 id="resultaat" class="text-lg font-semibold">Resultaat van de import</h2>
            <p class="mt-1 text-ink-600"><strong>{{ $report['created'] }}</strong> nieuw · <strong>{{ $report['updated'] }}</strong> bijgewerkt · <strong>{{ count($report['failures']) }}</strong> overgeslagen</p>
            @if ($report['failures'])
                <div class="mt-4 overflow-x-auto rounded-xl border border-red-200">
                    <table class="table-base">
                        <thead><tr><th scope="col">Regel</th><th scope="col">Naam</th><th scope="col">Probleem</th></tr></thead>
                        <tbody>
                            @foreach ($report['failures'] as $failure)
                                <tr>
                                    <td class="num">{{ $failure['line'] }}</td>
                                    <td class="font-semibold text-ink-900">{{ $failure['name'] }}</td>
                                    <td class="text-red-800">{{ implode(' ', $failure['errors']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1.3fr_1fr]">
        <form method="POST" action="{{ route('manager.employees.import.store') }}" enctype="multipart/form-data" class="card p-6 sm:p-8">
            @csrf
            <label for="file" class="flex cursor-pointer flex-col items-center rounded-2xl border-2 border-dashed border-ink-200 bg-ink-50/60 px-6 py-10 text-center hover:border-brand-400 hover:bg-brand-50/40">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white text-brand-600 shadow-sm"><x-icon name="upload" :size="24" /></span>
                <span class="mt-4 font-display font-semibold text-ink-900">Kies een CSV-bestand</span>
                <span id="file-name" class="mt-1 text-sm text-ink-500">Max. 1 MB · max. 500 medewerkers</span>
                <input id="file" type="file" name="file" accept=".csv,text/csv" required class="sr-only" data-file-label="file-name">
            </label>
            <x-input-error :messages="$errors->get('file')" />

            <div class="mt-6">
                <label for="sort" class="field-label">Daarna sorteren op</label>
                <select id="sort" name="sort" class="field-input">
                    @foreach ($sorts as $key => $label)
                        <option value="{{ $key }}" @selected(old('sort', 'rooster') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="field-hint">"Rooster" zet wie nu in dienst is bovenaan, daarna wie het eerst moet werken, en als laatste wie nog niets gepland heeft.</p>
            </div>

            <div class="mt-6 space-y-3">
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="update_existing" value="1" @checked(old('update_existing')) class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                    <span><span class="block font-semibold text-ink-900">Bestaande medewerkers bijwerken</span><span class="text-sm text-ink-500">Herkend op e-mailadres. Lege cellen overschrijven niets.</span></span>
                </label>
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="send_invites" value="1" @checked(old('send_invites')) class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                    <span><span class="block font-semibold text-ink-900">Uitnodigingen versturen</span><span class="text-sm text-ink-500">Nieuwe medewerkers krijgen een e-mail om een wachtwoord in te stellen.</span></span>
                </label>
            </div>

            <button type="submit" class="btn-primary mt-8 w-full sm:w-auto"><x-icon name="upload" :size="18" /> Importeren en sorteren</button>
        </form>

        <aside class="card h-fit p-6">
            <h2 class="text-lg font-semibold">Hoe moet het bestand eruitzien?</h2>
            <p class="mt-2 text-[0.9375rem]">Eerste regel = kolomnamen. Verplicht: <strong>naam</strong> en <strong>email</strong>. Optioneel: personeelsnummer, functie, telefoon, contracturen. Scheidingsteken <code>;</code> of <code>,</code> wordt automatisch herkend.</p>
            <div class="mt-4 overflow-x-auto rounded-xl bg-ink-950 p-4 font-mono text-xs leading-relaxed text-ink-100">
                naam;email;personeelsnummer;functie<br>
                Sanne de Vries;sanne@…;SZ-2001;Zorgbeveiliger
            </div>
            <a href="{{ route('manager.employees.import.template') }}" class="btn-secondary mt-5 w-full"><x-icon name="download" :size="18" /> Download voorbeeldbestand</a>
            <p class="mt-4 flex items-start gap-2 text-sm text-ink-500"><x-icon name="lock" :size="16" class="mt-0.5" /> Het bestand wordt alleen gelezen en niet bewaard. Formules in cellen worden verwijderd.</p>
        </aside>
    </div>
</x-layouts.app>
