@php
    use App\Support\Settings;
    $siteName = Settings::get('site_name');
    // Cached as plain arrays (the cache store does not unserialize objects).
    $nav = \Illuminate\Support\Facades\Cache::remember('site.nav', 600, fn () => \App\Models\Category::published()->whereNull('parent_id')
        ->orderBy('sort_order')->orderBy('name')->with(['children' => fn ($q) => $q->published()])->get()
        ->map(fn ($c) => ['name' => $c->name, 'path' => $c->publicPath(), 'children' => $c->children->map(fn ($k) => ['name' => $k->name, 'path' => $k->publicPath()])->all()])->all());
    $footerPages = \Illuminate\Support\Facades\Cache::remember('site.footer_pages', 600, fn () => \App\Models\Page::where('is_published', true)->where('show_in_footer', true)
        ->orderBy('title')->get()->map(fn ($p) => ['title' => $p['title'], 'path' => $p->publicPath()])->all());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo->title }}</title>
    <meta name="description" content="{{ $seo->description }}">
    <meta name="robots" content="{{ $seo->robots }}">
    <link rel="canonical" href="{{ $seo->canonical }}">
    @if ($seo->prev)<link rel="prev" href="{{ $seo->prev }}">@endif
    @if ($seo->next)<link rel="next" href="{{ $seo->next }}">@endif

    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $seo->type }}">
    <meta property="og:title" content="{{ $seo->title }}">
    <meta property="og:description" content="{{ $seo->description }}">
    <meta property="og:url" content="{{ $seo->canonical }}">
    <meta property="og:image" content="{{ $seo->image ?: url('/og-default.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo->title }}">
    <meta name="twitter:description" content="{{ $seo->description }}">
    <meta name="twitter:image" content="{{ $seo->image ?: url('/og-default.png') }}">
    @if ($handle = Settings::get('twitter_handle'))<meta name="twitter:site" content="{{ '@'.ltrim($handle, '@') }}">@endif
    @if ($v = Settings::get('google_site_verification'))<meta name="google-site-verification" content="{{ $v }}">@endif
    @if ($v = Settings::get('bing_site_verification'))<meta name="msvalidate.01" content="{{ $v }}">@endif

    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <meta name="theme-color" content="#faf8f4">
    @vite(['resources/css/app.css', 'resources/js/site.js'])
    <script type="application/ld+json">{!! $seo->jsonLd() !!}</script>
    @stack('head')
    {{-- Trusted, admin-only setting for analytics / tag manager snippets. --}}
    {!! Settings::get('head_scripts') !!}
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-paper">Skip to content</a>

    <header class="sticky top-0 z-40 border-b border-line/70 bg-paper/85 backdrop-blur-md">
        <div class="container-site flex h-16 items-center gap-6">
            <a href="/" class="flex items-center gap-2.5" aria-label="{{ $siteName }} home">
                <span class="grid size-8 place-items-center rounded-lg bg-ink text-paper" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="size-4.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M12 2.8 20.5 7.5v9L12 21.2 3.5 16.5v-9L12 2.8Z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9.2"/></svg>
                </span>
                <span class="font-display text-xl font-medium tracking-tight">{{ $siteName }}</span>
            </a>

            <nav class="hidden flex-1 items-center gap-1 lg:flex" aria-label="Primary">
                <div class="group relative">
                    <a href="/mockups" class="flex items-center gap-1 rounded-full px-3.5 py-2 text-sm text-ink-2 transition hover:bg-paper-2 hover:text-ink">
                        Mockups
                        <svg class="size-3.5 transition group-hover:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 0 1 1.06 0L10 10.94l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.26a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                    </a>
                    <div class="invisible absolute left-0 top-full w-[min(64rem,calc(100vw-4rem))] translate-y-1 pt-3 opacity-0 transition duration-200 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100">
                        <div class="grid grid-cols-3 gap-x-8 gap-y-6 rounded-2xl border border-line bg-white p-7 shadow-lift xl:grid-cols-4">
                            @foreach ($nav as $top)
                                <div>
                                    <a href="{{ $top['path'] }}" class="text-sm font-semibold text-ink hover:text-gold">{{ $top['name'] }}</a>
                                    <ul class="mt-2 space-y-1.5">
                                        @foreach (array_slice($top['children'], 0, 6) as $child)
                                            <li><a href="{{ $child['path'] }}" class="text-sm text-ink-3 transition hover:text-ink">{{ $child['name'] }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @foreach (array_slice($nav, 0, 4) as $top)
                    <a href="{{ $top['path'] }}" class="rounded-full px-3.5 py-2 text-sm text-ink-2 transition hover:bg-paper-2 hover:text-ink">{{ $top['name'] }}</a>
                @endforeach
            </nav>

            <form action="/search" method="get" role="search" class="ml-auto hidden w-64 md:block">
                <label class="relative block">
                    <span class="sr-only">Search mockups</span>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-ink-3" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="9" cy="9" r="5.5"/><path d="m13.5 13.5 3.5 3.5" stroke-linecap="round"/></svg>
                    <input type="search" name="q" value="{{ $term ?? '' }}" placeholder="Search mockups" maxlength="80" class="w-full rounded-full border border-line bg-white/70 py-2 pl-10 pr-4 text-sm placeholder:text-ink-3 focus:border-ink focus:outline-none">
                </label>
            </form>

            <button type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-menu" class="ml-auto grid size-10 place-items-center rounded-full border border-line md:ml-0 lg:hidden">
                <span class="sr-only">Menu</span>
                <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><path d="M3.5 6h13M3.5 10h13M3.5 14h13"/></svg>
            </button>
        </div>

        <div id="mobile-menu" hidden class="border-t border-line bg-paper lg:hidden">
            <div class="container-site max-h-[75vh] space-y-5 overflow-y-auto py-5">
                <form action="/search" method="get" role="search" class="md:hidden">
                    <input type="search" name="q" placeholder="Search mockups" aria-label="Search mockups" maxlength="80" class="w-full rounded-full border border-line bg-white px-4 py-2.5 text-sm">
                </form>
                <a href="/mockups" class="block font-medium">All mockups</a>
                @foreach ($nav as $top)
                    <div>
                        <a href="{{ $top['path'] }}" class="font-medium">{{ $top['name'] }}</a>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($top['children'] as $child)
                                <a href="{{ $child['path'] }}" class="chip">{{ $child['name'] }}</a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </header>

    <main id="main" class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-24 border-t border-line bg-paper-2/60">
        <div class="container-site grid gap-10 py-14 md:grid-cols-[1.4fr_2fr_1fr]">
            <div>
                <p class="font-display text-2xl font-medium tracking-tight">{{ $siteName }}</p>
                <p class="mt-3 max-w-xs text-sm leading-relaxed text-ink-3">{{ Settings::get('site_tagline') }}</p>
            </div>
            <nav aria-label="Collections">
                <p class="eyebrow">Collections</p>
                <ul class="mt-4 grid grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-3">
                    @foreach ($nav as $top)
                        <li><a href="{{ $top['path'] }}" class="text-ink-2 hover:text-ink">{{ $top['name'] }}</a></li>
                    @endforeach
                    <li><a href="/mockups" class="text-ink-2 hover:text-ink">All mockups</a></li>
                </ul>
            </nav>
            <nav aria-label="Company">
                <p class="eyebrow">Company</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($footerPages as $p)
                        <li><a href="{{ $p['path'] }}" class="text-ink-2 hover:text-ink">{{ $p['title'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
        <div class="border-t border-line">
            <div class="container-site flex flex-wrap items-center justify-between gap-3 py-5 text-xs text-ink-3">
                <p>© {{ date('Y') }} {{ $siteName }}. All rights reserved.</p>
                <a href="/sitemap.xml" class="hover:text-ink">Sitemap</a>
            </div>
        </div>
    </footer>
</body>
</html>
