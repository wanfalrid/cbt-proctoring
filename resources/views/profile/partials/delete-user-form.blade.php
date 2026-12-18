<section class="card border-danger/30">
    <div class="card-body flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="section-title">Hapus akun</h2>
            <p class="mt-1 text-sm text-muted">Akun dan seluruh riwayat ujian Anda akan dihapus permanen.</p>
        </div>
        <button type="button" class="btn btn-danger-ghost border border-danger/30" x-data @click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">Hapus akun</button>
    </div>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="POST" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('DELETE')
            <h2 class="font-serif text-xl font-semibold">Hapus akun ini?</h2>
            <p class="mt-2 text-sm text-muted">Masukkan kata sandi untuk mengonfirmasi. Tindakan ini tidak bisa dibatalkan.</p>
            <div class="mt-5">
                <label for="delete_password" class="sr-only">Kata sandi</label>
                <x-text-input id="delete_password" name="password" type="password" placeholder="Kata sandi" />
                <x-input-error :messages="$errors->userDeletion->get('password')" />
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="btn btn-ghost" x-on:click="$dispatch('close')">Batal</button>
                <button type="submit" class="btn btn-danger">Hapus akun</button>
            </div>
        </form>
    </x-modal>
</section>
