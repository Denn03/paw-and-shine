@php($adminWorkspace = request()->routeIs('admin.*') && auth()->user()?->isAdmin())
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#fbf7ef">
    <title>@yield('title', 'Pet Grooming Studio') · Paw &amp; Shine</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/paw-shine.css') }}">
    @if($adminWorkspace)<link rel="stylesheet" href="{{ asset('css/admin.css') }}">@endif
    <script src="{{ asset('js/studio.js') }}" defer></script>
    <script src="{{ asset('js/filter-results.js') }}" defer></script>
    @if($adminWorkspace)<script src="{{ asset('js/admin-list-actions.js') }}" defer></script>@endif
    @stack('head')
</head>
<body @class(['admin-layout' => $adminWorkspace])>
<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>
@if($adminWorkspace)
    @include('admin.sidebar')
    <div class="admin-body">
@else
<header class="site-header">
    <div class="site-shell header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Paw and Shine home">
            <x-brand-mark />
            <span>Paw <span class="brand-amp">&amp;</span> Shine<small>PET GROOMING STUDIO</small></span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Toggle navigation"><x-icon name="list" /></button>
        <nav class="site-nav" id="site-nav" aria-label="Main navigation">
            @if(auth()->guest() || auth()->user()->isAdmin())
                <div class="nav-links">
                    <x-nav-link route="home">Home</x-nav-link>
                    <x-nav-link route="about">About</x-nav-link>
                    <x-nav-link route="services.index">Services</x-nav-link>
                    <x-nav-link route="contact">Contact</x-nav-link>
                </div>
                <div class="nav-actions">
                    @guest
                        <a class="nav-login" href="{{ route('login') }}">Log in</a>
                        <a class="btn btn-primary" href="{{ route('register') }}">Register</a>
                    @else
                        <a class="btn btn-primary" href="{{ route('admin.dashboard') }}">Admin dashboard</a>
                        <form method="post" action="{{ route('logout') }}">@csrf
                            <button class="nav-login signout" type="submit"><x-icon name="box-arrow-right" /> Log out</button>
                        </form>
                    @endguest
                </div>
            @else
                <div class="nav-links nav-links-account">
                    <x-nav-link route="home">Home</x-nav-link>
                    <x-nav-link route="pets.index" match="pets.*">My pets</x-nav-link>
                    <x-nav-link route="services.index">Services</x-nav-link>
                    <x-nav-link route="appointments.index" match="appointments.index,appointments.show">Appointments</x-nav-link>
                    <x-nav-link route="profile.edit">Profile</x-nav-link>
                    <x-nav-link route="about">About</x-nav-link>
                    <x-nav-link route="contact">Contact</x-nav-link>
                </div>
                <div class="nav-actions">
                    <a class="btn btn-primary" href="{{ route('appointments.create') }}"><x-icon name="calendar3" /> Book a visit</a>
                    <form method="post" action="{{ route('logout') }}">@csrf
                        <button class="nav-login signout" type="submit"><x-icon name="box-arrow-right" /> Log out</button>
                    </form>
                </div>
            @endif
        </nav>
    </div>
</header>
@endif
<main id="main">
    @if(session('success') || $errors->any())
        <div class="site-shell flash-shell">
            @if(session('success'))
                <div class="alert alert-success" role="status"><x-icon name="check-circle" /> {{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <strong>Please review the following.</strong>
                    <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
        </div>
    @endif
    @yield('content')
</main>
<footer class="site-footer">
    <div class="site-shell footer-inner">
        <div class="footer-brand"><x-brand-mark /><strong>Paw &amp; Shine</strong></div>
        <nav aria-label="Footer navigation">
            <a href="{{ route('privacy') }}">Privacy Policy</a>
            <a href="{{ route('cookies') }}">Cookie Policy</a>
        </nav>
        <small>Studio hours 09:00–18:00 Myanmar time</small>
    </div>
</footer>
@if($adminWorkspace)</div>@endif
</body>
</html>
