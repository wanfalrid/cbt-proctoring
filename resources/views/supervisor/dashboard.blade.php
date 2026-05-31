{{-- Supervisor: Dashboard --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-2xl text-white leading-tight">
                {{ __('Dashboard Pengawas') }}
            </h2>
            <a href="{{ route('supervisor.exams.create') }}" 
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-indigo-650 to-violet-650 hover:from-indigo-600 hover:to-violet-600 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-indigo-600/10">
                <span>+ Buat Ujian Baru</span>
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            
            <!-- Stats Dashboard Summary -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                <!-- Stat: Total Exams -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-6 backdrop-blur flex items-center justify-between">
                    <div class="space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Total Ujian</span>
                        <div class="text-3xl font-black text-white">
                            {{ $stats['total_exams'] }}
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                </div>

                <!-- Stat: Active Sessions -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-6 backdrop-blur flex items-center justify-between">
                    <div class="space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Sesi Aktif Sekarang</span>
                        <div class="text-3xl font-black text-emerald-400 flex items-center gap-2">
                            <span>{{ $stats['active_sessions'] }}</span>
                            @if($stats['active_sessions'] > 0)
                                <span class="flex h-2.5 w-2.5 relative">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                </div>

                <!-- Stat: Flagged Today -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-6 backdrop-blur flex items-center justify-between">
                    <div class="space-y-1">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Peringatan Hari Ini</span>
                        <div class="text-3xl font-black text-rose-455">
                            {{ $stats['flagged_today'] }}
                        </div>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Dashboard Modules Details Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                
                <!-- Card: Active Sessions -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur flex flex-col justify-between min-h-[400px]">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-800/60 pb-4 mb-4">
                            <h3 class="text-base font-extrabold text-white">Monitoring Sesi Aktif</h3>
                            @if($activeSessions->isNotEmpty())
                                <span class="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider bg-emerald-500/10 border border-emerald-500/20 text-emerald-450 animate-pulse">
                                    LIVE MONITORING
                                </span>
                            @endif
                        </div>

                        @if($activeSessions->isEmpty())
                            <div class="flex flex-col items-center justify-center py-16 text-slate-500 gap-4">
                                <svg class="h-10 w-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <p class="text-xs font-semibold">Tidak ada sesi ujian aktif saat ini</p>
                            </div>
                        @else
                            <div class="space-y-3 max-h-[340px] overflow-y-auto pr-1">
                                @foreach($activeSessions as $session)
                                    <a href="{{ route('supervisor.monitor.session', $session) }}" 
                                       class="block p-4 bg-[#090d16]/40 border border-slate-850/80 rounded-xl hover:border-slate-800 hover:bg-[#090d16]/80 transition duration-150 group">
                                        <div class="flex items-center justify-between">
                                            <div class="space-y-1">
                                                <div class="font-extrabold text-sm text-slate-200 group-hover:text-white transition">
                                                    {{ $session->user->name }}
                                                </div>
                                                <div class="text-xs text-slate-455 font-semibold">
                                                    {{ $session->exam->title }}
                                                </div>
                                            </div>
                                            
                                            <div class="flex items-center gap-4">
                                                <div class="text-right">
                                                    @php
                                                        $score = $session->proctoring_score;
                                                        $scoreColor = $score > 30 ? 'text-rose-455 bg-rose-500/10 border-rose-500/20' : ($score > 15 ? 'text-amber-450 bg-amber-500/10 border-amber-500/20' : 'text-emerald-450 bg-emerald-500/10 border-emerald-500/20');
                                                    @endphp
                                                    <span class="inline-flex items-center font-mono font-black text-sm px-2 py-0.5 border rounded {{ $scoreColor }}">
                                                        {{ $score }}
                                                    </span>
                                                    <div class="text-[9px] text-slate-500 font-bold uppercase mt-1">Pelanggaran</div>
                                                </div>
                                                <span class="text-slate-600 group-hover:text-slate-400 transition text-sm">→</span>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Card: Your Exams -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur flex flex-col justify-between min-h-[400px]">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-800/60 pb-4 mb-4">
                            <h3 class="text-base font-extrabold text-white">Daftar Sesi Ujian</h3>
                            <a href="{{ route('supervisor.exams.index') }}" 
                               class="text-xs font-bold text-indigo-400 hover:text-indigo-300 uppercase tracking-wider">
                                Lihat Semua →
                            </a>
                        </div>

                        @if($exams->isEmpty())
                            <div class="flex flex-col items-center justify-center py-16 text-slate-500 gap-4 text-center">
                                <svg class="h-10 w-10 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.5 0 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.5.477-4.5 1.253" />
                                </svg>
                                <div>
                                    <p class="text-xs font-semibold">Anda belum membuat sesi ujian</p>
                                    <a href="{{ route('supervisor.exams.create') }}" 
                                       class="inline-flex items-center gap-1.5 mt-3.5 px-4 py-2 border border-slate-800 hover:border-slate-700 bg-slate-900/60 hover:bg-slate-900 rounded-xl text-xs font-bold text-slate-400 hover:text-white transition">
                                        Buat Ujian Pertama Anda
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="space-y-3.5 max-h-[300px] overflow-y-auto pr-1">
                                @foreach($exams as $exam)
                                    <div class="p-4 bg-[#090d16]/40 border border-slate-850/80 rounded-xl">
                                        <div class="flex items-center justify-between">
                                            <div class="space-y-1">
                                                <a href="{{ route('supervisor.exams.show', $exam) }}" 
                                                   class="font-extrabold text-sm text-slate-200 hover:text-indigo-400 transition leading-snug block">
                                                    {{ $exam->title }}
                                                </a>
                                                <div class="text-[10px] text-slate-455 font-bold uppercase">
                                                    {{ $exam->questions_count }} Soal • {{ $exam->sessions_count }} Sesi Total
                                                </div>
                                            </div>
                                            
                                            <div class="flex items-center gap-3 shrink-0">
                                                @if($exam->active_sessions_count > 0)
                                                    <span class="px-2 py-0.5 text-[10px] font-extrabold uppercase bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 rounded">
                                                        {{ $exam->active_sessions_count }} Aktif
                                                    </span>
                                                @endif
                                                @if($exam->flagged_sessions_count > 0)
                                                    <span class="px-2 py-0.5 text-[10px] font-extrabold uppercase bg-rose-500/10 border border-rose-500/20 text-rose-455 rounded">
                                                        {{ $exam->flagged_sessions_count }} Alert
                                                    </span>
                                                @endif
                                                <a href="{{ route('supervisor.monitor.exam', $exam) }}" 
                                                   class="px-2.5 py-1 text-[10px] font-bold border border-slate-800 bg-[#090d16]/60 text-indigo-400 hover:text-indigo-300 rounded-lg hover:border-slate-700 transition">
                                                    Monitor →
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</x-app-layout>
