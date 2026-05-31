{{-- Student: Consent Page Before Exam --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-2xl text-white leading-tight">
                {{ __('Persetujuan & Verifikasi Perangkat') }}
            </h2>
            <a href="{{ route('student.exams.available') }}" 
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-800 hover:border-slate-700 bg-slate-900/60 text-xs font-semibold text-slate-400 hover:text-white transition">
                <span>← Kembali</span>
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl overflow-hidden backdrop-blur">
                <div class="p-6 sm:p-8">
                    <div class="border-b border-slate-800/60 pb-6 mb-6">
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-indigo-500/10 border border-indigo-500/20 text-indigo-400">
                            Sesi Ujian Cerdas
                        </span>
                        <h3 class="text-2xl font-extrabold text-white mt-2 leading-tight">
                            {{ $exam->title }}
                        </h3>
                        @if($exam->description)
                            <p class="text-slate-450 text-sm mt-3 leading-relaxed">
                                {{ $exam->description }}
                            </p>
                        @endif
                    </div>

                    <!-- Layout: Left Info & Privacy Rules, Right Video Cam Test -->
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
                        
                        <!-- Left Panel: Info & Guides (7 cols) -->
                        <div class="md:col-span-7 flex flex-col gap-6">
                            
                            <!-- Exam Info Stats Card -->
                            <div class="bg-[#090d16]/50 border border-slate-800/60 rounded-xl p-4.5">
                                <h4 class="font-bold text-xs uppercase tracking-wider text-indigo-450 mb-3.5">Informasi Ujian</h4>
                                <div class="grid grid-cols-2 gap-y-3.5 gap-x-4 text-xs font-medium text-slate-400">
                                    <div class="flex flex-col gap-0.5">
                                        <span class="text-[10px] uppercase text-slate-550">Durasi Pengerjaan</span>
                                        <span class="text-slate-200 text-sm font-semibold">{{ $exam->duration_minutes }} Menit</span>
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <span class="text-[10px] uppercase text-slate-550">Jumlah Soal</span>
                                        <span class="text-slate-200 text-sm font-semibold">{{ $exam->questions()->count() }} Butir</span>
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <span class="text-[10px] uppercase text-slate-550">Batas Kelulusan</span>
                                        <span class="text-emerald-450 text-sm font-semibold">{{ $exam->passing_score }}%</span>
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <span class="text-[10px] uppercase text-slate-550">Sesi Berlaku</span>
                                        <span class="text-slate-250 text-sm font-semibold">{{ $exam->available_until->format('d M, Y H:i') }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Privacy Notice Box -->
                            <div class="bg-indigo-500/5 border border-indigo-500/10 rounded-xl p-4.5">
                                <div class="flex gap-3.5">
                                    <div class="w-8 h-8 rounded-lg bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-xs uppercase tracking-wider text-indigo-400 mb-1.5">Pernyataan Privasi & Keamanan</h4>
                                        <p class="text-[11px] text-slate-400 leading-relaxed mb-3">
                                            Ujian ini menggunakan sistem pengawasan AI lokal demi integritas akademik. Mohon perhatikan hak-hak Anda:
                                        </p>
                                        <ul class="text-[11px] text-slate-400 list-disc list-inside space-y-1.5 leading-normal">
                                            <li><strong class="text-slate-200">Kamera Wajib Aktif:</strong> Web kamera Anda akan melacak posisi wajah Anda.</li>
                                            <li><strong class="text-slate-200">Video Tidak Diunggah:</strong> Pemrosesan video berjalan 100% lokal di browser Anda. Tidak ada video yang direkam atau disimpan di server.</li>
                                            <li><strong class="text-indigo-400">Parameter Numerik:</strong> Hanya angka posisi wajah & tab switch yang dilaporkan ke pengawas.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Exam Rules Notice Box -->
                            <div class="bg-amber-500/5 border border-amber-500/10 rounded-xl p-4.5">
                                <div class="flex gap-3.5">
                                    <div class="w-8 h-8 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-xs uppercase tracking-wider text-amber-400 mb-1.5">Aturan Selama Ujian</h4>
                                        <ul class="text-[11px] text-slate-400 list-disc list-inside space-y-1.5 leading-normal">
                                            <li>Wajah harus terlihat jelas pada kamera sepanjang durasi ujian.</li>
                                            <li>Dilarang berpindah tab browser atau meminimalkan jendela ujian.</li>
                                            <li>Hanya diperbolehkan satu wajah yang berada di depan kamera.</li>
                                            <li>Ujian akan berakhir dan tersimpan secara otomatis bila waktu habis.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Right Panel: Camera Capture Test (5 cols) -->
                        <div class="md:col-span-5 flex flex-col gap-6 w-full items-center">
                            
                            <h4 class="font-bold text-xs uppercase tracking-wider text-slate-400 self-start">Uji Coba Kamera web</h4>
                            
                            <div class="relative w-full aspect-[4/3] rounded-2xl overflow-hidden bg-slate-950 border border-slate-800 shadow-inner flex items-center justify-center group">
                                <!-- Scanning Overlay Matrix Grid -->
                                <div class="absolute inset-0 bg-[linear-gradient(rgba(99,102,241,0.02)_1px,transparent_1px),linear-gradient(90deg,rgba(99,102,241,0.02)_1px,transparent_1px)] bg-[size:10px_10px] z-0"></div>
                                
                                <video id="camera-test" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1] z-10"></video>
                                
                                <div id="camera-status" class="absolute bottom-3 left-3 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-900 border border-slate-800 text-slate-400 z-25 transition">
                                    Mempersiapkan Kamera...
                                </div>
                            </div>
                            
                            <p id="camera-error" class="text-xs text-rose-400 bg-rose-500/10 border border-rose-500/20 px-3.5 py-2.5 rounded-xl hidden w-full text-center leading-normal"></p>

                            <!-- Form and Actions -->
                            <form id="consent-form" action="{{ route('student.exams.start', $exam) }}" method="POST" class="w-full">
                                @csrf
                                <input type="hidden" name="camera_granted" id="camera-granted" value="0">

                                <div class="mb-6 bg-slate-900/40 border border-slate-800/60 p-4 rounded-xl">
                                    <label class="flex items-start cursor-pointer">
                                        <input type="checkbox" id="consent-checkbox" required 
                                               class="mt-1 rounded-md border-slate-800 bg-slate-950 text-indigo-600 focus:ring-indigo-500 focus:ring-offset-slate-950">
                                        <span class="ml-3 text-xs text-slate-350 leading-relaxed select-none">
                                            Saya memahami dan menyetujui bahwa ujian ini menggunakan pengawasan kamera lokal. Saya bersedia wajah saya dianalisis oleh AI di browser demi ketertiban ujian.
                                        </span>
                                    </label>
                                </div>

                                <button type="submit" id="start-btn" disabled
                                        class="w-full inline-flex items-center justify-center px-6 py-4 bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 text-white rounded-xl text-sm font-bold uppercase tracking-wider shadow-lg shadow-indigo-600/10 disabled:from-slate-800 disabled:to-slate-800 disabled:text-slate-500 disabled:border-slate-800 disabled:cursor-not-allowed disabled:shadow-none transition duration-150 gap-2">
                                    <span>Akses Lembar Soal Ujian</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </form>

                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const video = document.getElementById('camera-test');
            const status = document.getElementById('camera-status');
            const errorEl = document.getElementById('camera-error');
            const consentCheckbox = document.getElementById('consent-checkbox');
            const startBtn = document.getElementById('start-btn');
            const cameraGrantedInput = document.getElementById('camera-granted');
            
            let cameraGranted = false;

            // Request camera access
            async function initCamera() {
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({
                        video: { width: 640, height: 480, facingMode: 'user' },
                        audio: false
                    });
                    
                    video.srcObject = stream;
                    cameraGranted = true;
                    cameraGrantedInput.value = '1';
                    status.textContent = 'KAMERA AKTIF';
                    status.classList.remove('text-slate-400', 'bg-slate-900', 'border-slate-800');
                    status.classList.add('bg-emerald-500/80', 'text-white', 'border-emerald-500/20');
                    updateStartButton();
                } catch (err) {
                    cameraGranted = false;
                    status.textContent = 'KAMERA DITOLAK';
                    status.classList.remove('text-slate-400', 'bg-slate-900', 'border-slate-800');
                    status.classList.add('bg-rose-500/80', 'text-white', 'border-rose-500/20');
                    errorEl.textContent = 'Akses kamera ditolak. Silakan izinkan kamera pada browser Anda lalu muat ulang halaman ini.';
                    errorEl.classList.remove('hidden');
                }
            }

            function updateStartButton() {
                startBtn.disabled = !(cameraGranted && consentCheckbox.checked);
            }

            consentCheckbox.addEventListener('change', updateStartButton);

            // Stop camera when leaving page
            window.addEventListener('beforeunload', () => {
                if (video.srcObject) {
                    video.srcObject.getTracks().forEach(track => track.stop());
                }
            });

            initCamera();
        })();
    </script>
</x-app-layout>
