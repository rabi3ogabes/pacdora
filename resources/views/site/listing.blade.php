@extends('site.layout')

@section('content')
    <div class="container-site pt-8">
        <x-breadcrumbs :items="$seo->breadcrumbs" />
        <header class="mt-8 flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <h1 class="font-display text-4xl font-medium tracking-tight sm:text-5xl">{{ $heading }}</h1>
                <p class="mt-4 text-lg text-ink-2">{{ $intro }}</p>
            </div>
            @include('site.partials.sort')
        </header>
        @if ($categories->isNotEmpty())
            <div class="mt-7 flex flex-wrap gap-2">
                @foreach ($categories as $c)
                    <a href="{{ $c->publicPath() }}" class="chip">{{ $c->name }}</a>
                @endforeach
            </div>
        @endif
        <div class="mt-10">@include('site.partials.grid')</div>
    </div>
@endsection
