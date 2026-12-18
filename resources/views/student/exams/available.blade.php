@php
    $groups = [
        'open' => ['Dibuka sekarang', $exams->filter(fn ($e) => $e->availability === 'open' && ! in_array($userSessions[$e->id] ?? null, ['completed', 'flagged']))],
        'upcoming' => ['Akan datang', $exams->where('availability', 'upcoming')],
        'done' => ['Sudah dikerjakan', $exams->filter(fn ($e) => in_array($userSessions[$e->id] ?? null, ['completed', 'flagged']))],
    ];
@endphp
<x-app-layout title="Ujian">
    <x-page-header title="Ujian" subtitle="Ujian dari mata kuliah yang Anda ikuti. Setiap ujian hanya bisa dikerjakan satu kali." />

    @if ($exams->isEmpty())
        <div class="card"><x-empty-state icon="clipboard" title="Belum ada ujian" text="Ujian dari dosen pengampu akan muncul di sini sesuai jadwalnya." /></div>
    @else
        <div class="space-y-8">
            @foreach ($groups as $key => [$label, $list])
                @continue($list->isEmpty())
                <section>
                    <h2 class="section-title mb-3">{{ $label }} <span class="font-normal text-faint tabular-nums">{{ $list->count() }}</span></h2>
                    <ul class="card divide-y divide-line">
                        @foreach ($list as $exam)
                            @include('student._exam-row', ['status' => $userSessions[$exam->id] ?? null, 'showCourse' => true])
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
</x-app-layout>
