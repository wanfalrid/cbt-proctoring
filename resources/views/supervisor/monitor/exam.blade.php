<x-app-layout :title="'Pantau: '.$exam->title">
    <x-page-header :title="$exam->title" :back="route('supervisor.exams.show', $exam)" back-label="Detail ujian">
        <x-slot:eyebrow>Pemantauan langsung, {{ $exam->course?->name ?? 'Ujian umum' }}</x-slot:eyebrow>
        <span class="inline-flex items-center gap-2 text-sm text-muted" aria-live="polite">
            <span id="live-dot" class="size-2 rounded-full bg-success"></span>
            <span id="live-status">Memperbarui tiap 3 detik</span>
        </span>
    </x-page-header>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat label="Total sesi" :value="$sessions->total()" id="stat-total" />
        <x-stat label="Sedang mengerjakan" :value="0" id="stat-active" tone="accent" />
        <x-stat label="Selesai" :value="0" id="stat-completed" tone="success" />
        <x-stat label="Perlu ditinjau" :value="0" id="stat-flagged" tone="danger" :hint="'Skor ≥ '.$exam->max_proctoring_score" />
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="card overflow-hidden">
            <div class="card-header"><h2 class="section-title">Sesi mahasiswa</h2></div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr><th>Mahasiswa</th><th>Status</th><th>Wajah</th><th class="text-right">Dijawab</th><th class="text-right">Tab</th><th class="min-w-52">Skor pelanggaran</th><th></th></tr>
                    </thead>
                    <tbody id="sessions-tbody">
                        <tr><td colspan="7" class="py-10 text-center text-muted">Memuat sesi...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card self-start">
            <div class="card-header">
                <h2 class="section-title">Kejadian 5 menit terakhir</h2>
            </div>
            <ul id="events-container" class="max-h-[32rem] divide-y divide-line overflow-y-auto"></ul>
            <p id="no-events" class="px-5 py-10 text-center text-sm text-muted">Belum ada pelanggaran tercatat.</p>
        </section>
    </div>

    {{-- Modal cuplikan --}}
    <div id="event-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/50 p-4" role="dialog" aria-modal="true" aria-labelledby="modal-title">
        <div class="card w-full max-w-lg shadow-xl">
            <div class="card-header">
                <h3 class="section-title" id="modal-title">Rincian kejadian</h3>
                <button type="button" onclick="closeEventModal()" class="btn btn-ghost px-2" aria-label="Tutup"><x-icon name="x" /></button>
            </div>
            <div class="card-body">
                <div id="modal-snapshot" class="mb-4 aspect-[4/3] overflow-hidden rounded-md bg-paper">
                    <img id="snapshot-image" src="" alt="Cuplikan kamera saat pelanggaran" class="size-full -scale-x-100 object-cover">
                </div>
                <dl id="modal-details" class="divide-y divide-line text-sm"></dl>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (() => {
            const LIVE_URL = @js(route('supervisor.monitor.exam.live', $exam));
            const SESSION_URL = @js(route('supervisor.monitor.session', '__ID__'));
            const LIMIT = {{ (int) $exam->max_proctoring_score }};

            const EVENT_LABELS = {
                face_missing: ['Wajah tidak terlihat', 'badge-warning'],
                multi_face: ['Lebih dari satu wajah', 'badge-danger'],
                look_away: ['Menoleh', 'badge-warning'],
                look_down: ['Menunduk', 'badge-warning'],
                tab_switch: ['Pindah tab', 'badge-danger'],
                window_blur: ['Keluar jendela', 'badge-danger'],
            };
            const STATUS = {
                in_progress: ['Mengerjakan', 'badge-accent'],
                completed: ['Selesai', 'badge-success'],
                flagged: ['Perlu ditinjau', 'badge-danger'],
                abandoned: ['Ditinggalkan', 'badge-neutral'],
            };

            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const time = (iso) => new Date(iso).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            let events = [];

            function scoreCell(score) {
                const pct = Math.min(100, Math.round((score / LIMIT) * 100));
                const tone = score >= LIMIT ? 'var(--color-danger)' : score >= LIMIT / 2 ? '#d48806' : 'var(--color-success)';
                return `<div class="flex items-center gap-3">
                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-paper ring-1 ring-line"><div class="h-full rounded-full" style="width:${pct}%;background:${tone}"></div></div>
                    <span class="w-16 shrink-0 text-right font-semibold tabular-nums">${score}<span class="font-normal text-faint">/${LIMIT}</span></span>
                </div>`;
            }

            function faceCell(s) {
                if (s.status !== 'in_progress') return '<span class="text-faint">-</span>';
                if (s.face_present === null) return '<span class="text-faint">Menunggu</span>';
                return s.face_present ? '<span class="face-ok">Terlihat</span>' : '<span class="face-bad font-medium">Tidak terlihat</span>';
            }

            function renderSessions(sessions) {
                const tbody = document.getElementById('sessions-tbody');
                if (!sessions.length) {
                    tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-muted">Belum ada mahasiswa yang memulai ujian ini.</td></tr>';
                    return;
                }
                const order = { in_progress: 0, flagged: 1, completed: 2, abandoned: 3 };
                sessions.sort((a, b) => (order[a.status] - order[b.status]) || (b.proctoring_score - a.proctoring_score));
                tbody.innerHTML = sessions.map((s) => {
                    const [label, cls] = STATUS[s.status] || [s.status, 'badge-neutral'];
                    return `<tr>
                        <td class="whitespace-nowrap"><div class="font-medium">${esc(s.user.name)}</div><div class="text-[13px] tabular-nums text-muted">${esc(s.user.student_id ?? '')}</div></td>
                        <td><span class="badge ${cls}">${s.status === 'in_progress' ? '<span class="size-1.5 rounded-full bg-current"></span>' : ''}${label}</span></td>
                        <td>${faceCell(s)}</td>
                        <td class="text-right tabular-nums">${s.answered_count}<span class="text-faint">/${s.total_questions}</span></td>
                        <td class="text-right tabular-nums">${s.tab_switches}</td>
                        <td>${scoreCell(s.proctoring_score)}</td>
                        <td class="text-right"><a href="${SESSION_URL.replace('__ID__', s.id)}" class="btn btn-sm btn-ghost">Detail</a></td>
                    </tr>`;
                }).join('');
            }

            function renderEvents(list) {
                events = list || [];
                const container = document.getElementById('events-container');
                document.getElementById('no-events').style.display = events.length ? 'none' : 'block';
                container.innerHTML = events.map((e, i) => {
                    const [label, cls] = EVENT_LABELS[e.event_type] || [e.event_type, 'badge-neutral'];
                    const thumb = e.snapshot
                        ? `<img src="data:image/jpeg;base64,${e.snapshot}" alt="" class="size-11 shrink-0 -scale-x-100 rounded object-cover">`
                        : '';
                    return `<li><button type="button" class="flex w-full items-center gap-3 px-5 py-3 text-left hover:bg-paper/60" onclick="showEventModal(${i})">
                        ${thumb}
                        <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium">${esc(e.user_name)}</span><span class="badge ${cls} mt-1">${label}</span></span>
                        <span class="text-[13px] tabular-nums text-muted">${time(e.created_at)}</span>
                    </button></li>`;
                }).join('');
            }

            window.showEventModal = (i) => {
                const e = events[i];
                if (!e) return;
                const [label] = EVENT_LABELS[e.event_type] || [e.event_type];
                document.getElementById('modal-title').textContent = `${label}: ${e.user_name}`;
                const snap = document.getElementById('modal-snapshot');
                snap.style.display = e.snapshot ? 'block' : 'none';
                if (e.snapshot) document.getElementById('snapshot-image').src = 'data:image/jpeg;base64,' + e.snapshot;
                const meta = typeof e.metadata === 'string' ? JSON.parse(e.metadata) : (e.metadata || {});
                const rows = [['Waktu', new Date(e.created_at).toLocaleString('id-ID')], ['Tingkat', e.severity]];
                if (meta.yaw !== undefined) rows.push(['Yaw', Number(meta.yaw).toFixed(1) + '°']);
                if (meta.pitch !== undefined) rows.push(['Pitch', Number(meta.pitch).toFixed(1) + '°']);
                if (meta.duration_ms !== undefined) rows.push(['Durasi', (meta.duration_ms / 1000).toFixed(1) + ' detik']);
                if (meta.face_count !== undefined) rows.push(['Jumlah wajah', meta.face_count]);
                document.getElementById('modal-details').innerHTML = rows
                    .map(([k, v]) => `<div class="flex justify-between py-2"><dt class="text-muted">${k}</dt><dd class="font-medium tabular-nums">${esc(v)}</dd></div>`).join('');
                const modal = document.getElementById('event-modal');
                modal.classList.remove('hidden'); modal.classList.add('flex');
            };
            window.closeEventModal = () => {
                const modal = document.getElementById('event-modal');
                modal.classList.add('hidden'); modal.classList.remove('flex');
            };
            document.addEventListener('keydown', (ev) => { if (ev.key === 'Escape') closeEventModal(); });
            document.getElementById('event-modal').addEventListener('click', (ev) => { if (ev.target.id === 'event-modal') closeEventModal(); });

            async function refresh() {
                try {
                    const res = await fetch(LIVE_URL, { headers: { Accept: 'application/json' } });
                    if (!res.ok) throw new Error(res.status);
                    const data = await res.json();
                    renderSessions(data.sessions);
                    renderEvents(data.recent_events);
                    for (const k of ['total', 'active', 'completed', 'flagged']) {
                        document.getElementById('stat-' + k).textContent = data.stats[k] ?? 0;
                    }
                    document.getElementById('live-status').textContent = 'Diperbarui ' + time(data.timestamp);
                    document.getElementById('live-dot').className = 'size-2 rounded-full bg-success';
                } catch (err) {
                    document.getElementById('live-status').textContent = 'Koneksi terputus, mencoba lagi...';
                    document.getElementById('live-dot').className = 'size-2 rounded-full bg-danger';
                }
            }
            refresh();
            const timer = setInterval(refresh, 3000);
            window.addEventListener('beforeunload', () => clearInterval(timer));
        })();
    </script>
    @endpush
</x-app-layout>
