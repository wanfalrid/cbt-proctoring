<x-app-layout title="Ubah ujian">
    <x-page-header title="Ubah ujian" :subtitle="$exam->title" :back="route('supervisor.exams.show', $exam)" back-label="Detail ujian" />
    <form method="POST" action="{{ route('supervisor.exams.update', $exam) }}" class="card max-w-3xl">
        @csrf
        @method('PUT')
        @include('supervisor.exams._form')
        <div class="flex justify-end gap-2 border-t border-line px-5 py-4">
            <a href="{{ route('supervisor.exams.show', $exam) }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
        </div>
    </form>
</x-app-layout>
