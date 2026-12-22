<x-app-layout :title="'Persiapan: '.$exam->title">
    <x-page-header :title="$exam->title" :subtitle="$exam->description" :back="route('student.exams.available')" back-label="Ujian">
        <x-slot:eyebrow>Persiapan ujian{{ $exam->course ? ', '.$exam->course->name : '' }}</x-slot:eyebrow>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
        <div class="space-y-6">
            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div class="card px-4 py-3"><dt class="text-[13px] text-muted">Durasi</dt><dd class="mt-0.5 font-semibold">{{ $exam->duration_minutes }} menit</dd></div>
                <div class="card px-4 py-3"><dt class="text-[13px] text-muted">Jumlah soal</dt><dd class="mt-0.5 font-semibold tabular-nums">{{ $exam->questions()->count() }}</dd></div>
                <div class="card px-4 py-3"><dt class="text-[13px] text-muted">Nilai lulus</dt><dd class="mt-0.5 font-semibold tabular-nums">{{ $exam->passing_score }}%</dd></div>
                <div class="card px-4 py-3"><dt class="text-[13px] text-muted">Ditutup</dt><dd class="mt-0.5 font-semibold">{{ $exam->available_until->translatedFormat('d M, H:i') }}</dd></div>
            </dl>

            <section class="card">
                <div class="card-header"><h2 class="section-title">Aturan selama ujian</h2></div>
                <div class="card-body">
                    <p class="text-sm text-muted">Setiap pelanggaran menambah skor. Jika skor mencapai {{ $exam->max_proctoring_score }}, sesi Anda ditandai dan ditinjau dosen.</p>
                    <table class="mt-4 w-full text-sm">
                        <tbody class="divide-y divide-line">
                            @foreach ([
                                ['Wajah tidak terlihat di kamera', 2],
                                ['Menoleh terlalu jauh dari layar', 2],
                                ['Menunduk terlalu lama', 2],
                                ['Berpindah tab browser', 3],
                                ['Meninggalkan jendela ujian', 3],
                                ['Ada lebih dari satu wajah di kamera', 5],
                            ] as [$rule, $pts])
                                <tr><td class="py-2.5">{{ $rule }}</td><td class="py-2.5 text-right font-semibold tabular-nums text-danger">+{{ $pts }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="mt-4 text-sm text-muted">Jawaban tersimpan otomatis setiap kali Anda memilih. Saat waktu habis, jawaban dikirim otomatis.</p>
                </div>
            </section>

            <section class="card">
                <div class="card-header"><h2 class="section-title">Data yang dikumpulkan</h2></div>
                <ul class="card-body space-y-3 text-sm">
                    <li class="flex gap-3"><x-icon name="check" class="mt-0.5 text-success" /><span><strong class="font-semibold">Video tidak dikirim.</strong> Analisis wajah berjalan di browser Anda dengan MediaPipe.</span></li>
                    <li class="flex gap-3"><x-icon name="check" class="mt-0.5 text-success" /><span><strong class="font-semibold">Angka arah kepala</strong> (yaw, pitch, roll), jumlah wajah, dan status dikirim setiap detik.</span></li>
                    <li class="flex gap-3"><x-icon name="info" class="mt-0.5 text-accent" /><span><strong class="font-semibold">Cuplikan gambar kecil</strong> diambil hanya saat terjadi pelanggaran, untuk ditinjau dosen pengampu dan dapat dilihat admin.</span></li>
                </ul>
            </section>
        </div>

        <aside class="card self-start lg:sticky lg:top-6">
            <div class="card-header"><h2 class="section-title">Periksa kamera</h2></div>
            <div class="card-body">
                <div class="relative aspect-[4/3] overflow-hidden rounded-md bg-ink">
                    <video id="camera-test" autoplay playsinline muted class="size-full -scale-x-100 object-cover"></video>
                    <div class="pointer-events-none absolute inset-[18%_26%] rounded-[50%] border-2 border-dashed border-white/50"></div>
                </div>
                <p id="camera-status" class="mt-3 flex items-center gap-2 text-sm text-muted" aria-live="polite">
                    <span id="camera-dot" class="size-2 rounded-full bg-faint"></span>
                    <span id="camera-text">Meminta izin kamera...</span>
                </p>
                <p class="mt-1 text-[13px] text-faint">Posisikan wajah di dalam garis oval dengan pencahayaan cukup.</p>

                <form id="consent-form" action="{{ route('student.exams.start', $exam) }}" method="POST" class="mt-5 border-t border-line pt-5">
                    @csrf
                    <input type="hidden" name="camera_granted" id="camera-granted" value="0">
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" id="consent-checkbox" class="checkbox mt-0.5" required>
                        <span>Saya sudah membaca aturan di samping dan setuju wajah saya dianalisis selama ujian.</span>
                    </label>
                    <button type="submit" id="start-btn" class="btn btn-primary mt-5 w-full py-2.5" disabled>Mulai ujian</button>
                    <p class="mt-2 text-center text-[13px] text-faint">Waktu mulai berjalan saat tombol ditekan.</p>
                </form>
            </div>
        </aside>
    </div>

    @push('scripts')
    <script>
        (() => {
            const video = document.getElementById('camera-test');
            const dot = document.getElementById('camera-dot');
            const text = document.getElementById('camera-text');
            const box = document.getElementById('consent-checkbox');
            const btn = document.getElementById('start-btn');
            const granted = document.getElementById('camera-granted');
            let ok = false;

            const update = () => { btn.disabled = !(ok && box.checked); };
            box.addEventListener('change', update);

            navigator.mediaDevices?.getUserMedia({ video: { width: 640, height: 480, facingMode: 'user' }, audio: false })
                .then((stream) => {
                    video.srcObject = stream;
                    ok = true;
                    granted.value = '1';
                    dot.className = 'size-2 rounded-full bg-success';
                    text.textContent = 'Kamera aktif';
                    text.className = 'text-success font-medium';
                    update();
                })
                .catch(() => {
                    dot.className = 'size-2 rounded-full bg-danger';
                    text.textContent = 'Akses kamera ditolak. Izinkan kamera di pengaturan browser, lalu muat ulang halaman.';
                    text.className = 'text-danger';
                });

            window.addEventListener('beforeunload', () => video.srcObject?.getTracks().forEach((t) => t.stop()));
        })();
    </script>
    @endpush
</x-app-layout>
