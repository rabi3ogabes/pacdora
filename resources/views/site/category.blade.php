@extends('site.layout')
@php use App\Support\Markdown; @endphp

@section('content')
    <div class="container-site pt-8">
        <x-breadcrumbs :items="$seo->breadcrumbs" />

        <header class="mt-8 flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-3xl">
                @if ($category->parent)<p class="eyebrow">{{ $category->parent->name }}</p>@endif
                <h1 class="mt-3 font-display text-4xl font-medium tracking-tight sm:text-5xl">{{ $category->name }} Mockups</h1>
                @if ($category->description || $category->tagline)
                    <p class="mt-4 text-lg leading-relaxed text-ink-2">{{ $category->description ?: $category->tagline }}</p>
                @endif
                <p class="mt-3 text-sm text-ink-3">{{ number_format($mockups->total()) }} {{ Str::plural('mockup', $mockups->total()) }}</p>
            </div>
            @include('site.partials.sort')
        </header>

        @if ($category->children->isNotEmpty() || $siblings->isNotEmpty())
            <nav class="mt-7 flex flex-wrap gap-2" aria-label="{{ $category->children->isNotEmpty() ? 'Sub-collections' : 'Related collections' }}">
                @foreach ($category->children->isNotEmpty() ? $category->children : $siblings as $c)
                    <a href="{{ $c->publicPath() }}" class="chip">{{ $c->name }}</a>
                @endforeach
            </nav>
        @endif

        <div class="mt-10">@include('site.partials.grid')</div>

        @if (filled($category->content) && $mockups->currentPage() === 1)
            <section class="mx-auto mt-24 max-w-3xl border-t border-line pt-14" aria-label="About {{ $category->name }} mockups">
                <div class="prose-site">{{ Markdown::render($category->content) }}</div>
            </section>
        @endif
    </div>
@endsection
