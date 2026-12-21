@php $editing = $user->exists; @endphp
<x-app-layout :title="$editing ? 'Ubah pengguna' : 'Tambah pengguna'">
    <x-page-header :title="$editing ? 'Ubah pengguna' : 'Tambah pengguna'" :back="route('admin.users.index')" back-label="Pengguna" />

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card max-w-2xl">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card-body space-y-5">
            <fieldset>
                <legend class="label">Peran</legend>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach (\App\Models\User::roleLabels() as $value => $label)
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-md border border-line-strong px-3 py-2.5 text-sm has-[:checked]:border-accent has-[:checked]:bg-accent-soft">
                            <input type="radio" name="role" value="{{ $value }}" class="accent-[var(--color-accent)]" @checked(old('role', $user->role) === $value)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('role')" />
            </fieldset>

            <x-field label="Nama lengkap" name="name" required>
                <x-text-input id="name" name="name" :value="old('name', $user->name)" required />
            </x-field>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Email" name="email" required>
                    <x-text-input id="email" type="email" name="email" :value="old('email', $user->email)" required />
                </x-field>
                <x-field label="NIM / NIDN" name="student_id" hint="NIM untuk mahasiswa, NIDN untuk dosen.">
                    <x-text-input id="student_id" name="student_id" :value="old('student_id', $user->student_id)" />
                </x-field>
            </div>
            <x-field label="Kata sandi" name="password" :required="! $editing" :hint="$editing ? 'Kosongkan jika tidak ingin mengganti.' : 'Minimal 8 karakter.'">
                <x-text-input id="password" type="password" name="password" autocomplete="new-password" />
            </x-field>
        </div>
        <div class="flex justify-end gap-2 border-t border-line px-5 py-4">
            <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Simpan perubahan' : 'Tambah pengguna' }}</button>
        </div>
    </form>
</x-app-layout>
