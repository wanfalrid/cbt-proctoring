@props(['icon' => 'layers', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-12 text-center']) }}>
    <div class="mb-4 flex size-11 items-center justify-center rounded-full bg-paper text-faint ring-1 ring-line">
        <x-icon :name="$icon" :size="20" />
    </div>
    <div class="font-semibold text-ink">{{ $title }}</div>
    @if ($text)
        <p class="mt-1 max-w-sm text-sm text-muted">{{ $text }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
