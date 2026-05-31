<section class="space-y-6">
    <header>
        <h2 class="text-base font-extrabold text-white">
            Hapus Akun
        </h2>

        <p class="mt-1.5 text-xs font-semibold text-slate-400">
            Setelah akun Anda dihapus, semua data hasil ujian, statistik, dan riwayat di dalamnya akan dihapus secara permanen.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Hapus Akun</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 bg-[#0e1322] border border-slate-800 rounded-2xl text-slate-200">
            @csrf
            @method('delete')

            <h2 class="text-lg font-bold text-white">
                Apakah Anda yakin ingin menghapus akun Anda?
            </h2>

            <p class="mt-2.5 text-xs text-slate-400 leading-relaxed">
                Tindakan ini tidak dapat dibatalkan. Semua data hasil ujian dan riwayat pengawasan Anda akan terhapus secara permanen. Silakan masukkan kata sandi Anda untuk mengonfirmasi bahwa Anda ingin menghapus akun secara permanen.
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="Kata Sandi Anda" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="Masukkan Kata Sandi Anda"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-8 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">
                    Batal
                </x-secondary-button>

                <x-danger-button>
                    Hapus Akun Secara Permanen
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
