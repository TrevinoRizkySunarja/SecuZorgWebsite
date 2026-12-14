<x-layouts.public :dark="true">
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-ink-950 pb-20 pt-36 text-white lg:pb-28 lg:pt-44">
        <div class="bg-grid-dark absolute inset-0" aria-hidden="true"></div>
        <div class="absolute -left-40 top-10 h-[28rem] w-[28rem] rounded-full bg-brand-600/20 blur-3xl" aria-hidden="true"></div>

        <div class="container-site relative grid items-center gap-14 lg:grid-cols-[1.15fr_1fr]">
            <div>
                <p class="eyebrow !text-sky-300">Zorgbeveiliging · 24/7 inzetbaar</p>
                <h1 class="mt-5 text-[2.6rem] font-semibold leading-[1.05] !text-white sm:text-6xl">
                    Rust en veiligheid,<br class="hidden sm:block"> zodat de zorg <span class="text-sky-300">door kan gaan.</span>
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink-200">
                    SecuZorg Group levert beveiligers die de zorg begrijpen. Getraind in de-escalatie en het omgaan met kwetsbare mensen, zodat verpleegkundigen en artsen zich kunnen richten op hun werk.
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('contact', ['onderwerp' => 'advies']) }}" class="btn-light">Vraag een adviesgesprek aan <x-icon name="arrow-right" :size="18" /></a>
                    <a href="tel:+31103133986" class="btn border border-white/20 text-white hover:bg-white/10"><x-icon name="phone" :size="18" /> <span class="num">010 313 3986</span></a>
                </div>
            </div>

            {{-- Visueel: schild met kerncompetenties (vervangt foto tot er beeldmateriaal is) --}}
            <div class="relative mx-auto w-full max-w-md" aria-hidden="true">
                @if (file_exists(public_path('images/hero.jpg')))
                    <img src="{{ asset('images/hero.jpg') }}" alt="" class="aspect-[4/5] w-full rounded-3xl object-cover shadow-lift">
                @else
                    <div class="relative aspect-square">
                        <div class="absolute inset-0 rounded-full border border-white/10"></div>
                        <div class="absolute inset-[12%] rounded-full border border-white/10"></div>
                        <div class="absolute inset-[26%] rounded-full border border-sky-400/30 bg-brand-600/10"></div>
                        <div class="absolute inset-0 grid place-items-center">
                            <svg viewBox="0 0 34 40" class="h-40 w-36 drop-shadow-2xl">
                                <path d="M17 1.5 2.5 7v11c0 9.6 6.2 17.4 14.5 20.5C25.3 35.4 31.5 27.6 31.5 18V7L17 1.5Z" fill="#1D5EAB"/>
                                <path d="M17 1.5V38.5C25.3 35.4 31.5 27.6 31.5 18V7L17 1.5Z" fill="#174C8C"/>
                                <path d="M17 12.5c-1.9-2.6-6.5-2-6.5 1.9 0 3.6 6.5 7.6 6.5 7.6s6.5-4 6.5-7.6c0-3.9-4.6-4.5-6.5-1.9Z" fill="#fff"/>
                                <path d="M10.5 27h13" stroke="#2EA3F2" stroke-width="2.2" stroke-linecap="round"/>
                            </svg>
                        </div>
                    </div>
                @endif
                <div class="absolute -left-2 top-[14%] flex items-center gap-3 rounded-2xl bg-white px-4 py-3 text-ink-900 shadow-lift sm:-left-8">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-care-50 text-care-600"><x-icon name="heart" :size="18" /></span>
                    <span class="text-sm font-semibold">Getraind in de-escalatie</span>
                </div>
                <div class="absolute -right-2 top-[48%] flex items-center gap-3 rounded-2xl bg-white px-4 py-3 text-ink-900 shadow-lift sm:-right-6">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="clock" :size="18" /></span>
                    <span class="text-sm font-semibold">24/7 beschikbaar</span>
                </div>
                <div class="absolute bottom-[6%] left-[8%] flex items-center gap-3 rounded-2xl bg-white px-4 py-3 text-ink-900 shadow-lift">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-700"><x-icon name="shield-check" :size="18" /></span>
                    <span class="text-sm font-semibold">Kent de dynamiek van de zorg</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Sectoren --}}
    <section class="border-b border-ink-100 bg-white">
        <div class="container-site flex flex-col gap-4 py-8 md:flex-row md:items-center md:justify-between">
            <p class="text-sm font-semibold uppercase tracking-[0.14em] text-ink-500">Actief in</p>
            <ul class="flex flex-wrap gap-x-8 gap-y-3 font-display text-lg font-semibold text-ink-800">
                <li class="flex items-center gap-2"><x-icon name="building" class="text-brand-600" /> Ziekenhuizen</li>
                <li class="flex items-center gap-2"><x-icon name="heart" class="text-brand-600" /> GGZ-instellingen</li>
                <li class="flex items-center gap-2"><x-icon name="home" class="text-brand-600" /> Verpleeghuizen</li>
                <li class="flex items-center gap-2"><x-icon name="users" class="text-brand-600" /> Gehandicaptenzorg</li>
            </ul>
        </div>
    </section>

    {{-- Probleem / oplossing --}}
    <section class="py-20 lg:py-28">
        <div class="container-site grid gap-12 lg:grid-cols-2 lg:gap-20">
            <div>
                <p class="eyebrow">Uw partner in veilige zorg</p>
                <h2 class="mt-4 text-3xl font-semibold leading-tight sm:text-[2.6rem]">Veilige én gastvrije zorg hoeven elkaar niet te bijten.</h2>
            </div>
            <div class="space-y-5 text-lg">
                <p>Onvoorspelbaar gedrag van patiënten of bezoekers en spanningen tussen cliënten kunnen het gevoel van veiligheid verstoren. Dat vraagt om beveiliging die niet escaleert, maar kalmeert.</p>
                <p>Onze zorgbeveiligers kennen de dynamiek van ziekenhuizen, verpleeghuizen en GGZ-instellingen. Ze herkennen noodsignalen, controleren toegangen en brengen rust en structuur terug, met respect voor privacy en waardigheid.</p>
                <a href="{{ route('about') }}" class="inline-flex items-center gap-2 font-semibold text-brand-600 hover:text-brand-700">Meer over SecuZorg <x-icon name="arrow-right" :size="18" /></a>
            </div>
        </div>
    </section>

    {{-- Diensten --}}
    <section class="bg-paper py-20 lg:py-28" aria-labelledby="diensten-titel">
        <div class="container-site">
            <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div>
                    <p class="eyebrow">Onze diensten</p>
                    <h2 id="diensten-titel" class="mt-4 max-w-xl text-3xl font-semibold sm:text-[2.6rem]">Van preventie tot crisis, één aanspreekpunt.</h2>
                </div>
                <a href="{{ route('services') }}" class="btn-secondary self-start md:self-auto">Alle diensten</a>
            </div>

            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['id' => 'beveiliging', 'icon' => 'shield-check', 'title' => 'Professionele beveiliging', 'text' => 'Zorgvuldig geselecteerde beveiligers die met empathie en vakkennis een veilige omgeving creëren voor patiënt en personeel.'],
                    ['id' => 'risicoanalyse', 'icon' => 'radar', 'title' => 'Risicoanalyse & preventie', 'text' => 'We brengen risico’s in kaart en nemen preventieve maatregelen, zodat problemen voorkomen worden in plaats van opgelost.'],
                    ['id' => 'crisis', 'icon' => 'siren', 'title' => 'Crisismanagement', 'text' => 'Snel en adequaat handelen bij medische noodsituaties, verstoringen en incidenten. Kalm, gestructureerd en getraind.'],
                    ['id' => 'training', 'icon' => 'graduation', 'title' => 'Training & opleiding', 'text' => 'Samen met uw zorgpersoneel trainen op veiligheidsprocedures, zodat iedereen weet wat te doen als het erop aankomt.'],
                ] as $service)
                    <a href="{{ route('services') }}#{{ $service['id'] }}" class="group card flex flex-col p-6 transition-shadow hover:shadow-lift">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand-50 text-brand-600 transition-colors group-hover:bg-brand-600 group-hover:text-white">
                            <x-icon :name="$service['icon']" :size="24" />
                        </span>
                        <h3 class="mt-6 text-xl font-semibold">{{ $service['title'] }}</h3>
                        <p class="mt-3 flex-1 text-[0.9375rem]">{{ $service['text'] }}</p>
                        <span class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600">Lees meer <x-icon name="arrow-right" :size="16" class="transition-transform group-hover:translate-x-0.5" /></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Aanpak --}}
    <section class="py-20 lg:py-28" aria-labelledby="aanpak-titel">
        <div class="container-site">
            <p class="eyebrow">Persoonlijke en gerichte aanpak</p>
            <h2 id="aanpak-titel" class="mt-4 max-w-2xl text-3xl font-semibold sm:text-[2.6rem]">Geen standaardpakket, maar beveiliging die past bij uw instelling.</h2>

            <ol class="mt-14 grid gap-10 md:grid-cols-2 lg:grid-cols-4 lg:gap-8">
                @foreach ([
                    ['Kennismaking', 'We luisteren naar uw situatie, uw cliënten en waar het nu schuurt.'],
                    ['Risicoanalyse', 'We brengen risico’s, toegangen en piekmomenten in kaart.'],
                    ['Inzet op maat', 'De juiste beveiligers, op de juiste plek en tijden, afgestemd met uw team.'],
                    ['Evalueren & bijsturen', 'We evalueren samen en passen de inzet aan waar nodig.'],
                ] as $i => [$step, $text])
                    <li class="relative border-t-2 border-ink-100 pt-6">
                        <span class="absolute -top-[2px] left-0 h-[2px] w-12 bg-brand-600" aria-hidden="true"></span>
                        <span class="num font-display text-sm font-semibold text-brand-600">0{{ $i + 1 }}</span>
                        <h3 class="mt-2 text-xl font-semibold">{{ $step }}</h3>
                        <p class="mt-2 text-[0.9375rem]">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Waarom --}}
    <section class="relative overflow-hidden bg-ink-950 py-20 text-white lg:py-28" aria-labelledby="waarom-titel">
        <div class="bg-grid-dark absolute inset-0" aria-hidden="true"></div>
        <div class="container-site relative grid gap-14 lg:grid-cols-[1fr_1.4fr]">
            <div>
                <p class="eyebrow !text-sky-300">Waarom SecuZorg</p>
                <h2 id="waarom-titel" class="mt-4 text-3xl font-semibold !text-white sm:text-[2.6rem]">Beveiliging die de zorg versterkt, niet verstoort.</h2>
                <p class="mt-5 text-lg text-ink-200">Vertrouw op betrouwbare en deskundige beveiliging die bijdraagt aan een veilige zorgomgeving, voor cliënten, bezoekers en medewerkers.</p>
            </div>
            <div class="grid gap-px overflow-hidden rounded-3xl bg-white/10 sm:grid-cols-2">
                @foreach ([
                    ['icon' => 'heart', 'title' => 'Ervaring in de zorgsector', 'text' => 'We begrijpen de unieke uitdagingen van de zorg en zijn getraind om met deze situaties om te gaan.'],
                    ['icon' => 'graduation', 'title' => 'Expertise', 'text' => 'Uitgebreide training, inclusief omgang met kwetsbare doelgroepen en het waarborgen van privacy en respect.'],
                    ['icon' => 'handshake', 'title' => 'Maatwerk', 'text' => 'Geen instelling is hetzelfde. Onze oplossingen zijn afgestemd op uw behoeften en risico’s.'],
                    ['icon' => 'clock', 'title' => '24/7 beschikbaar', 'text' => 'Veiligheid stopt nooit. Ons team is dag en nacht inzetbaar voor continue bescherming.'],
                ] as $reason)
                    <div class="bg-ink-950 p-7">
                        <x-icon :name="$reason['icon']" :size="26" class="text-sky-300" />
                        <h3 class="mt-5 text-lg font-semibold !text-white">{{ $reason['title'] }}</h3>
                        <p class="mt-2 text-[0.9375rem] text-ink-300">{{ $reason['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @include('public.partials.cta')
</x-layouts.public>
