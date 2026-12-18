<x-app-layout title="Kelola soal">
    <x-page-header title="Kelola soal" :subtitle="$exam->title" :back="route('supervisor.exams.show', $exam)" back-label="Detail ujian">
        <a href="{{ route('supervisor.exams.show', $exam) }}" class="btn btn-secondary">Selesai</a>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_26rem]">
        <section class="card self-start">
            <div class="card-header">
                <h2 class="section-title">Daftar soal <span class="font-normal text-faint tabular-nums">{{ $exam->questions->count() }}</span></h2>
                <span class="text-sm text-muted tabular-nums">{{ $exam->questions->sum('points') }} poin</span>
            </div>
            @if ($exam->questions->isEmpty())
                <x-empty-state icon="clipboard" title="Belum ada soal" text="Tulis soal pertama di formulir. Tandai satu pilihan sebagai kunci jawaban." />
            @else
                @include('supervisor.exams._question-list', ['deletable' => true])
            @endif
        </section>

        @php
            $oldOptions = old('options', ['', '', '', '']);
            $oldCorrect = old('correct_option');
        @endphp
        <form method="POST" action="{{ route('supervisor.exams.questions.store', $exam) }}" class="card self-start lg:sticky lg:top-6"
              x-data="{ options: @js(array_values($oldOptions)), correct: @js($oldCorrect !== null ? (int) $oldCorrect : null) }">
            @csrf
            <div class="card-header"><h2 class="section-title">Soal baru</h2></div>
            <div class="card-body space-y-5">
                <x-field label="Pertanyaan" name="question_text" required>
                    <textarea id="question_text" name="question_text" rows="4" class="input" required>{{ old('question_text') }}</textarea>
                </x-field>

                <fieldset>
                    <legend class="label">Pilihan jawaban <span class="font-normal text-muted">(klik huruf untuk menandai kunci)</span></legend>
                    <div class="space-y-2">
                        <template x-for="(opt, i) in options" :key="i">
                            <div class="flex items-center gap-2">
                                <label class="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-md border text-sm font-semibold"
                                       :class="correct === i ? 'border-success bg-success text-white' : 'border-line-strong text-muted hover:border-success'"
                                       :title="'Jadikan ' + String.fromCharCode(65 + i) + ' kunci jawaban'">
                                    <input type="radio" name="correct_option" :value="i" x-model.number="correct" class="sr-only" required>
                                    <span x-text="String.fromCharCode(65 + i)"></span>
                                </label>
                                <input type="text" name="options[]" x-model="options[i]" class="input" required :aria-label="'Pilihan ' + String.fromCharCode(65 + i)">
                                <button type="button" class="btn btn-ghost px-2" x-show="options.length > 2"
                                        @click="options.splice(i, 1); if (correct === i) correct = null; else if (correct > i) correct--"
                                        aria-label="Hapus pilihan"><x-icon name="x" :size="16" /></button>
                            </div>
                        </template>
                    </div>
                    <button type="button" class="btn btn-sm btn-ghost mt-2" x-show="options.length < 6" @click="options.push('')">
                        <x-icon name="plus" :size="16" /> Tambah pilihan
                    </button>
                    <x-input-error :messages="array_merge($errors->get('options'), $errors->get('options.*') ? ['Semua pilihan jawaban wajib diisi.'] : [], $errors->get('correct_option'))" />
                </fieldset>

                <x-field label="Poin" name="points" required>
                    <x-text-input id="points" type="number" min="1" max="100" name="points" :value="old('points', 10)" required class="w-28" />
                </x-field>
            </div>
            <div class="border-t border-line px-5 py-4">
                <button type="submit" class="btn btn-primary w-full">Simpan soal</button>
            </div>
        </form>
    </div>
</x-app-layout>
