@if ($mockups->isEmpty())
    <div class="rounded-3xl border border-dashed border-line bg-white/50 px-6 py-20 text-center">
        <p class="font-display text-2xl">{{ $emptyTitle ?? 'Nothing here yet' }}</p>
        <p class="mx-auto mt-2 max-w-md text-ink-3">{{ $emptyText ?? 'New mockups are added regularly. Browse the full library in the meantime.' }}</p>
        <a href="/mockups" class="btn-primary mt-6">Browse all mockups</a>
    </div>
@else
    <div class="grid grid-cols-2 gap-x-5 gap-y-9 md:grid-cols-3 xl:grid-cols-4">
        @foreach ($mockups as $mockup)
            <x-mockup-card :mockup="$mockup" :eager="$loop->index < 4" :heading="$cardHeading ?? 'h2'" />
        @endforeach
    </div>
    @if ($mockups instanceof \Illuminate\Contracts\Pagination\Paginator)
        {{ $mockups->links('site.partials.pagination') }}
    @endif
@endif
