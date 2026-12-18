@php
    $passed = $session->isPassed();
    $limit = $session->exam->max_proctoring_score;
    $pct = rtrim(rtrim(number_format($session->percentage_score, 1, ',', ''), '0'), ',');
@endphp
<x-app-layout :title="'Hasil: '.$session->exam->title">
    <x-page-header :title="$session->exam->title" :back="$session->exam->course ? route('student.courses.show', $session->exam->course) : route('student.exams.available')" :back-label="$session->exam->course?->name ?? 'Ujian'">
        <x-slot:eyebrow>Hasil ujian</x-slot:eyebrow>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="card">
            <div class="grid gap-8 p-6 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-center sm:p-8">
                <div class="text-center sm:text-left">
                    <div class="text-sm text-muted">Nilai</div>
                    <div class="font-serif text-7xl leading-none font-semibold tabular-nums {{ $passed ? 'text-ink' : 'text-danger' }}">{{ $pct }}</div>
                    <div class="mt-2 text-sm text-muted tabular-nums">{{ $session->score }} dari {{ $session->total_points }} poin</div>
                </div>
                <div class="sm:border-l sm:border-line sm:pl-8">
                    @if ($passed)
                        <x-badge tone="success">Lulus</x-badge>
                        <p class="mt-3 text-muted">Nilai Anda memenuhi batas kelulusan {{ $session->exam->passing_score }}%.</p>
                    @else
                        <x-badge tone="danger">Belum lulus</x-badge>
                        <p class="mt-3 text-muted">Batas kelulusan ujian ini {{ $session->exam->passing_score }}%. Diskusikan hasil Anda dengan dosen pengampu.</p>
                    @endif
                    @if ($session->status === 'flagged')
                        <div class="mt-4 flex gap-3 rounded-md border border-danger/25 bg-danger-soft px-4 py-3 text-sm text-danger">
                            <x-icon name="alert" class="mt-0.5" />
                            <span>Skor pelanggaran Anda mencapai ambang {{ $limit }}. Sesi ini akan ditinjau dosen sebelum nilai ditetapkan.</span>
                        </div>
                    @endif
                </div>
            </div>
            <dl class="grid grid-cols-2 border-t border-line text-sm sm:grid-cols-4">
                <div class="border-r border-line px-6 py-4"><dt class="text-muted">Mulai</dt><dd class="mt-0.5 font-medium tabular-nums">{{ $session->started_at->format('H:i') }}</dd></div>
                <div class="border-line px-6 py-4 sm:border-r"><dt class="text-muted">Selesai</dt><dd class="mt-0.5 font-medium tabular-nums">{{ $session->ended_at?->format('H:i') ?? '-' }}</dd></div>
                <div class="border-t border-r border-line px-6 py-4 sm:border-t-0"><dt class="text-muted">Dijawab</dt><dd class="mt-0.5 font-medium tabular-nums">{{ count($session->answers ?? []) }} / {{ $session->exam->questions->count() }}</dd></div>
                <div class="border-t border-line px-6 py-4 sm:border-t-0"><dt class="text-muted">Tanggal</dt><dd class="mt-0.5 font-medium">{{ $session->ended_at?->translatedFormat('d M Y') ?? '-' }}</dd></div>
            </dl>
        </section>

        <section class="card self-start">
            <div class="card-header"><h2 class="section-title">Catatan pengawasan</h2></div>
            <div class="card-body">
                <div class="flex items-baseline justify-between">
                    <span class="text-sm text-muted">Skor pelanggaran</span>
                    <span class="text-xl font-semibold tabular-nums {{ $session->proctoring_score >= $limit ? 'text-danger' : '' }}">{{ $session->proctoring_score }} <span class="text-sm font-normal text-faint">/ {{ $limit }}</span></span>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-paper ring-1 ring-line">
                    <div class="h-full rounded-full {{ $session->proctoring_score >= $limit ? 'bg-danger' : ($session->proctoring_score >= $limit / 2 ? 'bg-[#d48806]' : 'bg-success') }}" style="width: {{ min(100, $limit ? $session->proctoring_score / $limit * 100 : 0) }}%"></div>
                </div>
                <p class="mt-3 text-[13px] text-muted">{{ $session->tab_switches }} kali pindah tab, {{ $session->suspicious_event_count }} kejadian tercatat.</p>
            </div>
            @if ($session->proctoringEvents->isNotEmpty())
                <ol class="max-h-72 divide-y divide-line overflow-y-auto border-t border-line">
                    @foreach ($session->proctoringEvents as $event)
                        <li class="flex items-center gap-3 px-5 py-2.5 text-sm">
                            <span class="w-14 shrink-0 text-[13px] tabular-nums text-muted">{{ $event->client_timestamp->format('H:i:s') }}</span>
                            <span class="min-w-0 flex-1">{{ $event->description }}</span>
                            @if ($event->score_delta > 0)<span class="font-semibold tabular-nums text-danger">+{{ $event->score_delta }}</span>@endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
</x-app-layout>
