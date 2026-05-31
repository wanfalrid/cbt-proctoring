{{-- Supervisor: Exam Details --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-2xl text-white leading-tight">
                {{ $exam->title }}
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('supervisor.monitor.exam', $exam) }}" 
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-650 to-teal-650 hover:from-emerald-600 hover:to-teal-600 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-emerald-600/10">
                    <span>Monitor Live</span>
                </a>
                <a href="{{ route('supervisor.exams.edit', $exam) }}" 
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-indigo-650 to-violet-650 hover:from-indigo-600 hover:to-violet-600 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-indigo-600/10">
                    <span>Edit Ujian</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            @if(session('success'))
                <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3.5 rounded-xl text-xs font-semibold flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Exam Info -->
            <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-6 backdrop-blur">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Durasi Ujian</div>
                        <div class="text-lg font-black text-white mt-1.5 font-mono">{{ $exam->duration_minutes }} Menit</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Jumlah Soal</div>
                        <div class="text-lg font-black text-white mt-1.5 font-mono">{{ $exam->questions->count() }} Soal</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Nilai Kelulusan</div>
                        <div class="text-lg font-black text-white mt-1.5 font-mono">{{ $exam->passing_score }}%</div>
                    </div>
                    <div>
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Status Akses</div>
                        <div class="text-sm font-bold mt-2">
                            @if($exam->isAvailable())
                                <span class="px-2.5 py-0.5 rounded-lg bg-emerald-500/10 border border-emerald-500/20 text-emerald-450">Tersedia Sekarang</span>
                            @elseif($exam->available_from->isFuture())
                                <span class="px-2.5 py-0.5 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-450">Akan Datang</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-lg bg-slate-800 border border-slate-700 text-slate-400">Berakhir</span>
                            @endif
                        </div>
                    </div>
                </div>

                @if($exam->description)
                    <div class="mt-6 pt-6 border-t border-slate-800/60">
                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 mb-2">Deskripsi Ujian</div>
                        <p class="text-xs font-semibold text-slate-300 leading-relaxed">{{ $exam->description }}</p>
                    </div>
                @endif

                <div class="mt-6 pt-6 border-t border-slate-800/60 flex items-center justify-between text-xs font-semibold">
                    <span class="text-slate-500">Periode Akses Ujian</span>
                    <span class="text-slate-200 font-mono">
                        {{ $exam->available_from->format('d M Y, H:i') }} — {{ $exam->available_until->format('d M Y, H:i') }}
                    </span>
                </div>
            </div>

            <!-- Questions -->
            <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur">
                <div class="flex items-center justify-between border-b border-slate-800/60 pb-4.5 mb-6">
                    <h3 class="text-base font-extrabold text-white">Daftar Soal Ujian</h3>
                    <a href="{{ route('supervisor.exams.questions.create', $exam) }}" 
                       class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-indigo-650 to-violet-650 hover:from-indigo-600 hover:to-violet-600 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-indigo-600/10">
                        <span>+ Tambah Soal</span>
                    </a>
                </div>

                @if($exam->questions->isEmpty())
                    <div class="flex flex-col items-center justify-center py-16 text-slate-500 gap-3">
                        <svg class="w-10 h-10 text-slate-650" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                        </svg>
                        <span class="text-xs font-semibold">Belum ada soal ujian yang ditambahkan</span>
                    </div>
                @else
                    <div class="space-y-5">
                        @foreach($exam->questions as $index => $question)
                            <div class="p-5 bg-[#090d16]/30 border border-slate-850/60 rounded-xl relative group">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex-1 space-y-3">
                                        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 font-mono">
                                            Soal {{ $index + 1 }} • Bobot: {{ $question->points }} Poin
                                        </div>
                                        <p class="text-sm font-extrabold text-slate-200 leading-relaxed">{{ $question->question_text }}</p>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 mt-4">
                                            @foreach($question->options as $optIndex => $option)
                                                @php
                                                    $isCorrect = $optIndex === $question->correct_option;
                                                    $optColor = $isCorrect 
                                                        ? 'bg-emerald-500/5 border border-emerald-550/20 text-emerald-450' 
                                                        : 'bg-[#090d16]/40 border border-slate-850/70 text-slate-400';
                                                @endphp
                                                <div class="px-4 py-2.5 rounded-xl text-xs font-semibold flex items-center justify-between {{ $optColor }}">
                                                    <span>{{ chr(65 + $optIndex) }}. {{ $option }}</span>
                                                    @if($isCorrect)
                                                        <span class="text-emerald-400 shrink-0 font-bold">✓</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <form action="{{ route('supervisor.exams.questions.destroy', [$exam, $question]) }}" method="POST" class="shrink-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" onclick="return confirm('Hapus soal ini?')"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-rose-900/40 hover:border-rose-800/60 bg-rose-950/20 hover:bg-rose-950/40 text-xs font-semibold text-rose-455 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
