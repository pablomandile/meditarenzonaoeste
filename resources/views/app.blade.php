<!DOCTYPE html>
@php($fuente = \App\Support\Typography::chosen())
{{--
    La fuente de los títulos, elegida desde Ajustes: los de sección y el de la banda
    que encabeza cada página. Cada uno respalda en la fuente que reemplaza —Helvetica
    y Anton— para que si la de Google no llega el título quede como estaba.

    La variable va en el propio <html> a propósito: un estilo en línea le gana a
    cualquier hoja de estilos, así que no importa si el CSS de Tailwind se carga
    antes o después (con el servidor de Vite se inyecta por JavaScript, al final de
    todo). Ver App\Support\Typography.
--}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    @if ($fuente) style="--font-heading: {{ $fuente['stack'] }}; --font-page-title: {{ $fuente['pageTitleStack'] }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{--
            Estas etiquetas se arman en el servidor a propósito: WhatsApp y las redes
            no ejecutan JavaScript, así que el <Head> de Inertia no les llega. Ver
            App\Support\SiteMeta.
        --}}
        @php($meta = \App\Support\SiteMeta::from($page ?? []))

        <title inertia>{{ $meta['title'] }}</title>

        @if ($meta['description'])
            <meta name="description" content="{{ $meta['description'] }}">
        @endif

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $meta['site'] }}">
        <meta property="og:title" content="{{ $meta['title'] }}">
        <meta property="og:url" content="{{ $meta['url'] }}">
        <meta property="og:locale" content="es_AR">
        @if ($meta['description'])
            <meta property="og:description" content="{{ $meta['description'] }}">
        @endif
        @if ($meta['image'])
            <meta property="og:image" content="{{ $meta['image'] }}">
            <meta name="twitter:card" content="summary_large_image">
        @else
            <meta name="twitter:card" content="summary">
        @endif

        {{-- rescue(): antes de migrar o sembrar, la tabla de ajustes todavía no existe. --}}
        @php($favicon = rescue(fn () => \App\Models\Setting::favicon(), null, false))
        @if ($favicon)
            @if ($favicon['type'])
                <link rel="icon" type="{{ $favicon['type'] }}" href="/storage/{{ $favicon['path'] }}">
            @else
                <link rel="icon" href="/storage/{{ $favicon['path'] }}">
            @endif
            <link rel="apple-touch-icon" href="/storage/{{ $favicon['path'] }}">
        @else
            <link rel="icon" type="image/png" href="/icons/icon-192.png?v=1">
            <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png?v=1">
        @endif

        {{-- PWA --}}
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="{{ \App\Support\SiteMeta::appName() }}">

        {{--
            El evento beforeinstallprompt llega apenas carga la página, antes de que
            Monte Vue. Si lo capturaríamos en un componente (onMounted) ya pasó y el
            botón de instalación nunca aparece. Por eso va acá, como script inline.
        --}}
        <script>
            (function () {
                window.__pwaInstall = { prompt: null, installed: false };

                window.addEventListener('beforeinstallprompt', function (e) {
                    e.preventDefault();
                    window.__pwaInstall.prompt = e;
                    window.dispatchEvent(new CustomEvent('pwa:installable'));
                });

                window.addEventListener('appinstalled', function () {
                    window.__pwaInstall.prompt = null;
                    window.__pwaInstall.installed = true;
                    window.dispatchEvent(new CustomEvent('pwa:installed'));
                });

                if ('serviceWorker' in navigator) {
                    window.addEventListener('load', function () {
                        navigator.serviceWorker.register('/sw.js?v=1').catch(function () {});
                    });
                }
            })();
        </script>

        {{-- Si no hay fuente elegida no se emite nada y no se descarga nada. --}}
        @if ($fuente)
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link rel="stylesheet" href="{{ $fuente['url'] }}">
        @endif

        @routes
        @vite(['resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
