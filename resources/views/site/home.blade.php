@extends('site.layout')
@php use App\Support\Settings; @endphp

@section('content')
    <section class="relative overflow-hidden border-b border-line">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60rem_30rem_at_80%_-10%,var(--color-gold-soft),transparent)]" aria-hidden="true"></div>
        <div class="container-site relative grid items-center gap-12 py-16 lg:grid-cols-[1.05fr_1fr] lg:py-24">
            <div>
                <p class="eyebrow">{{ number_format($total) }} studio-grade mockups</p>
                <h1 class="mt-5 font-display text-4xl font-medium leading-[1.05] tracking-tight sm:text-5xl lg:text-6xl">{{ Settings::get('home_headline') }}</h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-ink-2">{{ Settings::get('home_intro') }}</p>
                <form action="/search" method="get" role="search" class="mt-8 flex max-w-lg items-center gap-2 rounded-full border border-line bg-white p-1.5 shadow-card focus-within:border-ink">
                    <label for="hero-search" class="sr-only">Search mockups</label>
                    <input id="hero-search" type="search" name="q" maxlength="80" placeholder="Try “mailer box” or “coffee bag”" class="min-w-0 flex-1 bg-transparent px-4 py-2 text-[0.95rem] placeholder:text-ink-3 focus:outline-none">
                    <button class="btn-primary shrink-0">Search</button>
                </form>
                <div class="mt-6 flex flex-wrap gap-2">
                    @foreach ($categories->take(6) as $category)
                        <a href="{{ $category->publicPath() }}" class="chip">{{ $category->name }}</a>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4" data-seo-skip>
                @foreach ($featured->take(4) as $i => $mockup)
                    <a href="{{ $mockup->publicPath() }}" @class(['group block overflow-hidden rounded-3xl border border-line bg-paper-2 shadow-card transition duration-300 hover:-translate-y-1 hover:shadow-lift', 'translate-y-6' => $i % 2 === 1])>
                        @if ($mockup->cover_path)
                            <img src="{{ $mockup->coverThumbUrl() }}" alt="{{ $mockup->cover_alt ?: $mockup->title }}" width="720" height="540" @if ($i < 2) fetchpriority="high" @else loading="lazy" @endif decoding="async" class="aspect-[4/3] w-full object-cover transition duration-500 group-hover:scale-105">
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="container-site py-20">
        <div class="flex items-end justify-between gap-6">
            <div>
                <p class="eyebrow">Collections</p>
                <h2 class="mt-3 font-display text-3xl font-medium tracking-tight sm:text-4xl">Browse by packaging format</h2>
            </div>
            <a href="/mockups" class="btn-ghost hidden sm:inline-flex">View all mockups</a>
        </div>
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                <article class="group relative flex gap-5 rounded-3xl border border-line bg-white/70 p-4 shadow-card transition duration-300 hover:-translate-y-0.5 hover:shadow-lift">
                    <div class="size-28 shrink-0 overflow-hidden rounded-2xl bg-paper-2">
                        @if ($category->sample?->cover_path)
                            <img src="{{ $category->sample->coverThumbUrl() }}" alt="" role="presentation" width="720" height="540" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105">
                        @endif
                    </div>
                    <div class="min-w-0 py-1">
                        <h3 class="font-display text-xl font-medium tracking-tight"><a href="{{ $category->publicPath() }}" class="after:absolute after:inset-0 after:rounded-3xl">{{ $category->name }}</a></h3>
                        <p class="mt-1 text-sm text-ink-3">{{ $category->mockup_count }} {{ Str::plural('mockup', $category->mockup_count) }}</p>
                        <p class="mt-2 line-clamp-2 text-sm text-ink-2">{{ $category->tagline ?: $category->children->pluck('name')->take(4)->implode(' · ') }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    @if ($featured->isNotEmpty())
        <section class="border-y border-line bg-white/50 py-20">
            <div class="container-site">
                <p class="eyebrow">Editor’s selection</p>
                <h2 class="mt-3 font-display text-3xl font-medium tracking-tight sm:text-4xl">Featured mockups</h2>
                <div class="mt-10">@include('site.partials.grid', ['mockups' => $featured, 'cardHeading' => 'h3'])</div>
            </div>
        </section>
    @endif

    <section class="container-site py-20">
        <p class="eyebrow">Just added</p>
        <h2 class="mt-3 font-display text-3xl font-medium tracking-tight sm:text-4xl">Latest mockups</h2>
        <div class="mt-10">@include('site.partials.grid', ['mockups' => $latest, 'cardHeading' => 'h3'])</div>
        <div class="mt-12 text-center"><a href="/mockups" class="btn-primary">Explore the full library</a></div>
    </section>

    <section class="container-site pb-4">
        <div class="grid gap-10 rounded-[2rem] bg-forest px-8 py-14 text-paper sm:px-14 lg:grid-cols-3">
            <div class="lg:col-span-1">
                <p class="text-xs font-medium uppercase tracking-[0.18em] text-gold-soft">How it works</p>
                <h2 class="mt-3 font-display text-3xl font-medium tracking-tight">From artwork to presentation in three steps</h2>
            </div>
            <ol class="grid gap-8 sm:grid-cols-3 lg:col-span-2">
                @foreach ([['Pick a format', 'Choose the mockup that matches the pack you are designing — by collection or by search.'], ['Add your artwork', 'Place your print-ready design on the packaging and fine-tune the position.'], ['Present with confidence', 'Export a studio-quality image for pitches, store listings and launch pages.']] as $i => [$title, $text])
                    <li>
                        <span class="font-display text-4xl text-gold-soft">0{{ $i + 1 }}</span>
                        <h3 class="mt-3 text-lg font-semibold">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-paper/75">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endsection
