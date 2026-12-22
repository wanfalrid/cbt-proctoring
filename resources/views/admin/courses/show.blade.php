<x-app-layout :title="$course->name">
    <x-page-header :title="$course->name" :back="route('admin.courses.index')" back-label="Mata kuliah"
                   :subtitle="$course->description">
        <x-slot:eyebrow>{{ $course->code }}@if($course->semester), {{ $course->semester }}@endif</x-slot:eyebrow>
        <a href="{{ route('admin.courses.edit', $course) }}" class="btn btn-secondary"><x-icon name="edit" :size="16" /> Ubah</a>
        <a href="{{ route('lecturer.courses.show', $course) }}" class="btn btn-primary"><x-icon name="book" :size="16" /> Materi, ujian, dan nilai</a>
    </x-page-header>

    <dl class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="card px-5 py-4"><dt class="text-sm text-muted">Dosen pengampu</dt><dd class="mt-1 font-semibold">{{ $course->lecturer?->name ?? 'Belum ditetapkan' }}</dd></div>
        <div class="card px-5 py-4"><dt class="text-sm text-muted">Mahasiswa</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $course->students->count() }}</dd></div>
        <div class="card px-5 py-4"><dt class="text-sm text-muted">Materi</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $course->materials_count }}</dd></div>
        <div class="card px-5 py-4"><dt class="text-sm text-muted">Ujian</dt><dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $course->exams_count }}</dd></div>
    </dl>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <section class="card">
            <div class="card-header"><h2 class="section-title">Peserta mata kuliah</h2></div>
            @if ($course->students->isEmpty())
                <x-empty-state icon="users" title="Belum ada peserta" text="Pilih mahasiswa di panel samping untuk mendaftarkan mereka." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($course->students as $s)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-medium">{{ $s->name }}</div>
                                <div class="text-[13px] tabular-nums text-muted">{{ $s->student_id ?? $s->email }}</div>
                            </div>
                            <x-confirm-delete :action="route('admin.courses.unenroll', [$course, $s])" :message="'Keluarkan '.$s->name.' dari mata kuliah ini?'" label="Keluarkan" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card self-start" x-data="{ q: '' }">
            <div class="card-header"><h2 class="section-title">Daftarkan mahasiswa</h2></div>
            @if ($availableStudents->isEmpty())
                <p class="card-body text-sm text-muted">Semua mahasiswa sudah terdaftar di mata kuliah ini.</p>
            @else
                <form method="POST" action="{{ route('admin.courses.enroll', $course) }}">
                    @csrf
                    <div class="px-5 pt-4">
                        <input type="search" x-model="q" placeholder="Saring nama atau NIM" class="input" aria-label="Saring mahasiswa">
                    </div>
                    <div class="max-h-80 overflow-y-auto px-5 py-3">
                        @foreach ($availableStudents as $s)
                            <label class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-2 hover:bg-paper"
                                   x-show="q === '' || @js(strtolower($s->name.' '.$s->student_id)).includes(q.toLowerCase())">
                                <input type="checkbox" name="student_ids[]" value="{{ $s->id }}" class="checkbox">
                                <span class="text-sm">{{ $s->name }} <span class="tabular-nums text-muted">{{ $s->student_id }}</span></span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('student_ids')" class="px-5" />
                    <div class="border-t border-line px-5 py-4">
                        <button type="submit" class="btn btn-primary w-full">Daftarkan yang dipilih</button>
                    </div>
                </form>
            @endif
        </section>
    </div>
</x-app-layout>
