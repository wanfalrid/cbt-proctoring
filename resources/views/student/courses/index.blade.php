<x-app-layout title="Mata kuliah">
    <x-page-header title="Mata kuliah saya" subtitle="Kelas yang Anda ikuti semester ini." />
    @if ($courses->isEmpty())
        <div class="card"><x-empty-state icon="book" title="Belum terdaftar di mata kuliah" text="Hubungi admin akademik atau dosen pengampu agar Anda didaftarkan." /></div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($courses as $c)
                <a href="{{ route('student.courses.show', $c) }}" class="card flex flex-col p-5 transition-colors hover:border-accent">
                    <div class="text-sm text-muted">{{ $c->code }}</div>
                    <div class="mt-1 font-serif text-xl font-semibold">{{ $c->name }}</div>
                    <div class="mt-1 text-sm text-muted">{{ $c->lecturer?->name ?? 'Dosen belum ditetapkan' }}</div>
                    <div class="mt-5 flex gap-5 border-t border-line pt-4 text-[13px] text-muted">
                        <span><span class="font-semibold text-ink tabular-nums">{{ $c->materials_count }}</span> materi</span>
                        <span><span class="font-semibold text-ink tabular-nums">{{ $c->exams_count }}</span> ujian</span>
                        <span><span class="font-semibold text-ink tabular-nums">{{ $c->students_count }}</span> peserta</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-app-layout>
