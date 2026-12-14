<x-layouts.app :title="$employee->name">
    <a href="{{ route('manager.employees.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Medewerkers</a>

    <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <x-avatar :user="$employee" size="lg" />
            <div>
                <h1 class="text-[1.75rem] font-semibold leading-tight">{{ $employee->name }}</h1>
                <p class="text-ink-500">{{ $employee->job_title ?? 'Medewerker' }} · <span class="num">{{ $employee->employee_number ?? 'geen nummer' }}</span>
                    @unless ($employee->active) · <span class="badge bg-ink-100 text-ink-600">Inactief</span> @endunless
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('manager.shifts.create', ['medewerker' => $employee->id]) }}" class="btn-primary btn-sm"><x-icon name="plus" :size="16" /> Dienst</a>
            <a href="{{ route('manager.payslips.create', ['medewerker' => $employee->id]) }}" class="btn-secondary btn-sm"><x-icon name="upload" :size="16" /> Loonstrook</a>
            <a href="{{ route('manager.outbox.create', ['aan' => [$employee->id]]) }}" class="btn-secondary btn-sm"><x-icon name="mail" :size="16" /> Bericht</a>
            <a href="{{ route('manager.employees.edit', $employee) }}" class="btn-secondary btn-sm"><x-icon name="pencil" :size="16" /> Bewerken</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_1.4fr]">
        <div class="space-y-6">
            <section class="card p-6" aria-labelledby="gegevens">
                <h2 id="gegevens" class="text-lg font-semibold">Gegevens</h2>
                <dl class="mt-4 divide-y divide-ink-100 text-[0.9375rem]">
                    @foreach ([
                        'E-mail' => $employee->email,
                        'Telefoon' => $employee->phone ?? '—',
                        'Contracturen' => $employee->contract_hours !== null ? $employee->contract_hours.' uur' : '—',
                        'Ingeroosterd deze week' => str_replace('.', ',', round($weekMinutes / 60, 1)).' uur',
                        'Laatst ingelogd' => $employee->last_login_at?->diffForHumans() ?? 'Nog nooit',
                    ] as $label => $value)
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-ink-500">{{ $label }}</dt>
                            <dd class="num truncate text-right font-semibold text-ink-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="card p-6" aria-labelledby="account">
                <h2 id="account" class="text-lg font-semibold">Account</h2>
                <p class="mt-1 text-sm text-ink-500">Een uitnodiging bevat een link waarmee de medewerker zelf een wachtwoord instelt. Jij ziet nooit het wachtwoord.</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($employee->active)
                        <form method="POST" action="{{ route('manager.employees.invite', $employee) }}">
                            @csrf
                            <button class="btn-secondary btn-sm"><x-icon name="send" :size="16" /> Uitnodiging (opnieuw) sturen</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('manager.employees.toggle', $employee) }}"
                          data-confirm="{{ $employee->active ? 'Weet je zeker dat je '.$employee->name.' wilt deactiveren? Toekomstige diensten worden open diensten.' : 'Account van '.$employee->name.' weer activeren?' }}">
                        @csrf @method('PATCH')
                        <button class="{{ $employee->active ? 'btn-danger' : 'btn-secondary' }} btn-sm">{{ $employee->active ? 'Deactiveren' : 'Activeren' }}</button>
                    </form>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card p-6" aria-labelledby="diensten">
                <h2 id="diensten" class="mb-4 text-lg font-semibold">Komende diensten</h2>
                @forelse ($upcoming as $shift)
                    <a href="{{ route('manager.shifts.edit', $shift) }}" class="mb-2.5 block last:mb-0 hover:opacity-90">
                        @include('partials.shift-card', ['shift' => $shift])
                    </a>
                @empty
                    <x-empty title="Geen diensten gepland" icon="calendar" class="!py-8" />
                @endforelse
            </section>

            <section class="card p-6" aria-labelledby="verlof">
                <div class="mb-4 flex items-baseline justify-between">
                    <h2 id="verlof" class="text-lg font-semibold">Verlof {{ $leaveBalance->year }}</h2>
                    <span class="num text-sm text-ink-500">{{ \App\Models\LeaveRequest::formatHours($leaveBalance->remaining()) }} van {{ \App\Models\LeaveRequest::formatHours($leaveBalance->entitlement) }} uur over</span>
                </div>
                @forelse ($leaves as $leave)
                    <a href="{{ route('manager.leave.show', $leave) }}" class="flex items-center justify-between gap-3 border-b border-ink-100 py-2.5 last:border-0 hover:bg-ink-50/60">
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-ink-900">{{ $leave->type->label() }}</span>
                            <span class="block truncate text-sm text-ink-500">{{ $leave->periodLabel() }}</span>
                        </span>
                        <span class="badge {{ $leave->status->badgeClass() }}">{{ $leave->status->label() }}</span>
                    </a>
                @empty
                    <p class="text-ink-500">Nog geen verlofaanvragen.</p>
                @endforelse
            </section>

            <section class="card p-6" aria-labelledby="stroken">
                <h2 id="stroken" class="mb-4 text-lg font-semibold">Loonstroken</h2>
                @forelse ($payslips as $payslip)
                    <div class="flex items-center justify-between border-b border-ink-100 py-2.5 last:border-0">
                        <span class="font-semibold text-ink-900">{{ $payslip->periodLabel() }}</span>
                        <span class="flex items-center gap-3">
                            <span class="num text-sm text-ink-500">{{ \App\Models\Payslip::money($payslip->net_amount) }}</span>
                            <a href="{{ route('payslips.file', $payslip) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm" aria-label="Loonstrook {{ $payslip->periodLabel() }} bekijken"><x-icon name="eye" :size="16" /></a>
                        </span>
                    </div>
                @empty
                    <p class="text-ink-500">Nog geen loonstroken geüpload.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
