{{-- Supervisor: Exams List --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-2xl text-white leading-tight">
                {{ __('Kelola Ujian') }}
            </h2>
            <a href="{{ route('supervisor.exams.create') }}" 
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-indigo-650 to-violet-650 hover:from-indigo-600 hover:to-violet-600 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-indigo-600/10">
                <span>+ Buat Ujian</span>
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3.5 rounded-xl text-xs font-semibold flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($exams->isEmpty())
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-16 text-center backdrop-blur">
                    <div class="flex flex-col items-center justify-center gap-4 text-slate-500">
                        <div class="w-16 h-16 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-white font-extrabold text-lg">Belum Ada Sesi Ujian</h3>
                            <p class="text-xs text-slate-455 mt-1">Buat sesi ujian pertama Anda untuk memulai monitoring peserta.</p>
                        </div>
                        <a href="{{ route('supervisor.exams.create') }}" 
                           class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-indigo-650 to-violet-650 hover:from-indigo-600 hover:to-violet-600 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-indigo-600/10 mt-2">
                            Buat Sesi Ujian
                        </a>
                    </div>
                </div>
            @else
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur">
                    <div class="overflow-x-auto border border-slate-850 rounded-xl">
                        <table class="min-w-full divide-y divide-slate-850">
                            <thead class="bg-[#0e1322]/80 text-slate-400 font-bold uppercase text-[10px] tracking-wider">
                                <tr>
                                    <th class="px-6 py-4 text-left">Nama Ujian</th>
                                    <th class="px-6 py-4 text-left">Jumlah Soal</th>
                                    <th class="px-6 py-4 text-left">Total Peserta</th>
                                    <th class="px-6 py-4 text-left">Status</th>
                                    <th class="px-6 py-4 text-left">Masa Aktif</th>
                                    <th class="px-6 py-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-850/65" id="exams-tbody">
                                @foreach($exams as $exam)
                                    <tr class="hover:bg-slate-900/60 bg-[#090d16]/20 transition duration-150 text-xs font-semibold text-slate-300">
                                        <td class="px-6 py-4">
                                            <a href="{{ route('supervisor.exams.show', $exam) }}" 
                                               class="font-extrabold text-sm text-slate-200 hover:text-indigo-400 transition leading-snug block">
                                                {{ $exam->title }}
                                            </a>
                                            <div class="text-[11px] text-slate-500 mt-1 font-medium font-mono">
                                                Durasi: {{ $exam->duration_minutes }} Menit
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-slate-200 font-mono">
                                            {{ $exam->questions_count }} Soal
                                        </td>
                                        <td class="px-6 py-4 text-slate-200 font-mono">
                                            {{ $exam->sessions_count }} Sesi
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($exam->is_active)
                                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-emerald-500/10 border border-emerald-500/20 text-emerald-450">
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider bg-slate-800 border border-slate-700 text-slate-400">
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-slate-400 font-mono text-[11px] leading-relaxed">
                                            <span>Mulai: {{ $exam->available_from->format('d M, H:i') }}</span><br>
                                            <span>Selesai: {{ $exam->available_until->format('d M, H:i') }}</span>
                                        </td>
                                        <td class="px-6 py-4 text-right space-x-3 text-xs uppercase tracking-wider">
                                            <a href="{{ route('supervisor.monitor.exam', $exam) }}" 
                                               class="text-emerald-450 hover:text-emerald-300 font-bold transition">
                                                Monitor
                                            </a>
                                            <a href="{{ route('supervisor.exams.edit', $exam) }}" 
                                               class="text-indigo-450 hover:text-indigo-300 font-bold transition">
                                                Edit
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-4">
                    {{ $exams->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
