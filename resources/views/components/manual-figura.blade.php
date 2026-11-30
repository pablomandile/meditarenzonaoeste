@props(['archivo', 'pie' => null])
{{--
    Una captura del manual. Si todavía no se generó (npm run manual:capturas), no se
    muestra nada: el texto se sostiene solo.

    loading="lazy" a propósito: cada captura la sirve PHP (para exigir sesión), y el
    hosting compartido corta con un 500 cuando llegan ~20 pedidos PHP a la vez. Con
    las 22 pedidas juntas al abrir la página, alguna fallaba. El ancho y el alto
    reservan su lugar, para que los saltos del índice no se corran al cargar.
--}}
@php($ruta = \App\Http\Controllers\Admin\ManualController::dir("capturas/{$archivo}.jpg"))
@if (is_file($ruta))
    @php([$ancho, $alto] = getimagesize($ruta))
    <figure>
        <img src="{{ route('admin.manual.capture', "{$archivo}.jpg") }}" alt="{{ $pie ?? '' }}"
            width="{{ $ancho }}" height="{{ $alto }}" loading="lazy" decoding="async">
        @if ($pie)
            <figcaption>{{ $pie }}</figcaption>
        @endif
    </figure>
@endif
