<!DOCTYPE html>
<html lang="nl">
<head>
    @include('partials.head', ['title' => $title])
    <meta name="robots" content="noindex">
</head>
<body class="grid min-h-screen place-items-center bg-paper px-5">
    {{-- Foutpagina's tonen nooit technische details (OWASP A10: veilig omgaan met uitzonderingen). --}}
    <main class="max-w-md text-center">
        <a href="{{ url('/') }}" class="inline-block" aria-label="Naar de homepage"><x-logo /></a>
        <p class="num mt-10 font-display text-6xl font-semibold text-brand-600">{{ $code }}</p>
        <h1 class="mt-3 text-2xl font-semibold">{{ $title }}</h1>
        <p class="mt-3 text-ink-600">{{ $text }}</p>
        <div class="mt-8 flex justify-center gap-3">
            <a href="{{ url('/') }}" class="btn-secondary">Naar home</a>
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary">Naar portaal</a>
            @else
                <a href="{{ route('login') }}" class="btn-primary">Inloggen</a>
            @endauth
        </div>
    </main>
</body>
</html>
