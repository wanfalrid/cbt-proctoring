<x-app-layout title="Beranda dosen">
    <x-page-header title="Selamat datang, {{ \Illuminate\Support\Str::before(auth()->user()->name, ',') }}" subtitle="Pantau ujian yang sedang berlangsung dan kelola mata kuliah yang Anda ampu.">
        <a href="{{ route('supervisor.exams.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Buat ujian</a>
    </x-page-header>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat label="Mata kuliah diampu" :value="$stats['courses']" :hint="$stats['students'].' mahasiswa terdaftar'" />
        <x-stat label="Ujian dibuat" :value="$stats['total_exams']" />
        <x-stat label="Sesi berlangsung" :value="$stats['active_sessions']" tone="accent" />
        <x-stat label="Ditandai hari ini" :value="$stats['flagged_today']" :tone="$stats['flagged_today'] ? 'danger' : 'default'" hint="Skor pelanggaran melewati ambang" />
    </div>

    <section class="card mt-8">
        <div class="card-header">
            <h2 class="section-title">Sesi ujian berlangsung</h2>
            @if ($activeSessions->isNotEmpty())<x-badge tone="accent" dot>{{ $activeSessions->count() }} mahasiswa</x-badge>@endif
        </div>
        @if ($activeSessions->isEmpty())
            <x-empty-state icon="monitor" title="Tidak ada ujian yang sedang dikerjakan" text="Sesi akan muncul di sini begitu mahasiswa mulai mengerjakan ujian Anda." />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Mahasiswa</th><th>Ujian</th><th>Mulai</th><th class="text-right">Skor pelanggaran</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($activeSessions as $s)
                            @php $limit = $s->exam->max_proctoring_score; $ratio = $limit ? $s->proctoring_score / $limit : 0; @endphp
                            <tr>
                                <td><div class="font-medium">{{ $s->user->name }}</div><div class="text-[13px] tabular-nums text-muted">{{ $s->user->student_id }}</div></td>
                                <td>{{ $s->exam->title }}</td>
                                <td class="tabular-nums text-muted">{{ $s->started_at->format('H:i') }}</td>
                                <td class="text-right tabular-nums font-semibold {{ $ratio >= 1 ? 'text-danger' : ($ratio >= .5 ? 'text-warning' : 'text-ink') }}">{{ $s->proctoring_score }} <span class="font-normal text-faint">/ {{ $limit }}</span></td>
                                <td class="text-right"><a href="{{ route('supervisor.monitor.session', $s) }}" class="btn btn-sm btn-secondary">Pantau</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="card">
            <div class="card-header">
                <h2 class="section-title">Mata kuliah Anda</h2>
                <a href="{{ route('lecturer.courses.index') }}" class="text-sm link">Lihat semua</a>
            </div>
            @if ($courses->isEmpty())
                <x-empty-state icon="book" title="Belum ada mata kuliah" text="Admin akademik akan menetapkan Anda sebagai dosen pengampu." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($courses as $c)
                        <li>
                            <a href="{{ route('lecturer.courses.show', $c) }}" class="flex items-center gap-4 px-5 py-3.5 hover:bg-paper/60">
                                <div class="min-w-0 flex-1">
                                    <div class="font-medium">{{ $c->name }}</div>
                                    <div class="text-[13px] text-muted">{{ $c->code }}</div>
                                </div>
                                <div class="hidden gap-5 text-right text-[13px] text-muted sm:flex">
                                    <span><span class="font-semibold text-ink tabular-nums">{{ $c->students_count }}</span> mahasiswa</span>
                                    <span><span class="font-semibold text-ink tabular-nums">{{ $c->materials_count }}</span> materi</span>
                                    <span><span class="font-semibold text-ink tabular-nums">{{ $c->exams_count }}</span> ujian</span>
                                </div>
                                <x-icon name="chevron-right" :size="16" class="text-faint" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="section-title">Ujian terbaru</h2>
                <a href="{{ route('supervisor.exams.index') }}" class="text-sm link">Kelola ujian</a>
            </div>
            @if ($exams->isEmpty())
                <x-empty-state icon="clipboard" title="Belum ada ujian" text="Buat ujian pilihan ganda dan hubungkan ke salah satu mata kuliah Anda.">
                    <a href="{{ route('supervisor.exams.create') }}" class="btn btn-primary">Buat ujian</a>
                </x-empty-state>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($exams->take(6) as $exam)
                        <li class="flex items-center gap-4 px-5 py-3.5">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('supervisor.exams.show', $exam) }}" class="font-medium hover:text-accent">{{ $exam->title }}</a>
                                <div class="text-[13px] text-muted">{{ $exam->course?->name ?? 'Ujian umum' }}, {{ $exam->questions_count }} soal</div>
                            </div>
                            @if ($exam->flagged_sessions_count)<x-badge tone="danger">{{ $exam->flagged_sessions_count }} ditandai</x-badge>@endif
                            <x-exam-availability :exam="$exam" />
                            <a href="{{ route('supervisor.monitor.exam', $exam) }}" class="btn btn-sm btn-ghost px-2" title="Pantau" aria-label="Pantau {{ $exam->title }}"><x-icon name="monitor" :size="16" /></a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-app-layout>
