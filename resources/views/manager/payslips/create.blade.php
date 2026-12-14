<x-layouts.app title="Loonstrook uploaden">
    <a href="{{ route('manager.payslips.index', ['periode' => $periodKey]) }}" class="mb-4 inline-flex items-center gap-1 text-sm font-semibold text-ink-500 hover:text-ink-800"><x-icon name="chevron-left" :size="16" /> Loonstroken</a>
    <x-page-header title="Loonstrook uploaden" subtitle="De PDF wordt versleuteld opgeslagen en is alleen zichtbaar voor de medewerker zelf en leidinggevenden." />

    <form method="POST" action="{{ route('manager.payslips.store') }}" enctype="multipart/form-data" class="card max-w-3xl p-6 sm:p-8">
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="user_id" class="field-label">Medewerker *</label>
                <select id="user_id" name="user_id" required class="field-input">
                    <option value="">Kies…</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((int) old('user_id', $selected) === $employee->id)>{{ $employee->name }}{{ $employee->employee_number ? ' ('.$employee->employee_number.')' : '' }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('user_id')" />
            </div>
            <div>
                <label for="period" class="field-label">Periode *</label>
                <input id="period" type="month" name="period" value="{{ old('period', $periodKey) }}" required class="field-input num">
                <x-input-error :messages="$errors->get('period')" />
            </div>
            <div>
                <label for="gross_amount" class="field-label">Bruto (€)</label>
                <input id="gross_amount" type="number" step="0.01" min="0" name="gross_amount" value="{{ old('gross_amount') }}" class="field-input num" inputmode="decimal">
                <x-input-error :messages="$errors->get('gross_amount')" />
            </div>
            <div>
                <label for="net_amount" class="field-label">Netto (€)</label>
                <input id="net_amount" type="number" step="0.01" min="0" name="net_amount" value="{{ old('net_amount') }}" class="field-input num" inputmode="decimal">
                <x-input-error :messages="$errors->get('net_amount')" />
            </div>
            <div>
                <label for="hours" class="field-label">Gewerkte uren</label>
                <input id="hours" type="number" step="0.25" min="0" name="hours" value="{{ old('hours') }}" class="field-input num" inputmode="decimal">
                <x-input-error :messages="$errors->get('hours')" />
            </div>

            <div class="sm:col-span-2">
                <span class="field-label">PDF-bestand *</span>
                <label for="file" class="flex cursor-pointer items-center gap-4 rounded-xl border-2 border-dashed border-ink-200 bg-ink-50/60 p-4 hover:border-brand-400">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-white text-brand-600 shadow-sm"><x-icon name="file" /></span>
                    <span><span class="block font-semibold text-ink-900">Kies loonstrook (PDF)</span><span id="pdf-name" class="block text-sm text-ink-500">Max. 5 MB</span></span>
                    <input id="file" type="file" name="file" accept="application/pdf,.pdf" required class="sr-only" data-file-label="pdf-name">
                </label>
                <x-input-error :messages="$errors->get('file')" />
            </div>

            <label class="flex items-center gap-3 sm:col-span-2">
                <input type="checkbox" name="replace" value="1" @checked(old('replace')) class="h-4 w-4 rounded border-ink-300 text-brand-600 focus:ring-brand-500">
                <span class="text-[0.9375rem] text-ink-700">Bestaande loonstrook voor deze periode vervangen</span>
            </label>
        </div>

        <div class="mt-8 flex gap-3 border-t border-ink-100 pt-6">
            <button type="submit" class="btn-primary"><x-icon name="upload" :size="18" /> Uploaden</button>
            <a href="{{ route('manager.payslips.index', ['periode' => $periodKey]) }}" class="btn-ghost">Annuleren</a>
        </div>
    </form>
</x-layouts.app>
