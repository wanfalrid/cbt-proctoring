{{-- Supervisor: Monitor Exam Sessions (Real-time) --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-2xl text-white leading-tight">
                Monitoring Live: {{ $exam->title }}
            </h2>
            <div class="flex items-center gap-5">
                <span id="live-indicator" class="flex items-center text-xs font-bold uppercase tracking-wider text-slate-400 bg-[#090d16]/50 border border-slate-800 px-3 py-1.5 rounded-xl gap-2 shadow-inner">
                    <span class="flex h-2 w-2 relative">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-450 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span id="live-status">Tersambung</span>
                </span>
                <a href="{{ route('supervisor.exams.show', $exam) }}" 
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-800 hover:border-slate-700 bg-slate-900/60 text-xs font-semibold text-slate-450 hover:text-white transition">
                    <span>← Kembali</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            
            <!-- Real-time Stats Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <!-- Stat: Total Sessions -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-5.5 backdrop-blur flex flex-col justify-between">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Total Sesi</span>
                    <div class="text-3xl font-black text-white mt-2 leading-none" id="stat-total">
                        {{ $sessions->total() }}
                    </div>
                </div>
                <!-- Stat: Active Now -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-5.5 backdrop-blur flex flex-col justify-between">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Aktif Sekarang</span>
                    <div class="text-3xl font-black text-emerald-450 mt-2 leading-none" id="stat-active">
                        {{ $sessions->where('status', 'in_progress')->count() }}
                    </div>
                </div>
                <!-- Stat: Completed -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-5.5 backdrop-blur flex flex-col justify-between">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Selesai</span>
                    <div class="text-3xl font-black text-indigo-400 mt-2 leading-none" id="stat-completed">
                        {{ $sessions->where('status', 'completed')->count() }}
                    </div>
                </div>
                <!-- Stat: Flagged -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-5.5 backdrop-blur flex flex-col justify-between">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Terdeteksi Alert</span>
                    <div class="text-3xl font-black text-rose-455 mt-2 leading-none" id="stat-flagged">
                        {{ $sessions->where('status', 'flagged')->count() }}
                    </div>
                </div>
            </div>

            <!-- Recent Suspicious Events List (Real-time Timeline) -->
            <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur space-y-4">
                <div class="flex items-center justify-between border-b border-slate-800/60 pb-4 mb-2">
                    <h3 class="text-base font-extrabold text-white flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                        Log Pelanggaran Real-time
                    </h3>
                </div>
                
                <div id="events-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 max-h-[360px] overflow-y-auto pr-1">
                    <div class="col-span-full py-16 text-center text-slate-500 font-semibold text-xs flex flex-col items-center justify-center gap-3" id="no-events">
                        <svg class="w-8 h-8 text-slate-650" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                        </svg>
                        <span>Belum ada aktivitas pelanggaran terdeteksi</span>
                    </div>
                </div>
            </div>

            <!-- Sessions Table Card -->
            <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur space-y-4">
                <h3 class="text-base font-extrabold text-white">Daftar Sesi Peserta</h3>
                
                @if($sessions->isEmpty())
                    <p class="text-slate-500 font-semibold text-center py-12 text-xs">Belum ada sesi ujian peserta.</p>
                @else
                    <div class="overflow-x-auto border border-slate-850 rounded-xl">
                        <table class="min-w-full divide-y divide-slate-850">
                            <thead class="bg-[#0e1322]/80 text-slate-400 font-bold uppercase text-[10px] tracking-wider">
                                <tr>
                                    <th class="px-6 py-4 text-left">Nama Peserta</th>
                                    <th class="px-6 py-4 text-left">Status</th>
                                    <th class="px-6 py-4 text-left">Progress</th>
                                    <th class="px-6 py-4 text-left">Pelanggaran</th>
                                    <th class="px-6 py-4 text-left">Pindah Tab</th>
                                    <th class="px-6 py-4 text-left">Mulai</th>
                                    <th class="px-6 py-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-850/65" id="sessions-tbody">
                                @foreach($sessions as $session)
                                    <tr class="hover:bg-slate-900/60 bg-[#090d16]/20 transition duration-150 session-row text-xs font-semibold text-slate-300" data-session-id="{{ $session->id }}">
                                        <td class="px-6 py-4">
                                            <div class="font-extrabold text-sm text-slate-200">{{ $session->user->name }}</div>
                                            <div class="text-xs text-slate-500 mt-0.5 font-medium">{{ $session->user->student_id ?? $session->user->email }}</div>
                                        </td>
                                        <td class="px-6 py-4 session-status">
                                            @if($session->status === 'in_progress')
                                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500/10 border border-emerald-500/20 text-emerald-450 animate-pulse">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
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
                                            @else
                                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-slate-900 border border-slate-800 text-slate-500">
                                                    {{ ucfirst($session->status) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-slate-200 session-progress font-mono">
                                            <span class="answered-count text-white font-extrabold">{{ count($session->answers ?? []) }}</span><span class="text-slate-500">/{{ $exam->questions->count() }}</span>
                                        </td>
                                        <td class="px-6 py-4 session-score">
                                            <span class="inline-flex items-center font-mono font-black text-xs px-2.5 py-0.5 rounded border {{ $session->proctoring_score > 30 ? 'text-rose-455 bg-rose-500/10 border-rose-500/20' : ($session->proctoring_score > 15 ? 'text-amber-450 bg-amber-500/10 border-amber-500/20' : 'text-emerald-450 bg-emerald-500/10 border-emerald-500/20') }}">
                                                {{ $session->proctoring_score }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-slate-200 session-tab-switches font-mono">
                                            {{ $session->tab_switches }}
                                        </td>
                                        <td class="px-6 py-4 text-slate-400 font-mono">
                                            {{ $session->started_at->format('H:i:s') }}
                                        </td>
                                        <td class="px-6 py-4 text-right space-x-3 text-xs uppercase tracking-wider">
                                            <a href="{{ route('supervisor.monitor.session', $session) }}" 
                                               class="text-indigo-400 hover:text-indigo-300 font-bold transition">
                                                Detail
                                            </a>
                                            <a href="{{ route('supervisor.monitor.session.export', $session) }}" 
                                               class="text-slate-550 hover:text-slate-300 font-bold transition">
                                                Ekspor
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        {{ $sessions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Event Detail Modal -->
    <div id="event-modal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 hidden flex items-center justify-center">
        <div class="bg-[#0e1322]/95 border border-slate-850/80 rounded-2xl shadow-2xl max-w-lg w-full mx-4 p-6.5 text-slate-200 relative">
            <div class="flex justify-between items-start mb-4">
                <h3 class="text-base font-extrabold text-white" id="modal-title">Rincian Pelanggaran</h3>
                <button onclick="closeEventModal()" class="text-slate-450 hover:text-white transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <div id="modal-snapshot" class="mb-5 relative w-full aspect-[4/3] rounded-xl overflow-hidden bg-slate-950 border border-slate-850 shadow-inner flex items-center justify-center">
                <img id="snapshot-image" src="" alt="Snapshot" class="w-full h-full object-cover scale-x-[-1] z-10">
                <div class="absolute inset-0 bg-[linear-gradient(rgba(244,63,94,0.02)_1px,transparent_1px),linear-gradient(90deg,rgba(244,63,94,0.02)_1px,transparent_1px)] bg-[size:10px_10px] z-20 pointer-events-none"></div>
            </div>
            
            <div id="modal-details" class="space-y-2.5 text-xs font-semibold text-slate-400 bg-slate-900/40 border border-slate-850 p-4 rounded-xl">
            </div>
        </div>
    </div>

    <script>
        let refreshInterval;
        let lastEventId = 0;
        const examId = {{ $exam->id }};
        
        // Event type labels and colors
        const eventLabels = {
            'face_missing': { label: 'Wajah Hilang', color: 'bg-amber-500/10 border border-amber-500/20 text-amber-400' },
            'multi_face': { label: 'Wajah Ganda', color: 'bg-rose-500/10 border border-rose-500/20 text-rose-455' },
            'look_away': { label: 'Menoleh Sekitar', color: 'bg-amber-500/10 border border-amber-500/20 text-amber-400' },
            'look_down': { label: 'Menunduk', color: 'bg-amber-500/10 border border-amber-500/20 text-amber-400' },
            'tab_switch': { label: 'Pindah Tab', color: 'bg-purple-500/10 border border-purple-500/20 text-purple-400' },
            'window_blur': { label: 'Keluar Jendela', color: 'bg-purple-500/10 border border-purple-500/20 text-purple-400' },
        };

        // Fetch live data
        async function refreshData() {
            try {
                const response = await fetch('{{ route('supervisor.monitor.exam.live', $exam) }}');
                const data = await response.json();
                
                // Update sessions
                updateSessions(data.sessions);
                
                // Update stats
                updateStats(data.stats);
                
                // Update events
                if (data.recent_events && data.recent_events.length > 0) {
                    updateEventsContainer(data.recent_events);
                }
                
                document.getElementById('live-status').textContent = 'Tersambung';
            } catch (err) {
                console.error('Refresh error:', err);
                document.getElementById('live-status').textContent = 'Menghubungkan Ulang...';
            }
        }

        // Update session rows
        function updateSessions(sessions) {
            sessions.forEach(session => {
                const row = document.querySelector(`tr[data-session-id="${session.id}"]`);
                if (!row) return;
                
                // Update progress
                const progressEl = row.querySelector('.answered-count');
                if (progressEl) {
                    progressEl.textContent = session.answered_count;
                }
                
                // Update proctoring score
                const scoreEl = row.querySelector('.session-score span');
                if (scoreEl) {
                    scoreEl.textContent = session.proctoring_score;
                    scoreEl.className = 'inline-flex items-center font-mono font-black text-xs px-2.5 py-0.5 rounded border ' + (
                        session.proctoring_score > 30 ? 'text-rose-455 bg-rose-500/10 border-rose-500/20' : 
                        session.proctoring_score > 15 ? 'text-amber-450 bg-amber-500/10 border-amber-500/20' : 'text-emerald-450 bg-emerald-500/10 border-emerald-500/20'
                    );
                }
                
                // Update tab switches
                const tabEl = row.querySelector('.session-tab-switches');
                if (tabEl) {
                    tabEl.textContent = session.tab_switches;
                }
                
                // Update status
                updateSessionStatus(row, session.status);
            });
        }

        // Update session status badge
        function updateSessionStatus(row, status) {
            const statusCell = row.querySelector('.session-status');
            if (!statusCell) return;
            
            let html = '';
            if (status === 'in_progress') {
                html = `<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500/10 border border-emerald-500/20 text-emerald-455 animate-pulse">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-450 animate-ping"></span>
                    Aktif
                </span>`;
            } else if (status === 'completed') {
                html = `<span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-slate-800 border border-slate-700 text-slate-400">
                    Selesai
                </span>`;
            } else if (status === 'flagged') {
                html = `<span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-rose-500/10 border border-rose-500/20 text-rose-455">
                    Ditinjau
                </span>`;
            } else {
                html = `<span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-slate-900 border border-slate-800 text-slate-500">
                    ${status.toUpperCase()}
                </span>`;
            }
            statusCell.innerHTML = html;
        }

        // Update stats
        function updateStats(stats) {
            if (!stats) return;
            document.getElementById('stat-total').textContent = stats.total || 0;
            document.getElementById('stat-active').textContent = stats.active || 0;
            document.getElementById('stat-completed').textContent = stats.completed || 0;
            document.getElementById('stat-flagged').textContent = stats.flagged || 0;
        }

        // Update events container
        function updateEventsContainer(events) {
            const container = document.getElementById('events-container');
            const noEvents = document.getElementById('no-events');
            
            if (!events || events.length === 0) {
                noEvents.style.display = 'flex';
                return;
            }
            
            noEvents.style.display = 'none';
            
            // Build events HTML
            let html = '';
            events.slice(0, 20).forEach(event => {
                const eventInfo = eventLabels[event.event_type] || { label: event.event_type, color: 'bg-slate-800 text-slate-400 border border-slate-750' };
                const hasSnapshot = event.snapshot ? 'cursor-pointer hover:border-slate-750 hover:bg-[#090d16]/75' : '';
                const escapedEvent = JSON.stringify(event).replace(/'/g, "\\'").replace(/"/g, '&quot;');
                
                html += `
                    <div class="flex items-center justify-between p-3 bg-[#090d16]/30 border border-slate-850/60 rounded-xl transition ${hasSnapshot}" 
                         ${event.snapshot ? `onclick='showEventModal(${JSON.stringify(event)})'` : ''}>
                        <div class="flex items-center space-x-3">
                            ${event.snapshot ? `
                                <div class="w-12 h-12 rounded-lg overflow-hidden border border-slate-850 shrink-0">
                                    <img src="data:image/jpeg;base64,${event.snapshot}" 
                                         class="w-full h-full object-cover scale-x-[-1]"
                                         alt="Snapshot">
                                </div>
                            ` : `
                                <div class="w-12 h-12 rounded-lg bg-slate-900 border border-slate-850 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 text-slate-650" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                    </svg>
                                </div>
                            `}
                            <div>
                                <span class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider ${eventInfo.color}">
                                    ${eventInfo.label}
                                </span>
                                <div class="text-xs font-extrabold text-slate-200 mt-1.5">${event.user_name || 'Tidak Diketahui'}</div>
                            </div>
                        </div>
                        <div class="text-[10px] font-mono text-slate-500">
                            ${new Date(event.created_at).toLocaleTimeString()}
                        </div>
                    </div>
                `;
            });
            
            container.innerHTML = html;
        }

        // Show event modal
        function showEventModal(event) {
            const modal = document.getElementById('event-modal');
            const title = document.getElementById('modal-title');
            const snapshotContainer = document.getElementById('modal-snapshot');
            const snapshotImage = document.getElementById('snapshot-image');
            const details = document.getElementById('modal-details');
            
            const eventInfo = eventLabels[event.event_type] || { label: event.event_type };
            title.textContent = eventInfo.label + ' - ' + (event.user_name || 'Tidak Diketahui');
            
            if (event.snapshot) {
                snapshotImage.src = 'data:image/jpeg;base64,' + event.snapshot;
                snapshotContainer.style.display = 'flex';
            } else {
                snapshotContainer.style.display = 'none';
            }
            
            let detailsHtml = `
                <div class="flex justify-between py-1 border-b border-slate-800/40"><span>Waktu Kejadian:</span><span class="text-slate-200 font-mono">${new Date(event.created_at).toLocaleString()}</span></div>
                <div class="flex justify-between py-1 border-b border-slate-800/40"><span>Tingkat Keparahan:</span><span class="text-rose-400 capitalize">${event.severity}</span></div>
            `;
            
            if (event.metadata) {
                const meta = typeof event.metadata === 'string' ? JSON.parse(event.metadata) : event.metadata;
                if (meta.yaw !== undefined) {
                    detailsHtml += `<div class="flex justify-between py-1 border-b border-slate-800/40"><span>Rotasi Kepala (Yaw):</span><span class="text-slate-200 font-mono">${Number(meta.yaw).toFixed(1)}°</span></div>`;
                }
                if (meta.pitch !== undefined) {
                    detailsHtml += `<div class="flex justify-between py-1 border-b border-slate-800/40"><span>Kemiringan Kepala (Pitch):</span><span class="text-slate-200 font-mono">${Number(meta.pitch).toFixed(1)}°</span></div>`;
                }
                if (meta.duration_ms !== undefined) {
                    detailsHtml += `<div class="flex justify-between py-1 border-b border-slate-800/40"><span>Durasi Pelanggaran:</span><span class="text-slate-200 font-mono">${(meta.duration_ms / 1000).toFixed(1)}s</span></div>`;
                }
                if (meta.face_count !== undefined) {
                    detailsHtml += `<div class="flex justify-between py-1"><span>Jumlah Wajah Terdeteksi:</span><span class="text-slate-200 font-mono">${meta.face_count}</span></div>`;
                }
            }
            
            details.innerHTML = detailsHtml;
            modal.classList.remove('hidden');
        }

        // Close event modal
        function closeEventModal() {
            document.getElementById('event-modal').classList.add('hidden');
        }

        // Close modal on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeEventModal();
        });
        
        // Close modal on backdrop click
        document.getElementById('event-modal').addEventListener('click', (e) => {
            if (e.target.id === 'event-modal') closeEventModal();
        });

        // Start auto-refresh every 3 seconds
        refreshInterval = setInterval(refreshData, 3000);

        // Initial load
        refreshData();

        // Clean up on page leave
        window.addEventListener('beforeunload', () => {
            if (refreshInterval) clearInterval(refreshInterval);
        });
    </script>
</x-app-layout>
