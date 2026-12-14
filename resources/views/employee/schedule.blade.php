<x-layouts.app title="Mijn rooster">
    <x-page-header title="Mijn rooster" :subtitle="$week->label()">
        <x-slot:actions>
            @include('partials.week-nav', ['week' => $week, 'route' => 'employee.schedule'])
        </x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat label="Ingeroosterd" :value="str_replace('.', ',', round($totalMinutes / 60, 1)).' uur'" icon="clock" />
        <x-stat label="Diensten" :value="$days->sum(fn ($d) => $d['shifts']->count())" icon="calendar" tone="care" />
        <x-stat label="Contracturen" :value="$contractHours !== null ? $contractHours.' uur' : '—'" icon="file" tone="ink" />
    </div>

    <ol class="card divide-y divide-ink-100">
        @foreach ($days as $day)
            <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:gap-6 sm:p-5 {{ $day['date']->isToday() ? 'bg-brand-50/50' : '' }}">
                <div class="flex w-32 shrink-0 items-baseline gap-2 sm:flex-col sm:gap-0">
                    <p class="font-display font-semibold capitalize text-ink-900">{{ $day['date']->translatedFormat('l') }}</p>
                    <p class="text-sm text-ink-500">{{ $day['date']->translatedFormat('j F') }} @if ($day['date']->isToday()) · <span class="font-semibold text-brand-700">vandaag</span> @endif</p>
                </div>
                <div class="flex-1 space-y-2.5">
                    @if ($day['leave'])
                        <p class="flex items-center gap-2 rounded-xl px-3.5 py-2.5 text-sm font-semibold {{ $day['leave']->isApproved() ? 'bg-ink-100 text-ink-700' : 'border border-dashed border-amber-500 bg-amber-50 text-amber-900' }}">
                            <x-icon name="moon" :size="16" />
                            {{ $day['leave']->type->label() }}{{ $day['leave']->all_day ? '' : ' · '.$day['leave']->starts_at->format('H:i').' – '.$day['leave']->ends_at->format('H:i') }}
                            <span class="font-normal">({{ mb_strtolower($day['leave']->status->label()) }})</span>
                        </p>
                    @endif
                    @forelse ($day['shifts'] as $shift)
                        @include('partials.shift-card', ['shift' => $shift])
                        @if ($shift->notes)
                            <p class="flex items-start gap-2 pl-1 text-sm text-ink-600"><x-icon name="info" :size="16" class="mt-0.5 text-brand-600" /> {{ $shift->notes }}</p>
                        @endif
                    @empty
                        @unless ($day['leave'])
                            <p class="py-2 text-ink-400">Vrij</p>
                        @endunless
                    @endforelse
                </div>
            </li>
        @endforeach
    </ol>

    <p class="mt-4 flex items-center gap-2 text-sm text-ink-500"><x-icon name="info" :size="16" /> Je ziet alleen diensten die je leidinggevende heeft gepubliceerd. Ruilen? Neem contact op met je leidinggevende. Vrij nodig? <a href="{{ route('employee.leave.create') }}" class="font-semibold text-brand-600 hover:text-brand-700">Vraag verlof aan</a>.</p>
</x-layouts.app>
