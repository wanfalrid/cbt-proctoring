<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => $title])
    @vite(['resources/css/app.css'])
</head>
<body class="bg-paper">
    <main class="flex min-h-screen items-center justify-center px-6">
        <div class="max-w-md">
            <x-application-logo class="size-10" />
            <p class="mt-8 text-sm text-muted tabular-nums">Kode {{ $code }}</p>
            <h1 class="page-title mt-1">{{ $title }}</h1>
            <p class="mt-3 text-muted">{{ $message }}</p>
            <div class="mt-8 flex gap-2">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Ke beranda</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
                @endauth
                <a href="javascript:history.back()" class="btn btn-secondary">Kembali</a>
            </div>
        </div>
    </main>
</body>
</html>
