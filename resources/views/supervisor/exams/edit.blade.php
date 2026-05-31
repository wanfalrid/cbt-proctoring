{{-- Supervisor: Edit Exam --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-2xl text-white leading-tight">
            {{ __('Edit Ujian') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl p-8 backdrop-blur">
                <form action="{{ route('supervisor.exams.update', $exam) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="space-y-6">
                        <!-- Title -->
                        <div>
                            <x-input-label for="title" :value="__('Judul Ujian')" />
                            <x-text-input type="text" name="title" id="title" required
                                          value="{{ old('title', $exam->title) }}"
                                          class="mt-2 block w-full" />
                            @error('title')
                                <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Description -->
                        <div>
                            <x-input-label for="description" :value="__('Deskripsi Ujian (Opsional)')" />
                            <textarea name="description" id="description" rows="3"
                                      class="mt-2 block w-full bg-slate-950 border border-slate-800/80 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 rounded-xl shadow-inner text-slate-200 text-sm py-2.5 px-4 transition duration-150">{{ old('description', $exam->description) }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Duration -->
                            <div>
                                <x-input-label for="duration_minutes" :value="__('Durasi (Menit)')" />
                                <x-text-input type="number" name="duration_minutes" id="duration_minutes" required
                                              value="{{ old('duration_minutes', $exam->duration_minutes) }}" min="5" max="480"
                                              class="mt-2 block w-full" />
                                @error('duration_minutes')
                                    <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Passing Score -->
                            <div>
                                <x-input-label for="passing_score" :value="__('Nilai Kelulusan (%)')" />
                                <x-text-input type="number" name="passing_score" id="passing_score" required
                                              value="{{ old('passing_score', $exam->passing_score) }}" min="0" max="100"
                                              class="mt-2 block w-full" />
                                @error('passing_score')
                                    <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Available From -->
                            <div>
                                <x-input-label for="available_from" :value="__('Mulai Tersedia')" />
                                <x-text-input type="datetime-local" name="available_from" id="available_from" required
                                              value="{{ old('available_from', $exam->available_from->format('Y-m-d\TH:i')) }}"
                                              class="mt-2 block w-full text-slate-300 font-semibold" />
                                @error('available_from')
                                    <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Available Until -->
                            <div>
                                <x-input-label for="available_until" :value="__('Selesai Tersedia')" />
                                <x-text-input type="datetime-local" name="available_until" id="available_until" required
                                              value="{{ old('available_until', $exam->available_until->format('Y-m-d\TH:i')) }}"
                                              class="mt-2 block w-full text-slate-300 font-semibold" />
                                @error('available_until')
                                    <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <!-- Max Proctoring Score -->
                        <div>
                            <x-input-label for="max_proctoring_score" :value="__('Ambang Batas Pelanggaran (Skor Maksimal)')" />
                            <x-text-input type="number" name="max_proctoring_score" id="max_proctoring_score" required
                                          value="{{ old('max_proctoring_score', $exam->max_proctoring_score) }}" min="10" max="200"
                                          class="mt-2 block w-full" />
                            <p class="mt-2 text-xs text-slate-500 font-medium">
                                Sesi peserta yang melebihi skor ini akan ditandai secara otomatis untuk ditinjau ulang.
                            </p>
                            @error('max_proctoring_score')
                                <p class="mt-1.5 text-xs text-rose-455 font-semibold">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Options -->
                        <div class="space-y-3 bg-slate-950/40 border border-slate-850 p-4.5 rounded-xl">
                            <label class="flex items-center cursor-pointer select-none">
                                <input type="checkbox" name="is_active" value="1"
                                       {{ old('is_active', $exam->is_active) ? 'checked' : '' }}
                                       class="rounded border-slate-800 bg-slate-950 text-indigo-650 focus:ring-indigo-650/40 h-4 w-4 transition">
                                <span class="ml-2.5 text-xs font-semibold text-slate-300">Ujian ini aktif (dapat diakses peserta)</span>
                            </label>
                            <label class="flex items-center cursor-pointer select-none">
                                <input type="checkbox" name="shuffle_questions" value="1"
                                       {{ old('shuffle_questions', $exam->shuffle_questions) ? 'checked' : '' }}
                                       class="rounded border-slate-800 bg-slate-950 text-indigo-650 focus:ring-indigo-650/40 h-4 w-4 transition">
                                <span class="ml-2.5 text-xs font-semibold text-slate-300">Acak urutan soal untuk setiap peserta</span>
                            </label>
                            <label class="flex items-center cursor-pointer select-none">
                                <input type="checkbox" name="shuffle_options" value="1"
                                       {{ old('shuffle_options', $exam->shuffle_options) ? 'checked' : '' }}
                                       class="rounded border-slate-800 bg-slate-950 text-indigo-650 focus:ring-indigo-650/40 h-4 w-4 transition">
                                <span class="ml-2.5 text-xs font-semibold text-slate-300">Acak urutan pilihan jawaban untuk setiap soal</span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-8 flex items-center justify-between border-t border-slate-800/60 pt-6">
                        <a href="{{ route('supervisor.exams.show', $exam) }}" 
                           class="text-xs font-bold uppercase tracking-wider text-slate-455 hover:text-white transition">
                            ← Batal
                        </a>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('supervisor.exams.questions.create', $exam) }}" 
                               class="inline-flex items-center gap-1.5 px-4 py-2.5 border border-slate-800 hover:border-slate-700 bg-[#090d16]/65 hover:bg-[#090d16]/90 rounded-xl text-xs font-bold text-slate-400 hover:text-white transition shadow-lg shadow-black/10">
                                Kelola Soal
                            </a>
                            <x-primary-button>
                                Simpan Perubahan
                            </x-primary-button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
