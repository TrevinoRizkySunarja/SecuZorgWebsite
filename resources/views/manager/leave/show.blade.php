@php($h = fn ($v) => \App\Models\LeaveRequest::formatHours($v))
@php($afterThis = $balance->remaining() - ($leave->type->deductsBalance() ? (float) $leave->hours : 0))
<x-layouts.app title="Verlofaanvraag">
    <a href="{{ route('manager.leave.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Verlof</a>

    <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <x-avatar :user="$leave->user" size="lg" />
            <div>
                <p class="eyebrow">{{ $leave->type->label() }}</p>
                <h1 class="text-[1.75rem] font-semibold leading-tight">{{ $leave->user->name }}</h1>
                <p class="text-ink-600">{{ $leave->periodLabel() }}</p>
            </div>
        </div>
        <span class="badge self-start text-sm {{ $leave->status->badgeClass() }}">{{ $leave->status->label() }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1.3fr_1fr]">
        <div class="space-y-6">
            <section class="card p-6" aria-labelledby="details">
                <h2 id="details" class="text-lg font-semibold">Aanvraag</h2>
                <dl class="mt-4 grid gap-4 text-[0.9375rem] sm:grid-cols-2">
                    <div><dt class="text-sm text-ink-500">Soort</dt><dd class="font-semibold text-ink-900">{{ $leave->type->label() }}</dd></div>
                    <div><dt class="text-sm text-ink-500">Duur</dt><dd class="num font-semibold text-ink-900">{{ $leave->all_day ? $leave->dayCount().' dag(en)' : 'Deel van de dag' }} · {{ $h($leave->hours) }} uur</dd></div>
                    <div><dt class="text-sm text-ink-500">Van</dt><dd class="font-semibold text-ink-900">{{ ucfirst($leave->starts_at->translatedFormat($leave->all_day ? 'l j F Y' : 'l j F Y, H:i')) }}</dd></div>
                    <div><dt class="text-sm text-ink-500">Tot en met</dt><dd class="font-semibold text-ink-900">{{ $leave->all_day ? ucfirst($leave->lastDay()->translatedFormat('l j F Y')) : $leave->ends_at->format('H:i') }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-sm text-ink-500">Reden</dt><dd class="whitespace-pre-line text-ink-900">{{ $leave->reason ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-sm text-ink-500">Ingediend</dt><dd class="text-ink-900">{{ $leave->created_at->translatedFormat('j F Y, H:i') }}</dd></div>
                </dl>
                @if ($leave->reviewed_at)
                    <div class="mt-5 rounded-xl bg-ink-50 p-4 text-[0.9375rem]">
                        <p class="font-semibold text-ink-900">{{ $leave->status->label() }} door {{ $leave->reviewer?->name ?? 'onbekend' }} op {{ $leave->reviewed_at->translatedFormat('j F Y, H:i') }}</p>
                        @if ($leave->review_note)<p class="mt-1 text-ink-700">{{ $leave->review_note }}</p>@endif
                    </div>
                @endif
            </section>

            <section class="card p-6" aria-labelledby="conflicten">
                <h2 id="conflicten" class="flex items-center gap-2 text-lg font-semibold">
                    Ingeroosterde diensten in deze periode
                    @if ($conflicts->isNotEmpty())<span class="badge bg-amber-50 text-amber-800">{{ $conflicts->count() }}</span>@endif
                </h2>
                @forelse ($conflicts as $shift)
                    <a href="{{ route('manager.shifts.edit', $shift) }}" class="mt-3 block hover:opacity-90">@include('partials.shift-card', ['shift' => $shift])</a>
                @empty
                    <p class="mt-3 flex items-center gap-2 text-care-700"><x-icon name="check" /> Geen diensten in deze periode.</p>
                @endforelse
            </section>

            <section class="card p-6" aria-labelledby="collegas">
                <h2 id="collegas" class="text-lg font-semibold">Ook afwezig in deze periode</h2>
                @forelse ($colleaguesAway as $other)
                    <div class="mt-3 flex items-center gap-3">
                        <x-avatar :user="$other->user" size="sm" />
                        <span class="min-w-0 flex-1"><span class="block truncate font-semibold text-ink-900">{{ $other->user->name }}</span><span class="block truncate text-sm text-ink-500">{{ $other->periodLabel() }}</span></span>
                        <span class="badge {{ $other->status->badgeClass() }}">{{ $other->status->label() }}</span>
                    </div>
                @empty
                    <p class="mt-3 text-ink-500">Niemand anders heeft verlof in deze periode.</p>
                @endforelse
            </section>
        </div>

        <div class="space-y-6">
            <section class="card p-6" aria-labelledby="saldo">
                <h2 id="saldo" class="text-lg font-semibold">Vakantiesaldo {{ $balance->year }}</h2>
                <dl class="mt-4 space-y-2 text-[0.9375rem]">
                    <div class="flex justify-between"><dt class="text-ink-500">Recht</dt><dd class="num font-semibold">{{ $h($balance->entitlement) }} uur</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-500">Al opgenomen</dt><dd class="num font-semibold">{{ $h($balance->used) }} uur</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-500">Andere openstaande aanvragen</dt><dd class="num font-semibold">{{ $h($balance->pending) }} uur</dd></div>
                    @if ($leave->type->deductsBalance())
                        <div class="flex justify-between border-t border-ink-100 pt-2"><dt class="font-semibold text-ink-900">Over na goedkeuring</dt><dd class="num font-bold {{ $afterThis < 0 ? 'text-red-700' : 'text-care-700' }}">{{ $h($afterThis) }} uur</dd></div>
                    @else
                        <p class="border-t border-ink-100 pt-2 text-sm text-ink-500">Dit type verlof gaat niet van het vakantiesaldo af.</p>
                    @endif
                </dl>
                @if ($leave->type->deductsBalance() && $afterThis < 0)
                    <p class="mt-3 flex items-start gap-2 rounded-xl bg-red-50 p-3 text-sm text-red-800"><x-icon name="alert" :size="16" class="mt-0.5" /> Het saldo wordt negatief bij goedkeuring.</p>
                @endif
            </section>

            @if ($canReview)
                <form method="POST" action="{{ route('manager.leave.approve', $leave) }}" class="card space-y-4 border-care-100 p-6" aria-labelledby="goedkeuren">
                    @csrf
                    <h2 id="goedkeuren" class="text-lg font-semibold">Goedkeuren</h2>
                    <div>
                        <label for="hours" class="field-label">Aantal verlofuren</label>
                        <input id="hours" type="number" name="hours" step="0.25" min="0" max="2000" value="{{ old('hours', (float) $leave->hours) }}" required class="field-input num">
                        <p class="field-hint">Automatisch berekend; pas aan als het rooster anders is.</p>
                        <x-input-error :messages="$errors->get('hours')" />
                    </div>
                    @if ($conflicts->isNotEmpty())
                        <label class="flex items-start gap-3 rounded-xl bg-amber-50 p-3">
                            <input type="hidden" name="open_shifts" value="0">
                            <input type="checkbox" name="open_shifts" value="1" checked class="mt-1 h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                            <span class="text-[0.9375rem] text-amber-900">Zet de {{ $conflicts->count() }} dienst(en) open zodat ik vervanging kan inplannen</span>
                        </label>
                    @endif
                    <div>
                        <label for="approve_note" class="field-label">Toelichting (optioneel)</label>
                        <input id="approve_note" name="review_note" maxlength="500" class="field-input" placeholder="Fijne vakantie!">
                    </div>
                    <button type="submit" class="btn-primary w-full"><x-icon name="check" :size="18" /> Goedkeuren</button>
                </form>

                <form method="POST" action="{{ route('manager.leave.reject', $leave) }}" class="card space-y-4 p-6" aria-labelledby="afwijzen">
                    @csrf
                    <h2 id="afwijzen" class="text-lg font-semibold">Afwijzen</h2>
                    <div>
                        <label for="reject_note" class="field-label">Reden van afwijzing *</label>
                        <textarea id="reject_note" name="review_note" rows="3" required minlength="5" maxlength="500" class="field-input" placeholder="Bijv. te weinig bezetting in deze week. Kun je een andere week kiezen?"></textarea>
                        <x-input-error :messages="$errors->get('review_note')" />
                    </div>
                    <button type="submit" class="btn-danger w-full">Afwijzen</button>
                </form>
            @endif

            @if ($history->isNotEmpty())
                <section class="card p-6" aria-labelledby="eerder">
                    <h2 id="eerder" class="text-lg font-semibold">Eerdere aanvragen</h2>
                    @foreach ($history as $past)
                        <a href="{{ route('manager.leave.show', $past) }}" class="mt-3 flex items-center justify-between gap-3 hover:text-brand-700">
                            <span class="min-w-0"><span class="block truncate text-[0.9375rem] font-semibold text-ink-900">{{ $past->type->label() }}</span><span class="block truncate text-sm text-ink-500">{{ $past->periodLabel() }}</span></span>
                            <span class="badge {{ $past->status->badgeClass() }}">{{ $past->status->label() }}</span>
                        </a>
                    @endforeach
                </section>
            @endif
        </div>
    </div>
</x-layouts.app>
