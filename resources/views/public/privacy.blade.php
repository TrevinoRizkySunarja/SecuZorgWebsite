<x-layouts.public title="Privacyverklaring">
    @include('public.partials.page-hero', [
        'eyebrow' => 'Privacy',
        'heading' => 'Privacyverklaring',
        'intro' => 'Hoe SecuZorg Group omgaat met persoonsgegevens, volgens de Algemene Verordening Gegevensbescherming (AVG).',
    ])

    <section class="py-16 lg:py-20">
        <div class="container-site">
            <div class="prose-site max-w-3xl text-[1.0625rem]">
                <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-900"><strong>Concept.</strong> Deze tekst is een eerste opzet en moet door SecuZorg Group worden gecontroleerd en aangevuld (KvK-nummer, adres, contactpersoon privacy) voordat de site live gaat.</p>

                <h2>Welke gegevens verwerken wij?</h2>
                <p>Via het contactformulier: naam, organisatie, e-mailadres, telefoonnummer en de inhoud van uw bericht. Voor misbruikpreventie slaan we ook het IP-adres van de verzender op.</p>
                <p>Voor medewerkers in het portaal: naam, e-mailadres, personeelsnummer, functie, telefoonnummer, contracturen, rooster en loonstroken.</p>

                <h2>Waarvoor gebruiken wij ze?</h2>
                <ul>
                    <li>Om uw vraag te beantwoorden en contact met u op te nemen.</li>
                    <li>Om roosters te plannen en medewerkers hun loonstroken beschikbaar te stellen.</li>
                    <li>Om het portaal te beveiligen (inlogpogingen en wijzigingen worden gelogd).</li>
                </ul>

                <h2>Hoe beveiligen wij uw gegevens?</h2>
                <ul>
                    <li>Alle verbindingen zijn versleuteld (HTTPS).</li>
                    <li>Loonstroken, bedragen en telefoonnummers worden versleuteld opgeslagen.</li>
                    <li>Medewerkers zien alleen hun eigen gegevens; alleen leidinggevenden hebben beheertoegang.</li>
                    <li>We gebruiken geen tracking-cookies en laden geen lettertypen of scripts van derden.</li>
                </ul>

                <h2>Cookies</h2>
                <p>Deze website gebruikt alleen functionele cookies die nodig zijn om de site te laten werken (sessie en beveiliging tegen vervalste formulieren). Hiervoor is geen toestemming nodig.</p>

                <h2>Hoe lang bewaren wij gegevens?</h2>
                <p>Contactberichten bewaren we niet langer dan nodig om uw vraag af te handelen. Loonstroken en personeelsgegevens bewaren we zolang de wettelijke bewaarplicht dat vereist.</p>

                <h2>Uw rechten</h2>
                <p>U heeft het recht op inzage, correctie en verwijdering van uw gegevens. Neem hiervoor contact met ons op via het <a href="{{ route('contact') }}" class="font-semibold text-brand-600 underline">contactformulier</a>. U kunt ook een klacht indienen bij de Autoriteit Persoonsgegevens.</p>
            </div>
        </div>
    </section>
</x-layouts.public>
