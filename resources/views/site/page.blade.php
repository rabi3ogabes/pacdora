@extends('site.layout')
@php use App\Support\Markdown; @endphp

@section('content')
    <article class="container-site max-w-3xl pt-8">
        <x-breadcrumbs :items="$seo->breadcrumbs" />
        <h1 class="mt-8 font-display text-4xl font-medium tracking-tight sm:text-5xl">{{ $page->title }}</h1>
        <div class="prose-site mt-8">{{ Markdown::render($page->content) }}</div>
        <p class="mt-12 border-t border-line pt-6 text-sm text-ink-3">Looking for something specific? <a href="/mockups" class="text-ink underline decoration-gold underline-offset-4">Browse all mockups</a> or <a href="/" class="text-ink underline decoration-gold underline-offset-4">return home</a>.</p>
    </article>
@endsection
