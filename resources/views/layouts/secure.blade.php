<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>@yield('title', 'Sign in') · Zwork Panel</title>
    <link rel="icon" href="{{ asset('assets/images/icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/remixicon.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/notify.css') }}?v=1" rel="stylesheet">
    <link href="{{ asset('assets/css/auth.css') }}?v=7" rel="stylesheet">
    <script>document.documentElement.classList.add('js');</script>
</head>

<body class="secure-body">
    <main class="secure-shell">
        <aside class="secure-brand" aria-hidden="true">
            <div class="secure-brand__inner">
                <img src="{{ asset('assets/images/logo-light.png') }}" alt="" class="secure-brand__logo">

                <div class="secure-brand__copy">
                    <span class="secure-eyebrow"><i class="ri-shield-keyhole-line"></i> Protected workspace</span>
                    <h2>Two keys to get in.<br>Only you hold both.</h2>
                    <p>Your password proves you know something. The code on your WhatsApp proves you have your phone.</p>
                </div>

                <ul class="secure-points">
                    <li><i class="ri-whatsapp-line"></i><span><strong>WhatsApp verification</strong>Official Meta delivery, every sign-in</span></li>
                    <li><i class="ri-timer-flash-line"></i><span><strong>Codes expire in {{ config('otp.ttl') }} minutes</strong>Single use, locked after {{ config('otp.max_attempts') }} wrong tries</span></li>
                    <li><i class="ri-history-line"></i><span><strong>Every sign-in is recorded</strong>Review activity from your profile</span></li>
                </ul>

                <p class="secure-brand__foot">&copy; {{ date('Y') }} Zwork Technology</p>
            </div>
        </aside>

        <section class="secure-main">
            <div class="secure-card">
                <img src="{{ asset('assets/images/logo-dark.png') }}" alt="Zwork Technology" class="secure-card__logo">

                @yield('content')
            </div>

            <p class="secure-help">Trouble signing in? Contact your administrator.</p>
        </section>
    </main>

    @include('partials.notify')

    <script src="{{ asset('assets/js/notify.js') }}?v=1" defer></script>
    <script src="{{ asset('assets/js/auth.js') }}?v=6" defer></script>
</body>

</html>
