<x-app-layout :title="'Persiapan: '.$exam->title">
    <x-page-header :title="$exam->title" :subtitle="$exam->description" :back="route('student.exams.available')" back-label="Ujian">
        <x-slot:eyebrow>Persiapan ujian{{ $exam->course ? ', '.$exam->course->name : '' }}</x-slot:eyebrow>
    </x-page-header>

    @if (! empty($running))
        <div class="card mb-6 flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm">
            <span>Sesi peserta <strong class="font-semibold">{{ $running->test_info['code'] ?? '-' }}</strong> belum selesai. Memulai peserta baru akan menutup sesi itu.</span>
            <a href="{{ route('student.exams.take', $running) }}" class="btn btn-sm btn-secondary">Lanjutkan sesi itu</a>
        </div>
    @endif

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

        <aside class="card self-start {{ $exam->is_guided_test ? '' : 'lg:sticky lg:top-6' }}">
            <div class="card-header"><h2 class="section-title">Periksa kamera</h2></div>
            <div class="card-body">
                <div class="relative aspect-[4/3] overflow-hidden rounded-md bg-ink">
                    <video id="camera-test" autoplay playsinline muted class="size-full -scale-x-100 object-cover"></video>
                    <div class="pointer-events-none absolute inset-[18%_26%] rounded-[50%] border-2 border-dashed border-white/50"></div>
                </div>
                <p id="camera-status" class="mt-3 flex items-center gap-2 text-sm text-muted" aria-live="polite">
                    <span id="camera-dot" class="size-2 shrink-0 rounded-full bg-faint"></span>
                    <span id="camera-text">Memeriksa kamera dan deteksi wajah...</span>
                </p>
                <button type="button" id="camera-recheck-btn" class="btn btn-secondary btn-sm mt-3" hidden>Periksa lagi</button>
                <p class="mt-1 text-[13px] text-faint">Posisikan wajah di dalam garis oval dengan pencahayaan cukup.</p>

                <form id="consent-form" action="{{ route('student.exams.start', $exam) }}" method="POST" class="mt-5 border-t border-line pt-5">
                    @csrf
                    <input type="hidden" name="camera_granted" id="camera-granted" value="0">
                    @if ($exam->is_guided_test)
                        <fieldset class="mb-5 space-y-4 border-b border-line pb-5">
                            <legend class="section-title mb-3">Data peserta uji</legend>
                            <x-field label="Kode peserta" name="code" required hint="Misalnya P01. Jangan memakai nama asli.">
                                <x-text-input id="code" name="code" :value="old('code')" required maxlength="20" autocomplete="off" />
                            </x-field>
                            <div class="grid grid-cols-2 gap-3">
                                <x-field label="Kacamata" name="glasses" required>
                                    <select id="glasses" name="glasses" class="input" required>
                                        <option value="">Pilih</option>
                                        <option value="1" @selected(old('glasses') === '1')>Memakai</option>
                                        <option value="0" @selected(old('glasses') === '0')>Tidak</option>
                                    </select>
                                </x-field>
                                <x-field label="Cahaya" name="lighting" required>
                                    <select id="lighting" name="lighting" class="input" required>
                                        <option value="">Pilih</option>
                                        <option value="terang" @selected(old('lighting') === 'terang')>Terang</option>
                                        <option value="redup" @selected(old('lighting') === 'redup')>Redup</option>
                                    </select>
                                </x-field>
                            </div>
                            <x-field label="Jarak wajah ke kamera (cm)" name="distance_cm" required>
                                <x-text-input id="distance_cm" name="distance_cm" type="number" min="20" max="150" :value="old('distance_cm')" required />
                            </x-field>
                        </fieldset>
                    @endif
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" id="consent-checkbox" class="checkbox mt-0.5" required>
                        <span>Saya sudah membaca aturan di samping dan setuju wajah saya dianalisis selama ujian.</span>
                    </label>
                    <button type="submit" id="start-btn" class="btn btn-primary mt-5 w-full py-2.5" disabled>Mulai ujian</button>
                    <p class="mt-2 text-center text-[13px] text-faint">Waktu ujian belum berjalan. Waktu dimulai saat tombol ditekan.</p>
                </form>
            </div>
        </aside>
    </div>

    @push('scripts')
    @vite(['resources/js/proctoring.js', 'resources/js/consent.js'])
    @endpush
</x-app-layout>
