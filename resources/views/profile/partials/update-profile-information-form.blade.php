<section class="card">
    <div class="card-header">
        <div>
            <h2 class="section-title">Data akun</h2>
            <p class="text-[13px] text-muted">{{ $user->role_label }}@if($user->student_id), {{ $user->isStudent() ? 'NIM' : 'NIDN' }} {{ $user->student_id }}@endif</p>
        </div>
    </div>
    <form id="send-verification" method="POST" action="{{ route('verification.send') }}">@csrf</form>
    <form method="POST" action="{{ route('profile.update') }}">
        @csrf
        @method('PATCH')
        <div class="card-body space-y-5">
            <x-field label="Nama" name="name">
                <x-text-input id="name" name="name" :value="old('name', $user->name)" required autocomplete="name" />
            </x-field>
            <x-field label="Email" name="email">
                <x-text-input id="email" type="email" name="email" :value="old('email', $user->email)" required autocomplete="username" />
                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <p class="hint">Email belum diverifikasi. <button form="send-verification" class="link">Kirim ulang tautan verifikasi</button></p>
                    @if (session('status') === 'verification-link-sent')<p class="hint text-success">Tautan verifikasi baru sudah dikirim.</p>@endif
                @endif
            </x-field>
        </div>
        <div class="flex items-center justify-end gap-3 border-t border-line px-5 py-4">
            @if (session('status') === 'profile-updated')
                <span x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 2500)" class="text-sm text-success">Tersimpan</span>
            @endif
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</section>
