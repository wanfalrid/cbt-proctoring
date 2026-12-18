@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => $title])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface">
    <div class="grid min-h-screen lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
        <div class="flex flex-col px-6 py-8 sm:px-12">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <x-application-logo class="size-9 shrink-0" />
                <div class="leading-tight">
                    <div class="font-serif text-[17px] font-semibold">LMS Proctoring</div>
                    <div class="text-[12px] text-muted">Politeknik Enjinering Indorama</div>
                </div>
            </a>
            <div class="flex flex-1 items-center py-12">
                <div class="mx-auto w-full max-w-sm">
                    {{ $slot }}
                </div>
            </div>
            <p class="text-[13px] text-faint">Pengawasan wajah diproses di perangkat Anda. Server menerima angka sudut kepala dan jenis kejadian, bukan rekaman video.</p>
        </div>

        <div class="relative hidden overflow-hidden border-l border-line bg-paper lg:block">
            @include('layouts.partials.auth-illustration')
        </div>
    </div>
</body>
</html>
