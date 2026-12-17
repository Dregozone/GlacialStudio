<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $pageTitle = $title ?? 'Glacial Studio - Modern Web Development & Digital Solutions';
        $pageDescription = $description ?? 'Glacial Studio - Professional web development and digital solutions. Creating modern, effective web applications and digital experiences.';
        $canonicalUrl = url()->current();
        $socialImageUrl = $ogImage ?? asset('img/og-image.jpg');
    @endphp

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="author" content="Glacial Studio">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="alternate" type="application/rss+xml" title="Glacial Studio Insights" href="{{ route('insights.feed') }}">

    {{-- Open Graph / social sharing --}}
    <meta property="og:site_name" content="Glacial Studio">
    <meta property="og:locale" content="en_GB">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $socialImageUrl }}">
    @if (empty($ogImage))
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="Glacial Studio - web development studio">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $socialImageUrl }}">

    <link rel="icon" type="image/png" href="/favicon-96x96.png" sizes="96x96" />
    <link rel="shortcut icon" href="/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png" />
    <meta name="apple-mobile-web-app-title" content="Glacial Studio" />
    <link rel="manifest" href="/site.webmanifest" />

    <!-- Modern Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://challenges.cloudflare.com" />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap"
        rel="stylesheet">

    {{-- Font Awesome: only the core, solid and brands styles the site uses (not the regular style or v4 shims). --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/fontawesome.min.css"
        integrity="sha512-v8QQ0YQ3H4K6Ic3PJkym91KoeNT5S3PnDKvqnwqFD1oiqIl653crGZplPdU5KKtHjO0QKcQ2aUlQZYjHczkmGw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/solid.min.css"
        integrity="sha512-DzC7h7+bDlpXPDQsX/0fShhf1dLxXlHuhPBkBo/5wJWRoTU6YL7moeiNoej6q3wh5ti78C57Tu1JwTNlcgHSjg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/brands.min.css"
        integrity="sha512-58P9Hy7II0YeXLv+iFiLCv1rtLW47xmiRpC1oFafeKNShp8V5bKV/ciVtYqbk2YfxXQMt58DjNfkXFOn62xE+g=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Styles / Scripts -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    {{-- Anonymous event counting (CTA clicks, product click-outs, form starts), read by resources/js/tracking.js --}}
    <meta name="gs-event-beacon" content="{{ route('visits.event', absolute: false) }}" data-token="{{ \App\Models\PageVisit::issueBeaconToken() }}">

    @livewireStyles
</head>

<body class="font-sans antialiased bg-glacier-950 text-white">

    {{-- Skip to content (accessibility) --}}
    <a href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-200 focus:px-4 focus:py-2 focus:bg-primary-700 focus:text-white focus:rounded-lg focus:text-sm focus:font-medium">
        Skip to main content
    </a>

    {{ $slot }}

    {{-- Scroll to Top Button --}}
    <div
        x-data="{ show: false }"
        x-init="window.addEventListener('scroll', () => { show = window.scrollY > window.innerHeight })"
        x-show="show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-4"
        class="fixed bottom-8 right-8 z-50"
    >
        <button
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="group flex items-center justify-center w-12 h-12 rounded-full bg-white/10 backdrop-blur-xl border border-white/20 text-white shadow-lg hover:bg-primary-600 hover:border-primary-500 hover:shadow-primary-500/30 hover:shadow-xl transition-all duration-300 hover:-translate-y-1 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2 focus-visible:ring-offset-glacier-900"
            aria-label="Scroll to top"
        >
            <i class="fa-solid fa-arrow-up text-sm group-hover:scale-110 transition-transform duration-200"></i>
        </button>
    </div>

    {{-- Honeypot link: hidden from people, disallowed in robots.txt. Whatever follows it is flagged as a bot for the day. --}}
    <a href="{{ route('visits.honeypot') }}" rel="nofollow" class="hidden" aria-hidden="true" tabindex="-1">Archive</a>

    {{-- Anonymous visit count: one beacon per page, sent only once the page is visible and someone has interacted with it or stayed 5 seconds. --}}
    <script>
        (() => {
            if (navigator.webdriver === true || typeof navigator.sendBeacon !== 'function') {
                return;
            }

            const interactionEvents = ['scroll', 'pointermove', 'touchstart', 'keydown'];
            let hasInteracted = false;
            let hasStayed = false;
            let isSent = false;
            let stayTimer = null;

            const send = () => {
                if (isSent || document.visibilityState !== 'visible' || !(hasInteracted || hasStayed)) {
                    return;
                }

                isSent = true;
                clearTimeout(stayTimer);
                interactionEvents.forEach((event) => window.removeEventListener(event, onInteraction));
                document.removeEventListener('visibilitychange', onVisibilityChange);

                navigator.sendBeacon(@js(route('visits.beacon', absolute: false)), new URLSearchParams({
                    token: @js(\App\Models\PageVisit::issueBeaconToken()),
                    path: window.location.pathname,
                    referrer: document.referrer || '',
                }));
            };

            const onInteraction = () => {
                hasInteracted = true;
                send();
            };

            const startStayTimer = () => {
                clearTimeout(stayTimer);
                stayTimer = setTimeout(() => {
                    hasStayed = true;
                    send();
                }, 5000);
            };

            const onVisibilityChange = () => {
                if (document.visibilityState === 'visible') {
                    startStayTimer();
                    send();
                } else {
                    clearTimeout(stayTimer);
                }
            };

            interactionEvents.forEach((event) => window.addEventListener(event, onInteraction, { passive: true }));
            document.addEventListener('visibilitychange', onVisibilityChange);

            if (document.visibilityState === 'visible') {
                startStayTimer();
            }
        })();
    </script>

    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @livewireScripts
</body>

</html>
