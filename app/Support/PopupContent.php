<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Page;
use App\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Lo que el pop-up puede promocionar además de una imagen propia: un evento o la
 * ficha de una clase, curso o retiro. Se guarda sólo cuál es; lo que se muestra se
 * lee del original cada vez, así un cambio de horario o de afiche llega solo.
 *
 * Los dos salen con la misma forma, y SitePopup.vue no sabe de dónde vino cada uno.
 */
class PopupContent
{
    /**
     * Las fichas que se pueden elegir, en el orden del menú y agrupadas por página.
     *
     * @return Collection<int, array{id: int, title: string, when: ?string, group: string}>
     */
    public static function classes(): Collection
    {
        return Section::query()
            ->where('type', 'class_info')
            ->visible()
            ->with('page')
            ->get()
            ->filter(fn (Section $section) => self::isCurrent($section))
            ->sortBy(fn (Section $section) => [$section->page->menu_order === null, $section->page->menu_order, $section->page_id, $section->position])
            ->map(fn (Section $section) => [
                'id' => $section->id,
                'title' => self::title($section),
                'when' => Section::publishedSchedule($section->content ?? []),
                'group' => $section->page->menu_label ?? $section->page->title,
            ])
            ->values();
    }

    /** La ficha, sólo si hoy se puede promocionar; si no, null. */
    public static function findClass(mixed $id): ?Section
    {
        $section = Section::query()->where('type', 'class_info')->with('page')->find($id);

        return $section && self::isCurrent($section) ? $section : null;
    }

    /** @return array<string, mixed> */
    public static function fromEvent(Event $event): array
    {
        return $event->only(['id', 'title', 'date_label', 'image_path', 'image_url', 'cta_label', 'cta_url']);
    }

    /**
     * El afiche lleva a la ficha, que tiene la descripción, el lugar y el precio. El
     * botón es el de la ficha; si no tiene uno que lleve a algún lado, también va ahí.
     *
     * @return array<string, mixed>
     */
    public static function fromClass(Section $section): array
    {
        $content = $section->content ?? [];
        $hasButton = filled($content['cta_label'] ?? null) && filled($content['cta_url'] ?? null);

        return [
            'id' => $section->id,
            'title' => self::title($section),
            'date_label' => Section::publishedSchedule($content),
            'image_path' => $content['image'] ?? null,
            'image_url' => $section->publicPath(),
            'cta_label' => $hasButton ? $content['cta_label'] : 'Más información',
            'cta_url' => $hasButton ? $content['cta_url'] : $section->publicPath(),
        ];
    }

    /**
     * Publicada, en una página publicada, y sin terminar: pasada la última fecha la
     * ficha apaga su botón de inscripción, y no hay nada para promocionar.
     */
    private static function isCurrent(Section $section): bool
    {
        $page = $section->page;

        // getAttribute() por lo mismo que en Section::booted(): `visible` también es
        // una propiedad de Eloquent.
        return $section->getAttribute('visible')
            && ! $section->is_template
            && $page?->getAttribute('visible')
            && $page->kind === Page::KIND_PAGE
            && ! Occurrences::finished(
                $section->content['occurrences'] ?? [],
                CarbonImmutable::today(EventCalendar::TIMEZONE)->toDateString(),
            );
    }

    private static function title(Section $section): string
    {
        $heading = $section->content['heading'] ?? null;

        return filled($heading) ? $heading : $section->page->title;
    }
}
