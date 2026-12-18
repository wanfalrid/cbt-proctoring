<x-guest-layout title="Lupa kata sandi">
    <h1 class="page-title">Atur ulang kata sandi</h1>
    <p class="mt-2 text-muted">Masukkan email akun Anda. Kami kirim tautan untuk membuat kata sandi baru.</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <x-field label="Email" name="email">
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus />
        </x-field>
        <button type="submit" class="btn btn-primary w-full py-2.5">Kirim tautan</button>
    </form>

    <p class="mt-8 text-sm text-muted"><a href="{{ route('login') }}" class="link">Kembali ke halaman masuk</a></p>
</x-guest-layout>
