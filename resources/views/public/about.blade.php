<x-layouts.public title="Over ons" description="SecuZorg Group is gespecialiseerd in beveiliging voor de zorg. Lees wie we zijn en waar we voor staan.">
    @include('public.partials.page-hero', [
        'eyebrow' => 'Over SecuZorg Group',
        'heading' => 'Veiligheid in de zorg staat bij ons centraal',
        'intro' => 'Een veilige omgeving is essentieel voor goede zorg en voor het welzijn van patiënten én medewerkers.',
    ])

    <section class="py-16 lg:py-24">
        <div class="container-site grid gap-12 lg:grid-cols-[1.3fr_1fr] lg:gap-20">
            <div class="space-y-5 text-lg">
                <p>Bij SecuZorg Group zijn wij gespecialiseerd in het leveren van hooggekwalificeerde beveiligers aan zorginstellingen. We begrijpen dat beveiliging in de zorg iets anders vraagt dan beveiliging bij een evenement of bedrijfspand.</p>
                <p>Onze oplossingen zijn op maat gemaakt voor de zorgsector. Met een team van ervaren professionals zorgen wij voor een veilige en beschermde omgeving, zodat zorgverleners zich volledig kunnen richten op hun kerntaken.</p>
                <p>Onze beveiligers zijn getraind in de-escalatie, het omgaan met agressie en het herkennen van noodsignalen. Ze ondersteunen het zorgpersoneel door kalmte en structuur te bieden.</p>
            </div>
            <aside class="card h-fit p-8">
                <h2 class="text-xl font-semibold">Waar we voor staan</h2>
                <dl class="mt-6 space-y-6">
                    @foreach ([
                        ['icon' => 'heart', 'title' => 'Menselijk', 'text' => 'Respect voor privacy en waardigheid van cliënten staat altijd voorop.'],
                        ['icon' => 'shield-check', 'title' => 'Betrouwbaar', 'text' => 'Afspraak is afspraak. Dag en nacht, 365 dagen per jaar.'],
                        ['icon' => 'handshake', 'title' => 'Samen', 'text' => 'We werken als verlengstuk van uw zorgteam, niet ernaast.'],
                    ] as $value)
                        <div class="flex gap-4">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$value['icon']" /></span>
                            <div>
                                <dt class="font-display font-semibold text-ink-900">{{ $value['title'] }}</dt>
                                <dd class="mt-1 text-[0.9375rem]">{{ $value['text'] }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </aside>
        </div>
    </section>

    @include('public.partials.cta')
</x-layouts.public>
