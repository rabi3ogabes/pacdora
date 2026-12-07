@extends('site.layout')
@php use App\Support\Markdown; @endphp

@if ($mockup->cover_path)
    @push('head')
        <link rel="preload" as="image" href="{{ $mockup->coverUrl() }}" fetchpriority="high">
    @endpush
@endif

@section('content')
    @if ($preview)
        <div class="bg-gold-soft py-2 text-center text-sm text-ink" data-seo-skip>Preview — this mockup is not published yet and is only visible to signed-in staff.</div>
    @endif

    <article class="container-site pt-8">
        <x-breadcrumbs :items="$seo->breadcrumbs" />

        <div class="mt-8 grid gap-10 lg:grid-cols-[1.45fr_1fr] lg:gap-14">
            <div>
                <figure class="overflow-hidden rounded-3xl border border-line bg-paper-2 shadow-card">
                    @if ($mockup->cover_path)
                        <img id="gallery-main" src="{{ $mockup->coverUrl() }}" alt="{{ $mockup->cover_alt ?: $mockup->title }}"
                             width="{{ $mockup->cover_width ?: 1600 }}" height="{{ $mockup->cover_height ?: 1200 }}" fetchpriority="high" decoding="async" class="h-auto w-full">
                    @else
                        <div class="grid aspect-[4/3] place-items-center text-ink-3">No preview image yet</div>
                    @endif
                </figure>
                @if ($mockup->images->isNotEmpty())
                    <ul class="mt-4 grid grid-cols-4 gap-3 sm:grid-cols-5">
                        @foreach ($mockup->images as $image)
                            <li>
                                <a href="{{ $image->url() }}" data-gallery-thumb class="block overflow-hidden rounded-xl border border-line bg-paper-2 transition hover:border-ink">
                                    <img src="{{ $image->thumbUrl() }}" alt="{{ $image->alt ?: $mockup->title.' – view '.($loop->iteration + 1) }}" width="720" height="540" loading="lazy" decoding="async" class="aspect-[4/3] w-full object-cover">
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="lg:sticky lg:top-24 lg:self-start">
                @if ($mockup->category)
                    <a href="{{ $mockup->category->publicPath() }}" class="eyebrow hover:underline">{{ $mockup->category->name }}</a>
                @endif
                <h1 class="mt-3 font-display text-3xl font-medium leading-tight tracking-tight sm:text-4xl">{{ $mockup->title }}</h1>
                @if ($mockup->summary)
                    <p class="mt-4 text-lg leading-relaxed text-ink-2">{{ $mockup->summary }}</p>
                @endif

                <dl class="mt-7 divide-y divide-line rounded-2xl border border-line bg-white/70 text-sm">
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-ink-3">Access</dt><dd class="font-medium">{{ $mockup->is_premium ? 'Premium' : 'Free' }}</dd></div>
                    @if ($mockup->dimensions)<div class="flex justify-between gap-4 px-5 py-3"><dt class="text-ink-3">Dimensions</dt><dd class="font-medium">{{ $mockup->dimensions }}</dd></div>@endif
                    @if ($mockup->file_formats)<div class="flex justify-between gap-4 px-5 py-3"><dt class="text-ink-3">Formats</dt><dd class="font-medium">{{ implode(', ', $mockup->file_formats) }}</dd></div>@endif
                    @if ($mockup->license)<div class="flex justify-between gap-4 px-5 py-3"><dt class="text-ink-3">Licence</dt><dd class="font-medium">{{ $mockup->license }}</dd></div>@endif
                    @foreach ($mockup->specs ?? [] as $label => $value)
                        <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-ink-3">{{ $label }}</dt><dd class="text-right font-medium">{{ $value }}</dd></div>
                    @endforeach
                </dl>

                @if ($mockup->category)
                    <a href="{{ $mockup->category->publicPath() }}" class="btn-primary mt-6 w-full">More {{ Str::lower($mockup->category->name) }} mockups</a>
                @endif

                @if ($mockup->tags->isNotEmpty())
                    <ul class="mt-6 flex flex-wrap gap-2" aria-label="Tags">
                        @foreach ($mockup->tags as $tag)
                            <li><a href="{{ $tag->publicPath() }}" class="chip">{{ $tag->name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        @if (filled($mockup->content))
            <section class="mt-16 max-w-3xl border-t border-line pt-12">
                <div class="prose-site">{{ Markdown::render($mockup->content) }}</div>
            </section>
        @endif
    </article>

    @if ($related->isNotEmpty())
        <section class="container-site mt-24" aria-labelledby="related-heading">
            <h2 id="related-heading" class="font-display text-3xl font-medium tracking-tight">Related mockups</h2>
            <div class="mt-8">@include('site.partials.grid', ['mockups' => $related, 'cardHeading' => 'h3'])</div>
        </section>
    @endif
@endsection
