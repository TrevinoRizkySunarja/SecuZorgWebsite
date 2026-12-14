@props(['title' => null, 'description' => null, 'dark' => false])
@php
    $nav = [
        ['route' => 'home', 'label' => 'Home'],
        ['route' => 'services', 'label' => 'Diensten'],
        ['route' => 'about', 'label' => 'Over ons'],
        ['route' => 'careers', 'label' => 'Werken bij'],
        ['route' => 'contact', 'label' => 'Contact'],
    ];
@endphp
<!DOCTYPE html>
<html lang="nl">
<head>
    @include('partials.head', ['title' => $title, 'description' => $description ?? 'SecuZorg Group levert gespecialiseerde zorgbeveiligers aan ziekenhuizen, GGZ-instellingen en verpleeghuizen. Getraind in de-escalatie, 24/7 beschikbaar.'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#inhoud" class="sr-only z-50 rounded-lg bg-white px-4 py-2 font-semibold text-ink-900 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Naar de inhoud</a>

    <header class="{{ $dark ? 'absolute inset-x-0 top-0 z-30' : 'sticky top-0 z-30 border-b border-ink-100 bg-white/90 backdrop-blur' }}">
        <div class="container-site flex h-20 items-center justify-between gap-6">
            <a href="{{ route('home') }}" aria-label="SecuZorg Group – naar de homepage">
                <x-logo :variant="$dark ? 'light' : 'dark'" />
            </a>

            <nav aria-label="Hoofdmenu" class="hidden items-center gap-1 lg:flex">
                @foreach ($nav as $item)
                    @php($active = request()->routeIs($item['route']))
                    <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
                       class="rounded-lg px-3.5 py-2 text-[0.9375rem] font-semibold transition-colors {{ $dark ? ($active ? 'text-white' : 'text-ink-200 hover:text-white') : ($active ? 'text-brand-700' : 'text-ink-700 hover:text-ink-900') }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="hidden items-center gap-2 lg:flex">
                <a href="{{ route('login') }}" class="btn btn-sm {{ $dark ? 'text-ink-100 hover:bg-white/10' : 'text-ink-700 hover:bg-ink-100' }}">
                    <x-icon name="lock" :size="16" /> Medewerkers
                </a>
                <a href="{{ route('contact', ['onderwerp' => 'advies']) }}" class="{{ $dark ? 'btn-light' : 'btn-primary' }} btn-sm">Adviesgesprek</a>
            </div>

            <button type="button" data-toggle="mobile-nav" aria-expanded="false" aria-controls="mobile-nav"
                    class="grid h-11 w-11 place-items-center rounded-xl lg:hidden {{ $dark ? 'text-white hover:bg-white/10' : 'text-ink-900 hover:bg-ink-100' }}">
                <span class="sr-only">Menu openen</span>
                <x-icon name="menu" :size="24" />
            </button>
        </div>

        <div id="mobile-nav" hidden data-closable class="border-t border-ink-100 bg-white shadow-lift lg:hidden">
            <nav aria-label="Mobiel menu" class="container-site flex flex-col gap-1 py-4">
                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}" class="rounded-xl px-3 py-3 font-semibold text-ink-900 hover:bg-ink-50" @if (request()->routeIs($item['route'])) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
                <div class="mt-2 grid grid-cols-2 gap-2 border-t border-ink-100 pt-4">
                    <a href="{{ route('login') }}" class="btn-secondary"><x-icon name="lock" :size="16" /> Inloggen</a>
                    <a href="{{ route('contact', ['onderwerp' => 'advies']) }}" class="btn-primary">Adviesgesprek</a>
                </div>
            </nav>
        </div>
    </header>

    <main id="inhoud" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="bg-ink-950 text-ink-300">
        <div class="container-site grid gap-10 py-16 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div>
                <x-logo variant="light" />
                <p class="mt-5 max-w-xs text-[0.9375rem] leading-relaxed">Gespecialiseerde zorgbeveiligers voor ziekenhuizen, GGZ-instellingen en verpleeghuizen. Rust en veiligheid, zodat zorgverleners kunnen zorgen.</p>
            </div>
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-white">Diensten</h2>
                <ul class="mt-4 space-y-2.5 text-[0.9375rem]">
                    <li><a class="hover:text-white" href="{{ route('services') }}#beveiliging">Zorgbeveiliging</a></li>
                    <li><a class="hover:text-white" href="{{ route('services') }}#risicoanalyse">Risicoanalyse & preventie</a></li>
                    <li><a class="hover:text-white" href="{{ route('services') }}#crisis">Crisismanagement</a></li>
                    <li><a class="hover:text-white" href="{{ route('services') }}#training">Training & opleiding</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-white">Organisatie</h2>
                <ul class="mt-4 space-y-2.5 text-[0.9375rem]">
                    <li><a class="hover:text-white" href="{{ route('about') }}">Over ons</a></li>
                    <li><a class="hover:text-white" href="{{ route('careers') }}">Werken bij</a></li>
                    <li><a class="hover:text-white" href="{{ route('privacy') }}">Privacyverklaring</a></li>
                    <li><a class="hover:text-white" href="{{ route('login') }}">Medewerkersportaal</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-white">Contact</h2>
                <ul class="mt-4 space-y-3 text-[0.9375rem]">
                    <li><a class="inline-flex items-center gap-2 hover:text-white" href="tel:+31103133986"><x-icon name="phone" :size="16" /> <span class="num">+31 (0)10 313 3986</span></a></li>
                    <li><a class="inline-flex items-center gap-2 hover:text-white" href="{{ route('contact') }}"><x-icon name="mail" :size="16" /> Contactformulier</a></li>
                    <li class="inline-flex items-center gap-2"><x-icon name="clock" :size="16" /> 24/7 bereikbaar</li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-site flex flex-col gap-2 py-6 text-sm text-ink-400 sm:flex-row sm:justify-between">
                <p>&copy; {{ now()->year }} SecuZorg Group B.V. Alle rechten voorbehouden.</p>
                <p>Uw beveiliging, onze zorg.</p>
            </div>
        </div>
    </footer>
</body>
</html>
