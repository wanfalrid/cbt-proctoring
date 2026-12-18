@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => $title])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body x-data="{ nav: false }" @keydown.escape.window="nav = false">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 btn btn-primary">Lewati ke konten</a>

    {{-- Sidebar desktop --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-line bg-surface lg:block">
        @include('layouts.partials.sidebar')
    </aside>

    {{-- Sidebar mobile --}}
    <div x-cloak x-show="nav" class="fixed inset-0 z-40 lg:hidden">
        <div class="absolute inset-0 bg-ink/40" @click="nav = false"></div>
        <aside class="relative h-full w-72 max-w-[85%] bg-surface shadow-xl">
            <button type="button" @click="nav = false" class="absolute top-5 right-4 btn btn-ghost px-2" aria-label="Tutup menu">
                <x-icon name="x" />
            </button>
            @include('layouts.partials.sidebar')
        </aside>
    </div>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-line bg-surface/95 px-4 py-3 backdrop-blur lg:hidden">
            <button type="button" @click="nav = true" class="btn btn-ghost px-2" aria-label="Buka menu">
                <x-icon name="menu" />
            </button>
            <x-application-logo class="size-7" />
            <span class="font-serif font-semibold">LMS Proctoring</span>
        </header>

        <main id="konten" class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
            <x-flash />
            {{ $slot }}
        </main>
    </div>

    @stack('scripts')
</body>
</html>
