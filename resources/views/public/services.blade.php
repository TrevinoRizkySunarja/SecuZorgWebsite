<x-layouts.public title="Diensten" description="Zorgbeveiliging, risicoanalyse, crisismanagement en training voor ziekenhuizen, GGZ en verpleeghuizen.">
    @include('public.partials.page-hero', [
        'eyebrow' => 'Diensten',
        'heading' => 'Beveiliging die past bij de zorg',
        'intro' => 'Vier diensten, één doel: een omgeving waarin cliënten, bezoekers en zorgverleners zich veilig voelen.',
    ])

    <div class="container-site py-16 lg:py-24">
        <div class="grid gap-12 lg:grid-cols-[16rem_1fr] lg:gap-16">
            <nav aria-label="Diensten op deze pagina" class="hidden lg:block">
                <ul class="sticky top-28 space-y-1 border-l border-ink-100">
                    @foreach (['beveiliging' => 'Professionele beveiliging', 'risicoanalyse' => 'Risicoanalyse & preventie', 'crisis' => 'Crisismanagement', 'training' => 'Training & opleiding'] as $id => $label)
                        <li><a href="#{{ $id }}" class="-ml-px block border-l-2 border-transparent py-2 pl-4 font-semibold text-ink-600 hover:border-brand-600 hover:text-ink-900">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <div class="space-y-20">
                @foreach ([
                    [
                        'id' => 'beveiliging', 'icon' => 'shield-check', 'title' => 'Professionele beveiliging',
                        'text' => 'Onze beveiligers zijn zorgvuldig geselecteerd en getraind om een veilige en ondersteunende omgeving te creëren in zorginstellingen. Met empathie en vakkennis zorgen zij ervoor dat zowel patiënten als personeel zich veilig voelen.',
                        'points' => ['Toegangscontrole en receptiediensten', 'Surveillance en (nacht)rondes', 'Ondersteuning op afdelingen en de spoedeisende hulp', 'Begeleiding bij agressie- en onrustincidenten'],
                    ],
                    [
                        'id' => 'risicoanalyse', 'icon' => 'radar', 'title' => 'Risicoanalyse & preventie',
                        'text' => 'Een veilige zorgomgeving begint met een gedegen risicoanalyse. Wij identificeren potentiële risico’s en ontwikkelen preventieve maatregelen om deze te minimaliseren. Zo voorkomen we problemen voordat ze zich voordoen.',
                        'points' => ['Inventarisatie van locatie, toegangen en piekmomenten', 'Advies over procedures en huisregels', 'Concrete maatregelen met prioriteit', 'Periodieke herijking'],
                    ],
                    [
                        'id' => 'crisis', 'icon' => 'siren', 'title' => 'Crisismanagement',
                        'text' => 'In noodsituaties is snelle en effectieve actie cruciaal. Ons team is getraind in crisismanagement en reageert adequaat op medische noodsituaties, verstoringen of andere incidenten, zodat de veiligheid van iedereen gewaarborgd blijft.',
                        'points' => ['Snelle opschaling, ook buiten kantoortijden', 'Afstemming met zorgteam en hulpdiensten', 'Rustig en gestructureerd optreden', 'Nazorg en incidentrapportage'],
                    ],
                    [
                        'id' => 'training', 'icon' => 'graduation', 'title' => 'Training & opleiding',
                        'text' => 'Wij geloven in een nauwe samenwerking met uw zorgpersoneel. Door gezamenlijke training en regelmatige communicatie weet iedereen wat de veiligheidsprocedures zijn en hoe te handelen in verschillende situaties.',
                        'points' => ['De-escalatie en omgaan met agressie', 'Herkennen van noodsignalen', 'Oefenen van calamiteitenscenario’s', 'Afgestemd op uw doelgroep'],
                    ],
                ] as $service)
                    <section id="{{ $service['id'] }}" class="scroll-mt-28" aria-labelledby="{{ $service['id'] }}-titel">
                        <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-icon :name="$service['icon']" :size="28" /></span>
                        <h2 id="{{ $service['id'] }}-titel" class="mt-6 text-3xl font-semibold">{{ $service['title'] }}</h2>
                        <p class="mt-4 max-w-3xl text-lg">{{ $service['text'] }}</p>
                        <ul class="mt-8 grid gap-3 sm:grid-cols-2">
                            @foreach ($service['points'] as $point)
                                <li class="flex items-start gap-3 rounded-xl border border-ink-100 bg-white p-4 font-medium text-ink-800">
                                    <x-icon name="check" class="mt-0.5 text-care-600" /> {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        </div>
    </div>

    @include('public.partials.cta')
</x-layouts.public>
