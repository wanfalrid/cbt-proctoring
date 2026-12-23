<x-app-layout title="Ujian">
    <x-page-header title="Ujian" :subtitle="auth()->user()->isAdmin() ? 'Semua ujian di LMS. Buka detail untuk mengelola soal atau pemantauan.' : 'Semua ujian yang Anda buat. Buka detail untuk mengelola soal atau pemantauan.'">
        <form method="POST" action="{{ route('supervisor.guided.store') }}">@csrf
            <button type="submit" class="btn btn-secondary"><x-icon name="chart" :size="16" /> Buat uji terpandu</button>
        </form>
        <a href="{{ route('supervisor.exams.create', array_filter(['course' => $courseId])) }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Buat ujian</a>
    </x-page-header>

    @if ($courses->isNotEmpty())
        <form method="GET" class="mb-4 flex items-center gap-2">
            <label for="course" class="text-sm text-muted">Kelas</label>
            <select id="course" name="course" class="input w-auto py-1.5 text-sm" onchange="this.form.submit()">
                <option value="">Semua</option>
                @foreach ($courses as $c)
                    <option value="{{ $c->id }}" @selected($courseId == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </form>
    @endif

    <div class="card overflow-hidden">
        @if ($exams->isEmpty())
            <x-empty-state icon="clipboard" title="Belum ada ujian" text="Mulai dengan menentukan jadwal dan aturan pengawasan, lalu tambahkan soal pilihan ganda.">
                <a href="{{ route('supervisor.exams.create') }}" class="btn btn-primary">Buat ujian</a>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Ujian</th><th>Jadwal</th><th class="text-right">Soal</th><th class="text-right">Sesi</th><th>Status</th><th class="w-40"></th></tr></thead>
                    <tbody>
                        @foreach ($exams as $exam)
                            <tr>
                                <td>
                                    <a href="{{ route('supervisor.exams.show', $exam) }}" class="font-medium hover:text-accent">{{ $exam->title }}</a>
                                    <div class="text-[13px] text-muted">{{ $exam->course?->name ?? 'Ujian umum' }}@if (auth()->user()->isAdmin()), {{ $exam->creator->name }}@endif</div>
                                </td>
                                <td class="text-[13px] text-muted">{{ $exam->available_from->translatedFormat('d M, H:i') }} s.d. {{ $exam->available_until->translatedFormat('d M Y, H:i') }}</td>
                                <td class="text-right tabular-nums">
                                    @if ($exam->questions_count === 0)
                                        <a href="{{ route('supervisor.exams.questions.create', $exam) }}" class="text-warning hover:underline">0, tambah</a>
                                    @else
                                        {{ $exam->questions_count }}
                                    @endif
                                </td>
                                <td class="text-right tabular-nums">{{ $exam->sessions_count }}</td>
                                <td><x-exam-availability :exam="$exam" /></td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('supervisor.monitor.exam', $exam) }}" class="btn btn-sm btn-secondary">Pantau</a>
                                    <a href="{{ route('supervisor.exams.edit', $exam) }}" class="btn btn-sm btn-ghost px-2" title="Ubah" aria-label="Ubah {{ $exam->title }}"><x-icon name="edit" :size="16" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $exams->links() }}</div>
        @endif
    </div>
</x-app-layout>
