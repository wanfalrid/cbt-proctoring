{{-- Student: Available Exams List --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-2xl text-white leading-tight">
            {{ __('Daftar Ujian Tersedia') }}
        </h2>
        <p class="text-sm text-slate-400 mt-1">Silakan pilih ujian aktif di bawah ini untuk memulai sesi.</p>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            @if(session('success'))
                <div class="mb-6 bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3 rounded-xl text-sm flex items-center gap-3">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 bg-rose-500/10 border border-rose-500/20 text-rose-400 px-4 py-3 rounded-xl text-sm flex items-center gap-3">
                    <span class="w-2 h-2 rounded-full bg-rose-400 animate-ping"></span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(session('info'))
                <div class="mb-6 bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 px-4 py-3 rounded-xl text-sm flex items-center gap-3">
                    <span class="w-2 h-2 rounded-full bg-indigo-400 animate-ping"></span>
                    <span>{{ session('info') }}</span>
                </div>
            @endif

            @if($exams->isEmpty())
                <div class="bg-[#0e1322]/50 border border-slate-800/80 rounded-2xl p-12 text-center max-w-xl mx-auto backdrop-blur">
                    <div class="w-16 h-16 rounded-2xl bg-slate-900/60 border border-slate-800 flex items-center justify-center mx-auto mb-6 text-slate-500">
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-white mb-2">Belum Ada Ujian Tersedia</h3>
                    <p class="text-sm text-slate-400 leading-relaxed">
                        Saat ini tidak ada sesi ujian yang dijadwalkan untuk Anda. Hubungi pengawas Anda jika ada kekeliruan.
                    </p>
                </div>
            @else
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($exams as $exam)
                        <div class="bg-[#0e1322]/50 border border-slate-800/80 rounded-2xl p-6 hover:bg-[#0e1322]/80 transition duration-300 backdrop-blur shadow-xl glow-card flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-4">
                                    <h3 class="text-lg font-bold text-white leading-snug">
                                        {{ $exam->title }}
                                    </h3>
                                    <!-- Status Pill -->
                                    @php
                                        $sessionStatus = $userSessions[$exam->id] ?? null;
                                    @endphp
                                    @if($sessionStatus === 'completed' || $sessionStatus === 'flagged')
                                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-slate-800 border border-slate-700 text-slate-400">
                                            Selesai
                                        </span>
                                    @elseif($sessionStatus === 'in_progress')
                                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-amber-500/10 border border-amber-500/20 text-amber-400 animate-pulse">
                                            Sedang Ujian
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-indigo-500/10 border border-indigo-500/20 text-indigo-400">
                                            Aktif
                                        </span>
                                    @endif
                                </div>
                                
                                @if($exam->description)
                                    <p class="mt-3 text-sm text-slate-400 leading-relaxed">
                                        {{ Str::limit($exam->description, 100) }}
                                    </p>
                                @endif

                                <div class="mt-5 pt-4 border-t border-slate-800/60 space-y-2.5 text-xs text-slate-400 font-medium">
                                    <div class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span>Durasi: <strong class="text-slate-200">{{ $exam->duration_minutes }} menit</strong></span>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span>Jumlah: <strong class="text-slate-200">{{ $exam->questions_count }} Soal</strong></span>
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                        <span>Batas Akhir: <strong class="text-slate-200">{{ $exam->available_until->format('d M Y, H:i') }}</strong></span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 pt-4">
                                @if($sessionStatus === 'completed' || $sessionStatus === 'flagged')
                                    <button class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-slate-800/80 border border-slate-700/80 text-slate-400 rounded-xl text-sm font-semibold cursor-not-allowed gap-2" disabled>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        <span>Selesai Dikerjakan</span>
                                    </button>
                                @elseif($sessionStatus === 'in_progress')
                                    <a href="{{ route('student.exams.consent', $exam) }}" 
                                       class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-400 hover:to-orange-400 text-white rounded-xl text-sm font-semibold transition hover:shadow-lg hover:shadow-amber-500/10 gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                        </svg>
                                        <span>Lanjutkan Ujian</span>
                                    </a>
                                @else
                                    <a href="{{ route('student.exams.consent', $exam) }}" 
                                       class="w-full inline-flex items-center justify-center px-4 py-2.5 bg-gradient-to-r from-indigo-650 to-violet-650 hover:from-indigo-600 hover:to-violet-600 text-white rounded-xl text-sm font-semibold transition hover:shadow-lg hover:shadow-indigo-600/20 gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span>Mulai Ujian</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
