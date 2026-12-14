<section class="py-20 lg:py-24">
    <div class="container-site">
        <div class="relative overflow-hidden rounded-3xl bg-brand-600 px-6 py-12 text-white sm:px-12 lg:flex lg:items-center lg:justify-between lg:gap-10 lg:px-16 lg:py-16">
            <div class="absolute -right-20 -top-24 h-72 w-72 rounded-full bg-sky-400/30 blur-3xl" aria-hidden="true"></div>
            <div class="relative max-w-2xl">
                <h2 class="text-3xl font-semibold !text-white sm:text-4xl">Vraag een vrijblijvend adviesgesprek aan</h2>
                <p class="mt-3 text-lg text-brand-100">We denken mee over de veiligheid in uw instelling, ook als u nog niet precies weet wat u nodig heeft.</p>
            </div>
            <div class="relative mt-8 flex flex-col gap-3 sm:flex-row lg:mt-0 lg:shrink-0">
                <a href="{{ route('contact', ['onderwerp' => 'advies']) }}" class="btn-light">Plan een gesprek <x-icon name="arrow-right" :size="18" /></a>
                <a href="tel:+31103133986" class="btn border border-white/30 text-white hover:bg-white/10"><x-icon name="phone" :size="18" /> <span class="num">010 313 3986</span></a>
            </div>
        </div>
    </div>
</section>
