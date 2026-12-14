<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RentRide') — {{ config('app.name', 'RentRide') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                <div class="flex items-center gap-6">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-xl tracking-tight text-indigo-600">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white text-sm font-extrabold">RR</span>
                        <span>RentRide</span>
                    </a>

                    <nav class="hidden md:flex items-center gap-5 text-sm font-medium text-slate-600">
                        <a href="{{ route('vehicles.index') }}" class="hover:text-indigo-600 transition {{ request()->routeIs('vehicles.*') ? 'text-indigo-600 font-semibold' : '' }}">
                            Katalog Kendaraan
                        </a>
                        @auth
                            <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="hover:text-indigo-600 transition {{ request()->routeIs('*.dashboard') ? 'text-indigo-600 font-semibold' : '' }}">
                                Dashboard
                            </a>
                            @if (auth()->user()->isCustomer())
                                <a href="{{ route('customer.bookings.index') }}" class="hover:text-indigo-600 transition {{ request()->routeIs('customer.bookings.*') ? 'text-indigo-600 font-semibold' : '' }}">
                                    Pemesanan Saya
                                </a>
                                <a href="{{ route('customer.profile.edit') }}" class="hover:text-indigo-600 transition {{ request()->routeIs('customer.profile.*') ? 'text-indigo-600 font-semibold' : '' }}">
                                    Profil Saya
                                </a>
                            @endif
                        @endauth
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    @guest
                        <a href="{{ route('login') }}" class="text-sm font-medium text-slate-700 hover:text-indigo-600 px-3 py-2 transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                            Daftar
                        </a>
                    @else
                        <div class="hidden sm:flex items-center gap-2 text-sm">
                            <span class="font-medium text-slate-700">{{ auth()->user()->name }}</span>
                            <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                                {{ auth()->user()->role->label() }}
                            </span>
                        </div>
                        <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="md:hidden text-sm font-medium text-indigo-600">
                            Dashboard
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                                Keluar
                            </button>
                        </form>
                    @endguest
                </div>
            </div>
        </div>
    </header>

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

    <footer class="border-t border-slate-200 bg-white mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm text-slate-500">
            <p>&copy; {{ date('Y') }} RentRide. Sistem Manajemen Penyewaan Mobil &amp; Motor.</p>
            <p>Laravel 12 &middot; Tailwind CSS &middot; MySQL 8.0</p>
        </div>
    </footer>
</body>
</html>
