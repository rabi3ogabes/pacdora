@extends('site.layout')

@section('content')
    <div class="container-site pt-12">
        <h1 class="font-display text-4xl font-medium tracking-tight">
            @if ($term !== '') Results for “{{ $term }}” @else Search the library @endif
        </h1>
        <form action="/search" method="get" role="search" class="mt-6 flex max-w-xl items-center gap-2 rounded-full border border-line bg-white p-1.5 shadow-card focus-within:border-ink">
            <label for="search-q" class="sr-only">Search mockups</label>
            <input id="search-q" type="search" name="q" value="{{ $term }}" maxlength="80" autofocus placeholder="Search by format, product or style" class="min-w-0 flex-1 bg-transparent px-4 py-2 focus:outline-none">
            <button class="btn-primary shrink-0">Search</button>
        </form>
        @if ($term !== '')
            <p class="mt-5 text-sm text-ink-3">{{ number_format($mockups->total()) }} {{ Str::plural('result', $mockups->total()) }}</p>
            <div class="mt-8">@include('site.partials.grid', ['emptyTitle' => 'No mockups matched', 'emptyText' => 'Try a broader term such as “box”, “bottle” or “pouch”.'])</div>
        @endif
    </div>
@endsection
