<x-app-layout title="Beranda">
    <x-page-header title="Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }}" subtitle="Ujian yang perlu dikerjakan dan perkembangan nilai Anda semester ini." />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat label="Mata kuliah" :value="$stats['courses']" />
        <x-stat label="Ujian dibuka" :value="$stats['open_exams']" :tone="$stats['open_exams'] ? 'accent' : 'default'" />
        <x-stat label="Ujian selesai" :value="$stats['completed']" />
        <x-stat label="Rata-rata nilai" :value="$stats['completed'] ? str_replace('.', ',', $stats['average']) : '-'" />
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <section class="card self-start">
            <div class="card-header">
                <h2 class="section-title">Ujian mendatang</h2>
                <a href="{{ route('student.exams.available') }}" class="text-sm link">Semua ujian</a>
            </div>
            @if ($upcomingExams->isEmpty())
                <x-empty-state icon="check" title="Tidak ada ujian yang menunggu" text="Ujian baru dari dosen akan muncul di sini." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($upcomingExams as $exam)
                        @include('student._exam-row', ['status' => $sessions[$exam->id] ?? null, 'showCourse' => true])
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="space-y-6">
            <section class="card">
                <div class="card-header">
                    <h2 class="section-title">Mata kuliah saya</h2>
                    <a href="{{ route('student.courses.index') }}" class="text-sm link">Lihat semua</a>
                </div>
                @if ($courses->isEmpty())
                    <x-empty-state icon="book" title="Belum terdaftar di mata kuliah" text="Hubungi admin akademik atau dosen untuk didaftarkan." />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($courses as $c)
                            <li>
                                <a href="{{ route('student.courses.show', $c) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-paper/60">
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate font-medium">{{ $c->name }}</div>
                                        <div class="truncate text-[13px] text-muted">{{ $c->lecturer?->name ?? 'Dosen belum ditetapkan' }}</div>
                                    </div>
                                    <span class="text-[13px] text-muted tabular-nums">{{ $c->materials_count }} materi</span>
                                    <x-icon name="chevron-right" :size="16" class="text-faint" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="section-title">Hasil terbaru</h2>
                    <a href="{{ route('student.grades') }}" class="text-sm link">Nilai saya</a>
                </div>
                @if ($recentResults->isEmpty())
                    <p class="px-5 py-6 text-sm text-muted">Belum ada ujian yang selesai.</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($recentResults as $r)
                            <li>
                                <a href="{{ route('student.exams.result', $r) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-paper/60">
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate text-sm font-medium">{{ $r->exam->title }}</div>
                                        <div class="text-[13px] text-muted">{{ $r->ended_at?->translatedFormat('d M Y') }}</div>
                                    </div>
                                    <span class="text-lg font-semibold tabular-nums {{ $r->isPassed() ? 'text-ink' : 'text-danger' }}">{{ rtrim(rtrim(number_format($r->percentage_score, 1, ',', ''), '0'), ',') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
