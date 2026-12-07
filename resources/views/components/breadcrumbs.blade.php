@props(['items'])
<nav aria-label="Breadcrumb" class="text-sm text-ink-3">
    <ol class="flex flex-wrap items-center gap-x-2 gap-y-1">
        @foreach ($items as $i => [$name, $path])
            <li class="flex items-center gap-2">
                @if ($i > 0)<span aria-hidden="true" class="text-line">/</span>@endif
                @if ($loop->last)
                    <span aria-current="page" class="text-ink-2">{{ $name }}</span>
                @else
                    <a href="{{ $path }}" class="transition hover:text-ink">{{ $name }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
