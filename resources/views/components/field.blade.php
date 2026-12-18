{{-- Pembungkus field: label + input (slot) + hint + error --}}
@props(['label', 'name', 'hint' => null, 'required' => false])
<div {{ $attributes }}>
    <label for="{{ $name }}" class="label">{{ $label }}@if($required)<span class="text-danger"> *</span>@endif</label>
    {{ $slot }}
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    <x-input-error :messages="$errors->get($name)" />
</div>
