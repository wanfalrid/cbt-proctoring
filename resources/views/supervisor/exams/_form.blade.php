{{-- Form bersama untuk buat/ubah ujian --}}
@php $editing = $exam->exists; @endphp
<div class="card-body space-y-6">
    <div class="grid gap-5 sm:grid-cols-2">
        <x-field label="Mata kuliah" name="course_id" class="sm:col-span-2" hint="Ujian hanya muncul untuk mahasiswa peserta mata kuliah ini. Pilih 'Ujian umum' agar terbuka untuk semua mahasiswa.">
            <select id="course_id" name="course_id" class="input">
                <option value="">Ujian umum (semua mahasiswa)</option>
                @foreach ($courses as $c)
                    <option value="{{ $c->id }}" @selected(old('course_id', $exam->course_id ?? ($selectedCourse ?? null)) == $c->id)>{{ $c->code }}, {{ $c->name }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Judul ujian" name="title" class="sm:col-span-2" required>
            <x-text-input id="title" name="title" :value="old('title', $exam->title)" required placeholder="UTS Basis Data" />
        </x-field>
        <x-field label="Petunjuk untuk mahasiswa" name="description" class="sm:col-span-2">
            <textarea id="description" name="description" rows="3" class="input">{{ old('description', $exam->description) }}</textarea>
        </x-field>
    </div>

    <fieldset class="border-t border-line pt-6">
        <legend class="section-title mb-4">Jadwal dan penilaian</legend>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Dibuka mulai" name="available_from" required>
                <x-text-input id="available_from" type="datetime-local" name="available_from" :value="old('available_from', $exam->available_from?->format('Y-m-d\TH:i'))" required />
            </x-field>
            <x-field label="Ditutup pada" name="available_until" required>
                <x-text-input id="available_until" type="datetime-local" name="available_until" :value="old('available_until', $exam->available_until?->format('Y-m-d\TH:i'))" required />
            </x-field>
            <x-field label="Durasi (menit)" name="duration_minutes" required hint="Waktu pengerjaan per mahasiswa, 5 sampai 480 menit.">
                <x-text-input id="duration_minutes" type="number" min="5" max="480" name="duration_minutes" :value="old('duration_minutes', $exam->duration_minutes ?? 60)" required />
            </x-field>
            <x-field label="Nilai lulus (%)" name="passing_score" required>
                <x-text-input id="passing_score" type="number" min="0" max="100" name="passing_score" :value="old('passing_score', $exam->passing_score ?? 60)" required />
            </x-field>
        </div>
    </fieldset>

    <fieldset class="border-t border-line pt-6">
        <legend class="section-title mb-1">Pengawasan</legend>
        <p class="mb-4 text-sm text-muted">Setiap pelanggaran menambah skor: wajah tidak terlihat +2, menoleh +2, menunduk +2, pindah tab +3, jendela kehilangan fokus +3, lebih dari satu wajah +5. Sesi yang mencapai batas skor ditandai untuk ditinjau.</p>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Batas skor pelanggaran" name="max_proctoring_score" required hint="Antara 10 dan 200. Bawaan sistem: 50.">
                <x-text-input id="max_proctoring_score" type="number" min="10" max="200" name="max_proctoring_score" :value="old('max_proctoring_score', $exam->max_proctoring_score ?? 50)" required />
            </x-field>
        </div>
        <div class="mt-5 space-y-3">
            <label class="flex items-center gap-3 text-sm">
                <input type="checkbox" name="shuffle_questions" value="1" class="checkbox" @checked(old('shuffle_questions', $exam->shuffle_questions))>
                Acak urutan soal untuk setiap mahasiswa
            </label>
            <label class="flex items-center gap-3 text-sm">
                <input type="checkbox" name="shuffle_options" value="1" class="checkbox" @checked(old('shuffle_options', $exam->shuffle_options))>
                Acak urutan pilihan jawaban
            </label>
            @if ($editing)
                <label class="flex items-center gap-3 text-sm">
                    <input type="checkbox" name="is_active" value="1" class="checkbox" @checked(old('is_active', $exam->is_active))>
                    Aktifkan ujian (mahasiswa dapat melihat dan mengerjakan sesuai jadwal)
                </label>
            @endif
        </div>
    </fieldset>
</div>
