<x-layouts.app title="Mijn profiel">
    <x-page-header title="Mijn profiel" subtitle="Je gegevens zoals ze bij SecuZorg bekend zijn. Klopt er iets niet? Geef het door aan je leidinggevende." />

    <div class="grid gap-6 lg:grid-cols-[1fr_1.1fr]">
        <section class="card p-6" aria-labelledby="gegevens">
            <div class="flex items-center gap-4">
                <x-avatar :user="$user" size="lg" />
                <div>
                    <h2 id="gegevens" class="text-xl font-semibold">{{ $user->name }}</h2>
                    <p class="text-ink-500">{{ $user->job_title ?? $user->role->label() }}</p>
                </div>
            </div>

            <dl class="mt-6 divide-y divide-ink-100 text-[0.9375rem]">
                @foreach ([
                    'E-mailadres' => $user->email,
                    'Personeelsnummer' => $user->employee_number ?? '—',
                    'Telefoon' => $user->phone ?? '—',
                    'Contracturen' => $user->contract_hours !== null ? $user->contract_hours.' uur per week' : '—',
                    'Rol' => $user->role->label(),
                    'Laatst ingelogd' => $user->last_login_at?->translatedFormat('j F Y, H:i') ?? '—',
                ] as $label => $value)
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-ink-500">{{ $label }}</dt>
                        <dd class="num text-right font-semibold text-ink-900">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        @include('profile.partials.update-password-form')
    </div>
</x-layouts.app>
