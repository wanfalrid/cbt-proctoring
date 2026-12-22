<x-app-layout :title="$course->name">
    <x-page-header :title="$course->name" :subtitle="$course->description" :back="auth()->user()->isAdmin() ? route('admin.courses.show', $course) : route('lecturer.courses.index')" :back-label="auth()->user()->isAdmin() ? 'Detail mata kuliah' : 'Mata kuliah'">
        <x-slot:eyebrow>{{ $course->code }}@if($course->semester), {{ $course->semester }}@endif</x-slot:eyebrow>
        <a href="{{ route('supervisor.exams.create', ['course' => $course->id]) }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Buat ujian</a>
    </x-page-header>

    @php
        $tabs = [
            'materi' => ['Materi', $course->materials_count],
            'ujian' => ['Ujian', $course->exams_count],
            'mahasiswa' => ['Mahasiswa', $course->students_count],
            'nilai' => ['Rekap nilai', null],
        ];
    @endphp
    <nav class="mb-6 flex gap-6 overflow-x-auto border-b border-line" aria-label="Bagian mata kuliah">
        @foreach ($tabs as $key => [$label, $count])
            <a href="{{ route('lecturer.courses.show', [$course, 'tab' => $key]) }}" @class(['tab', 'is-active' => $tab === $key])>
                {{ $label }} @if(! is_null($count))<span class="ml-1 tabular-nums text-faint">{{ $count }}</span>@endif
            </a>
        @endforeach
    </nav>

    @if ($tab === 'materi')
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <section class="card self-start">
                @if ($course->materials->isEmpty())
                    <x-empty-state icon="file" title="Belum ada materi" text="Unggah modul, slide, atau tautan bacaan untuk mahasiswa di formulir samping." />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($course->materials as $m)
                            <li class="flex gap-4 px-5 py-4">
                                <div class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-md bg-accent-soft text-accent">
                                    <x-icon :name="$m->file_path ? 'file' : ($m->link_url ? 'link' : 'book')" :size="18" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="font-medium">{{ $m->title }}</div>
                                    @if ($m->description)<p class="mt-0.5 text-sm text-muted">{{ $m->description }}</p>@endif
                                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px]">
                                        @if ($m->file_path)
                                            <a href="{{ route('materials.download', $m) }}" class="link inline-flex items-center gap-1"><x-icon name="download" :size="14" /> {{ $m->file_name }}</a>
                                            <span class="text-faint">{{ $m->readable_size }}</span>
                                        @endif
                                        @if ($m->link_url)
                                            <a href="{{ $m->link_url }}" target="_blank" rel="noopener" class="link inline-flex items-center gap-1"><x-icon name="link" :size="14" /> Buka tautan</a>
                                        @endif
                                        <span class="text-faint">Diunggah {{ $m->created_at->translatedFormat('d M Y') }}</span>
                                    </div>
                                </div>
                                <x-confirm-delete :action="route('lecturer.materials.destroy', [$course, $m])" :message="'Hapus materi '.$m->title.'?'" label="Hapus materi" icon-only />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <form method="POST" action="{{ route('lecturer.materials.store', $course) }}" enctype="multipart/form-data" class="card self-start">
                @csrf
                <div class="card-header"><h2 class="section-title">Unggah materi</h2></div>
                <div class="card-body space-y-4">
                    <x-field label="Judul" name="title" required>
                        <x-text-input id="title" name="title" :value="old('title')" required placeholder="Pertemuan 3: Normalisasi" />
                    </x-field>
                    <x-field label="Deskripsi" name="description">
                        <textarea id="description" name="description" rows="3" class="input">{{ old('description') }}</textarea>
                    </x-field>
                    <x-field label="Berkas" name="file" hint="PDF, Word, PowerPoint, Excel, ZIP, atau gambar. Maks. 20 MB.">
                        <input id="file" type="file" name="file" class="block w-full text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-accent-soft file:px-3 file:py-2 file:text-sm file:font-semibold file:text-accent hover:file:bg-accent/15">
                    </x-field>
                    <x-field label="Tautan (opsional)" name="link_url">
                        <x-text-input id="link_url" type="url" name="link_url" :value="old('link_url')" placeholder="https://" />
                    </x-field>
                </div>
                <div class="border-t border-line px-5 py-4">
                    <button type="submit" class="btn btn-primary w-full"><x-icon name="upload" :size="16" /> Unggah materi</button>
                </div>
            </form>
        </div>

    @elseif ($tab === 'ujian')
        <section class="card">
            @if ($exams->isEmpty())
                <x-empty-state icon="clipboard" title="Belum ada ujian di mata kuliah ini" text="Ujian yang dibuat di sini hanya bisa dikerjakan mahasiswa peserta mata kuliah.">
                    <a href="{{ route('supervisor.exams.create', ['course' => $course->id]) }}" class="btn btn-primary">Buat ujian</a>
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Ujian</th><th>Jadwal</th><th class="text-right">Soal</th><th class="text-right">Sesi</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($exams as $exam)
                                <tr>
                                    <td><a href="{{ route('supervisor.exams.show', $exam) }}" class="font-medium hover:text-accent">{{ $exam->title }}</a><div class="text-[13px] text-muted">{{ $exam->duration_minutes }} menit</div></td>
                                    <td class="text-[13px] text-muted">{{ $exam->available_from->translatedFormat('d M Y, H:i') }}<br>s.d. {{ $exam->available_until->translatedFormat('d M Y, H:i') }}</td>
                                    <td class="text-right tabular-nums">{{ $exam->questions_count }}</td>
                                    <td class="text-right tabular-nums">{{ $exam->sessions_count }}</td>
                                    <td><x-exam-availability :exam="$exam" /></td>
                                    <td class="text-right"><a href="{{ route('supervisor.monitor.exam', $exam) }}" class="btn btn-sm btn-secondary">Pantau</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

    @elseif ($tab === 'mahasiswa')
        <section class="card">
            @if ($course->students->isEmpty())
                <x-empty-state icon="users" title="Belum ada mahasiswa" text="Peserta mata kuliah didaftarkan oleh admin akademik." />
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th class="w-12">No</th><th>Nama</th><th>NIM</th><th>Email</th></tr></thead>
                        <tbody>
                            @foreach ($course->students as $i => $s)
                                <tr>
                                    <td class="tabular-nums text-muted">{{ $i + 1 }}</td>
                                    <td class="font-medium">{{ $s->name }}</td>
                                    <td class="tabular-nums">{{ $s->student_id ?? '-' }}</td>
                                    <td class="text-muted">{{ $s->email }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

    @else
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="section-title">Rekap nilai</h2>
                    <p class="text-[13px] text-muted">Nilai dalam persen. Angka kecil di bawahnya adalah skor pelanggaran pengawasan.</p>
                </div>
                @if ($exams->isNotEmpty() && $course->students->isNotEmpty())
                    <a href="{{ route('lecturer.courses.grades.export', $course) }}" class="btn btn-secondary btn-sm"><x-icon name="download" :size="16" /> Unduh CSV</a>
                @endif
            </div>
            @if ($exams->isEmpty() || $course->students->isEmpty())
                <x-empty-state icon="chart" title="Rekap belum tersedia" text="Rekap muncul setelah mata kuliah memiliki ujian dan peserta." />
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th class="sticky left-0 z-10 !bg-paper">Mahasiswa</th>
                                @foreach ($exams as $exam)
                                    <th class="min-w-36 text-right"><a href="{{ route('supervisor.monitor.exam', $exam) }}" class="hover:text-accent">{{ $exam->title }}</a><div class="font-normal text-faint">lulus ≥ {{ $exam->passing_score }}</div></th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($course->students as $s)
                                <tr>
                                    <td class="sticky left-0 z-10 bg-surface"><div class="font-medium">{{ $s->name }}</div><div class="text-[13px] tabular-nums text-muted">{{ $s->student_id }}</div></td>
                                    @foreach ($exams as $exam)
                                        @php $g = $grades[$s->id][$exam->id] ?? null; @endphp
                                        <td class="text-right tabular-nums">
                                            @if (! $g)
                                                <span class="text-faint">Belum</span>
                                            @elseif ($g->status === 'in_progress')
                                                <x-badge tone="accent" dot>Mengerjakan</x-badge>
                                            @else
                                                <a href="{{ route('supervisor.monitor.session', $g) }}" class="font-semibold {{ $g->isPassed() ? 'text-ink' : 'text-danger' }} hover:underline">{{ rtrim(rtrim(number_format($g->percentage_score, 1, ',', ''), '0'), ',') }}</a>
                                                <div class="text-[12px] {{ $g->status === 'flagged' ? 'text-danger' : 'text-faint' }}">
                                                    {{ $g->status === 'flagged' ? 'Ditandai, ' : '' }}skor {{ $g->proctoring_score }}
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
</x-app-layout>
