<x-app-layout title="Profil">
    <x-page-header title="Profil" subtitle="Data akun dan kata sandi Anda." />
    <div class="max-w-2xl space-y-6">
        @include('profile.partials.update-profile-information-form')
        @include('profile.partials.update-password-form')
        @include('profile.partials.delete-user-form')
    </div>
</x-app-layout>
