{{-- Tombol hapus dengan konfirmasi browser --}}
@props(['action', 'message' => 'Yakin ingin menghapus data ini?', 'label' => 'Hapus', 'iconOnly' => false])
<form method="POST" action="{{ $action }}" onsubmit="return confirm(@js($message))" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => $iconOnly ? 'btn btn-sm btn-danger-ghost px-2' : 'btn btn-sm btn-danger-ghost']) }} @if($iconOnly) aria-label="{{ $label }}" title="{{ $label }}" @endif>
        <x-icon name="trash" :size="16" />
        @unless($iconOnly) {{ $label }} @endunless
    </button>
</form>
