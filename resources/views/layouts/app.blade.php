<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Cadence — Appointment Booking' }}</title>
    <meta name="description" content="Cadence is a booking system for service businesses: live availability, conflict-free scheduling and a staff dashboard.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=3">
    @livewireStyles
</head>
<body>
    <header class="site-header">
        <div class="wrap">
            <a href="{{ route('home') }}" class="logo">
                <span class="logo-mark">C</span>
                <span>Cadence</span>
            </a>

            <nav class="nav">
                <a href="{{ route('book') }}" class="nav-link {{ request()->routeIs('book') ? 'is-active' : '' }}">Book</a>

                @auth
                    @if (auth()->user()->canManageBookings())
                        <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">Dashboard</a>
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.services') }}" class="nav-link {{ request()->routeIs('admin.services') ? 'is-active' : '' }}">Services</a>
                        @endif
                    @else
                        <a href="{{ route('my-appointments') }}" class="nav-link {{ request()->routeIs('my-appointments') ? 'is-active' : '' }}">My appointments</a>
                    @endif

                    <span class="muted small" style="margin: 0 6px 0 10px;">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-quiet btn-sm">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="nav-link">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm" style="margin-left: 6px;">Sign up</a>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
        @if (isset($slot) && ! is_array($slot))
            {!! $slot !!}
        @endif
    </main>

    <footer class="site-footer">
        <div class="wrap">
            <span>Cadence — a Laravel + Livewire portfolio project by Islam Nasef.</span>
            <span class="small">Built with Laravel {{ Illuminate\Foundation\Application::VERSION }} · Livewire · PHP {{ PHP_VERSION }}</span>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
