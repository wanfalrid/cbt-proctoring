<section class="card">
    <div class="card-header"><h2 class="section-title">Ganti kata sandi</h2></div>
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')
        <div class="card-body space-y-5">
            <div>
                <label for="update_password_current_password" class="label">Kata sandi saat ini</label>
                <x-text-input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" />
                <x-input-error :messages="$errors->updatePassword->get('current_password')" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="update_password_password" class="label">Kata sandi baru</label>
                    <x-text-input id="update_password_password" name="password" type="password" autocomplete="new-password" />
                    <x-input-error :messages="$errors->updatePassword->get('password')" />
                </div>
                <div>
                    <label for="update_password_password_confirmation" class="label">Ulangi kata sandi baru</label>
                    <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
                    <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
                </div>
            </div>
        </div>
        <div class="flex items-center justify-end gap-3 border-t border-line px-5 py-4">
            @if (session('status') === 'password-updated')
                <span x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 2500)" class="text-sm text-success">Kata sandi diganti</span>
            @endif
            <button type="submit" class="btn btn-primary">Ganti kata sandi</button>
        </div>
    </form>
</section>
