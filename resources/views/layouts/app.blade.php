<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'EduFlow LMS')</title>
    <script>
        if (localStorage.getItem('eduflow_sidebar_collapsed') === 'true') {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen canvas-grid text-slate-900 antialiased selection:bg-indigo-100 selection:text-indigo-700"
    x-data="{
        sidebarCollapsed: document.documentElement.classList.contains('sidebar-collapsed'),
        toggleSidebar() {
            document.documentElement.classList.add('sidebar-animating');
            this.sidebarCollapsed = !this.sidebarCollapsed;
            document.documentElement.classList.toggle('sidebar-collapsed', this.sidebarCollapsed);
            localStorage.setItem('eduflow_sidebar_collapsed', this.sidebarCollapsed);
            setTimeout(() => document.documentElement.classList.remove('sidebar-animating'), 260);
        }
    }"
>
    <div class="relative min-h-screen flex">
        {{-- Floating Left Sidebar (Desktop) --}}
        <aside
            class="eduflow-sidebar hidden md:flex flex-col fixed top-4 left-4 bottom-4 z-30 bg-white border border-slate-200/90 rounded-2xl shadow-[0_2px_12px_-4px_rgba(15,23,42,0.06)]"
        >
            {{-- Brand + Collapse Toggle --}}
            <div
                class="flex pb-4 mb-4 border-b border-slate-100"
                :class="sidebarCollapsed ? 'flex-col items-center gap-2.5' : 'items-center justify-between gap-2'"
            >
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0" :class="sidebarCollapsed ? 'justify-center' : ''">
                    <div class="h-9 w-9 shrink-0 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                    </div>
                    <div x-show="!sidebarCollapsed" class="min-w-0">
                        <span class="font-heading font-bold text-base tracking-tight text-slate-900 block leading-none">EduFlow</span>
                        <span class="text-[11px] font-medium text-slate-400 block mt-0.5">Workspace Belajar</span>
                    </div>
                </a>
                <button
                    type="button"
                    @click="toggleSidebar()"
                    class="h-8 w-8 shrink-0 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center transition-colors duration-150"
                    title="Ciutkan / Lebarkan Sidebar"
                >
                    <i data-lucide="panel-left" class="w-4 h-4"></i>
                </button>
            </div>

            {{-- Primary Navigation --}}
            <div class="flex-1 space-y-1.5">
                <p x-show="!sidebarCollapsed" class="px-2.5 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Menu</p>

                @php
                    $isDashboard = request()->routeIs('dashboard');
                    $isClasses = request()->routeIs('classes.*', 'materials.*', 'assignments.*');
                    $isProfile = request()->routeIs('profile.*');
                @endphp

                <a
                    href="{{ route('dashboard') }}"
                    class="relative flex items-center gap-2.5 rounded-xl text-sm font-medium transition-colors duration-150 {{ $isDashboard ? 'bg-indigo-50/90 text-[#4F46E5] font-semibold' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                    :class="sidebarCollapsed ? 'h-10 w-10 mx-auto justify-center' : 'px-3 py-2'"
                    title="Dashboard"
                >
                    @if ($isDashboard)
                        <span x-show="!sidebarCollapsed" class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#4F46E5]"></span>
                    @endif
                    <i data-lucide="layout-grid" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
                </a>

                <a
                    href="{{ route('classes.index') }}"
                    class="relative flex items-center gap-2.5 rounded-xl text-sm font-medium transition-colors duration-150 {{ $isClasses ? 'bg-indigo-50/90 text-[#4F46E5] font-semibold' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                    :class="sidebarCollapsed ? 'h-10 w-10 mx-auto justify-center' : 'px-3 py-2'"
                    title="Kelas Saya"
                >
                    @if ($isClasses)
                        <span x-show="!sidebarCollapsed" class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#4F46E5]"></span>
                    @endif
                    <i data-lucide="book-open" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Kelas Saya</span>
                </a>

                <a
                    href="{{ route('profile.edit') }}"
                    class="relative flex items-center gap-2.5 rounded-xl text-sm font-medium transition-colors duration-150 {{ $isProfile ? 'bg-indigo-50/90 text-[#4F46E5] font-semibold' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}"
                    :class="sidebarCollapsed ? 'h-10 w-10 mx-auto justify-center' : 'px-3 py-2'"
                    title="Profil"
                >
                    @if ($isProfile)
                        <span x-show="!sidebarCollapsed" class="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#4F46E5]"></span>
                    @endif
                    <i data-lucide="user" class="w-4 h-4 shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Profil</span>
                </a>
            </div>

            {{-- User Footer --}}
            <div class="pt-3 mt-3 border-t border-slate-100 space-y-1.5">
                <a
                    href="{{ route('profile.edit') }}"
                    class="flex items-center gap-2.5 rounded-xl hover:bg-slate-50 transition-colors duration-150"
                    :class="sidebarCollapsed ? 'justify-center p-1' : 'p-2'"
                    title="{{ auth()->user()->name }}"
                >
                    <x-ui.avatar :user="auth()->user()" size="sm" />
                    <div x-show="!sidebarCollapsed" class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
                    </div>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex items-center gap-2.5 rounded-xl text-xs font-medium text-slate-500 hover:bg-rose-50 hover:text-rose-600 transition-colors duration-150"
                        :class="sidebarCollapsed ? 'h-10 w-10 mx-auto justify-center' : 'w-full px-3 py-2'"
                        title="Keluar"
                    >
                        <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
                        <span x-show="!sidebarCollapsed">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="eduflow-main flex-1 min-w-0 pb-24 md:pb-12">
            {{-- Mobile Top Header --}}
            <header class="md:hidden sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-slate-200 px-4 py-3 flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                    <div class="h-8 w-8 rounded-lg bg-[#4F46E5] text-white flex items-center justify-center">
                        <i data-lucide="layers" class="w-4 h-4"></i>
                    </div>
                    <span class="font-heading font-bold text-base text-slate-900">EduFlow</span>
                </a>
                <a href="{{ route('profile.edit') }}">
                    <x-ui.avatar :user="auth()->user()" size="sm" />
                </a>
            </header>

            <main class="page-fade-in max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                {{-- Flash Messages --}}
                @if (session('success'))
                    <div
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-white px-4 py-3 text-sm font-medium text-slate-800 shadow-xs"
                    >
                        <div class="flex items-center gap-2.5">
                            <span class="h-2 w-2 rounded-full bg-[#10B981] shrink-0"></span>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600 transition-colors duration-150">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <div class="flex items-center gap-2 font-semibold mb-1">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                            <span>Periksa kembali input Anda:</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

        {{-- Bottom Navigation Bar (Mobile) --}}
        <nav class="md:hidden fixed bottom-0 left-0 right-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200 px-3 py-1.5 flex items-center justify-around">
            <a
                href="{{ route('dashboard') }}"
                class="flex flex-col items-center gap-0.5 px-4 py-1.5 rounded-lg text-[11px] font-medium transition-colors duration-150 {{ $isDashboard ? 'text-[#4F46E5]' : 'text-slate-500' }}"
            >
                <i data-lucide="layout-grid" class="w-5 h-5"></i>
                <span>Beranda</span>
            </a>
            <a
                href="{{ route('classes.index') }}"
                class="flex flex-col items-center gap-0.5 px-4 py-1.5 rounded-lg text-[11px] font-medium transition-colors duration-150 {{ $isClasses ? 'text-[#4F46E5]' : 'text-slate-500' }}"
            >
                <i data-lucide="book-open" class="w-5 h-5"></i>
                <span>Kelas</span>
            </a>
            <a
                href="{{ route('profile.edit') }}"
                class="flex flex-col items-center gap-0.5 px-4 py-1.5 rounded-lg text-[11px] font-medium transition-colors duration-150 {{ $isProfile ? 'text-[#4F46E5]' : 'text-slate-500' }}"
            >
                <i data-lucide="user" class="w-5 h-5"></i>
                <span>Profil</span>
            </a>
        </nav>
    </div>

    @stack('scripts')
</body>
</html>
