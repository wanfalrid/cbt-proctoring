@php
    $limit = $session->exam->max_proctoring_score;
    $eventLabels = [
        'face_missing' => 'Wajah tidak terlihat', 'multi_face' => 'Lebih dari satu wajah', 'look_away' => 'Menoleh',
        'look_down' => 'Menunduk', 'tab_switch' => 'Pindah tab', 'window_blur' => 'Keluar jendela',
        'session_start' => 'Pengawasan dimulai', 'session_end' => 'Pengawasan berakhir', 'camera_error' => 'Kamera bermasalah',
        'connection_lost' => 'Koneksi terputus', 'connection_restored' => 'Koneksi pulih',
    ];
    // Grafik yaw/pitch
    $W = 900; $H = 220; $range = 60;
    $n = max(1, $series->count() - 1);
    $y = fn ($deg) => round($H / 2 - max(-$range, min($range, (float) $deg)) / $range * ($H / 2 - 8), 1);
    $line = fn ($key) => $series->map(fn ($p, $i) => round($i / $n * $W, 1).','.$y($p->$key ?? 0))->implode(' ');
@endphp
<x-app-layout :title="'Sesi '.$session->user->name">
    <x-page-header :title="$session->user->name" :back="route('supervisor.monitor.exam', $session->exam)" back-label="Pemantauan ujian">
        <x-slot:eyebrow>{{ $session->exam->title }}@if($session->user->student_id), NIM {{ $session->user->student_id }}@endif</x-slot:eyebrow>
        <a href="{{ route('supervisor.monitor.session.export', $session) }}" class="btn btn-secondary"><x-icon name="download" :size="16" /> Unduh log CSV</a>
    </x-page-header>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="card px-5 py-4">
            <div class="text-sm text-muted">Status</div>
            <div class="mt-2"><x-session-status :status="$session->status" /></div>
        </div>
        <x-stat label="Skor pelanggaran" :value="$session->proctoring_score.' / '.$limit" :tone="$session->proctoring_score >= $limit ? 'danger' : ($session->proctoring_score >= $limit / 2 ? 'warning' : 'default')" />
        <x-stat label="Nilai ujian" :value="$session->status === 'in_progress' ? '-' : rtrim(rtrim(number_format($session->percentage_score, 1, ',', ''), '0'), ',')" :hint="$session->status === 'in_progress' ? 'Belum dikumpulkan' : $session->score.' dari '.$session->total_points.' poin'" />
        <x-stat label="Wajah terlihat" :value="str_replace('.', ',', $stats['face_present_rate']).'%'" :hint="number_format($stats['total_logs']).' catatan log'" />
        <x-stat label="Pelanggaran" :value="$stats['violation_events']" :hint="$session->tab_switches.' kali pindah tab'" />
    </div>

    <section class="card mt-8">
        <div class="card-header">
            <div>
                <h2 class="section-title">Arah kepala selama ujian</h2>
                <p class="text-[13px] text-muted">Area berwarna adalah batas normal: yaw ±25°, pitch ±20°. Garis yang keluar dari area itu terlalu lama akan tercatat sebagai pelanggaran.</p>
            </div>
            <div class="hidden shrink-0 items-center gap-4 text-[13px] sm:flex">
                <span class="flex items-center gap-1.5"><span class="h-0.5 w-4 bg-accent"></span> Yaw</span>
                <span class="flex items-center gap-1.5"><span class="h-0.5 w-4 bg-[#d48806]"></span> Pitch</span>
            </div>
        </div>
        <div class="card-body">
            @if ($series->count() < 2)
                <p class="py-8 text-center text-sm text-muted">Belum cukup data log untuk menggambar grafik.</p>
            @else
                <div class="flex gap-3">
                    <div class="flex flex-col justify-between py-1 text-right text-[12px] tabular-nums text-faint"><span>+60°</span><span>0°</span><span>−60°</span></div>
                    <svg viewBox="0 0 {{ $W }} {{ $H }}" preserveAspectRatio="none" class="h-56 w-full" role="img" aria-label="Grafik yaw dan pitch terhadap waktu">
                        <rect x="0" y="{{ $y(25) }}" width="{{ $W }}" height="{{ $y(-25) - $y(25) }}" fill="#EAF0F8" />
                        <rect x="0" y="{{ $y(20) }}" width="{{ $W }}" height="{{ $y(-20) - $y(20) }}" fill="#1F4E8C" opacity=".05" />
                        <line x1="0" x2="{{ $W }}" y1="{{ $H / 2 }}" y2="{{ $H / 2 }}" stroke="#CDD2DA" stroke-dasharray="4 4" vector-effect="non-scaling-stroke" />
                        @foreach ($series as $i => $p)
                            @if (! $p->face_present)
                                <rect x="{{ round($i / $n * $W, 1) }}" y="0" width="{{ max(1, round($W / $n, 1)) }}" height="{{ $H }}" fill="#B42318" opacity=".08" />
                            @endif
                        @endforeach
                        <polyline points="{{ $line('pitch') }}" fill="none" stroke="#d48806" stroke-width="1.5" vector-effect="non-scaling-stroke" stroke-linejoin="round" />
                        <polyline points="{{ $line('yaw') }}" fill="none" stroke="#1F4E8C" stroke-width="1.6" vector-effect="non-scaling-stroke" stroke-linejoin="round" />
                    </svg>
                </div>
                <div class="mt-2 flex justify-between pl-12 text-[12px] tabular-nums text-faint">
                    <span>{{ $series->first()->client_timestamp->format('H:i:s') }}</span>
                    <span>Blok merah muda: wajah tidak terdeteksi</span>
                    <span>{{ $series->last()->client_timestamp->format('H:i:s') }}</span>
                </div>
            @endif
        </div>
    </section>

    <div class="mt-8 grid gap-6 xl:grid-cols-[22rem_minmax(0,1fr)]">
        <div class="space-y-6">
            <section class="card">
                <div class="card-header"><h2 class="section-title">Rincian sesi</h2></div>
                <dl class="divide-y divide-line text-sm">
                    <div class="flex justify-between gap-4 px-5 py-2.5"><dt class="text-muted">Mulai</dt><dd class="tabular-nums">{{ $session->started_at->translatedFormat('d M Y, H:i:s') }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-2.5"><dt class="text-muted">Selesai</dt><dd class="tabular-nums">{{ $session->ended_at?->translatedFormat('H:i:s') ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-2.5"><dt class="text-muted">Soal dijawab</dt><dd class="tabular-nums">{{ count($session->answers ?? []) }} / {{ $session->exam->questions->count() }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-2.5"><dt class="text-muted">Rata-rata yaw</dt><dd class="tabular-nums">{{ number_format($stats['avg_yaw'] ?? 0, 1, ',', '') }}°</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-2.5"><dt class="text-muted">Rentang yaw</dt><dd class="tabular-nums">{{ number_format($stats['min_yaw'] ?? 0, 1, ',', '') }}° s.d. {{ number_format($stats['max_yaw'] ?? 0, 1, ',', '') }}°</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-2.5"><dt class="text-muted">Rentang pitch</dt><dd class="tabular-nums">{{ number_format($stats['min_pitch'] ?? 0, 1, ',', '') }}° s.d. {{ number_format($stats['max_pitch'] ?? 0, 1, ',', '') }}°</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-2.5"><dt class="text-muted">Kamera diizinkan</dt><dd>{{ $session->camera_granted ? 'Ya' : 'Tidak' }}</dd></div>
                    <div class="flex justify-between gap-4 px-5 py-2.5"><dt class="text-muted">Alamat IP</dt><dd class="tabular-nums">{{ $session->ip_address ?? '-' }}</dd></div>
                </dl>
            </section>

            @if (! empty($stats['events_by_type']))
                <section class="card">
                    <div class="card-header"><h2 class="section-title">Jumlah per jenis kejadian</h2></div>
                    <ul class="divide-y divide-line text-sm">
                        @foreach (collect($stats['events_by_type'])->sortDesc() as $type => $count)
                            <li class="flex justify-between px-5 py-2.5"><span>{{ $eventLabels[$type] ?? $type }}</span><span class="font-semibold tabular-nums">{{ $count }}</span></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <div class="space-y-6">
            <section class="card">
                <div class="card-header"><h2 class="section-title">Linimasa kejadian</h2><span class="text-sm text-muted tabular-nums">{{ $events->count() }}</span></div>
                @if ($events->isEmpty())
                    <x-empty-state icon="shield" title="Tidak ada kejadian" text="Selama sesi ini tidak ada pelanggaran yang tercatat." />
                @else
                    <ol class="max-h-[28rem] divide-y divide-line overflow-y-auto">
                        @foreach ($events as $event)
                            <li class="flex items-center gap-4 px-5 py-3">
                                <span class="w-16 shrink-0 text-[13px] tabular-nums text-muted">{{ $event->client_timestamp->format('H:i:s') }}</span>
                                <span @class(['size-2 shrink-0 rounded-full', 'bg-danger' => $event->severity === 'critical', 'bg-[#d48806]' => $event->severity === 'warning', 'bg-line-strong' => ! in_array($event->severity, ['critical', 'warning'])])></span>
                                <span class="min-w-0 flex-1 text-sm">{{ $event->description }}@if ($event->duration_ms)<span class="text-muted">, {{ number_format($event->duration_ms / 1000, 1, ',', '') }} detik</span>@endif</span>
                                @if ($event->score_delta > 0)<span class="text-[13px] font-semibold tabular-nums text-danger">+{{ $event->score_delta }}</span>@endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="card overflow-hidden">
                <div class="card-header"><h2 class="section-title">Log per detik</h2><span class="text-sm text-muted">Terbaru di atas</span></div>
                <div class="max-h-[30rem] overflow-auto">
                    <table class="table tabular-nums">
                        <thead class="sticky top-0"><tr><th>Waktu</th><th class="text-right">Yaw</th><th class="text-right">Pitch</th><th class="text-right">Roll</th><th>Wajah</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($logs as $log)
                                <tr>
                                    <td class="text-muted">{{ $log->client_timestamp->format('H:i:s') }}</td>
                                    <td class="text-right">{{ $log->yaw !== null ? number_format($log->yaw, 1, ',', '').'°' : '-' }}</td>
                                    <td class="text-right">{{ $log->pitch !== null ? number_format($log->pitch, 1, ',', '').'°' : '-' }}</td>
                                    <td class="text-right">{{ $log->roll !== null ? number_format($log->roll, 1, ',', '').'°' : '-' }}</td>
                                    <td>
                                        @if ($log->multi_face)<span class="face-bad">{{ $log->face_count }} wajah</span>
                                        @elseif ($log->face_present)<span class="face-ok">Terlihat</span>
                                        @else<span class="face-bad">Tidak</span>@endif
                                    </td>
                                    <td>
                                        <x-badge :tone="match($log->status) { 'normal' => 'success', 'suspicious' => 'warning', 'high_risk' => 'danger', default => 'neutral' }">
                                            {{ ['normal' => 'Normal', 'suspicious' => 'Mencurigakan', 'high_risk' => 'Risiko tinggi'][$log->status] ?? $log->status }}
                                        </x-badge>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-8 text-center text-muted">Belum ada log.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $logs->onEachSide(1)->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
