<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'RentRide') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-screen overflow-hidden bg-slate-50 text-slate-900 antialiased font-sans">
    @php
        $user = auth()->user();
        $isAdmin = $user?->isAdmin() ?? false;
        $isStaff = $user?->isStaff() ?? false;

        $navItemClass = static fn (bool $active): string => $active
            ? 'flex items-center gap-3 rounded-lg bg-indigo-50 px-3 py-2.5 text-sm font-semibold text-indigo-700'
            : 'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition';
    @endphp

    <div class="h-screen overflow-hidden flex">
        {{-- Mobile Backdrop --}}
        <div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-slate-900/50 hidden lg:hidden"></div>

        {{-- Left Sidebar --}}
        <aside
            id="app-sidebar"
            class="fixed inset-y-0 left-0 z-50 w-64 h-full bg-white border-r border-slate-200 flex flex-col transform -translate-x-full lg:translate-x-0 lg:static lg:inset-auto transition-transform duration-200 ease-in-out shrink-0"
        >
            {{-- Brand --}}
            <div class="h-16 shrink-0 px-5 border-b border-slate-200 flex items-center justify-between">
                <a href="{{ route($user ? $user->dashboardRoute() : 'home') }}" class="inline-flex items-center">
                    <x-brand-logo size="md" />
                </a>
                <button
                    id="sidebar-close-btn"
                    type="button"
                    aria-label="Tutup menu"
                    class="lg:hidden rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700 cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Role Label --}}
            @if ($user)
                <div class="shrink-0 px-5 py-3.5 border-b border-slate-100 bg-slate-50/70">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Panel {{ $user->role->label() }}</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-800 truncate">{{ $user->name }}</p>
                    <p class="text-xs text-slate-500 truncate">{{ $user->email }}</p>
                </div>
            @endif

            {{-- Navigation --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
                @if ($isAdmin)
                    <div>
                        <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Utama</p>
                        <div class="space-y-1">
                            <a href="{{ route('admin.dashboard') }}" class="{{ $navItemClass(request()->routeIs('admin.dashboard')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                                <span>Dashboard</span>
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Manajemen Armada</p>
                        <div class="space-y-1">
                            <a href="{{ route('admin.vehicles.index') }}" class="{{ $navItemClass(request()->routeIs('admin.vehicles.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 17h.01M16 17h.01M5 11l1.5-4.5A2 2 0 018.4 5h7.2a2 2 0 011.9 1.5L19 11M5 11h14M5 11v6a1 1 0 001 1h1m12-7v6a1 1 0 01-1 1h-1m-10 0h8" />
                                </svg>
                                <span>Kelola Kendaraan</span>
                            </a>
                            <a href="{{ route('admin.categories.index') }}" class="{{ $navItemClass(request()->routeIs('admin.categories.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                </svg>
                                <span>Kategori Kendaraan</span>
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Transaksi</p>
                        <div class="space-y-1">
                            <a href="{{ route('admin.bookings.index') }}" class="{{ $navItemClass(request()->routeIs('admin.bookings.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span>Kelola Pemesanan</span>
                            </a>
                            <a href="{{ route('admin.payments.index') }}" class="{{ $navItemClass(request()->routeIs('admin.payments.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <span>Verifikasi Pembayaran</span>
                            </a>
                            <a href="{{ route('admin.rentals.index') }}" class="{{ $navItemClass(request()->routeIs('admin.rentals.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Kelola Penyewaan</span>
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Pengguna &amp; Sistem</p>
                        <div class="space-y-1">
                            <a href="{{ route('admin.users.index') }}" class="{{ $navItemClass(request()->routeIs('admin.users.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Customer &amp; Petugas</span>
                            </a>
                            <a href="{{ route('admin.reports.index') }}" class="{{ $navItemClass(request()->routeIs('admin.reports.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                <span>Laporan</span>
                            </a>
                            <a href="{{ route('admin.settings.edit') }}" class="{{ $navItemClass(request()->routeIs('admin.settings.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Pengaturan</span>
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Pintasan</p>
                        <div class="space-y-1">
                            <a href="{{ route('vehicles.index') }}" class="{{ $navItemClass(request()->routeIs('vehicles.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>Katalog Publik</span>
                            </a>
                        </div>
                    </div>
                @elseif ($isStaff)
                    <div>
                        <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Operasional Petugas</p>
                        <div class="space-y-1">
                            <a href="{{ route('staff.dashboard') }}" class="{{ $navItemClass(request()->routeIs('staff.dashboard')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                                <span>Dashboard</span>
                            </a>
                            <a href="{{ route('staff.rentals.index') }}" class="{{ $navItemClass(request()->routeIs('staff.rentals.*') && ! request()->filled('status')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>Semua Jadwal Rental</span>
                            </a>
                            <a href="{{ route('staff.rentals.index', ['status' => 'scheduled']) }}" class="{{ $navItemClass(request()->routeIs('staff.rentals.index') && request('status') === 'scheduled') }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Siap Serah Terima</span>
                            </a>
                            <a href="{{ route('staff.rentals.index', ['status' => 'ongoing']) }}" class="{{ $navItemClass(request()->routeIs('staff.rentals.index') && request('status') === 'ongoing') }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <span>Sedang Disewa</span>
                            </a>
                            <a href="{{ route('staff.rentals.index', ['status' => 'returned']) }}" class="{{ $navItemClass(request()->routeIs('staff.rentals.index') && request('status') === 'returned') }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Riwayat Pengembalian</span>
                            </a>
                        </div>
                    </div>

                    <div>
                        <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Pintasan</p>
                        <div class="space-y-1">
                            <a href="{{ route('vehicles.index') }}" class="{{ $navItemClass(request()->routeIs('vehicles.*')) }}">
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <span>Katalog Publik</span>
                            </a>
                        </div>
                    </div>
                @endif
            </nav>

            {{-- Sidebar Footer: Logout --}}
            <div class="shrink-0 p-3 border-t border-slate-200">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition cursor-pointer">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">
            {{-- Topbar --}}
            <header class="h-16 shrink-0 bg-white border-b border-slate-200 z-30 flex items-center justify-between px-4 sm:px-6 lg:px-8 gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        id="sidebar-open-btn"
                        type="button"
                        aria-label="Buka menu"
                        class="lg:hidden rounded-lg p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900 cursor-pointer"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h2 class="text-base sm:text-lg font-semibold text-slate-900 truncate">
                        @yield('title', 'Dashboard')
                    </h2>
                </div>

                @if ($user)
                    <div class="flex items-center gap-2.5 shrink-0">
                        <span class="hidden sm:inline text-sm font-medium text-slate-700">{{ $user->name }}</span>
                        <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                            {{ $user->role->label() }}
                        </span>
                    </div>
                @endif
            </header>

            {{-- Independent Scrollable Content Area --}}
            <div class="flex-1 overflow-y-auto flex flex-col">
                <main class="flex-1">
                    @if (session('success'))
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                                {{ session('success') }}
                            </div>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                                {{ session('error') }}
                            </div>
                        </div>
                    @endif

                    @yield('content')
                </main>

                <footer class="border-t border-slate-200 bg-white mt-auto">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                        <p>&copy; {{ date('Y') }} RentRide. Sistem Manajemen Penyewaan Mobil &amp; Motor.</p>
                        <p>Panel {{ $user?->role->label() ?? 'Pengguna' }}</p>
                    </div>
                </footer>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openBtn = document.getElementById('sidebar-open-btn');
            const closeBtn = document.getElementById('sidebar-close-btn');

            function openSidebar() {
                if (!sidebar || !backdrop) return;
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            }

            function closeSidebar() {
                if (!sidebar || !backdrop) return;
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }

            openBtn?.addEventListener('click', openSidebar);
            closeBtn?.addEventListener('click', closeSidebar);
            backdrop?.addEventListener('click', closeSidebar);
        });
    </script>
</body>
</html>
