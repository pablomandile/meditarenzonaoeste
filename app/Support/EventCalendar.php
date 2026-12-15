<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Page;
use App\Models\Section;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Arma la grilla mensual del calendario público a partir de las secciones
 * visibles: las fichas de clase (class_info) con sus "Fechas para el calendario"
 * y los eventos que el panel marcó para el calendario.
 */
class EventCalendar
{
    /**
     * Rosario / Buenos Aires. config('app.timezone') es UTC y así se queda: el mes
     * y el "hoy" del calendario se calculan acá, que es donde importan. A las 21 hs
     * de un 31 de agosto en Argentina ya es 1 de septiembre en UTC, y el calendario
     * abriría en el mes siguiente.
     */
    public const TIMEZONE = 'America/Argentina/Buenos_Aires';

    /**
     * Cuántos meses se puede adelantar desde el mes en curso. El calendario es
     * para mirar lo que viene, no un archivo: un solo mes alcanza para los
     * últimos días, cuando ya hay más cargado en el mes siguiente que en el
     * actual, sin abrir una navegación libre a cualquier fecha.
     */
    private const MONTHS_AHEAD = 1;

    /** Encabezados de las columnas. Los nombres largos salen de SpanishDate. */
    private const WEEKDAY_HEADERS = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

    /**
     * El mes pedido, acotado entre el mes en curso y self::MONTHS_AHEAD meses más
     * allá: fuera de esa ventana (o si $month no es un "Y-m" válido) se sirve el
     * mes en curso, sin error. Las celdas que sobran al principio y al final de la
     * grilla viajan como null, para que la vista las deje vacías.
     *
     * @return array<string, mixed>
     */
    public static function forMonth(mixed $month = null): array
    {
        $today = CarbonImmutable::today(self::TIMEZONE);
        $current = $today->startOfMonth();
        $limit = $current->addMonths(self::MONTHS_AHEAD);

        $first = self::parseMonth($month, $current, $limit);
        $last = $first->endOfMonth();

        $activities = self::activities($first, $last);

        $weeks = [];
        // Se recorre desde el lunes de la primera semana para que cada fila caiga
        // bajo su día de la semana, pero fuera del mes no se emite ningún día.
        $cursor = $first->startOfWeek(CarbonInterface::MONDAY);
        $gridEnd = $last->endOfWeek(CarbonInterface::SUNDAY);

        while ($cursor->lessThanOrEqualTo($gridEnd)) {
            $days = [];

            for ($i = 0; $i < 7; $i++) {
                if ($cursor->month !== $first->month) {
                    $days[] = null;
                    $cursor = $cursor->addDay();

                    continue;
                }

                $date = $cursor->toDateString();

                $days[] = [
                    'date' => $date,
                    'day' => $cursor->day,
                    // El día de la semana lo resuelve el servidor: la vista de
                    // celular saltea las celdas vacías, así que la posición en la
                    // fila ya no alcanza, y no se parsea una fecha en el navegador.
                    'weekday' => $cursor->dayOfWeekIso,
                    'label' => self::dayLabel($cursor),
                    'is_today' => $date === $today->toDateString(),
                    'activities' => $activities[$date] ?? [],
                ];

                $cursor = $cursor->addDay();
            }

            $weeks[] = ['label' => self::weekLabel($days, $first), 'days' => $days];
        }

        return [
            'month' => $first->format('Y-m'),
            'label' => SpanishDate::month($first->month).' de '.$first->year,
            'today' => $today->toDateString(),
            'weekdays' => self::WEEKDAY_HEADERS,
            'sources' => self::sources(),
            'weeks' => $weeks,
            'prev' => $first->greaterThan($current) ? $first->subMonth()->format('Y-m') : null,
            'next' => $first->lessThan($limit) ? $first->addMonth()->format('Y-m') : null,
        ];
    }

    /**
     * El "Y-m" pedido por query string, si es válido y cae dentro de la ventana
     * navegable; si no —vacío, mal formado, de otro mes, o de un ?mes[]= que ni
     * siquiera es string—, se cae al mes en curso. A propósito no tira 422 ni
     * redirige: un enlace favorito viejo, o cualquier otra basura, simplemente
     * abre el mes en curso.
     */
    private static function parseMonth(mixed $month, CarbonImmutable $current, CarbonImmutable $limit): CarbonImmutable
    {
        if (! is_string($month) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return $current;
        }

        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $month.'-01', self::TIMEZONE);

        if (! $parsed || $parsed->lessThan($current) || $parsed->greaterThan($limit)) {
            return $current;
        }

        return $parsed;
    }

    /**
     * Las actividades de la ventana, indexadas por día.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    private static function activities(CarbonImmutable $gridStart, CarbonImmutable $gridEnd): array
    {
        $days = [];
        $seen = [];

        foreach ([...self::classActivities($gridStart, $gridEnd), ...self::eventActivities($gridStart, $gridEnd)] as $activity) {
            $date = $activity['date'];
            unset($activity['date']);

            // Una misma actividad puede estar cargada en dos páginas (o quedar
            // duplicada al clonar una sección): en el día va una sola vez.
            $fingerprint = implode('|', [$date, $activity['title'], $activity['start'] ?? '', $activity['end'] ?? '', $activity['location'] ?? '']);

            if (isset($seen[$fingerprint])) {
                continue;
            }

            $seen[$fingerprint] = true;
            $days[$date][] = $activity;
        }

        foreach ($days as $date => $items) {
            usort($items, fn ($a, $b) => [$a['start'] === null, $a['start'] ?? '', $a['title']] <=> [$b['start'] === null, $b['start'] ?? '', $b['title']]);
            $days[$date] = $items;
        }

        return $days;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function classActivities(CarbonImmutable $gridStart, CarbonImmutable $gridEnd): array
    {
        $sections = Section::query()
            ->where('type', 'class_info')
            ->visible()
            ->onCalendar()
            ->whereHas('page', fn ($query) => $query->visible())
            ->with('page')
            ->orderBy('page_id')
            ->orderBy('position')
            ->get();

        $activities = [];

        foreach ($sections as $section) {
            $content = $section->content ?? [];
            $dates = Occurrences::expand($content['occurrences'] ?? [], $gridStart->toDateString(), $gridEnd->toDateString());

            foreach ($dates as $occurrence) {
                $activities[] = [
                    'date' => $occurrence['date'],
                    'key' => "cls-{$section->id}-{$occurrence['date']}-".($occurrence['start'] ?? 'x'),
                    'kind' => 'clase',
                    'title' => $occurrence['label'] ?? self::firstLine($content['heading'] ?? null) ?? $section->page->title,
                    'start' => $occurrence['start'],
                    'end' => $occurrence['end'],
                    'time_text' => self::blank($content['schedule'] ?? null),
                    'location' => self::blank($content['location'] ?? null),
                    'price' => Section::publishedPrice($content),
                    'cta_label' => self::blank($content['cta_label'] ?? null),
                    'cta_url' => self::blank($content['cta_url'] ?? null),
                    'image_path' => self::blank($content['image'] ?? null),
                    'source' => self::source($section->page),
                ];
            }
        }

        return $activities;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function eventActivities(CarbonImmutable $gridStart, CarbonImmutable $gridEnd): array
    {
        // whereDate() es el único predicado seguro en los dos motores: un cast
        // 'date' se guarda como 'Y-m-d H:i:s' en SQLite y como 'Y-m-d' en MySQL,
        // así que comparar la columna con un string de fecha da distinto en cada uno.
        $events = Event::visible()
            ->onCalendar()
            ->whereNotNull('starts_at')
            ->whereDate('starts_at', '<=', $gridEnd->toDateString())
            ->ordered()
            ->get();

        $pages = self::eventPages();
        $activities = [];

        foreach ($events as $event) {
            $start = CarbonImmutable::parse($event->starts_at)->startOfDay();
            $end = $event->ends_at ? CarbonImmutable::parse($event->ends_at)->startOfDay() : $start;

            if ($end->lessThan($start)) {
                $end = $start;
            }

            if ($end->lessThan($gridStart)) {
                continue;
            }

            $cursor = $start->greaterThan($gridStart) ? $start : $gridStart;
            $last = $end->lessThan($gridEnd) ? $end : $gridEnd;

            while ($cursor->lessThanOrEqualTo($last)) {
                $activities[] = [
                    'date' => $cursor->toDateString(),
                    'key' => "ev-{$event->id}-{$cursor->toDateString()}",
                    'kind' => 'evento',
                    'title' => $event->title,
                    'start' => $event->start_time,
                    'end' => $event->end_time,
                    'time_text' => $event->date_label,
                    'location' => $event->location,
                    'price' => $event->price,
                    'cta_label' => $event->cta_label,
                    'cta_url' => $event->cta_url,
                    'image_path' => $event->image_path,
                    'source' => self::eventSource($event, $pages),
                ];

                $cursor = $cursor->addDay();
            }
        }

        return $activities;
    }

    /**
     * Las fuentes que alimentan el calendario, en el orden del menú. Van fuera de
     * la grilla y no dependen del mes: así el color de cada una no cambia al
     * navegar de un mes a otro.
     *
     * @return array<int, array<string, ?string>>
     */
    private static function sources(): array
    {
        $sources = [];

        $pages = Page::inMenu()
            ->whereHas('sections', fn ($query) => $query->where('type', 'class_info')->visible()->onCalendar())
            ->get();

        foreach ($pages as $page) {
            $hasDates = $page->sections()
                ->where('type', 'class_info')
                ->visible()
                ->onCalendar()
                ->get()
                ->contains(fn ($section) => ! empty($section->content['occurrences'] ?? []));

            if ($hasDates) {
                $sources[] = self::source($page);
            }
        }

        $eventPages = self::eventPages();

        foreach (Event::visible()->onCalendar()->whereNotNull('starts_at')->ordered()->get() as $event) {
            $sources[] = self::eventSource($event, $eventPages);
        }

        // Un evento que se muestra en Cursos comparte el color de sus fichas.
        return collect($sources)->unique('slug')->values()->all();
    }

    /**
     * Las páginas del menú que listan eventos, en su orden.
     *
     * @return Collection<int, Page>
     */
    private static function eventPages(): Collection
    {
        return Page::inMenu()
            ->whereHas('sections', fn ($query) => $query->where('type', 'event_list')->visible())
            ->get();
    }

    /**
     * Un evento no pertenece a una página: se usa la primera del menú que los liste
     * a todos y, si no hay, la primera donde el evento eligió mostrarse (Clases o
     * Cursos), para que la ficha del calendario pueda enlazar a algún lado.
     *
     * @param  Collection<int, Page>  $pages
     * @return array<string, ?string>
     */
    private static function eventSource(Event $event, Collection $pages): array
    {
        $page = $pages->first(fn (Page $page) => ! isset(Event::PAGE_COLUMNS[$page->slug]))
            ?? $pages->first(fn (Page $page) => (bool) $event->{Event::PAGE_COLUMNS[$page->slug]});

        return $page ? self::source($page) : ['slug' => 'eventos', 'title' => 'Eventos', 'url' => null];
    }

    /**
     * @return array<string, ?string>
     */
    private static function source(Page $page): array
    {
        return [
            'slug' => $page->slug,
            'title' => $page->menu_label ?? $page->title,
            'url' => '/'.$page->slug,
        ];
    }

    private static function dayLabel(CarbonImmutable $date): string
    {
        return SpanishDate::weekday($date->dayOfWeekIso).' '.$date->day.' de '.SpanishDate::month($date->month);
    }

    /**
     * El rango de la semana, contando sólo sus días del mes (las semanas de los
     * bordes tienen menos de siete). Es el encabezado de la vista de celular.
     * $month es el mes que se está dibujando, no necesariamente el de hoy: al
     * navegar al mes siguiente el encabezado tiene que acompañar.
     *
     * @param  array<int, array<string, mixed>|null>  $days
     */
    private static function weekLabel(array $days, CarbonImmutable $month): string
    {
        $numbers = array_column(array_filter($days), 'day');

        if ($numbers === []) {
            return '';
        }

        $first = (int) min($numbers);
        $last = (int) max($numbers);
        $monthName = SpanishDate::month($month->month);

        return ($first === $last ? $first : $first.' al '.$last).' de '.$monthName;
    }

    private static function firstLine(mixed $value): ?string
    {
        $value = self::blank($value);

        return $value === null ? null : trim(explode("\n", $value)[0]);
    }

    private static function blank(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
