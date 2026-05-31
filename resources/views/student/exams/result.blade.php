{{-- Student: Exam Result Page --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-2xl text-white leading-tight">
                {{ __('Hasil Ujian') }}
            </h2>
            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-900 border border-slate-800 text-slate-400">
                Sesi ID: #{{ $session->id }}
            </span>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            
            <!-- Result Main Card -->
            <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl overflow-hidden backdrop-blur p-6 sm:p-8">
                
                <div class="border-b border-slate-800/60 pb-6 mb-6">
                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-indigo-500/10 border border-indigo-500/20 text-indigo-400">
                        Hasil Evaluasi Ujian
                    </span>
                    <h3 class="text-2xl font-extrabold text-white mt-2 leading-tight">
                        {{ $session->exam->title }}
                    </h3>
                    
                    <p class="text-xs text-slate-400 mt-2">
                        Selesai dikerjakan pada {{ $session->ended_at?->format('d M Y, H:i') ?? 'N/A' }} WIB
                    </p>
                </div>

                <!-- Score Dashboard Display -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    
                    <!-- Exam Score Widget -->
                    @php
                        $isPassed = $session->percentage_score >= $session->exam->passing_score;
                    @endphp
                    <div class="flex flex-col justify-between p-6 rounded-2xl border transition duration-300 {{ $isPassed ? 'bg-emerald-500/5 border-emerald-500/20 text-emerald-400' : 'bg-rose-500/5 border-rose-500/20 text-rose-450' }}">
                        <div>
                            <span class="text-[10px] font-extrabold uppercase tracking-wider opacity-85">Nilai Akhir</span>
                            <div class="text-4xl font-black mt-2 leading-none">
                                {{ number_format($session->percentage_score, 1) }}%
                            </div>
                            <div class="text-xs font-semibold opacity-70 mt-2">
                                Skor: {{ $session->score }} / {{ $session->total_points }} poin
                            </div>
                        </div>
                        
                        <div class="mt-5">
                            @if($isPassed)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 border border-emerald-500/20 text-emerald-400">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    Lulus
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-500/10 border border-rose-500/20 text-rose-400">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                    Tidak Lulus
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Session Status Widget -->
                    <div class="flex flex-col justify-between p-6 rounded-2xl border border-slate-800/80 bg-slate-900/40">
                        <div>
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Status Sesi</span>
                            <h4 class="text-lg font-extrabold text-white mt-2">Status Penyerahan</h4>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Lembar jawaban berhasil disimpan ke pangkalan data.
                            </p>
                        </div>
                        <div class="mt-5">
                            @if($session->status === 'completed')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 border border-emerald-500/20 text-emerald-400">
                                    Normal Selesai
                                </span>
                            @elseif($session->status === 'flagged')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-500/10 border border-amber-500/20 text-amber-400 animate-pulse">
                                    Ditinjau Pengawas
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-800 border border-slate-700 text-slate-400">
                                    {{ ucfirst($session->status) }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Proctoring Integrity Score Widget -->
                    @php
                        $isHighRisk = $session->isHighRisk();
                    @endphp
                    <div class="flex flex-col justify-between p-6 rounded-2xl border transition duration-300 {{ $isHighRisk ? 'bg-rose-500/5 border-rose-500/20 text-rose-400' : 'bg-slate-900/40 border-slate-800/80' }}">
                        <div>
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Tingkat Integritas</span>
                            <div class="flex items-baseline gap-1 mt-2">
                                <span class="text-3xl font-black text-white">{{ $session->proctoring_score }}</span>
                                <span class="text-xs text-slate-500">/ {{ $session->exam->max_proctoring_score }} pts</span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                                Total akumulasi poin pelanggaran dari deteksi kamera & sistem.
                            </p>
                        </div>
                        <div class="mt-5">
                            @if($isHighRisk)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-500/10 border border-rose-500/20 text-rose-455">
                                    Risiko Tinggi
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-500/10 border border-indigo-500/20 text-indigo-400">
                                    Sangat Aman
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Stats Footer Panel -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 p-4.5 bg-[#090d16]/50 border border-slate-800/60 rounded-xl text-xs font-semibold">
                    <div class="flex flex-col gap-0.5">
                        <span class="text-[10px] uppercase text-slate-500">Mulai</span>
                        <span class="text-slate-200">{{ $session->started_at->format('H:i:s') }} WIB</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="text-[10px] uppercase text-slate-500">Selesai</span>
                        <span class="text-slate-200">{{ $session->ended_at?->format('H:i:s') ?? 'N/A' }} WIB</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="text-[10px] uppercase text-slate-500">Perpindahan Tab</span>
                        <span class="text-slate-200">{{ $session->tab_switches }} Kali</span>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <span class="text-[10px] uppercase text-slate-500">Event Mencurigakan</span>
                        <span class="text-rose-400">{{ $session->suspicious_event_count }} Terdeteksi</span>
                    </div>
                </div>
            </div>

            <!-- Proctoring Events Timeline Card -->
            @if($session->proctoringEvents->count() > 0)
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur space-y-4">
                    <h4 class="text-sm font-extrabold text-white uppercase tracking-wider">
                        Log Aktivitas Deteksi AI
                    </h4>
                    <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                        @foreach($session->proctoringEvents as $event)
                            <div class="flex items-center justify-between p-3.5 rounded-xl border border-slate-850/60 {{ $event->severity === 'critical' ? 'bg-rose-500/5 border-rose-500/10 text-rose-350' : ($event->severity === 'warning' ? 'bg-amber-500/5 border-amber-500/10 text-amber-350' : 'bg-slate-900/20 border-slate-800/60') }}">
                                <div class="flex items-center gap-3">
                                    @if($event->severity === 'critical')
                                        <div class="w-7 h-7 rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-450 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                            </svg>
                                        </div>
                                    @elseif($event->severity === 'warning')
                                        <div class="w-7 h-7 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-450 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                            </svg>
                                        </div>
                                    @else
                                        <div class="w-7 h-7 rounded-lg bg-slate-800 border border-slate-750 text-slate-400 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        </div>
                                    @endif
                                    <span class="text-xs font-semibold text-slate-200">{{ $event->description }}</span>
                                </div>
                                <div class="flex items-center gap-4 text-xs font-bold">
                                    @if($event->score_delta > 0)
                                        <span class="text-rose-450 bg-rose-500/10 px-2 py-0.5 rounded border border-rose-500/15">+{{ $event->score_delta }} Poin</span>
                                    @endif
                                    <span class="text-slate-500 font-mono">{{ $event->client_timestamp->format('H:i:s') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Back navigation button -->
            <div class="text-center pt-4">
                <a href="{{ route('student.exams.available') }}" 
                   class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl border border-slate-850 hover:border-slate-800 bg-slate-900/60 text-slate-400 hover:text-white font-semibold text-xs uppercase tracking-wider transition">
                    <span>← Kembali Ke Daftar Ujian</span>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
