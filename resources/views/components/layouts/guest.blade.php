@props(['title' => null])
<!DOCTYPE html>
<html lang="nl">
<head>
    @include('partials.head', ['title' => $title])
    <meta name="robots" content="noindex">
</head>
<body class="min-h-screen bg-paper">
    <div class="grid min-h-screen lg:grid-cols-[1fr_minmax(0,34rem)]">
        <aside class="relative hidden overflow-hidden bg-ink-950 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="bg-grid-dark absolute inset-0" aria-hidden="true"></div>
            <div class="absolute -right-24 top-1/3 h-96 w-96 rounded-full bg-brand-600/25 blur-3xl" aria-hidden="true"></div>
            <a href="{{ route('home') }}" class="relative" aria-label="Terug naar de website"><x-logo variant="light" /></a>
            <div class="relative max-w-md">
                <p class="eyebrow !text-sky-300">Medewerkersportaal</p>
                <p class="mt-4 font-display text-4xl font-semibold leading-tight text-white">Je rooster en loonstroken, veilig op één plek.</p>
                <ul class="mt-8 space-y-3 text-ink-200">
                    <li class="flex items-center gap-3"><x-icon name="calendar" class="text-sky-300" /> Altijd je actuele diensten</li>
                    <li class="flex items-center gap-3"><x-icon name="wallet" class="text-sky-300" /> Loonstroken direct inzien</li>
                    <li class="flex items-center gap-3"><x-icon name="lock" class="text-sky-300" /> Versleuteld opgeslagen</li>
                </ul>
            </div>
            <p class="relative text-sm text-ink-400">&copy; {{ now()->year }} SecuZorg Group B.V.</p>
        </aside>

        <main class="flex flex-col justify-center px-5 py-12 sm:px-12">
            <div class="mx-auto w-full max-w-sm">
                <a href="{{ route('home') }}" class="mb-10 inline-block lg:hidden" aria-label="Terug naar de website"><x-logo /></a>
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
