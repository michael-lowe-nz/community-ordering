{{-- Makes the page work as a home screen app: name, icons, and the service worker that covers for a sleeping server. --}}
<link rel="manifest" href="{{ route('pwa.manifest', absolute: false) }}">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="{{ \App\Http\Controllers\PwaController::THEME_COLOUR }}" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="{{ \App\Http\Controllers\PwaController::DARK_THEME_COLOUR }}" media="(prefers-color-scheme: dark)">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }
</script>
