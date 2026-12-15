<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Section;
use Illuminate\Support\Collection;

/**
 * Una "Grilla de tarjetas" puede mostrar las tarjetas de otra en lugar de las
 * suyas (content.cards_from = id de la original): se cargan una sola vez y las
 * demás páginas las siguen. El título es siempre el propio.
 *
 * Es de un solo nivel: la que muestra tarjetas de otra no se puede elegir como
 * original, y la que otras usan no puede tomar las de una tercera.
 */
class SharedCards
{
    private const TYPE = 'card_grid';

    /**
     * Las grillas que $section puede elegir, para el desplegable del formulario.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    public static function choices(Section $section): Collection
    {
        if (self::usedBy($section)->isNotEmpty()) {
            return collect();
        }

        return self::grids()
            ->reject(fn (Section $other) => $other->is($section) || filled($other->content['cards_from'] ?? null))
            ->map(fn (Section $other) => [
                'id' => $other->id,
                'name' => self::pageName($other->page).' — '.($other->content['heading'] ?? 'sin título'),
            ])
            ->values();
    }

    /**
     * Los nombres de las páginas que muestran las tarjetas de $section.
     *
     * @return Collection<int, string>
     */
    public static function usedBy(Section $section): Collection
    {
        if ($section->type !== self::TYPE) {
            return collect();
        }

        return self::grids()
            ->filter(fn (Section $other) => (int) ($other->content['cards_from'] ?? 0) === $section->id)
            ->map(fn (Section $other) => self::pageName($other->page))
            ->unique()
            ->values();
    }

    /**
     * El contenido que se publica: con una original elegida, sus tarjetas. Si ya no
     * existe, vuelven las propias, que nunca se borran.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function publish(array $content): array
    {
        $source = filled($content['cards_from'] ?? null)
            ? Section::where('type', self::TYPE)->find($content['cards_from'])
            : null;

        return $source ? [...$content, 'cards' => $source->content['cards'] ?? []] : $content;
    }

    /** @return Collection<int, Section> */
    private static function grids(): Collection
    {
        return Section::where('type', self::TYPE)
            ->whereHas('page', fn ($query) => $query->where('kind', Page::KIND_PAGE))
            ->with('page')
            ->get()
            ->sortBy([fn (Section $a, Section $b) => [$a->page->menu_order, $a->position] <=> [$b->page->menu_order, $b->position]])
            ->toBase();
    }

    private static function pageName(Page $page): string
    {
        return $page->slug === 'home' ? 'Inicio' : ($page->menu_label ?? $page->title);
    }
}
