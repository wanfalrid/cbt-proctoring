{{-- Supervisor: Session Detail View --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-2xl text-white leading-tight">
                Detail Sesi: {{ $session->user->name }}
            </h2>
            <div class="flex items-center gap-4">
                <a href="{{ route('supervisor.monitor.session.export', $session) }}" 
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-indigo-650 to-violet-650 hover:from-indigo-600 hover:to-violet-600 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-indigo-600/10">
                    <span>Ekspor CSV</span>
                </a>
                <a href="{{ route('supervisor.monitor.exam', $session->exam) }}" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-800 hover:border-slate-700 bg-slate-900/60 text-xs font-semibold text-slate-455 hover:text-white transition">
                    <span>← Kembali ke Monitor</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            
            <!-- Session Overview Cards Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Student Info Card -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-6 backdrop-blur flex flex-col justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-white border-b border-slate-800/60 pb-3.5 mb-4">Informasi Peserta</h3>
                        <dl class="space-y-3.5 text-xs font-semibold text-slate-300">
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Nama</dt>
                                <dd class="text-white font-extrabold">{{ $session->user->name }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">NIM / ID</dt>
                                <dd class="text-slate-200 font-mono">{{ $session->user->student_id ?? 'N/A' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Email</dt>
                                <dd class="text-slate-200">{{ $session->user->email }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Alamat IP</dt>
                                <dd class="text-slate-300 font-mono text-[11px]">{{ $session->ip_address ?? 'N/A' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Session Info Card -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-6 backdrop-blur flex flex-col justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-white border-b border-slate-800/60 pb-3.5 mb-4">Informasi Sesi</h3>
                        <dl class="space-y-3.5 text-xs font-semibold text-slate-300">
                            <div class="flex justify-between items-center">
                                <dt class="text-slate-500">Status</dt>
                                <dd>
                                    @if($session->status === 'in_progress')
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500/10 border border-emerald-500/20 text-emerald-450 animate-pulse">
                                            Aktif
                                        </span>
                                    @elseif($session->status === 'completed')
                                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-slate-800 border border-slate-700 text-slate-400">
                                            Selesai
                                        </span>
                                    @elseif($session->status === 'flagged')
                                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-rose-500/10 border border-rose-500/20 text-rose-455">
                                            Ditinjau
                                        </span>
                                    @endif
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Waktu Mulai</dt>
                                <dd class="text-slate-200 font-mono">{{ $session->started_at->format('d M Y, H:i:s') }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Waktu Selesai</dt>
                                <dd class="text-slate-200 font-mono">{{ $session->ended_at?->format('d M Y, H:i:s') ?? 'Sedang Berjalan' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Nilai Ujian</dt>
                                <dd class="text-slate-200 font-mono">
                                    @if($session->score !== null)
                                        <span class="text-white font-extrabold">{{ $session->score }}</span>/{{ $session->total_points }} ({{ number_format($session->percentage_score, 1) }}%)
                                    @else
                                        <span class="text-slate-500">Belum Dinilai</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Proctoring Summary Card -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-6 backdrop-blur flex flex-col justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-white border-b border-slate-800/60 pb-3.5 mb-4">Ringkasan Pengawasan</h3>
                        <dl class="space-y-3.5 text-xs font-semibold text-slate-300">
                            <div class="flex justify-between items-center">
                                <dt class="text-slate-500">Skor Pelanggaran</dt>
                                <dd>
                                    @php
                                        $score = $session->proctoring_score;
                                        $scoreColor = $score > 30 ? 'text-rose-455 bg-rose-500/10 border-rose-500/20' : ($score > 15 ? 'text-amber-450 bg-amber-500/10 border-amber-500/20' : 'text-emerald-450 bg-emerald-500/10 border-emerald-500/20');
                                    @endphp
                                    <span class="inline-flex items-center font-mono font-black text-sm px-2.5 py-0.5 border rounded {{ $scoreColor }}">
                                        {{ $score }}
                                    </span>
                                </dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Perpindahan Tab</dt>
                                <dd class="text-slate-200 font-mono">{{ $session->tab_switches }} kali</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Rasio Kehadiran Wajah</dt>
                                <dd class="text-slate-200 font-mono">{{ $stats['face_present_rate'] }}%</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Total Aktivitas Log</dt>
                                <dd class="text-slate-200 font-mono">{{ $stats['total_events'] }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Aktivitas Pelanggaran</dt>
                                <dd class="text-rose-455 font-mono font-extrabold">{{ $stats['violation_events'] }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Events by Type -->
            @if(!empty($stats['events_by_type']))
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-6 backdrop-blur">
                    <h3 class="text-base font-extrabold text-white border-b border-slate-800/60 pb-4 mb-4">Pelanggaran Berdasarkan Kategori</h3>
                    <div class="flex flex-wrap gap-4">
                        @foreach($stats['events_by_type'] as $type => $count)
                            @php
                                $typeLabels = [
                                    'face_missing' => 'Wajah Hilang',
                                    'multi_face' => 'Wajah Ganda',
                                    'look_away' => 'Menoleh Sekitar',
                                    'look_down' => 'Menunduk',
                                    'tab_switch' => 'Pindah Tab',
                                    'window_blur' => 'Keluar Jendela',
                                ];
                                $label = $typeLabels[$type] ?? str_replace('_', ' ', ucfirst($type));
                                
                                $badgeColor = $type === 'multi_face' || $type === 'tab_switch' 
                                    ? 'bg-rose-500/10 border-rose-500/20 text-rose-455' 
                                    : 'bg-amber-500/10 border-amber-500/20 text-amber-450';
                            @endphp
                            <div class="px-4 py-2.5 rounded-xl bg-[#090d16]/40 border border-slate-850/80 flex items-center justify-between text-xs font-semibold">
                                <span class="text-slate-400 mr-3">{{ $label }}</span>
                                <span class="px-2 py-0.5 rounded-lg border font-mono font-black text-xs {{ $badgeColor }}">
                                    {{ $count }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Proctoring Events Log -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur flex flex-col justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-white border-b border-slate-800/60 pb-4 mb-4">Log Pelanggaran</h3>
                        @if($events->isEmpty())
                            <div class="flex flex-col items-center justify-center py-16 text-slate-500 gap-3">
                                <svg class="w-8 h-8 text-slate-650" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                                </svg>
                                <span class="text-xs font-semibold">Tidak ada log pelanggaran tercatat</span>
                            </div>
                        @else
                            <div class="space-y-3.5 max-h-[420px] overflow-y-auto pr-1">
                                @foreach($events as $event)
                                    @php
                                        $severityBg = $event->severity === 'critical' 
                                            ? 'bg-rose-500/5 border-rose-500/10 text-rose-200' 
                                            : ($event->severity === 'warning' 
                                                ? 'bg-amber-500/5 border-amber-500/10 text-amber-200' 
                                                : 'bg-slate-900/40 border border-slate-850/50 text-slate-350');
                                        
                                        $severityDot = $event->severity === 'critical' 
                                            ? 'bg-rose-500 shadow shadow-rose-500/50' 
                                            : ($event->severity === 'warning' 
                                                ? 'bg-amber-500 shadow shadow-amber-500/50' 
                                                : 'bg-slate-500');
                                    @endphp
                                    <div class="flex items-center justify-between p-3 rounded-xl border {{ $severityBg }}">
                                        <div class="flex items-center space-x-3">
                                            <span class="w-2 h-2 rounded-full shrink-0 {{ $severityDot }}"></span>
                                            <span class="text-xs font-semibold leading-normal">{{ $event->description }}</span>
                                        </div>
                                        <div class="flex items-center space-x-3 text-[10px] shrink-0 font-mono">
                                            @if($event->score_delta > 0)
                                                <span class="text-rose-455 font-extrabold border border-rose-500/20 bg-rose-500/5 px-1.5 py-0.5 rounded">+{{ $event->score_delta }}</span>
                                            @endif
                                            <span class="text-slate-500">{{ $event->client_timestamp->format('H:i:s') }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Recent Proctoring Telemetry Logs -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur flex flex-col justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-white border-b border-slate-800/60 pb-4 mb-4">Log Telemetri Terbaru</h3>
                        @if($logs->isEmpty())
                            <div class="flex flex-col items-center justify-center py-16 text-slate-500 gap-3">
                                <svg class="w-8 h-8 text-slate-650" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <span class="text-xs font-semibold">Tidak ada data telemetri tercatat</span>
                            </div>
                        @else
                            <div class="overflow-x-auto border border-slate-850/80 rounded-xl">
                                <table class="min-w-full text-xs font-semibold">
                                    <thead class="bg-[#0e1322]/80 text-slate-400 font-bold uppercase text-[9px] tracking-wider border-b border-slate-850">
                                        <tr>
                                            <th class="text-left px-4 py-3">Waktu</th>
                                            <th class="text-left px-4 py-3">Yaw</th>
                                            <th class="text-left px-4 py-3">Pitch</th>
                                            <th class="text-left px-4 py-3">Wajah</th>
                                            <th class="text-right px-4 py-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-850/50 bg-[#090d16]/10">
                                        @foreach($logs as $log)
                                            <tr class="hover:bg-slate-900/60 transition duration-150">
                                                <td class="px-4 py-3.5 font-mono text-slate-400">{{ $log->client_timestamp->format('H:i:s') }}</td>
                                                <td class="px-4 py-3.5 font-mono text-slate-300">{{ $log->yaw ? number_format($log->yaw, 1) : '--' }}°</td>
                                                <td class="px-4 py-3.5 font-mono text-slate-300">{{ $log->pitch ? number_format($log->pitch, 1) : '--' }}°</td>
                                                <td class="px-4 py-3.5">
                                                    @if($log->face_present)
                                                        <span class="text-emerald-450 bg-emerald-500/10 border border-emerald-500/20 px-1.5 py-0.5 rounded text-[10px] font-bold">Terdeteksi</span>
                                                    @else
                                                        <span class="text-rose-455 bg-rose-500/10 border border-rose-500/20 px-1.5 py-0.5 rounded text-[10px] font-bold">Hilang</span>
                                                    @endif
                                                    @if($log->multi_face)
                                                        <span class="text-rose-455 font-bold ml-1">({{ $log->face_count }})</span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3.5 text-right">
                                                    @php
                                                        $statusClass = $log->status === 'normal' 
                                                            ? 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400' 
                                                            : ($log->status === 'suspicious' 
                                                                ? 'bg-amber-500/10 border-amber-500/20 text-amber-450' 
                                                                : 'bg-rose-500/10 border-rose-500/20 text-rose-455');
                                                    @endphp
                                                    <span class="px-2 py-0.5 rounded text-[9px] uppercase tracking-wider border {{ $statusClass }}">
                                                        {{ $log->status }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-4">
                                {{ $logs->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
