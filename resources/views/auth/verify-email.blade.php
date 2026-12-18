<x-guest-layout title="Verifikasi email">
    <h1 class="page-title">Verifikasi email Anda</h1>
    <p class="mt-2 text-muted">Kami sudah mengirim tautan verifikasi ke email Anda. Buka tautan itu untuk mengaktifkan akun.</p>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mt-6" status="Tautan verifikasi baru sudah dikirim." />
    @endif

    <div class="mt-8 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">Kirim ulang tautan</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost">Keluar</button>
        </form>
    </div>
</x-guest-layout>
