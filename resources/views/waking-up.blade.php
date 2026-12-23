<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    {{-- The service worker saves this page and serves it from the phone, so it can't rely on anything else on the server: no Vite assets, fonts or session. --}}
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="{{ \App\Http\Controllers\PwaController::THEME_COLOUR }}" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="{{ \App\Http\Controllers\PwaController::DARK_THEME_COLOUR }}" media="(prefers-color-scheme: dark)">
    <title>{{ config('app.name') }}</title>
    <style>
        html, body { margin: 0; height: 100%; }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            background: {{ \App\Http\Controllers\PwaController::BACKGROUND_COLOUR }};
            color: #17191c;
            font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            text-align: center;
            padding: env(safe-area-inset-top) 24px env(safe-area-inset-bottom);
            box-sizing: border-box;
        }
        main { max-width: 22rem; }
        .icon { width: 96px; height: 96px;  }
        h1 { margin: 24px 0 4px; font-size: 1.25rem; font-weight: 700; }
        p { margin: 0; color: #5f656d; font-size: 0.95rem; line-height: 1.4; }
        .dots { display: inline-flex; gap: 6px; margin-top: 20px; }
        .dots span { width: 8px; height: 8px; background: #17191c; animation: pulse 1.2s infinite ease-in-out; }
        .dots span:nth-child(2) { animation-delay: 0.2s; }
        .dots span:nth-child(3) { animation-delay: 0.4s; }
        @keyframes pulse { 0%, 80%, 100% { opacity: 0.25; } 40% { opacity: 1; } }
        button {
            margin-top: 20px; padding: 10px 20px; border: 0; border-radius: 0;
            background: #17191c; color: #fff; font: inherit; font-weight: 600;
        }
        [hidden] { display: none !important; }
        @media (prefers-color-scheme: dark) {
            body { background: {{ \App\Http\Controllers\PwaController::DARK_THEME_COLOUR }}; color: #f3f4f5; }
            p { color: #a3a8af; }
            .dots span { background: #f3f4f5; }
            button { background: #f3f4f5; color: #17191c; }
        }
    </style>
</head>
<body>
    <main>
        <svg class="icon" viewBox="0 0 512 512" aria-hidden="true">
            <defs>
                <linearGradient id="waking-up-bg" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#55779e"/>
                    <stop offset="1" stop-color="#324e6f"/>
                </linearGradient>
            </defs>
            <rect width="512" height="512" fill="url(#waking-up-bg)"/>
            <g transform="translate(256 256) scale(0.92) translate(-256 -256)">
                <circle cx="256" cy="256" r="122" fill="#f3f6fa"/>
                <circle cx="256" cy="256" r="90" fill="none" stroke="#cdd9e7" stroke-width="9"/>
                <g fill="#f3f6fa">
                    <rect x="82" y="156" width="9" height="66" rx="4.5"/>
                    <rect x="98" y="156" width="9" height="66" rx="4.5"/>
                    <rect x="114" y="156" width="9" height="66" rx="4.5"/>
                    <path d="M82 214 h41 v8 a21 21 0 0 1 -12 19 v109 a8.5 8.5 0 0 1 -17 0 v-109 a21 21 0 0 1 -12 -19 z"/>
                    <path d="M425 156 c-20 12 -27 48 -27 86 v12 h15 v96 a8.5 8.5 0 0 0 17 0 v-186 a8.5 8.5 0 0 0 -5 -8 z"/>
                </g>
                <g fill="#3d5f86">
                    <circle cx="217" cy="256" r="15"/>
                    <circle cx="256" cy="256" r="15"/>
                    <circle cx="295" cy="256" r="15"/>
                </g>
            </g>
        </svg>

        <h1>{{ config('app.name') }}</h1>

        <div data-state="waking">
            <p>Waking up the app. It naps when nobody's ordering, so this can take a few seconds.</p>
            <div class="dots" aria-label="Loading"><span></span><span></span><span></span></div>
        </div>

        <div data-state="slow" hidden>
            <p>This is taking longer than usual. We'll keep trying.</p>
            <div class="dots" aria-label="Loading"><span></span><span></span><span></span></div>
        </div>

        <div data-state="offline" hidden>
            <p>You're offline. The app will open once you're back online.</p>
            <button type="button" data-retry>Try again</button>
        </div>
    </main>

    <script>
        (function () {
            var startedAt = Date.now();
            var slowAfterMs = 30000;
            var checkEveryMs = 1500;

            function show(state) {
                document.querySelectorAll('[data-state]').forEach(function (element) {
                    element.hidden = element.dataset.state !== state;
                });
            }

            function openApp() {
                // Opened at /waking-up itself? Go home; otherwise load the page that was asked for.
                if (location.pathname === '{{ route('pwa.waking-up', absolute: false) }}') {
                    location.replace('/');
                } else {
                    location.reload();
                }
            }

            function check() {
                if (!navigator.onLine) {
                    show('offline');
                    return setTimeout(check, checkEveryMs);
                }

                show(Date.now() - startedAt > slowAfterMs ? 'slow' : 'waking');

                // /up only answers 200 once the database is awake too.
                fetch('/up', { cache: 'no-store' })
                    .then(function (response) {
                        if (response.ok) {
                            openApp();
                        } else {
                            setTimeout(check, checkEveryMs);
                        }
                    })
                    .catch(function () {
                        setTimeout(check, checkEveryMs);
                    });
            }

            document.querySelector('[data-retry]').addEventListener('click', openApp);
            check();
        })();
    </script>
</body>
</html>
