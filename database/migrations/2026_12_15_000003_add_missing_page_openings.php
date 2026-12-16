<?php

use App\Support\ImageStorage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gratis y Abonos abren igual que Voluntariado: la franja con el título y, debajo,
 * la portada. A Gratis le faltaba la portada y a Abonos el encabezado, y desde el
 * panel no se puede sumar a una página un tipo de sección que no tiene.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->insertOpening('abonos', 'page_header', 'titulo', 1, fn () => [
            'heading' => 'ABONOS',
            'intro' => null,
            'style' => 'sky',
        ]);

        $header = DB::table('sections')
            ->where('page_id', $this->pageId('gratis'))
            ->where('type', 'page_header')
            ->min('position') ?? 0;

        $this->insertOpening('gratis', 'hero', 'banner', $header + 1, fn () => [
            'image' => $this->siteBanner(),
            'heading' => null,
            'subheading' => null,
        ]);
    }

    /** Las secciones quedan: para entonces pueden tener contenido cargado desde el panel. */
    public function down(): void {}

    /**
     * @param  Closure(): array<string, mixed>  $content
     */
    private function insertOpening(string $slug, string $type, string $key, int $position, Closure $content): void
    {
        $pageId = $this->pageId($slug);

        // En una instalación nueva todavía no hay páginas: las carga el seeder.
        if (! $pageId) {
            return;
        }

        $sections = fn () => DB::table('sections')->where('page_id', $pageId);

        if ($sections()->where('type', $type)->exists()) {
            return;
        }

        if ($sections()->where('position', $position)->exists()) {
            $sections()->where('position', '>=', $position)->increment('position');
        }

        DB::table('sections')->insert([
            'page_id' => $pageId,
            'type' => $type,
            'key' => $key,
            'position' => $position,
            'visible' => true,
            'content' => json_encode($content()),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** El banner del sitio, el mismo de Voluntariado, en una copia propia de la sección. */
    private function siteBanner(): ?string
    {
        $content = DB::table('sections')
            ->where('page_id', $this->pageId('voluntariado'))
            ->where('type', 'hero')
            ->orderBy('position')
            ->value('content');

        return ImageStorage::duplicate(json_decode($content ?? '[]', true)['image'] ?? null);
    }

    private function pageId(string $slug): ?int
    {
        return DB::table('pages')->where('slug', $slug)->value('id');
    }
};
