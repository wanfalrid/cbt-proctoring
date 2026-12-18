<x-guest-layout title="Kata sandi baru">
    <h1 class="page-title">Buat kata sandi baru</h1>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field label="Email" name="email">
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
        </x-field>
        <x-field label="Kata sandi baru" name="password">
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" />
        </x-field>
        <x-field label="Ulangi kata sandi" name="password_confirmation">
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
        </x-field>
        <button type="submit" class="btn btn-primary w-full py-2.5">Simpan kata sandi</button>
    </form>
</x-guest-layout>
