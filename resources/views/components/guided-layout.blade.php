{{-- Halaman publik uji terpandu: tanpa menu dan tanpa login --}}
@props(['title' => 'Uji terpandu'])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => $title])
    <meta name="robots" content="noindex">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-5xl items-center gap-3 px-4 py-3 sm:px-6">
            <x-application-logo class="size-9 shrink-0" />
            <div class="leading-tight">
                <div class="font-serif text-[17px] font-semibold">LMS Proctoring</div>
                <div class="text-[12px] text-muted">Politeknik Enjinering Indorama</div>
            </div>
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6">{{ $slot }}</main>
    @stack('scripts')
</body>
</html>
