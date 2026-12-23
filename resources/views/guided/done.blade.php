<x-guided-layout title="Terima kasih">
    <div class="card mx-auto mt-8 max-w-lg p-8 text-center">
        <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-success-soft text-success"><x-icon name="check" :size="28" /></span>
        <h1 class="mt-5 font-serif text-2xl font-semibold">Terima kasih sudah membantu</h1>
        <p class="mt-3 text-muted">Pengujian di laptop ini sudah berakhir dan kamera dimatikan.</p>
        @if ($code)
            <p class="mt-5 text-sm text-muted">Kode Anda</p>
            <p class="font-serif text-4xl font-semibold tabular-nums">{{ $code }}</p>
            <p class="mt-2 text-sm text-muted">Sebutkan kode ini kalau Anda ingin data Anda dihapus.</p>
        @endif
        @if ($exam->isAvailable())
            <a href="{{ route('guided.show', $exam->guided_token) }}" class="btn btn-secondary mt-7">Mulai untuk peserta berikutnya</a>
        @endif
    </div>
</x-guided-layout>
