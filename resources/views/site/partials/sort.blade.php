@php $popular = request('sort') === 'popular'; @endphp
<div class="flex items-center gap-1 rounded-full border border-line bg-white/70 p-1 text-sm" data-seo-skip>
    <a href="{{ request()->url() }}" @class(['rounded-full px-3.5 py-1.5 transition', 'bg-ink text-paper' => ! $popular, 'text-ink-2 hover:text-ink' => $popular]) @if (! $popular) aria-current="true" @endif>Newest</a>
    <a href="{{ request()->url() }}?sort=popular" rel="nofollow" @class(['rounded-full px-3.5 py-1.5 transition', 'bg-ink text-paper' => $popular, 'text-ink-2 hover:text-ink' => ! $popular]) @if ($popular) aria-current="true" @endif>Popular</a>
</div>
