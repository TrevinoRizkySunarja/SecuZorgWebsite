@if (session('success'))
    <div data-flash role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-care-100 bg-care-50 px-4 py-3 text-[0.9375rem] font-medium text-care-700">
        <x-icon name="check" class="mt-0.5" />
        <span>{{ session('success') }}</span>
    </div>
@endif

@if ($errors->any() && ! ($hideErrors ?? false))
    <div role="alert" class="mb-6 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[0.9375rem] text-red-800">
        <x-icon name="alert" class="mt-0.5" />
        <span>Controleer de gemarkeerde velden. {{ $errors->count() === 1 ? 'Er is 1 probleem.' : 'Er zijn '.$errors->count().' problemen.' }}</span>
    </div>
@endif
