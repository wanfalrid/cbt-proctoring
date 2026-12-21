<x-app-layout title="Mata kuliah">
    <x-page-header title="Mata kuliah yang Anda ampu" subtitle="Unggah materi, susun ujian, dan lihat rekap nilai per kelas." />

    @if ($courses->isEmpty())
        <div class="card">
            <x-empty-state icon="book" title="Belum ada mata kuliah" text="Admin akademik belum menetapkan Anda sebagai dosen pengampu mata kuliah mana pun." />
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($courses as $c)
                <a href="{{ route('lecturer.courses.show', $c) }}" class="card flex flex-col p-5 transition-colors hover:border-accent">
                    <div class="text-sm text-muted">{{ $c->code }}@if($c->semester), {{ $c->semester }}@endif</div>
                    <div class="mt-1 font-serif text-xl font-semibold">{{ $c->name }}</div>
                    @if ($c->description)<p class="mt-2 line-clamp-2 text-sm text-muted">{{ $c->description }}</p>@endif
                    <div class="mt-auto flex gap-5 border-t border-line pt-4 text-[13px] text-muted">
                        <span><span class="font-semibold text-ink tabular-nums">{{ $c->students_count }}</span> mahasiswa</span>
                        <span><span class="font-semibold text-ink tabular-nums">{{ $c->materials_count }}</span> materi</span>
                        <span><span class="font-semibold text-ink tabular-nums">{{ $c->exams_count }}</span> ujian</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-app-layout>
