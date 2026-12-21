@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Kembali'])
<div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-3 inline-flex items-center gap-1.5 text-sm font-medium text-muted hover:text-ink">
                <x-icon name="arrow-left" :size="16" /> {{ $backLabel }}
            </a>
        @endif
        @isset($eyebrow)
            <div class="mb-1.5 text-sm text-muted">{{ $eyebrow }}</div>
        @endisset
        <h1 class="page-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="prose-body mt-2">{{ $subtitle }}</p>
        @endif
    </div>
    @if (trim($slot))
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
