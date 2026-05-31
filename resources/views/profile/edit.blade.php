<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-2xl text-white leading-tight">
            Pengaturan Profil
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
            <!-- Informasi Profil -->
            <div class="p-6 sm:p-8 bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl backdrop-blur">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <!-- Ganti Password -->
            <div class="p-6 sm:p-8 bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl backdrop-blur">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <!-- Hapus Akun -->
            <div class="p-6 sm:p-8 bg-[#0e1322]/50 border border-slate-800/80 shadow-2xl rounded-2xl backdrop-blur">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
