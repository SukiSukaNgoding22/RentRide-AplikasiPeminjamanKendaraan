<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RentRide') — {{ config('app.name', 'RentRide') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col font-sans">
    @php
        $authUser = auth()->user();
        $userInitials = '';
        if ($authUser) {
            $words = preg_split('/\s+/', trim($authUser->name)) ?: [];
            $userInitials = strtoupper(mb_substr($words[0] ?? 'U', 0, 1).mb_substr($words[1] ?? '', 0, 1));
        }

        $desktopNavClass = static fn (bool $active): string => $active
            ? 'inline-flex items-center rounded-lg bg-indigo-50 px-3.5 py-2 text-sm font-semibold text-indigo-700 transition'
            : 'inline-flex items-center rounded-lg px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition';

        $mobileNavClass = static fn (bool $active): string => $active
            ? 'flex items-center justify-between rounded-xl bg-indigo-50 px-3.5 py-2.5 text-sm font-semibold text-indigo-700'
            : 'flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50';
    @endphp

    <header id="site-header" class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/92 backdrop-blur-md transition-shadow duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex h-[4.25rem] items-center justify-between gap-4">
                {{-- Brand + Primary Navigation --}}
                <div class="flex items-center gap-7 lg:gap-9 min-w-0">
                    <a
                        href="{{ route('home') }}"
                        class="group inline-flex items-center rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40"
                        aria-label="RentRide — Beranda"
                    >
                        <x-brand-logo size="md" class="transition-transform duration-200 group-hover:scale-[1.01]" />
                    </a>

                    <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-1">
                        <a
                            href="{{ route('home') }}"
                            @if (request()->routeIs('home')) aria-current="page" @endif
                            class="{{ $desktopNavClass(request()->routeIs('home')) }}"
                        >
                            Beranda
                        </a>
                        <a
                            href="{{ route('vehicles.index') }}"
                            @if (request()->routeIs('vehicles.*')) aria-current="page" @endif
                            class="{{ $desktopNavClass(request()->routeIs('vehicles.*')) }}"
                        >
                            Katalog Armada
                        </a>
                        @auth
                            <a
                                href="{{ route($authUser->dashboardRoute()) }}"
                                @if (request()->routeIs('*.dashboard')) aria-current="page" @endif
                                class="{{ $desktopNavClass(request()->routeIs('*.dashboard')) }}"
                            >
                                Dashboard
                            </a>
                            @if ($authUser->isCustomer())
                                <a
                                    href="{{ route('customer.bookings.index') }}"
                                    @if (request()->routeIs('customer.bookings.*')) aria-current="page" @endif
                                    class="{{ $desktopNavClass(request()->routeIs('customer.bookings.*')) }}"
                                >
                                    Pemesanan Saya
                                </a>
                            @endif
                        @endauth
                    </nav>
                </div>

                {{-- Right Controls --}}
                <div class="flex items-center gap-2.5">
                    @guest
                        <div class="hidden md:flex items-center gap-2">
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition"
                            >
                                Masuk
                            </a>
                            <a
                                href="{{ route('register') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 transition"
                            >
                                <span>Daftar</span>
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>
                        </div>
                    @else
                        {{-- Desktop User Account Dropdown --}}
                        <div class="relative hidden md:block" id="user-menu-container">
                            <button
                                id="user-menu-button"
                                type="button"
                                aria-haspopup="menu"
                                aria-expanded="false"
                                class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white pl-1.5 pr-3 py-1.5 text-left hover:border-slate-300 hover:bg-slate-50/70 transition cursor-pointer"
                            >
                                @if ($authUser->profile_photo_url)
                                    <img
                                        src="{{ $authUser->profile_photo_url }}"
                                        alt="{{ $authUser->name }}"
                                        class="h-8 w-8 rounded-lg object-cover ring-1 ring-slate-200"
                                    >
                                @else
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-bold text-white">
                                        {{ $userInitials }}
                                    </span>
                                @endif
                                <span class="max-w-[140px]">
                                    <span class="block text-xs font-bold text-slate-900 truncate leading-tight">{{ $authUser->name }}</span>
                                    <span class="block text-[11px] font-medium text-indigo-600 leading-tight mt-0.5">{{ $authUser->role->label() }}</span>
                                </span>
                                <svg id="user-menu-chevron" class="h-4 w-4 text-slate-400 transition-transform duration-150" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div
                                id="user-menu-dropdown"
                                role="menu"
                                aria-labelledby="user-menu-button"
                                class="hidden absolute right-0 mt-2 w-60 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 shadow-[0_18px_40px_-14px_rgba(15,23,42,0.18)] z-40"
                            >
                                <div class="px-3 py-2.5 border-b border-slate-100">
                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $authUser->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $authUser->email }}</p>
                                </div>

                                <div class="py-1 space-y-0.5">
                                    <a
                                        href="{{ route($authUser->dashboardRoute()) }}"
                                        role="menuitem"
                                        class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 hover:text-indigo-600 transition"
                                    >
                                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                        </svg>
                                        <span>Dashboard {{ $authUser->role->label() }}</span>
                                    </a>

                                    @if ($authUser->isCustomer())
                                        <a
                                            href="{{ route('customer.bookings.index') }}"
                                            role="menuitem"
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 hover:text-indigo-600 transition"
                                        >
                                            <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                            </svg>
                                            <span>Pemesanan Saya</span>
                                        </a>
                                        <a
                                            href="{{ route('customer.profile.edit') }}"
                                            role="menuitem"
                                            class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 hover:text-indigo-600 transition"
                                        >
                                            <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            <span>Profil Saya</span>
                                        </a>
                                    @endif
                                </div>

                                <div class="pt-1 border-t border-slate-100">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            role="menuitem"
                                            class="w-full flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                            </svg>
                                            <span>Keluar</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endguest

                    {{-- Mobile Menu Button --}}
                    <button
                        id="mobile-menu-toggle"
                        type="button"
                        aria-label="Buka menu navigasi"
                        aria-expanded="false"
                        aria-controls="mobile-menu"
                        class="md:hidden inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition cursor-pointer"
                    >
                        <svg id="mobile-icon-open" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg id="mobile-icon-close" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Navigation Drawer --}}
        <div id="mobile-menu" class="hidden md:hidden border-t border-slate-200 bg-white shadow-lg">
            <div class="px-4 py-4 space-y-1.5">
                @auth
                    <div class="flex items-center gap-3 rounded-xl bg-slate-50 border border-slate-200/70 px-3.5 py-3 mb-3">
                        @if ($authUser->profile_photo_url)
                            <img
                                src="{{ $authUser->profile_photo_url }}"
                                alt="{{ $authUser->name }}"
                                class="h-10 w-10 rounded-xl object-cover ring-1 ring-slate-200"
                            >
                        @else
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-sm font-bold text-white shrink-0">
                                {{ $userInitials }}
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900 truncate">{{ $authUser->name }}</p>
                            <p class="text-xs text-slate-500 truncate">{{ $authUser->email }}</p>
                        </div>
                        <span class="ml-auto inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700 shrink-0">
                            {{ $authUser->role->label() }}
                        </span>
                    </div>
                @endauth

                <a href="{{ route('home') }}" class="{{ $mobileNavClass(request()->routeIs('home')) }}">
                    <span>Beranda</span>
                </a>
                <a href="{{ route('vehicles.index') }}" class="{{ $mobileNavClass(request()->routeIs('vehicles.*')) }}">
                    <span>Katalog Armada</span>
                </a>

                @auth
                    <a href="{{ route($authUser->dashboardRoute()) }}" class="{{ $mobileNavClass(request()->routeIs('*.dashboard')) }}">
                        <span>Dashboard</span>
                    </a>
                    @if ($authUser->isCustomer())
                        <a href="{{ route('customer.bookings.index') }}" class="{{ $mobileNavClass(request()->routeIs('customer.bookings.*')) }}">
                            <span>Pemesanan Saya</span>
                        </a>
                        <a href="{{ route('customer.profile.edit') }}" class="{{ $mobileNavClass(request()->routeIs('customer.profile.*')) }}">
                            <span>Profil Saya</span>
                        </a>
                    @endif
                    <div class="pt-3 mt-2 border-t border-slate-100">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex items-center justify-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                @else
                    <div class="pt-3 mt-2 border-t border-slate-100 grid grid-cols-2 gap-2.5">
                        <a href="{{ route('login') }}" class="block text-center rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="block text-center rounded-xl bg-indigo-600 px-3.5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition">
                            Daftar
                        </a>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if (session('success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-slate-500">
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2.5">
                <a href="{{ route('home') }}" class="inline-flex items-center">
                    <x-brand-logo size="sm" />
                </a>
                <span class="text-slate-300">|</span>
                <span>&copy; {{ date('Y') }} Penyewaan Mobil &amp; Motor.</span>
            </div>
            <div class="flex flex-wrap items-center gap-5 text-xs font-semibold text-slate-600">
                <a href="{{ route('home') }}" class="hover:text-indigo-600 transition">Beranda</a>
                <a href="{{ route('vehicles.index') }}" class="hover:text-indigo-600 transition">Katalog Armada</a>
                @guest
                    <a href="{{ route('login') }}" class="hover:text-indigo-600 transition">Masuk</a>
                    <a href="{{ route('register') }}" class="hover:text-indigo-600 transition">Daftar</a>
                @else
                    <a href="{{ route($authUser->dashboardRoute()) }}" class="hover:text-indigo-600 transition">Dashboard</a>
                @endguest
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const header = document.getElementById('site-header');
            const toggleBtn = document.getElementById('mobile-menu-toggle');
            const mobileMenu = document.getElementById('mobile-menu');
            const iconOpen = document.getElementById('mobile-icon-open');
            const iconClose = document.getElementById('mobile-icon-close');

            const userMenuContainer = document.getElementById('user-menu-container');
            const userMenuBtn = document.getElementById('user-menu-button');
            const userMenuDropdown = document.getElementById('user-menu-dropdown');
            const userMenuChevron = document.getElementById('user-menu-chevron');

            const syncHeaderShadow = () => {
                if (!header) return;
                if (window.scrollY > 8) {
                    header.classList.add('shadow-[0_6px_24px_-12px_rgba(15,23,42,0.14)]');
                } else {
                    header.classList.remove('shadow-[0_6px_24px_-12px_rgba(15,23,42,0.14)]');
                }
            };
            syncHeaderShadow();
            window.addEventListener('scroll', syncHeaderShadow, { passive: true });

            const setMobileMenu = (open) => {
                if (!mobileMenu || !toggleBtn) return;
                mobileMenu.classList.toggle('hidden', !open);
                iconOpen?.classList.toggle('hidden', open);
                iconClose?.classList.toggle('hidden', !open);
                toggleBtn.setAttribute('aria-expanded', String(open));
                toggleBtn.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
            };

            toggleBtn?.addEventListener('click', () => {
                const isOpen = !mobileMenu?.classList.contains('hidden');
                setMobileMenu(!isOpen);
            });

            const setUserMenu = (open) => {
                if (!userMenuDropdown || !userMenuBtn) return;
                userMenuDropdown.classList.toggle('hidden', !open);
                userMenuChevron?.classList.toggle('rotate-180', open);
                userMenuBtn.setAttribute('aria-expanded', String(open));
            };

            userMenuBtn?.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = !userMenuDropdown?.classList.contains('hidden');
                setUserMenu(!isOpen);
            });

            document.addEventListener('click', (e) => {
                if (userMenuContainer && !userMenuContainer.contains(e.target)) {
                    setUserMenu(false);
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    setUserMenu(false);
                    setMobileMenu(false);
                }
            });
        });
    </script>
</body>
</html>
