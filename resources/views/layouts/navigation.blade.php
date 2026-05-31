<nav x-data="{ open: false }" class="bg-[#0b0f19]/70 backdrop-blur-md border-b border-slate-800/80 sticky top-0 z-50">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <x-application-logo class="block h-9 w-auto text-indigo-500 fill-current" />
                        <span class="text-white font-bold tracking-tight text-base hidden sm:inline-block">SmartProctor</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="text-sm font-medium">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    
                    @if(Auth::user()->isSupervisor())
                        <x-nav-link :href="route('supervisor.exams.index')" :active="request()->routeIs('supervisor.exams.*')" class="text-sm font-medium">
                            {{ __('Kelola Ujian') }}
                        </x-nav-link>
                    @else
                        <x-nav-link :href="route('student.exams.available')" :active="request()->routeIs('student.exams.*')" class="text-sm font-medium">
                            {{ __('Ujian Tersedia') }}
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48" contentClasses="py-1 bg-[#0e1322]/95 border border-slate-800/80 backdrop-blur rounded-2xl">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3.5 py-2 border border-slate-800 hover:border-slate-700 text-sm leading-4 font-semibold rounded-xl text-slate-350 bg-slate-900/60 hover:text-white focus:outline-none transition ease-in-out duration-150 gap-2 cursor-pointer">
                            <div>{{ Auth::user()->name }}</div>
                            <span class="px-1.5 py-0.5 rounded text-[10px] uppercase font-bold tracking-wider {{ Auth::user()->isSupervisor() ? 'bg-indigo-500/10 border border-indigo-500/20 text-indigo-400' : 'bg-emerald-500/10 border border-emerald-500/20 text-emerald-400' }}">
                                {{ Auth::user()->role === 'supervisor' ? 'Pengawas' : 'Murid' }}
                            </span>
                            <svg class="fill-current h-4 w-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')" class="text-slate-300 hover:bg-slate-800/40 hover:text-white rounded-t-xl transition duration-150 py-2.5 px-4">
                            {{ __('Profil Saya') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();"
                                    class="text-rose-450 hover:bg-rose-500/10 hover:text-rose-400 rounded-b-xl transition duration-150 py-2.5 px-4 font-bold border-t border-slate-850/50">
                                {{ __('Keluar') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800/50 focus:outline-none transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden bg-slate-950/95 border-b border-slate-900">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            
            @if(Auth::user()->isSupervisor())
                <x-responsive-nav-link :href="route('supervisor.exams.index')" :active="request()->routeIs('supervisor.exams.*')">
                    {{ __('Kelola Ujian') }}
                </x-responsive-nav-link>
            @else
                <x-responsive-nav-link :href="route('student.exams.available')" :active="request()->routeIs('student.exams.*')">
                    {{ __('Ujian Tersedia') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-slate-800/80">
            <div class="px-4">
                <div class="font-semibold text-base text-white">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-slate-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profil Saya') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();"
                            class="text-rose-450 hover:bg-rose-500/10 hover:text-rose-400 font-bold">
                        {{ __('Keluar') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
