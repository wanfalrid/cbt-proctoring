<x-app-layout title="Beranda admin">
    <x-page-header title="Beranda admin" subtitle="Ringkasan pengguna, mata kuliah, dan aktivitas ujian di LMS.">
        <a href="{{ route('admin.users.create') }}" class="btn btn-secondary"><x-icon name="plus" :size="16" /> Tambah pengguna</a>
        <a href="{{ route('admin.courses.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Buka mata kuliah</a>
    </x-page-header>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat label="Mahasiswa" :value="$stats['students']" />
        <x-stat label="Dosen" :value="$stats['lecturers']" />
        <x-stat label="Mata kuliah" :value="$stats['courses']" />
        <x-stat label="Ujian" :value="$stats['exams']" />
        <x-stat label="Sesi berlangsung" :value="$stats['active_sessions']" tone="accent" />
        <x-stat label="Perlu ditinjau" :value="$stats['flagged_sessions']" :tone="$stats['flagged_sessions'] ? 'danger' : 'default'" />
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
        <section class="card">
            <div class="card-header">
                <h2 class="section-title">Mata kuliah terbaru</h2>
                <a href="{{ route('admin.courses.index') }}" class="text-sm link">Lihat semua</a>
            </div>
            @if ($courses->isEmpty())
                <x-empty-state icon="book" title="Belum ada mata kuliah" text="Buka mata kuliah pertama, lalu tetapkan dosen pengampu dan daftarkan mahasiswa.">
                    <a href="{{ route('admin.courses.create') }}" class="btn btn-primary">Buka mata kuliah</a>
                </x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="table">
                        <thead><tr><th>Mata kuliah</th><th>Dosen pengampu</th><th class="text-right">Mahasiswa</th><th class="text-right">Ujian</th></tr></thead>
                        <tbody>
                            @foreach ($courses as $course)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.courses.show', $course) }}" class="font-medium text-ink hover:text-accent">{{ $course->name }}</a>
                                        <div class="text-[13px] text-muted">{{ $course->code }}</div>
                                    </td>
                                    <td class="text-muted">{{ $course->lecturer?->name ?? 'Belum ditetapkan' }}</td>
                                    <td class="text-right tabular-nums">{{ $course->students_count }}</td>
                                    <td class="text-right tabular-nums">{{ $course->exams_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="section-title">Pengguna terbaru</h2>
                <a href="{{ route('admin.users.index') }}" class="text-sm link">Kelola</a>
            </div>
            <ul class="divide-y divide-line">
                @foreach ($recentUsers as $u)
                    <li class="flex items-center gap-3 px-5 py-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-paper text-[12px] font-semibold text-muted ring-1 ring-line">{{ $u->initials }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium">{{ $u->name }}</div>
                            <div class="truncate text-[13px] text-muted">{{ $u->email }}</div>
                        </div>
                        <x-badge :tone="$u->isAdmin() ? 'warning' : ($u->isSupervisor() ? 'accent' : 'neutral')">{{ $u->role_label }}</x-badge>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-app-layout>
