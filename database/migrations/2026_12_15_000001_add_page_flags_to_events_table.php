<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cada evento elige si se muestra también en Clases semanales y en Cursos y Retiros.
 *
 * Los muestra la sección "Listado de eventos" de esas páginas. Cursos ya la tenía
 * (publicando todos los eventos, o apagada); a Clases se le agrega después de las
 * fichas. Queda visible en las dos: sin eventos tildados no se dibuja nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('show_on_classes')->default(false)->after('show_on_home');
            $table->boolean('show_on_courses')->default(false)->after('show_on_classes');
        });

        // Donde Cursos ya estaba publicando los eventos, los que se ven siguen ahí.
        $listing = DB::table('sections')
            ->join('pages', 'pages.id', '=', 'sections.page_id')
            ->where('pages.slug', 'cursos-y-retiros')
            ->where('sections.type', 'event_list')
            ->where('sections.visible', true)
            ->exists();

        if ($listing) {
            DB::table('events')->where('visible', true)->update(['show_on_courses' => true]);
        }

        $this->ensureEventList('clases-semanales');
        $this->ensureEventList('cursos-y-retiros');
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['show_on_classes', 'show_on_courses']);
        });
    }

    private function ensureEventList(string $slug): void
    {
        $pageId = DB::table('pages')->where('slug', $slug)->value('id');

        // En una instalación nueva todavía no hay páginas: las carga el seeder.
        if (! $pageId) {
            return;
        }

        $sections = fn () => DB::table('sections')->where('page_id', $pageId);

        if ($sections()->where('type', 'event_list')->exists()) {
            $sections()->where('type', 'event_list')->update(['visible' => true]);

            return;
        }

        $after = $sections()->where('type', 'class_info')->max('position') ?? $sections()->max('position') ?? 0;
        $sections()->where('position', '>', $after)->increment('position');

        DB::table('sections')->insert([
            'page_id' => $pageId,
            'type' => 'event_list',
            'key' => 'eventos',
            'position' => $after + 1,
            'visible' => true,
            'content' => json_encode(['heading' => null, 'empty_text' => null]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
