@php
    $messages = collect([
        'success' => ['success', 'check'],
        'error' => ['danger', 'alert'],
        'info' => ['accent', 'info'],
        'status' => ['accent', 'info'],
    ])->filter(fn ($v, $key) => session()->has($key) && is_string(session($key)) && session($key) !== 'profile-updated' && session($key) !== 'password-updated');
    $tones = [
        'success' => 'border-success/25 bg-success-soft text-success',
        'danger' => 'border-danger/25 bg-danger-soft text-danger',
        'accent' => 'border-accent/20 bg-accent-soft text-accent',
    ];
@endphp
@foreach ($messages as $key => [$tone, $icon])
    <div x-data="{ show: true }" x-show="show" role="status"
         class="mb-6 flex items-start gap-3 rounded-lg border px-4 py-3 text-sm {{ $tones[$tone] }}">
        <x-icon :name="$icon" class="mt-0.5" />
        <div class="flex-1 font-medium">{{ session($key) }}</div>
        <button type="button" @click="show = false" class="opacity-60 hover:opacity-100" aria-label="Tutup pesan">
            <x-icon name="x" :size="16" />
        </button>
    </div>
@endforeach
