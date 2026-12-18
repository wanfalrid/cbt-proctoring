@props(['label', 'value', 'hint' => null, 'tone' => 'default', 'id' => null])
@php
    $valueColor = [
        'default' => 'text-ink',
        'accent' => 'text-accent',
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
    ][$tone] ?? 'text-ink';
@endphp
<div {{ $attributes->merge(['class' => 'card px-5 py-4']) }}>
    <div class="text-sm text-muted">{{ $label }}</div>
    <div @if($id) id="{{ $id }}" @endif class="mt-1 text-[1.75rem] leading-none font-semibold tabular-nums {{ $valueColor }}">{{ $value }}</div>
    @if ($hint)
        <div class="mt-2 text-[13px] text-faint">{{ $hint }}</div>
    @endif
</div>
