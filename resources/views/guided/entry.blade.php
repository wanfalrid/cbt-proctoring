<x-guided-layout title="Ikut pengujian">
    <h1 class="page-title">Ikut pengujian aplikasi pengawas ujian</h1>
    <p class="prose-body mt-2">{{ $exam->description }}</p>
    @if ($trial)
        <p class="mt-3"><x-badge tone="warning">Mode uji coba, hasilnya tidak dihitung</x-badge></p>
    @endif

    @if (! $exam->isAvailable())
        <div class="card mt-8"><x-empty-state icon="clock" title="Pengujian sudah ditutup" text="Hubungi peneliti kalau Anda masih ingin ikut." /></div>
    @elseif ($blockedBy)
        <div class="card mt-8"><x-empty-state icon="user" title="Peramban ini sedang dipakai akun lain" text="Anda masuk sebagai {{ $blockedBy->name }} ({{ $blockedBy->role_label }}). Buka link ini di jendela Incognito atau di laptop peserta." /></div>
    @else
        @if ($running)
            <div class="card mt-6 flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm">
                <span>Pengujian <strong class="font-semibold">{{ $running->test_info['code'] ?? '' }}</strong> di laptop ini belum selesai. Mengisi formulir baru akan menutupnya.</span>
                <a href="{{ route('student.exams.take', $running) }}" class="btn btn-sm btn-secondary">Lanjutkan {{ $running->test_info['code'] ?? '' }}</a>
            </div>
        @endif
        <p class="mt-6 rounded-md border border-line bg-warning-soft px-4 py-3 text-sm lg:hidden">Pengujian ini perlu laptop dengan webcam. HP tidak bisa dipakai.</p>

        <form id="consent-form" action="{{ route('guided.start', array_filter(['token' => $exam->guided_token, 'coba' => $trial ? 1 : null])) }}" method="POST" class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            @csrf
            <input type="hidden" name="camera_granted" id="camera-granted" value="0">

            <div class="space-y-6">
                <section class="card">
                    <div class="card-header"><h2 class="section-title">Data Anda</h2></div>
                    <div class="card-body space-y-5">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-field label="Nama" name="name" required>
                                <x-text-input id="name" name="name" :value="old('name')" required maxlength="100" autocomplete="off" />
                            </x-field>
                            <x-field label="Email (boleh dikosongkan)" name="email">
                                <x-text-input id="email" type="email" name="email" :value="old('email')" maxlength="255" autocomplete="off" />
                            </x-field>
                        </div>
                        <x-field label="Laptop yang dipakai" name="laptop" required hint="Merek dan tipe secukupnya, misalnya Asus Vivobook 14.">
                            <x-text-input id="laptop" name="laptop" :value="old('laptop')" required maxlength="100" autocomplete="off" />
                        </x-field>
                        @foreach ([
                            ['glasses', 'Sedang memakai kacamata?', ['0' => 'Tidak', '1' => 'Ya']],
                            ['lighting', 'Cahaya ruangan', ['terang' => 'Terang', 'redup' => 'Redup']],
                            ['distance', 'Jarak wajah ke laptop', ['dekat' => 'Dekat|kurang dari 50 cm', 'normal' => 'Normal|50 sampai 70 cm, sepanjang lengan', 'jauh' => 'Jauh|lebih dari 70 cm']],
                            ['helper', 'Ada teman yang bisa bantu sebentar?', ['teman' => 'Ada|dia masuk ke kamera beberapa detik', 'foto' => 'Sendirian|pakai foto wajah di HP']],
                        ] as [$field, $label, $choices])
                            <fieldset>
                                <legend class="label">{{ $label }}<span class="text-danger"> *</span></legend>
                                <div class="grid gap-2 {{ count($choices) === 3 ? 'sm:grid-cols-3' : 'grid-cols-2' }}">
                                    @foreach ($choices as $value => $text)
                                        @php [$main, $sub] = array_pad(explode('|', $text), 2, null); @endphp
                                        <label class="choice">
                                            <input type="radio" name="{{ $field }}" value="{{ $value }}" class="sr-only" required @checked(old($field) === (string) $value)>
                                            <span class="font-medium">{{ $main }}</span>
                                            @if ($sub)<span class="block text-[13px] text-muted">{{ $sub }}</span>@endif
                                        </label>
                                    @endforeach
                                </div>
                                <x-input-error :messages="$errors->get($field)" />
                            </fieldset>
                        @endforeach
                    </div>
                </section>

                <section class="card">
                    <div class="card-header"><h2 class="section-title">Yang akan Anda lakukan</h2></div>
                    <div class="card-body space-y-3 text-sm">
                        <p>Selama sekitar 5 menit Anda mengerjakan soal ringan dan mengikuti aba-aba di layar: menoleh, menunduk, keluar dari kamera, serta membuka tab dan jendela lain. Di satu langkah perlu wajah kedua: teman Anda masuk ke kamera sebentar, atau Anda mengangkat foto wajah di HP.</p>
                        <p>Kalau sendirian, siapkan HP dengan <strong class="font-semibold">foto wajah orang lain</strong> yang menghadap depan. Foto itu hanya dilihat kamera, tidak dikirim atau disimpan.</p>
                        <p>Aplikasi membaca wajah Anda langsung di laptop ini. <strong class="font-semibold">Video dan foto tidak dikirim maupun disimpan.</strong> Yang disimpan adalah angka arah kepala, jumlah wajah, jenis kejadian, waktu aba-aba, jenis peramban, dan isian formulir ini. Nama dan email disimpan terpisah, hanya terlihat oleh pengelola pengujian, dan tidak ditulis di laporan.</p>
                    </div>
                </section>

                <section class="card">
                    <div class="card-header"><h2 class="section-title">Persetujuan</h2></div>
                    <div class="card-body space-y-4 text-sm">
                        @foreach ([
                            'consent_voluntary' => 'Saya ikut pengujian ini secara sukarela.',
                            'consent_data' => 'Saya setuju wajah saya dianalisis lewat kamera dan data di atas disimpan untuk penelitian.',
                            'consent_stop' => 'Saya paham boleh berhenti kapan saja dengan menutup halaman, dan boleh meminta data saya dihapus.',
                        ] as $field => $text)
                            <div>
                                <label class="flex items-start gap-3">
                                    <input type="checkbox" name="{{ $field }}" value="1" class="checkbox mt-0.5 shrink-0" required @checked(old($field))>
                                    <span>{{ $text }}</span>
                                </label>
                                <x-input-error :messages="$errors->get($field)" />
                            </div>
                        @endforeach
                    </div>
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
                        <span id="camera-dot" class="size-2 shrink-0 rounded-full bg-faint"></span>
                        <span id="camera-text">Memeriksa kamera dan deteksi wajah...</span>
                    </p>
                    <button type="button" id="camera-recheck-btn" class="btn btn-secondary btn-sm mt-3" hidden>Periksa lagi</button>
                    <button type="submit" id="start-btn" class="btn btn-primary mt-5 w-full py-2.5" disabled>Lanjut ke pengujian</button>
                    <p class="mt-2 text-center text-[13px] text-faint">Tombol aktif setelah kamera siap dan ketiga persetujuan dicentang.</p>
                </div>
            </aside>
        </form>

        @push('scripts')
        @vite(['resources/js/proctoring.js', 'resources/js/consent.js'])
        @endpush
    @endif
</x-guided-layout>
