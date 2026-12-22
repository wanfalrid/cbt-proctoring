@php
    $user = auth()->user();
    $nav = match (true) {
        $user->isAdmin() => [
            ['Beranda', 'home', 'admin.dashboard', 'admin.dashboard'],
            ['Pengguna', 'users', 'admin.users.index', 'admin.users.*'],
            ['Mata kuliah', 'book', 'admin.courses.index', ['admin.courses.*', 'lecturer.*']],
            ['Ujian', 'clipboard', 'supervisor.exams.index', 'supervisor.exams.*'],
            ['Pemantauan', 'monitor', 'supervisor.exams.index', 'supervisor.monitor.*', false],
        ],
        $user->isSupervisor() => [
            ['Beranda', 'home', 'supervisor.dashboard', 'supervisor.dashboard'],
            ['Mata kuliah', 'book', 'lecturer.courses.index', 'lecturer.*'],
            ['Ujian', 'clipboard', 'supervisor.exams.index', 'supervisor.exams.*'],
            ['Pemantauan', 'monitor', 'supervisor.exams.index', 'supervisor.monitor.*', false],
        ],
        default => [
            ['Beranda', 'home', 'student.dashboard', 'student.dashboard'],
            ['Mata kuliah', 'book', 'student.courses.index', 'student.courses.*'],
            ['Ujian', 'clipboard', 'student.exams.available', 'student.exams.*'],
            ['Nilai saya', 'award', 'student.grades', 'student.grades'],
        ],
    };
@endphp
<div class="flex h-full flex-col">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 pt-6 pb-7">
        <x-application-logo class="size-9 shrink-0" />
        <div class="leading-tight">
            <div class="font-serif text-[17px] font-semibold text-ink">LMS Proctoring</div>
            <div class="text-[11.5px] whitespace-nowrap text-muted">Politeknik Enjinering Indorama</div>
        </div>
    </a>

    <nav class="flex-1 space-y-0.5 px-3" aria-label="Navigasi utama">
        @foreach ($nav as $item)
            @php [$label, $icon, $route, $pattern] = $item; $show = $item[4] ?? true; @endphp
            @if ($show)
                <a href="{{ route($route) }}" @class(['nav-item', 'is-active' => request()->routeIs($pattern)])
                   @if(request()->routeIs($pattern)) aria-current="page" @endif>
                    <x-icon :name="$icon" />
                    {{ $label }}
                </a>
            @elseif (request()->routeIs($pattern))
                <span class="nav-item is-active ml-4"><x-icon :name="$icon" /> {{ $label }}</span>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-line p-3">
        <a href="{{ route('profile.edit') }}" @class(['flex items-center gap-3 rounded-md px-2 py-2 hover:bg-paper', 'bg-paper' => request()->routeIs('profile.*')])>
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-accent-soft text-[13px] font-semibold text-accent">{{ $user->initials }}</span>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block truncate text-sm font-medium text-ink">{{ $user->name }}</span>
                <span class="block text-[12px] text-muted">{{ $user->role_label }}</span>
            </span>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button type="submit" class="nav-item w-full">
                <x-icon name="logout" /> Keluar
            </button>
        </form>
    </div>
</div>
