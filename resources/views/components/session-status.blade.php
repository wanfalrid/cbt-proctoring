@props(['status'])
@php
    [$tone, $label] = match ($status) {
        'in_progress' => ['accent', 'Berlangsung'],
        'completed' => ['success', 'Selesai'],
        'flagged' => ['danger', 'Perlu ditinjau'],
        'abandoned' => ['neutral', 'Ditinggalkan'],
        default => ['neutral', $status ?? 'Belum mengerjakan'],
    };
@endphp
<x-badge :tone="$tone" :dot="$status === 'in_progress'">{{ $label }}</x-badge>
