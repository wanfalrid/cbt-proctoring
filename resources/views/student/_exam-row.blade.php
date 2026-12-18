{{-- Satu baris ujian untuk mahasiswa. Butuh $exam dan $status (status sesi atau null) --}}
@php
    $done = in_array($status, ['completed', 'flagged']);
    $avail = $exam->availability;
@endphp
<li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
    <div class="min-w-0 flex-1">
        <div class="font-medium">{{ $exam->title }}</div>
        <div class="mt-0.5 text-[13px] text-muted">
            @if (! empty($showCourse)){{ $exam->course?->name ?? 'Ujian umum' }}. @endif
            {{ $exam->questions_count ?? $exam->question_count }} soal, {{ $exam->duration_minutes }} menit.
            @if ($avail === 'upcoming')
                Dibuka {{ $exam->available_from->translatedFormat('l, d M Y H:i') }}
            @elseif ($avail === 'open')
                Ditutup {{ $exam->available_until->translatedFormat('d M Y H:i') }}
            @else
                Ditutup {{ $exam->available_until->translatedFormat('d M Y') }}
            @endif
        </div>
    </div>
    <div class="flex shrink-0 items-center gap-2">
        @if ($done)
            <x-session-status :status="$status" />
            @php $sid = $sessionId ?? auth()->user()->examSessions()->where('exam_id', $exam->id)->value('id'); @endphp
            <a href="{{ route('student.exams.result', $sid) }}" class="btn btn-sm btn-secondary">Lihat hasil</a>
        @elseif ($status === 'in_progress')
            <form method="POST" action="{{ route('student.exams.start', $exam) }}">@csrf
                <button type="submit" class="btn btn-sm btn-primary"><x-icon name="play" :size="14" /> Lanjutkan ujian</button>
            </form>
        @elseif ($avail === 'open')
            <a href="{{ route('student.exams.consent', $exam) }}" class="btn btn-sm btn-primary">Mulai ujian</a>
        @else
            <x-exam-availability :exam="$exam" />
        @endif
    </div>
</li>
