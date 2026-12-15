<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Eventos Nacionales e Internacionales" se carga una sola vez, en el inicio: las
 * de Cursos y Retiros y Eventos especiales pasan a mostrar esas tarjetas. Las que
 * tenían quedan guardadas (ver App\Support\SharedCards).
 */
return new class extends Migration
{
    public function up(): void
    {
        $source = $this->grid('home');

        if (! $source) {
            return;
        }

        foreach (['cursos-y-retiros', 'eventos-especiales'] as $slug) {
            $this->update($slug, fn (array $content) => [...$content, 'cards_from' => $source->id]);
        }
    }

    public function down(): void
    {
        foreach (['cursos-y-retiros', 'eventos-especiales'] as $slug) {
            $this->update($slug, fn (array $content) => array_diff_key($content, ['cards_from' => null]));
        }
    }

    private function grid(string $slug): ?object
    {
        return DB::table('sections')
            ->join('pages', 'pages.id', '=', 'sections.page_id')
            ->where('pages.slug', $slug)
            ->where('sections.type', 'card_grid')
            ->where('sections.key', 'festivales')
            ->first(['sections.id', 'sections.content']);
    }

    private function update(string $slug, Closure $change): void
    {
        if ($section = $this->grid($slug)) {
            DB::table('sections')->where('id', $section->id)->update([
                'content' => json_encode($change(json_decode($section->content, true) ?? [])),
            ]);
        }
    }
};
