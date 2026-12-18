<x-guest-layout title="Daftar">
    <h1 class="page-title">Buat akun mahasiswa</h1>
    <p class="mt-2 text-muted">Setelah mendaftar, minta dosen atau admin memasukkan Anda ke mata kuliah.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf
        <x-field label="Nama lengkap" name="name">
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
        </x-field>
        <x-field label="NIM" name="student_id">
            <x-text-input id="student_id" type="text" name="student_id" :value="old('student_id')" required inputmode="numeric" placeholder="Contoh: 202304020" />
        </x-field>
        <x-field label="Email" name="email">
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" />
        </x-field>
        <x-field label="Kata sandi" name="password" hint="Minimal 8 karakter.">
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
        </x-field>
        <x-field label="Ulangi kata sandi" name="password_confirmation">
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
        </x-field>
        <button type="submit" class="btn btn-primary w-full py-2.5">Buat akun</button>
    </form>

    <p class="mt-8 text-sm text-muted">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk</a></p>
</x-guest-layout>
