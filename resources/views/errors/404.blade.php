@php $seo = \App\Support\SeoMeta::make('Page not found | '.\App\Support\Settings::get('site_name'), 'The page you are looking for could not be found.', request()->getPathInfo(), 'noindex, follow'); @endphp
@extends('site.layout')

@section('content')
    <div class="container-site py-28 text-center">
        <p class="eyebrow">Error 404</p>
        <h1 class="mt-4 font-display text-5xl font-medium tracking-tight">This page has moved or never existed</h1>
        <p class="mx-auto mt-4 max-w-md text-lg text-ink-2">Try a search, or head back to the library.</p>
        <form action="/search" method="get" role="search" class="mx-auto mt-8 flex max-w-md items-center gap-2 rounded-full border border-line bg-white p-1.5 shadow-card">
            <input type="search" name="q" aria-label="Search mockups" maxlength="80" placeholder="Search mockups" class="min-w-0 flex-1 bg-transparent px-4 py-2 focus:outline-none">
            <button class="btn-primary shrink-0">Search</button>
        </form>
        <a href="/mockups" class="btn-ghost mt-5">Browse all mockups</a>
    </div>
@endsection
