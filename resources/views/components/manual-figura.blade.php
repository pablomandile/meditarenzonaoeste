@props(['archivo', 'pie' => null])
{{--
    Una captura del manual. Si todavía no se generó (npm run manual:capturas), no se
    muestra nada: el texto se sostiene solo.
--}}
@if (is_file(\App\Http\Controllers\Admin\ManualController::dir("capturas/{$archivo}.jpg")))
    <figure>
        <img src="{{ route('admin.manual.capture', "{$archivo}.jpg") }}" alt="{{ $pie ?? '' }}" loading="eager">
        @if ($pie)
            <figcaption>{{ $pie }}</figcaption>
        @endif
    </figure>
@endif
