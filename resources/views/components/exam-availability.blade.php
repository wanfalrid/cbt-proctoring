@props(['exam'])
@php
    [$tone, $label] = match ($exam->availability) {
        'open' => ['success', 'Dibuka'],
        'upcoming' => ['accent', 'Akan datang'],
        'closed' => ['neutral', 'Ditutup'],
        default => ['warning', 'Draf'],
    };
@endphp
<x-badge :tone="$tone">{{ $label }}</x-badge>
