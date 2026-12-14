@props(['title' => null])
@php
    $user = auth()->user();
    $nav = $user->isManager()
        ? [
            ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Overzicht', 'icon' => 'home'],
            ['route' => 'manager.schedule.index', 'match' => 'manager.schedule.*|manager.shifts.*', 'label' => 'Rooster', 'icon' => 'calendar'],
            ['route' => 'manager.employees.index', 'match' => 'manager.employees.*', 'label' => 'Medewerkers', 'icon' => 'users'],
            ['route' => 'manager.leave.index', 'match' => 'manager.leave.*', 'label' => 'Verlof', 'icon' => 'moon', 'badge' => \App\Models\LeaveRequest::pending()->count()],
            ['route' => 'manager.payslips.index', 'match' => 'manager.payslips.*', 'label' => 'Loonstroken', 'icon' => 'wallet'],
            ['route' => 'manager.locations.index', 'match' => 'manager.locations.*', 'label' => 'Locaties', 'icon' => 'building'],
            ['route' => 'inbox.index', 'match' => 'inbox.*|manager.outbox.*', 'label' => 'Inbox', 'icon' => 'mail', 'badge' => $user->unreadMessageCount()],
            ['route' => 'manager.messages.index', 'match' => 'manager.messages.*', 'label' => 'Website-aanvragen', 'icon' => 'inbox', 'badge' => \App\Models\ContactMessage::whereNull('read_at')->count()],
            ['route' => 'manager.audit.index', 'match' => 'manager.audit.*', 'label' => 'Logboek', 'icon' => 'list'],
        ]
        : [
            ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Overzicht', 'icon' => 'home'],
            ['route' => 'employee.schedule', 'match' => 'employee.schedule', 'label' => 'Mijn rooster', 'icon' => 'calendar'],
            ['route' => 'employee.leave.index', 'match' => 'employee.leave.*', 'label' => 'Verlof', 'icon' => 'moon'],
            ['route' => 'employee.payslips', 'match' => 'employee.payslips', 'label' => 'Loonstroken', 'icon' => 'wallet'],
            ['route' => 'inbox.index', 'match' => 'inbox.*', 'label' => 'Inbox', 'icon' => 'mail', 'badge' => $user->unreadMessageCount()],
        ];
    $adminNav = $user->isAdmin()
        ? [['route' => 'admin.accounts.index', 'match' => 'admin.accounts.*', 'label' => 'Accounts & rollen', 'icon' => 'lock']]
        : [];
    $isActive = fn ($pattern) => collect(explode('|', $pattern))->contains(fn ($p) => request()->routeIs($p));
@endphp
<!DOCTYPE html>
<html lang="nl">
<head>
    @include('partials.head', ['title' => $title])
    <meta name="robots" content="noindex, nofollow">
</head>
<body class="min-h-screen bg-paper">
    <a href="#inhoud" class="sr-only z-50 rounded-lg bg-white px-4 py-2 font-semibold text-ink-900 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">Naar de inhoud</a>

    {{-- Mobiele topbalk --}}
    <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-white/10 bg-ink-950 px-4 lg:hidden">
        <a href="{{ route('dashboard') }}" aria-label="Naar overzicht"><x-logo variant="light" /></a>
        <button type="button" data-toggle="portal-nav" aria-expanded="false" aria-controls="portal-nav" class="grid h-11 w-11 place-items-center rounded-xl text-white hover:bg-white/10">
            <span class="sr-only">Menu</span>
            <x-icon name="menu" :size="24" />
        </button>
    </header>

    <div class="lg:flex">
        <aside id="portal-nav" data-closable hidden
               class="fixed inset-x-0 top-16 z-20 max-h-[calc(100vh-4rem)] overflow-y-auto bg-ink-950 px-4 pb-6 pt-2 shadow-lift lg:sticky lg:top-0 lg:!flex lg:h-screen lg:max-h-none lg:w-72 lg:shrink-0 lg:flex-col lg:px-5 lg:py-7 lg:shadow-none">
            <a href="{{ route('dashboard') }}" class="mb-8 hidden px-2 lg:block" aria-label="Naar overzicht"><x-logo variant="light" /></a>

            <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-[0.16em] text-ink-400">{{ $user->role->label() }}</p>
            <nav aria-label="Portaalmenu" class="flex flex-col gap-1">
                @foreach ($nav as $item)
                    <a href="{{ route($item['route']) }}" class="nav-item" @if ($isActive($item['match'])) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" />
                        <span class="flex-1">{{ $item['label'] }}</span>
                        @if (! empty($item['badge']))
                            <span class="num rounded-full bg-sky-400 px-2 py-0.5 text-xs font-bold text-ink-950">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            @if ($adminNav)
                <p class="mb-2 mt-6 px-3 text-xs font-semibold uppercase tracking-[0.16em] text-ink-400">Beheer</p>
                <nav aria-label="Beheermenu" class="flex flex-col gap-1">
                    @foreach ($adminNav as $item)
                        <a href="{{ route($item['route']) }}" class="nav-item" @if ($isActive($item['match'])) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" /> <span class="flex-1">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif

            <div class="mt-6 border-t border-white/10 pt-6 lg:mt-auto">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-white/5" @if (request()->routeIs('profile.edit')) aria-current="page" @endif>
                    <x-avatar :user="$user" class="!bg-white/10 !text-white" />
                    <span class="min-w-0">
                        <span class="block truncate font-semibold text-white">{{ $user->name }}</span>
                        <span class="block truncate text-sm text-ink-400">Mijn profiel</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="nav-item w-full"><x-icon name="logout" /> Uitloggen</button>
                </form>
            </div>
        </aside>

        <main id="inhoud" class="min-w-0 flex-1 px-4 py-8 sm:px-8 lg:px-12 lg:py-10">
            <div class="mx-auto max-w-6xl">
                <x-flash />
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
