<x-guest-layout title="Konfirmasi kata sandi">
    <h1 class="page-title">Konfirmasi kata sandi</h1>
    <p class="mt-2 text-muted">Area ini sensitif. Masukkan kata sandi Anda untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <x-field label="Kata sandi" name="password">
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
        </x-field>
        <button type="submit" class="btn btn-primary w-full py-2.5">Lanjutkan</button>
    </form>
</x-guest-layout>
