@props(['mockup', 'eager' => false, 'heading' => 'h3'])
<article class="group relative flex flex-col">
    <div class="relative aspect-[4/3] overflow-hidden rounded-2xl border border-line bg-paper-2 shadow-card transition duration-300 group-hover:-translate-y-0.5 group-hover:shadow-lift">
        @if ($mockup->cover_path)
            <img src="{{ $mockup->coverThumbUrl() }}" alt="{{ $mockup->cover_alt ?: $mockup->title }}" width="720" height="540"
                 loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if ($eager) fetchpriority="high" @endif
                 class="size-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @else
            <div class="grid size-full place-items-center text-ink-3" aria-hidden="true">
                <svg viewBox="0 0 24 24" class="size-10" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"><path d="M12 2.8 20.5 7.5v9L12 21.2 3.5 16.5v-9L12 2.8Z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9.2"/></svg>
            </div>
        @endif
        @if ($mockup->is_premium)
            <span class="absolute left-3 top-3 rounded-full bg-ink/90 px-2.5 py-1 text-[11px] font-medium uppercase tracking-wider text-gold-soft backdrop-blur">Premium</span>
        @endif
    </div>
    <div class="mt-3.5 px-1">
        <{{ $heading }} class="text-[0.95rem] font-medium leading-snug text-ink">
            <a href="{{ $mockup->publicPath() }}" class="after:absolute after:inset-0 after:rounded-2xl">{{ $mockup->title }}</a>
        </{{ $heading }}>
        @if ($mockup->category)
            <p class="mt-0.5 text-sm text-ink-3">{{ $mockup->category->name }}</p>
        @endif
    </div>
</article>
