<x-app-layout :title="$exam->title">
    <x-page-header :title="$exam->title" :subtitle="$exam->description" :back="route('supervisor.exams.index')" back-label="Ujian">
        <x-slot:eyebrow>{{ $exam->course?->name ?? 'Ujian umum' }}</x-slot:eyebrow>
        @if ($exam->is_guided_test)
            <a href="{{ route('supervisor.guided.results', $exam) }}" class="btn btn-secondary"><x-icon name="chart" :size="16" /> Hasil uji</a>
        @endif
        <a href="{{ route('supervisor.exams.edit', $exam) }}" class="btn btn-secondary"><x-icon name="edit" :size="16" /> Ubah</a>
        <a href="{{ route('supervisor.monitor.exam', $exam) }}" class="btn btn-primary"><x-icon name="monitor" :size="16" /> Pantau</a>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="card">
            <div class="card-header">
                <h2 class="section-title">Soal <span class="font-normal text-faint tabular-nums">{{ $exam->questions->count() }}</span></h2>
                <a href="{{ route('supervisor.exams.questions.create', $exam) }}" class="btn btn-sm btn-secondary"><x-icon name="plus" :size="16" /> Kelola soal</a>
            </div>
            @if ($exam->questions->isEmpty())
                <x-empty-state icon="clipboard" title="Belum ada soal" text="Ujian tanpa soal tidak bisa dikerjakan mahasiswa.">
                    <a href="{{ route('supervisor.exams.questions.create', $exam) }}" class="btn btn-primary">Tambah soal</a>
                </x-empty-state>
            @else
                @include('supervisor.exams._question-list')
            @endif
        </section>

        <aside class="space-y-4 self-start">
            <div class="card">
                <dl class="divide-y divide-line text-sm">
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">Status</dt><dd><x-exam-availability :exam="$exam" /></dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">Dibuka</dt><dd class="text-right">{{ $exam->available_from->translatedFormat('d M Y, H:i') }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">Ditutup</dt><dd class="text-right">{{ $exam->available_until->translatedFormat('d M Y, H:i') }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">Durasi</dt><dd>{{ $exam->duration_minutes }} menit</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">Total poin</dt><dd class="tabular-nums">{{ $exam->questions->sum('points') }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">Nilai lulus</dt><dd class="tabular-nums">{{ $exam->passing_score }}%</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">Batas skor pelanggaran</dt><dd class="tabular-nums">{{ $exam->max_proctoring_score }}</dd></div>
                    <div class="px-5 py-3">
                        <dt class="text-muted">Bobot pelanggaran</dt>
                        <dd class="mt-1 space-y-1">
                            @foreach ($exam->scoreWeights() as $type => $weight)
                                <div class="flex justify-between gap-4"><span>{{ \App\Models\ProctoringEvent::WEIGHTED_TYPES[$type] }}</span><span class="tabular-nums">{{ $weight }}</span></div>
                            @endforeach
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">Acak soal</dt><dd>{{ $exam->shuffle_questions ? 'Ya' : 'Tidak' }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-3"><dt class="text-muted">Acak pilihan</dt><dd>{{ $exam->shuffle_options ? 'Ya' : 'Tidak' }}</dd></div>
                </dl>
            </div>
            <x-confirm-delete :action="route('supervisor.exams.destroy', $exam)" message="Hapus ujian ini beserta seluruh soal dan riwayat sesinya?" label="Hapus ujian" class="w-full justify-center" />
        </aside>
    </div>
</x-app-layout>
