<x-layouts.public title="Werken bij" description="Werken als zorgbeveiliger bij SecuZorg Group: beveiliging met hart voor de zorg.">
    @include('public.partials.page-hero', [
        'eyebrow' => 'Werken bij SecuZorg',
        'heading' => 'Beveiliger met hart voor de zorg?',
        'intro' => 'Je bent rustig onder druk, je ziet wat er speelt en je gaat respectvol met mensen om. Dan zoeken we jou.',
    ])

    <section class="py-16 lg:py-24">
        <div class="container-site grid gap-10 lg:grid-cols-2">
            <div class="card p-8">
                <h2 class="text-2xl font-semibold">Wie we zoeken</h2>
                <ul class="mt-6 space-y-3">
                    @foreach ([
                        'Je hebt een geldig beveiligingsdiploma (of wilt dit halen)',
                        'Je blijft kalm en de-escaleert in plaats van te escaleren',
                        'Je gaat respectvol om met kwetsbare mensen',
                        'Je bent flexibel inzetbaar, ook in avond-, nacht- en weekenddiensten',
                        'Je communiceert duidelijk in het Nederlands',
                    ] as $item)
                        <li class="flex items-start gap-3"><x-icon name="check" class="mt-1 text-care-600" /> <span>{{ $item }}</span></li>
                    @endforeach
                </ul>
            </div>
            <div class="card p-8">
                <h2 class="text-2xl font-semibold">Wat je van ons krijgt</h2>
                <ul class="mt-6 space-y-3">
                    @foreach ([
                        'Betekenisvol werk in de zorgsector',
                        'Training in de-escalatie en omgang met kwetsbare doelgroepen',
                        'Een vast team en vaste aanspreekpunten',
                        'Je rooster en loonstroken altijd inzichtelijk in ons medewerkersportaal',
                        'Ruimte om door te groeien',
                    ] as $item)
                        <li class="flex items-start gap-3"><x-icon name="check" class="mt-1 text-care-600" /> <span>{{ $item }}</span></li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="container-site mt-10">
            <div class="flex flex-col items-start justify-between gap-6 rounded-3xl bg-ink-950 p-8 text-white sm:p-10 md:flex-row md:items-center">
                <div>
                    <h2 class="text-2xl font-semibold !text-white">Interesse? Laat het ons weten.</h2>
                    <p class="mt-2 text-ink-300">Stuur een bericht met je motivatie. We nemen snel contact met je op.</p>
                </div>
                <a href="{{ route('contact', ['onderwerp' => 'werken']) }}" class="btn-light shrink-0">Neem contact op <x-icon name="arrow-right" :size="18" /></a>
            </div>
        </div>
    </section>
</x-layouts.public>
