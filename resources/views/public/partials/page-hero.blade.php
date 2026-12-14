<section class="relative overflow-hidden border-b border-ink-100 bg-paper py-16 lg:py-24">
    <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-brand-100/60 blur-3xl" aria-hidden="true"></div>
    <div class="container-site relative">
      <div class="max-w-3xl">
        <p class="eyebrow">{{ $eyebrow }}</p>
        <h1 class="mt-4 text-4xl font-semibold leading-tight sm:text-5xl">{{ $heading }}</h1>
        @isset($intro)
            <p class="mt-5 max-w-2xl text-lg">{{ $intro }}</p>
        @endisset
      </div>
    </div>
</section>
