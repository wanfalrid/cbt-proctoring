<x-guest-layout title="Masuk">
    <h1 class="page-title">Masuk</h1>
    <p class="mt-2 text-muted">Gunakan akun kampus yang diberikan admin akademik.</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <x-field label="Email" name="email">
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@kampus.ac.id" />
        </x-field>

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="label mb-0">Kata sandi</label>
                @if (Route::has('password.request'))
                    <a class="text-sm link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                @endif
            </div>
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-sm text-muted">
            <input id="remember_me" type="checkbox" class="checkbox" name="remember">
            Ingat saya di perangkat ini
        </label>

        <button type="submit" class="btn btn-primary w-full py-2.5">Masuk</button>
    </form>

    @if (Route::has('register'))
        <p class="mt-8 text-sm text-muted">Mahasiswa baru? <a href="{{ route('register') }}" class="link">Buat akun</a></p>
    @endif
</x-guest-layout>
