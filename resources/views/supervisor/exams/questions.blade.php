{{-- Supervisor: Add Questions to Exam --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-2xl text-white leading-tight">
                Tambah Soal - {{ $exam->title }}
            </h2>
            <a href="{{ route('supervisor.exams.show', $exam) }}" 
               class="inline-flex items-center gap-1.5 px-4 py-2 border border-slate-800/80 bg-[#0e1322]/50 hover:bg-[#0e1322]/80 text-slate-300 hover:text-white rounded-xl text-xs font-bold uppercase tracking-wider transition cursor-pointer">
                <span>Kembali ke Detail</span>
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-8">
            @if(session('success'))
                <div class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 px-4 py-3.5 rounded-xl text-xs font-semibold flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <!-- Add Question Form -->
            <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur">
                <h3 class="text-base font-extrabold text-white mb-6">Tambah Soal Baru</h3>
                
                <form action="{{ route('supervisor.exams.questions.store', $exam) }}" method="POST">
                    @csrf
                    
                    <div class="space-y-6">
                        <!-- Question Text -->
                        <div>
                            <x-input-label for="question_text">Pertanyaan <span class="text-rose-500">*</span></x-input-label>
                            <textarea name="question_text" id="question_text" rows="3" required
                                      class="mt-2 block w-full bg-slate-950 border border-slate-800/80 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 rounded-xl shadow-inner text-slate-200 text-sm py-2.5 px-4 transition duration-150"
                                      placeholder="Tuliskan pertanyaan di sini...">{{ old('question_text') }}</textarea>
                            @error('question_text')
                                <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Options -->
                        <div>
                            <x-input-label class="mb-2">Pilihan Jawaban <span class="text-rose-500">*</span></x-input-label>
                            <div class="space-y-3" id="options-container">
                                @for($i = 0; $i < 4; $i++)
                                    <div class="flex items-center gap-3 bg-slate-950/20 border border-slate-850/60 rounded-xl p-3">
                                        <span class="w-6 font-mono font-bold text-sm text-slate-500 text-center">{{ chr(65 + $i) }}</span>
                                        <input type="text" name="options[]" required
                                               value="{{ old('options.' . $i) }}"
                                               placeholder="Pilihan {{ chr(65 + $i) }}"
                                               class="flex-1 bg-slate-950 border border-slate-800/80 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 rounded-xl shadow-inner text-slate-200 text-sm py-2 px-3.5 transition duration-150">
                                        <label class="flex items-center gap-2 cursor-pointer select-none shrink-0">
                                            <input type="radio" name="correct_option" value="{{ $i }}" required
                                                   {{ old('correct_option') == (string)$i ? 'checked' : '' }}
                                                   class="rounded-full border-slate-800 bg-slate-950 text-indigo-650 focus:ring-indigo-650/40 h-4 w-4 transition cursor-pointer">
                                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Kunci</span>
                                        </label>
                                    </div>
                                @endfor
                            </div>
                            @error('options')
                                <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                            @enderror
                            @error('correct_option')
                                <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Points -->
                        <div>
                            <x-input-label for="points">Bobot Nilai (Poin) <span class="text-rose-500">*</span></x-input-label>
                            <x-text-input type="number" name="points" id="points" required
                                          value="{{ old('points', 1) }}" min="1" max="100"
                                          class="mt-2 block w-32 font-mono" />
                            @error('points')
                                <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-8 flex items-center justify-end">
                        <x-primary-button type="submit">
                            Tambah Soal
                        </x-primary-button>
                    </div>
                </form>
            </div>

            <!-- Existing Questions -->
            <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-6 backdrop-blur">
                <div class="flex items-center justify-between border-b border-slate-800/60 pb-4.5 mb-6">
                    <h3 class="text-base font-extrabold text-white">
                        Daftar Soal Ditambahkan ({{ $exam->questions->count() }})
                    </h3>
                    <a href="{{ route('supervisor.exams.show', $exam) }}" 
                       class="inline-flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-650 to-teal-650 hover:from-emerald-600 hover:to-teal-600 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-emerald-600/10 cursor-pointer">
                        <span>Selesai & Simpan →</span>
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
                    <div class="space-y-4">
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
