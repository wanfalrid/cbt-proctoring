<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => null])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface">
    <header class="border-b border-line">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <x-application-logo class="size-9 shrink-0" />
                <div class="leading-tight">
                    <div class="font-serif text-[17px] font-semibold">LMS Proctoring</div>
                    <div class="text-[12px] text-muted">Politeknik Enjinering Indorama</div>
                </div>
            </a>
            <nav class="flex items-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Buka beranda</a>
                @else
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="btn btn-ghost hidden sm:inline-flex">Daftar</a>
                    @endif
                    <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        <section class="mx-auto grid max-w-6xl items-center gap-12 px-6 py-16 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] lg:py-24">
            <div>
                <h1 class="font-serif text-[2.5rem] leading-[1.1] font-semibold tracking-[-0.02em] sm:text-[3.25rem]">
                    Ujian daring yang diawasi tanpa merekam video.
                </h1>
                <p class="mt-6 max-w-xl text-lg text-muted">
                    LMS untuk kuliah, materi, dan ujian. Saat ujian berlangsung, kamera mahasiswa dianalisis langsung di browser dengan computer vision. Yang sampai ke server hanya angka arah kepala dan catatan kejadian.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}" class="btn btn-primary px-5 py-2.5 text-[15px]">Masuk ke LMS</a>
                    <a href="#cara-kerja" class="btn btn-secondary px-5 py-2.5 text-[15px]">Lihat cara pengawasan</a>
                </div>
            </div>
            <div class="rounded-xl border border-line bg-paper">
                @include('layouts.partials.auth-illustration')
            </div>
        </section>

        <section id="cara-kerja" class="border-t border-line bg-paper">
            <div class="mx-auto max-w-6xl px-6 py-16 lg:py-20">
                <h2 class="font-serif text-[1.75rem] font-semibold">Cara pengawasan bekerja</h2>
                <p class="mt-2 max-w-2xl text-muted">Empat tahap dari mahasiswa membuka ujian sampai dosen meninjau hasil.</p>

                <ol class="mt-10 grid gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['Persetujuan', 'Mahasiswa membaca aturan pengawasan dan mengizinkan akses kamera sebelum ujian dimulai.'],
                        ['Deteksi di browser', 'MediaPipe mengenali wajah dan menghitung sudut yaw, pitch, dan roll setiap saat.'],
                        ['Pencatatan angka', 'Setiap detik browser mengirim angka sudut dan status. Wajah hilang, menoleh, atau pindah tab dicatat sebagai kejadian.'],
                        ['Tinjauan dosen', 'Dosen memantau sesi secara langsung. Sesi dengan skor pelanggaran yang mencapai batas ditandai untuk ditinjau.'],
                    ] as $i => [$title, $text])
                        <li class="bg-surface p-6">
                            <div class="font-serif text-2xl font-semibold text-accent">{{ $i + 1 }}</div>
                            <div class="mt-3 font-semibold">{{ $title }}</div>
                            <p class="mt-1.5 text-sm text-muted">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-6 py-16 lg:py-20">
            <h2 class="font-serif text-[1.75rem] font-semibold">Satu sistem, tiga peran</h2>
            <div class="mt-10 grid gap-10 md:grid-cols-3">
                <div>
                    <x-icon name="user" :size="22" class="text-accent" />
                    <h3 class="mt-3 font-semibold">Mahasiswa</h3>
                    <p class="mt-1.5 text-sm text-muted">Melihat mata kuliah yang diikuti, mengunduh materi, mengerjakan ujian, dan memantau nilai.</p>
                </div>
                <div>
                    <x-icon name="book" :size="22" class="text-accent" />
                    <h3 class="mt-3 font-semibold">Dosen</h3>
                    <p class="mt-1.5 text-sm text-muted">Mengunggah materi, menyusun ujian pilihan ganda, memantau sesi secara langsung, dan mengekspor rekap nilai.</p>
                </div>
                <div>
                    <x-icon name="settings" :size="22" class="text-accent" />
                    <h3 class="mt-3 font-semibold">Admin akademik</h3>
                    <p class="mt-1.5 text-sm text-muted">Mengelola akun pengguna, membuka mata kuliah, menetapkan dosen pengampu, dan mendaftarkan mahasiswa. Admin juga dapat mengelola materi, ujian, laporan, dan nilai di semua mata kuliah.</p>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-line">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-6 py-6 text-[13px] text-muted sm:flex-row sm:justify-between">
            <span>LMS Proctoring berbasis Computer Vision</span>
            <span>Teknologi Rekayasa Perangkat Lunak, Politeknik Enjinering Indorama</span>
        </div>
    </footer>
</body>
</html>
