<x-app-layout title="Pengguna">
    <x-page-header title="Pengguna" subtitle="Akun admin, dosen, dan mahasiswa yang bisa masuk ke LMS.">
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="plus" :size="16" /> Tambah pengguna</a>
    </x-page-header>

    <div class="mb-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div class="flex flex-wrap gap-1 border-b border-line md:border-0">
            @php $tabs = ['' => 'Semua'] + \App\Models\User::roleLabels(); @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.users.index', array_filter(['role' => $key, 'q' => $search])) }}"
                   @class(['btn btn-sm', 'bg-ink text-white' => ($role ?? '') === $key, 'btn-ghost' => ($role ?? '') !== $key])>
                    {{ $label }}
                    <span class="tabular-nums opacity-70">{{ $key === '' ? $counts->sum() : ($counts[$key] ?? 0) }}</span>
                </a>
            @endforeach
        </div>
        <form method="GET" class="relative md:w-72">
            @if ($role)<input type="hidden" name="role" value="{{ $role }}">@endif
            <x-icon name="search" :size="16" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-faint" />
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau NIM" class="input pl-9" aria-label="Cari pengguna">
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($users->isEmpty())
            <x-empty-state icon="users" title="Tidak ada pengguna yang cocok" text="Coba kata kunci lain atau hapus filter peran." />
        @else
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Nama</th><th>NIM / NIDN</th><th>Peran</th><th>Terdaftar</th><th class="w-24"><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($users as $u)
                            <tr>
                                <td>
                                    <div class="font-medium">{{ $u->name }}</div>
                                    <div class="text-[13px] text-muted">{{ $u->email }}</div>
                                </td>
                                <td class="tabular-nums text-muted">{{ $u->student_id ?? '-' }}</td>
                                <td><x-badge :tone="$u->isAdmin() ? 'warning' : ($u->isSupervisor() ? 'accent' : 'neutral')">{{ $u->role_label }}</x-badge></td>
                                <td class="text-muted">{{ $u->created_at->translatedFormat('d M Y') }}</td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-ghost px-2" title="Ubah" aria-label="Ubah {{ $u->name }}"><x-icon name="edit" :size="16" /></a>
                                    @unless ($u->is(auth()->user()))
                                        <x-confirm-delete :action="route('admin.users.destroy', $u)" :message="'Hapus akun '.$u->name.'? Riwayat ujiannya ikut terhapus.'" label="Hapus" icon-only />
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $users->links() }}</div>
        @endif
    </div>
</x-app-layout>
