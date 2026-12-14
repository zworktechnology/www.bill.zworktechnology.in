<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Zwork Panel</title>
    <link rel="icon" href="{{ asset('assets/images/icon.png') }}">
    <script>document.documentElement.classList.add('js');</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/remixicon.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/notify.css') }}?v=1" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}?v=10" rel="stylesheet">
    @stack('styles')
</head>

<body class="app-body">
    <a href="#main" class="app-skip">Skip to content</a>

    <div class="app-shell">
        @include('layouts.app.sidebar')

        <div class="app-main">
            @include('layouts.app.topbar')

            <main id="main" class="app-content" tabindex="-1">
                @hasSection('header')
                    @yield('header')
                @else
                    <header class="page-head">
                        <div>
                            <h1 class="page-title">@yield('title')</h1>
                            @hasSection('subtitle')
                                <p class="page-subtitle">@yield('subtitle')</p>
                            @endif
                        </div>
                        @yield('actions')
                    </header>
                @endif

                @yield('content')
            </main>

            <footer class="app-footer">
                <span>&copy; {{ date('Y') }} Zwork Technology</span>
                <span class="text-muted">Protected by two-step WhatsApp verification</span>
            </footer>
        </div>
    </div>

    <div class="app-backdrop" data-sidebar-close></div>

    @include('partials.notify')

    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/notify.js') }}?v=1" defer></script>
    <script src="{{ asset('assets/js/app.js') }}?v=7" defer></script>
    @stack('scripts')
</body>

</html>
