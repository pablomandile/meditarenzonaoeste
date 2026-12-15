<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SiteMeta;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * "Ayuda → Manual" del panel: una página HTML sola (sin Inertia) que explica cada
 * sección del admin, y el mismo manual en PDF para descargar.
 *
 * Las capturas y el PDF los genera Playwright en local (npm run manual) y viven
 * en resources/manual. Todo es público, sin iniciar sesión: en las capturas no puede
 * haber datos que no se quieran publicar. No se indexa en buscadores.
 */
class ManualController extends Controller
{
    /** Las capturas se piden por nombre: sólo minúsculas, números y guiones, en .jpg. */
    public const CAPTURE_PATTERN = '[a-z0-9-]+\.jpg';

    public static function dir(string $path = ''): string
    {
        return resource_path('manual'.($path === '' ? '' : '/'.$path));
    }

    public function show(): View
    {
        $pdf = self::dir('manual.pdf');

        return view('manual', [
            'siteName' => SiteMeta::siteName(),
            'updatedAt' => now()->setTimestamp(filemtime(resource_path('views/manual.blade.php')))->locale('es')->translatedFormat('j \d\e F \d\e Y'),
            'hasPdf' => is_file($pdf),
        ]);
    }

    public function capture(string $file): BinaryFileResponse
    {
        $path = self::dir('capturas/'.$file);

        abort_unless(preg_match('/^'.self::CAPTURE_PATTERN.'$/', $file) && is_file($path), 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=3600', 'X-Robots-Tag' => 'noindex']);
    }

    public function pdf(): BinaryFileResponse
    {
        $path = self::dir('manual.pdf');

        abort_unless(is_file($path), 404);

        return response()->download($path, self::pdfName(), ['X-Robots-Tag' => 'noindex']);
    }

    /**
     * "Manual del panel - Meditación Kadampa en Zona Norte.pdf": el nombre del sitio
     * de Ajustes, no APP_NAME (que en producción es otro).
     */
    public static function pdfName(): string
    {
        return 'Manual del panel - '.SiteMeta::siteName().'.pdf';
    }
}
