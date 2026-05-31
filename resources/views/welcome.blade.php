<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'CBT Proctoring System') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <!-- Fallback Tailwind CSS if not built -->
            <script src="https://cdn.tailwindcss.com"></script>
            <script>
                tailwind.config = {
                    darkMode: 'class',
                    theme: {
                        extend: {
                            fontFamily: {
                                sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                            }
                        }
                    }
                }
            </script>
        @endif

        <style>
            body {
                font-family: 'Plus Jakarta Sans', sans-serif;
                background-color: #0b0f19;
            }
            .glow-blur {
                filter: blur(120px);
                opacity: 0.15;
            }
            .glow-card:hover {
                box-shadow: 0 0 30px rgba(99, 102, 241, 0.15);
                border-color: rgba(99, 102, 241, 0.3);
            }
            .animate-pulse-slow {
                animation: pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite;
            }
            @keyframes pulse {
                0%, 100% { opacity: 1; transform: scale(1); }
                50% { opacity: .7; transform: scale(1.05); }
            }
        </style>
    </head>
    <body class="text-slate-200 min-h-screen relative overflow-x-hidden flex flex-col justify-between selection:bg-indigo-500 selection:text-white">
        
        <!-- Background Glowing Orbs -->
        <div class="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] rounded-full bg-indigo-600 glow-blur -z-10"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-[50%] h-[50%] rounded-full bg-violet-600 glow-blur -z-10"></div>
        <div class="absolute top-[40%] right-[10%] w-[30%] h-[30%] rounded-full bg-emerald-600 glow-blur -z-10 opacity-10"></div>

        <!-- Top Header Navigation -->
        <header class="w-full max-w-7xl mx-auto px-6 py-6 flex items-center justify-between z-10">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 flex items-center justify-center shadow-lg shadow-indigo-500/20">
                    <!-- Scanner Eye Icon -->
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </div>
                <div>
                    <span class="text-white font-bold tracking-tight text-lg">SmartProctor</span>
                    <span class="text-indigo-400 font-semibold text-xs ml-1 px-1.5 py-0.5 rounded bg-indigo-500/10 border border-indigo-500/20">CBT</span>
                </div>
            </div>

            @if (Route::has('login'))
                <nav class="flex items-center gap-3">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-500 transition shadow-lg shadow-indigo-600/20 flex items-center gap-2">
                            <span>Buka Dashboard</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-slate-300 hover:text-white transition hover:bg-slate-800/40">
                            Log In
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-slate-850 border border-slate-700 hover:bg-slate-850/80 transition">
                                Register
                            </a>
                        @endif
                    @endauth
                </nav>
            @endif
        </header>

        <!-- Main Content Area -->
        <main class="flex-grow flex flex-col justify-center max-w-7xl w-full mx-auto px-6 py-12 gap-24 z-10">
            
            <!-- Hero & Demo Section -->
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center min-h-[60vh]">
                
                <!-- Left Text Column -->
                <div class="lg:col-span-6 flex flex-col items-start text-left">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold tracking-wider text-indigo-400 bg-indigo-500/10 border border-indigo-500/20 uppercase mb-6 animate-pulse-slow">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                        AI Proctoring Active
                    </span>
                    
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold tracking-tight text-white leading-tight">
                        Integritas Ujian <br />
                        <span class="bg-clip-text text-transparent bg-gradient-to-r from-indigo-400 via-violet-400 to-purple-400">Tanpa Batas</span>
                    </h1>
                    
                    <p class="mt-6 text-lg text-slate-400 max-w-xl leading-relaxed">
                        Sistem CBT Cerdas dengan pengawasan AI berbasis Client-Side. Seluruh pemrosesan wajah, deteksi gerakan, dan kalkulasi sudut pandang diproses 100% lokal di browser peserta demi privasi absolut.
                    </p>
                    
                    <div class="mt-10 flex flex-col sm:flex-row gap-4 w-full sm:w-auto">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="px-8 py-4 rounded-xl font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 transition shadow-xl shadow-indigo-600/30 flex items-center justify-center gap-3">
                                <span>Akses Dashboard</span>
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="px-8 py-4 rounded-xl font-semibold text-white bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-500 hover:to-violet-500 transition shadow-xl shadow-indigo-600/30 flex items-center justify-center gap-3">
                                <span>Akses Ruang Ujian</span>
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                                </svg>
                            </a>
                            <a href="#features" class="px-8 py-4 rounded-xl font-semibold text-slate-300 hover:text-white border border-slate-700 hover:border-slate-600 transition bg-slate-900/40 backdrop-blur flex items-center justify-center">
                                Pelajari Sistem
                            </a>
                        @endauth
                    </div>
                </div>

                <!-- Right Visual Demo Mockup Column -->
                <div class="lg:col-span-6 w-full flex justify-center lg:justify-end">
                    <div class="relative w-full max-w-xl aspect-[4/3] rounded-2xl border border-slate-800 bg-[#0e1322]/80 backdrop-blur shadow-2xl p-4 flex flex-col gap-3 group overflow-hidden">
                        
                        <!-- Header Bar -->
                        <div class="flex items-center justify-between pb-2 border-b border-slate-800/80">
                            <div class="flex items-center gap-1.5">
                                <span class="w-3.5 h-3.5 rounded-full bg-rose-500/80"></span>
                                <span class="w-3.5 h-3.5 rounded-full bg-amber-500/80"></span>
                                <span class="w-3.5 h-3.5 rounded-full bg-emerald-500/80"></span>
                            </div>
                            <div class="flex items-center gap-2 px-3 py-1 rounded-lg bg-slate-900 border border-slate-800 text-[11px] text-slate-400 font-medium">
                                <svg class="w-3.5 h-3.5 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                <span>https://cbt.smartproctor.ac.id/exam/session-4912</span>
                            </div>
                            <div class="w-14"></div>
                        </div>

                        <!-- Browser Mock Content Body -->
                        <div class="flex-grow grid grid-cols-12 gap-3 h-[calc(100%-40px)] overflow-hidden">
                            
                            <!-- Left: Exam Question Sheet (7 cols) -->
                            <div class="col-span-7 flex flex-col justify-between border border-slate-800/50 bg-[#090d16]/50 rounded-xl p-3.5 no-select">
                                <div class="flex flex-col gap-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-500">Pertanyaan 12 dari 40</span>
                                        <span class="text-[11px] font-bold text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded border border-rose-500/20">Sisa 54:12</span>
                                    </div>
                                    <h3 class="text-xs font-semibold text-slate-200 mt-1 leading-normal">
                                        Diberikan sebuah silinder pejal bermassa M dan berjari-jari R menggelinding murni pada bidang miring kasar dengan sudut kemiringan &theta;. Tentukan besar percepatan linier silinder tersebut!
                                    </h3>
                                    <div class="flex flex-col gap-2 mt-3">
                                        <!-- Mock Option A -->
                                        <div class="flex items-center gap-2.5 p-2 rounded-lg border border-slate-800 bg-slate-900/30 text-[11px]">
                                            <span class="w-4 h-4 rounded-full border border-slate-700 flex items-center justify-center text-[9px] text-slate-400 font-bold shrink-0">A</span>
                                            <span class="text-slate-400">a = 1/2 g sin &theta;</span>
                                        </div>
                                        <!-- Mock Option B (Selected) -->
                                        <div class="flex items-center gap-2.5 p-2 rounded-lg border border-indigo-500/30 bg-indigo-500/10 text-[11px]">
                                            <span class="w-4 h-4 rounded-full border border-indigo-500 bg-indigo-600 flex items-center justify-center text-[9px] text-white font-bold shrink-0">B</span>
                                            <span class="text-indigo-200 font-medium">a = 2/3 g sin &theta;</span>
                                        </div>
                                        <!-- Mock Option C -->
                                        <div class="flex items-center gap-2.5 p-2 rounded-lg border border-slate-800 bg-slate-900/30 text-[11px]">
                                            <span class="w-4 h-4 rounded-full border border-slate-700 flex items-center justify-center text-[9px] text-slate-400 font-bold shrink-0">C</span>
                                            <span class="text-slate-400">a = 3/4 g sin &theta;</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex justify-between mt-3 pt-2 border-t border-slate-800/50">
                                    <button class="px-2.5 py-1 rounded bg-slate-800 border border-slate-750 text-[10px] text-slate-400 font-semibold" disabled>Sebelumnya</button>
                                    <button class="px-3 py-1 rounded bg-indigo-650 text-[10px] text-white font-semibold">Simpan & Lanjut</button>
                                </div>
                            </div>

                            <!-- Right: Proctoring Feed & Logs (5 cols) -->
                            <div class="col-span-5 flex flex-col gap-3">
                                <!-- Camera Feed Mockup -->
                                <div class="relative flex-grow rounded-xl overflow-hidden bg-slate-950 border border-slate-800/60 shadow-inner flex items-center justify-center">
                                    
                                    <!-- Scanning Overlay Matrix Grid -->
                                    <div class="absolute inset-0 bg-[linear-gradient(rgba(99,102,241,0.03)_1px,transparent_1px),linear-gradient(90deg,rgba(99,102,241,0.03)_1px,transparent_1px)] bg-[size:10px_10px] z-0"></div>
                                    
                                    <!-- Pulse Scanning Laser Line -->
                                    <div class="absolute w-full h-[1.5px] bg-gradient-to-r from-transparent via-indigo-500 to-transparent top-1/3 animate-bounce z-10 opacity-70"></div>
                                    
                                    <!-- Webcam Live Outline Vector Face -->
                                    <svg class="w-24 h-24 text-indigo-400/30 z-10" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <!-- Face Oval -->
                                        <path d="M50 85C28 85 22 70 22 45C22 25 32 15 50 15C68 15 78 25 78 45C78 70 72 85 50 85Z" stroke="currentColor" stroke-width="1.5" stroke-dasharray="2 2" />
                                        <!-- Bounding Face Tracking Rect (Target) -->
                                        <rect x="25" y="18" width="50" height="64" rx="6" stroke="#6366f1" stroke-width="1.5" class="animate-pulse" />
                                        <!-- Landmark Nodes -->
                                        <circle cx="50" cy="50" r="1.5" fill="#10b981" /> <!-- Nose -->
                                        <circle cx="38" cy="40" r="1.5" fill="#6366f1" /> <!-- Left Eye -->
                                        <circle cx="62" cy="40" r="1.5" fill="#6366f1" /> <!-- Right Eye -->
                                        <circle cx="50" cy="68" r="1.5" fill="#6366f1" /> <!-- Mouth -->
                                        <path d="M38 40 L62 40 M50 50 L50 68" stroke="#6366f1" stroke-width="0.75" opacity="0.5" />
                                    </svg>
                                    
                                    <!-- Indicators Overlay -->
                                    <span class="absolute top-2 left-2 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[8px] font-bold bg-indigo-500/80 text-white z-10">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                                        WEBCAM
                                    </span>
                                    <span class="absolute top-2 right-2 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[8px] font-bold bg-emerald-500/90 text-white z-10">
                                        SECURE
                                    </span>

                                    <!-- Face Landmark Angle Vector Display Overlay -->
                                    <div class="absolute bottom-2 left-2 flex flex-col gap-0.5 bg-slate-900/90 border border-slate-800/80 px-2 py-1 rounded text-[8px] text-slate-300 font-mono z-10">
                                        <span>YAW: -2.3°</span>
                                        <span>PITCH: +1.0°</span>
                                    </div>
                                </div>

                                <!-- AI Detector Logs -->
                                <div class="bg-[#090d16]/80 border border-slate-800/60 rounded-xl p-2.5 font-mono text-[9px] text-slate-400 flex flex-col gap-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">STATUS MONITOR</span>
                                        <span class="text-emerald-400 font-bold">NORMAL</span>
                                    </div>
                                    <div class="h-[1px] bg-slate-800/60"></div>
                                    <div class="flex justify-between">
                                        <span>Face detected:</span>
                                        <span class="text-indigo-400">1 candidate</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Tab switches:</span>
                                        <span class="text-slate-300">0</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>Gaze Status:</span>
                                        <span class="text-emerald-400">CENTER</span>
                                    </div>
                                    <div class="flex justify-between font-bold text-slate-200">
                                        <span>Integrity Score:</span>
                                        <span class="text-emerald-400">100 / 100</span>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </section>

            <!-- Features Grid Section -->
            <section id="features" class="flex flex-col gap-12 pt-12">
                <div class="text-center max-w-2xl mx-auto flex flex-col gap-3">
                    <h2 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                        Bagaimana SmartProctor Bekerja?
                    </h2>
                    <p class="text-slate-400 text-base leading-relaxed">
                        Kami menggabungkan akurasi kecerdasan buatan dengan keamanan privasi tertinggi, semuanya dieksekusi secara instan di peramban kandidat.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <!-- Feature Card 1 -->
                    <div class="flex flex-col items-start p-8 rounded-2xl border border-slate-800 bg-[#0e1322]/50 hover:bg-[#0e1322]/80 transition-all duration-300 glow-card group">
                        <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center mb-6 shadow-md shadow-indigo-500/5 group-hover:scale-110 transition duration-300">
                            <!-- CPU/AI Chip Icon -->
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-white mb-3">Computer Vision Lokal</h3>
                        <p class="text-slate-400 text-sm leading-relaxed">
                            Mengukur rotasi kepala peserta (yaw, pitch, roll) serta mendeteksi multi-wajah atau ketidakhadiran di depan kamera secara instan menggunakan MediaPipe.
                        </p>
                    </div>

                    <!-- Feature Card 2 -->
                    <div class="flex flex-col items-start p-8 rounded-2xl border border-slate-800 bg-[#0e1322]/50 hover:bg-[#0e1322]/80 transition-all duration-300 glow-card group">
                        <div class="w-12 h-12 rounded-xl bg-violet-500/10 border border-violet-500/20 text-violet-400 flex items-center justify-center mb-6 shadow-md shadow-violet-500/5 group-hover:scale-110 transition duration-300">
                            <!-- Shield Secure Icon -->
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-white mb-3">Privasi Absolut</h3>
                        <p class="text-slate-400 text-sm leading-relaxed">
                            Video streaming dari kamera web Anda diproses murni secara lokal di dalam peramban. Tidak ada aliran video atau wajah biometrik yang diunggah ke server mana pun.
                        </p>
                    </div>

                    <!-- Feature Card 3 -->
                    <div class="flex flex-col items-start p-8 rounded-2xl border border-slate-800 bg-[#0e1322]/50 hover:bg-[#0e1322]/80 transition-all duration-300 glow-card group">
                        <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center mb-6 shadow-md shadow-emerald-500/5 group-hover:scale-110 transition duration-300">
                            <!-- Logs Chart Icon -->
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-white mb-3">Log Transparan</h3>
                        <p class="text-slate-400 text-sm leading-relaxed">
                            Hanya nilai numerik (skor integritas, riwayat keluar tab) yang dikirim ke sistem pengawas untuk pencatatan riwayat kejujuran selama masa ujian berlangsung.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Statistics Banner Section -->
            <section class="border border-slate-800 bg-[#0c101c]/40 backdrop-blur rounded-3xl p-8 lg:p-12 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-64 h-64 rounded-full bg-indigo-500 opacity-5 blur-[100px]"></div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center divide-y md:divide-y-0 md:divide-x divide-slate-800">
                    <div class="flex flex-col items-center p-4">
                        <span class="text-4xl lg:text-5xl font-black text-indigo-400 tracking-tight">0 ms</span>
                        <h4 class="text-slate-200 font-semibold text-base mt-2">Latency Streaming</h4>
                        <p class="text-slate-400 text-xs mt-1 max-w-[200px]">Pemrosesan langsung di client menjamin respons seketika bebas lag server.</p>
                    </div>
                    
                    <div class="flex flex-col items-center p-4 pt-8 md:pt-4">
                        <span class="text-4xl lg:text-5xl font-black text-violet-400 tracking-tight">100%</span>
                        <h4 class="text-slate-200 font-semibold text-base mt-2">Privacy Protected</h4>
                        <p class="text-slate-400 text-xs mt-1 max-w-[200px]">Memenuhi standar kepatuhan regulasi privasi data global dan nasional.</p>
                    </div>
                    
                    <div class="flex flex-col items-center p-4 pt-8 md:pt-4">
                        <span class="text-4xl lg:text-5xl font-black text-emerald-400 tracking-tight">100</span>
                        <h4 class="text-slate-200 font-semibold text-base mt-2">Base Integrity</h4>
                        <p class="text-slate-400 text-xs mt-1 max-w-[200px]">Sistem berbasis poin awal 100 yang akan berkurang jika melanggar ketentuan.</p>
                    </div>
                </div>
            </section>

            <!-- Call to Action Banner -->
            <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-900/40 to-violet-900/30 border border-indigo-500/20 p-8 md:p-12 lg:py-16 text-center flex flex-col items-center gap-6 shadow-xl shadow-indigo-950/20">
                <h2 class="text-3xl font-extrabold text-white sm:text-4xl max-w-xl">
                    Siap Memulai Ujian Bersama SmartProctor?
                </h2>
                <p class="text-slate-350 text-base max-w-lg leading-relaxed">
                    Masuk ke akun Anda atau daftarkan instansi/diri Anda sebagai peserta atau pengawas untuk mengelola sistem ujian cerdas ini.
                </p>
                <div class="mt-4 flex flex-col sm:flex-row gap-4">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="px-8 py-4 rounded-xl font-bold text-indigo-900 bg-white hover:bg-slate-100 transition shadow-lg flex items-center justify-center gap-2">
                            <span>Buka Dashboard</span>
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-8 py-4 rounded-xl font-bold text-indigo-900 bg-white hover:bg-slate-100 transition shadow-lg flex items-center justify-center gap-2">
                            <span>Log In Sekarang</span>
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="px-8 py-4 rounded-xl font-semibold text-white border border-indigo-400/30 hover:border-indigo-400/50 bg-indigo-500/10 transition flex items-center justify-center">
                                Daftar Akun Baru
                            </a>
                        @endif
                    @endauth
                </div>
            </section>

        </main>

        <!-- Footer Area -->
        <footer class="w-full border-t border-slate-900 bg-[#06080f] py-8 z-10">
            <div class="max-w-7xl mx-auto px-6 flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <span class="text-white font-bold text-sm">SmartProctor</span>
                    <span class="text-[10px] text-slate-500 font-mono">v1.0.0</span>
                </div>
                <p class="text-xs text-slate-500 text-center">
                    Dibuat dengan Laravel, Tailwind CSS, & MediaPipe. © 2026 SmartProctor CBT System. Hak Cipta Dilindungi.
                </p>
                <div class="flex items-center gap-4">
                    <span class="text-[10px] text-emerald-500 bg-emerald-500/10 px-2 py-0.5 rounded border border-emerald-500/20 font-bold">
                        SYSTEM ONLINE
                    </span>
                </div>
            </div>
        </footer>

    </body>
</html>
