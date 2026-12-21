@php $editing = $course->exists; @endphp
<x-app-layout :title="$editing ? 'Ubah mata kuliah' : 'Buka mata kuliah'">
    <x-page-header :title="$editing ? 'Ubah mata kuliah' : 'Buka mata kuliah'"
                   :back="$editing ? route('admin.courses.show', $course) : route('admin.courses.index')"
                   :back-label="$editing ? $course->name : 'Mata kuliah'" />

    <form method="POST" action="{{ $editing ? route('admin.courses.update', $course) : route('admin.courses.store') }}" class="card max-w-2xl">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card-body space-y-5">
            <div class="grid gap-5 sm:grid-cols-[10rem_minmax(0,1fr)]">
                <x-field label="Kode" name="code" required>
                    <x-text-input id="code" name="code" :value="old('code', $course->code)" required placeholder="TRPL-305" />
                </x-field>
                <x-field label="Nama mata kuliah" name="name" required>
                    <x-text-input id="name" name="name" :value="old('name', $course->name)" required />
                </x-field>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Dosen pengampu" name="lecturer_id" :hint="$lecturers->isEmpty() ? 'Belum ada akun dosen. Tambahkan dulu di menu Pengguna.' : null">
                    <select id="lecturer_id" name="lecturer_id" class="input">
                        <option value="">Belum ditetapkan</option>
                        @foreach ($lecturers as $l)
                            <option value="{{ $l->id }}" @selected(old('lecturer_id', $course->lecturer_id) == $l->id)>{{ $l->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field label="Semester" name="semester">
                    <x-text-input id="semester" name="semester" :value="old('semester', $course->semester)" placeholder="Ganjil 2026/2027" />
                </x-field>
            </div>
            <x-field label="Deskripsi" name="description">
                <textarea id="description" name="description" rows="4" class="input">{{ old('description', $course->description) }}</textarea>
            </x-field>
        </div>
        <div class="flex items-center justify-between gap-2 border-t border-line px-5 py-4">
            <div>
                @if ($editing)
                    <x-confirm-delete :action="route('admin.courses.destroy', $course)" message="Hapus mata kuliah ini? Materi ikut terhapus, ujian akan menjadi ujian umum." label="Hapus mata kuliah" />
                @endif
            </div>
            <div class="flex gap-2">
                <a href="{{ $editing ? route('admin.courses.show', $course) : route('admin.courses.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Simpan perubahan' : 'Buka mata kuliah' }}</button>
            </div>
        </div>
    </form>
</x-app-layout>
