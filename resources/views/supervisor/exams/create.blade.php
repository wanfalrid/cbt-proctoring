<x-app-layout title="Buat ujian">
    <x-page-header title="Buat ujian" subtitle="Atur jadwal dan aturan pengawasan. Soal ditambahkan di langkah berikutnya." :back="route('supervisor.exams.index')" back-label="Ujian" />
    <form method="POST" action="{{ route('supervisor.exams.store') }}" class="card max-w-3xl">
        @csrf
        @include('supervisor.exams._form', ['exam' => new \App\Models\Exam])
        <div class="flex justify-end gap-2 border-t border-line px-5 py-4">
            <a href="{{ route('supervisor.exams.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan dan tambah soal</button>
        </div>
    </form>
</x-app-layout>
