<x-app-layout title="Kelas">
    <x-page-header title="Kelas" subtitle="Kelas yang dibuka semester ini beserta dosen pengampu dan jumlah peserta.">
        <a href="{{ route('admin.courses.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Buka kelas</a>
    </x-page-header>

    <form method="GET" class="relative mb-4 max-w-sm">
        <x-icon name="search" :size="16" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" />
        <input type="search" name="q" value="{{ $search }}" placeholder="Cari kode atau nama" class="input pl-9" aria-label="Cari kelas">
    </form>

    <div class="card overflow-hidden">
        @if ($courses->isEmpty())
            <x-empty-state icon="book" title="{{ $search ? 'Tidak ada kelas yang cocok' : 'Belum ada kelas' }}" text="Kelas menghubungkan dosen, mahasiswa, materi, dan ujian.">
                <a href="{{ route('admin.courses.create') }}" class="btn btn-primary">Buka kelas</a>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Kelas</th><th>Dosen pengampu</th><th class="text-right">Mahasiswa</th><th class="text-right">Materi</th><th class="text-right">Ujian</th></tr></thead>
                    <tbody>
                        @foreach ($courses as $course)
                            <tr>
                                <td class="font-medium tabular-nums text-muted">{{ $course->code }}</td>
                                <td>
                                    <a href="{{ route('admin.courses.show', $course) }}" class="font-medium text-ink hover:text-accent">{{ $course->name }}</a>
                                    @if ($course->semester)<div class="text-[13px] text-muted">{{ $course->semester }}</div>@endif
                                </td>
                                <td>{!! $course->lecturer ? e($course->lecturer->name) : '<span class="text-warning">Belum ditetapkan</span>' !!}</td>
                                <td class="text-right tabular-nums">{{ $course->students_count }}</td>
                                <td class="text-right tabular-nums">{{ $course->materials_count }}</td>
                                <td class="text-right tabular-nums">{{ $course->exams_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $courses->links() }}</div>
        @endif
    </div>
</x-app-layout>
