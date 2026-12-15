<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSectionRequest;
use App\Models\Faq;
use App\Models\Price;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\Venue;
use App\Support\EventLanding;
use App\Support\ImageStorage;
use App\Support\Occurrences;
use App\Support\SectionImages;
use App\Support\SectionRegistry;
use App\Support\SharedCards;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SectionController extends Controller
{
    public function edit(Section $section): Response|RedirectResponse
    {
        // Las que se arman solas (las fichas gratuitas de /gratis) no tienen
        // formulario: lo que muestran se edita en cada ficha original.
        if (SectionRegistry::isAuto($section->type)) {
            return redirect()->route('admin.pages.show', $section->page);
        }

        $content = $section->content ?? [];

        // En la landing de un evento, el lugar vacío del banner o de la reserva
        // aparece ya elegido con el del evento: guardar lo deja así.
        $locationKey = EventLanding::LOCATION_FIELDS[$section->type] ?? null;
        $eventLocation = $locationKey ? $section->page->event?->location : null;

        if ($locationKey && filled($eventLocation) && blank($content[$locationKey] ?? null)) {
            $content[$locationKey] = $eventLocation;
        }

        // Si la grilla original ya no está, el formulario muestra las tarjetas
        // propias, que es lo que se publica.
        if (filled($content['cards_from'] ?? null) && ! SharedCards::choices($section)->contains('id', (int) $content['cards_from'])) {
            $content['cards_from'] = null;
        }

        $props = [
            'section' => [
                'id' => $section->id,
                'type' => $section->type,
                'type_label' => SectionRegistry::label($section->type),
                'key' => $section->key,
                'visible' => $section->visible,
                'content' => $content,
            ],
            'fields' => self::formFields($section),
            'page' => [
                'id' => $section->page->id,
                'title' => $section->page->title,
                'slug' => $section->page->slug,
                'breadcrumbs' => $section->page->adminBreadcrumbs(),
            ],
        ];

        if ($section->type === 'faq') {
            $props['faqPool'] = Faq::ordered()->get(['id', 'question', 'visible']);
        }

        // Las listas de "Datos recurrentes" que usan los campos con `pool` (el
        // maestro y el lugar de las fichas de clase), sólo si el tipo las pide.
        $pools = collect(SectionRegistry::fields($section->type))->pluck('pool')->filter()->unique();

        if ($pools->contains('teachers')) {
            $props['pools']['teachers'] = Teacher::ordered()->pluck('name');
        }
        if ($pools->contains('venues')) {
            $props['pools']['venues'] = Venue::ordered()->pluck('name');
        }
        if ($pools->contains('prices')) {
            $props['pools']['prices'] = Price::ordered()->pluck('name');
        }

        // Aclaraciones por campo, debajo del input.
        if ($section->type === 'landing_booking' && $section->page->event_id) {
            $price = $section->page->event?->price;

            $props['hints'] = [
                'prices' => filled($price)
                    ? "Sin precios cargados se publica el Precio del evento: “{$price}”."
                    : 'Sin precios cargados se publica el Precio del evento, que ahora está vacío.',
            ];
        }

        $usedBy = SharedCards::usedBy($section);

        if ($usedBy->isNotEmpty()) {
            $props['hints'] = ['cards' => 'Estas tarjetas se muestran también en: '.$usedBy->implode(', ').'. Lo que cambies acá cambia también ahí.'];
        }

        if ($section->type === 'class_info') {
            $auto = Occurrences::schedule($section->content['occurrences'] ?? []);
            $anchor = $section->content['anchor'] ?? null;
            $path = $section->page->slug === 'home' ? '' : '/'.$section->page->slug;

            $props['hints'] = [
                // Las llaves son necesarias: sin ellas PHP toma la comilla de cierre
                // como parte del nombre de la variable (UTF-8 vale en identificadores).
                'schedule' => $auto
                    ? "Vacío se publica “{$auto}”, armado con las fechas de abajo. Escribí algo sólo si querés otro texto."
                    : 'Cargá las “Fechas para el calendario” de abajo y el horario se arma solo.',
                // La URL ya armada, que es para lo que existe el campo.
                'anchor' => filled($anchor)
                    ? "Para enlazar directo a esta ficha: {$path}#{$anchor}"
                    : "Una palabra o un número, sin espacios ni acentos, para enlazar directo a esta ficha: {$path}#lo-que-pongas",
                'free' => $section->page->slug === 'gratis'
                    ? 'Esta ficha ya está en la página Gratis: la casilla sirve en las fichas de las otras páginas.'
                    : 'Tildada, la ficha se muestra también en la página Gratis (la de allá se actualiza sola con lo que cambies acá). Si el precio queda vacío, se publica “Gratuito”.',
            ];
        }

        return Inertia::render('Admin/Sections/Edit', $props);
    }

    /**
     * Los campos tal como los dibuja el formulario: el de maestr@ lleva la lista
     * de "Datos recurrentes" ({id, name}, en orden alfabético; un objeto id =>
     * nombre lo reordenaría JavaScript por id). El origen de las tarjetas lleva las
     * grillas de las otras páginas, y no se ofrece si no hay ninguna para elegir.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function formFields(Section $section): array
    {
        $fields = [];

        foreach (SectionRegistry::fields($section->type) as $field) {
            if ($field['type'] === 'teacher') {
                $field['choices'] = Teacher::ordered()->get(['id', 'name'])->all();
            }

            if ($field['type'] === 'cards_source') {
                $field['choices'] = SharedCards::choices($section)->all();

                if ($field['choices'] === []) {
                    continue;
                }
            }

            $fields[] = $field;
        }

        return $fields;
    }

    public function update(UpdateSectionRequest $request, Section $section): RedirectResponse
    {
        $content = $request->validated()['content'] ?? [];
        $files = $request->file('files') ?? [];
        $old = $section->content ?? [];
        $owned = SectionRegistry::imagePaths($section->type, $old);

        foreach (SectionRegistry::fields($section->type) as $field) {
            $key = $field['key'];

            switch ($field['type']) {
                // Llega "1"/"0" del FormData; se guarda booleano porque "0" en JS
                // es verdadero.
                case 'checkbox':
                    $content[$key] = filter_var($content[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
                    break;

                case 'teacher':
                case 'cards_source':
                    $content[$key] = is_numeric($content[$key] ?? null) ? (int) $content[$key] : null;
                    break;

                case 'image':
                    if (isset($files[$key])) {
                        $content[$key] = ImageStorage::replace($files[$key], 'sections', $old[$key] ?? null);
                    } else {
                        $content[$key] = ImageStorage::adopt($content[$key] ?? null, $owned, 'sections');
                    }
                    break;

                case 'cards':
                    foreach ($content[$key] ?? [] as $i => $card) {
                        if (isset($files[$key][$i]['image'])) {
                            $content[$key][$i]['image'] = ImageStorage::replace(
                                $files[$key][$i]['image'],
                                'sections',
                                self::replacedPath($card['image'] ?? null, $owned),
                            );
                        } elseif (isset($card['image'])) {
                            $content[$key][$i]['image'] = ImageStorage::adopt($card['image'], $owned, 'sections');
                        }
                    }
                    $content[$key] = array_values(array_filter($content[$key] ?? [], fn ($card) => array_filter($card ?? [])));
                    break;

                case 'images':
                    foreach ($files[$key] ?? [] as $i => $file) {
                        $content[$key][$i] = ImageStorage::replace(
                            $file,
                            'sections',
                            self::replacedPath($content[$key][$i] ?? null, $owned),
                        );
                    }
                    foreach ($content[$key] ?? [] as $i => $path) {
                        if (! isset($files[$key][$i])) {
                            $content[$key][$i] = ImageStorage::adopt($path, $owned, 'sections');
                        }
                    }
                    $content[$key] = array_values(array_filter($content[$key] ?? []));
                    break;

                case 'links':
                    $content[$key] = array_values(array_filter($content[$key] ?? [], fn ($link) => array_filter($link ?? [])));
                    break;

                case 'items':
                    $content[$key] = array_values(array_filter(
                        $content[$key] ?? [],
                        fn ($item) => $item !== null && trim((string) $item) !== '',
                    ));
                    break;

                case 'plans':
                    $content[$key] = array_values(array_filter(
                        $content[$key] ?? [],
                        fn ($plan) => trim((string) ($plan['name'] ?? '')) !== '' || trim((string) ($plan['price'] ?? '')) !== '',
                    ));
                    break;

                    // Una reseña sin texto no es nada: se descarta. El puntaje se guarda
                    // entero para que el JSON quede estable, y por defecto son 5 estrellas,
                    // que es como se venían mostrando todas.
                case 'reviews':
                    $content[$key] = array_values(array_map(fn ($review) => [
                        'quote' => self::blankToNull($review['quote'] ?? null),
                        'author' => self::blankToNull($review['author'] ?? null),
                        'rating' => is_numeric($review['rating'] ?? null) ? (int) $review['rating'] : 5,
                    ], array_filter(
                        $content[$key] ?? [],
                        fn ($review) => trim((string) ($review['quote'] ?? '')) !== '',
                    )));
                    break;

                case 'faq_picker':
                    $content[$key] = array_values(array_map('intval', $content[$key] ?? []));
                    break;

                case 'occurrences':
                    $content[$key] = array_values(array_map(fn ($row) => [
                        'type' => ($row['type'] ?? null) === 'date' ? 'date' : 'weekly',
                        // El formulario manda el día como "3"; guardarlo entero deja
                        // el JSON estable y comparable.
                        'weekday' => is_numeric($row['weekday'] ?? null) ? (int) $row['weekday'] : null,
                        'date' => self::blankToNull($row['date'] ?? null),
                        'from' => self::blankToNull($row['from'] ?? null),
                        'until' => self::blankToNull($row['until'] ?? null),
                        'start' => self::blankToNull($row['start'] ?? null),
                        'end' => self::blankToNull($row['end'] ?? null),
                        'label' => self::blankToNull($row['label'] ?? null),
                    ], array_filter(
                        $content[$key] ?? [],
                        fn ($row) => ($row['type'] ?? null) === 'date'
                            ? trim((string) ($row['date'] ?? '')) !== ''
                            : trim((string) ($row['weekday'] ?? '')) !== '',
                    )));
                    break;

                    // Un día sin nombre ni actividades se descarta, y una actividad sin
                    // hora ni nombre también. Los tildes llegan como "1"/"0" del
                    // FormData y se guardan booleanos, porque "0" en JS es verdadero.
                case 'program_days':
                    $days = [];
                    foreach ($content[$key] ?? [] as $day) {
                        $items = [];
                        foreach ($day['items'] ?? [] as $item) {
                            $time = self::blankToNull($item['time'] ?? null);
                            $name = self::blankToNull($item['name'] ?? null);
                            if ($time !== null || $name !== null) {
                                $items[] = ['time' => $time, 'name' => $name, 'highlight' => filter_var($item['highlight'] ?? false, FILTER_VALIDATE_BOOLEAN)];
                            }
                        }
                        $weekday = self::blankToNull($day['weekday'] ?? null);
                        $number = self::blankToNull($day['day'] ?? null);
                        if ($weekday !== null || $number !== null || $items) {
                            $days[] = ['weekday' => $weekday, 'day' => $number, 'featured' => filter_var($day['featured'] ?? false, FILTER_VALIDATE_BOOLEAN), 'items' => $items];
                        }
                    }
                    $content[$key] = $days;
                    break;

                case 'prices':
                    $content[$key] = array_values(array_map(fn ($price) => [
                        'note' => self::blankToNull($price['note'] ?? null),
                        'amount' => self::blankToNull($price['amount'] ?? null),
                    ], array_filter(
                        $content[$key] ?? [],
                        fn ($price) => trim((string) ($price['note'] ?? '')) !== '' || trim((string) ($price['amount'] ?? '')) !== '',
                    )));
                    break;
            }
        }

        $section->update(['content' => $content]);

        // Guardar cierra la edición: vuelve a la página de la sección.
        return redirect()->route('admin.pages.show', $section->page)->with('success', 'Sección guardada.');
    }

    /**
     * The file an upload replaces, taken from the path the form submits for that
     * card/image instead of from its index: cards can be reordered, so the index
     * may now point at another card's image and would delete the wrong file.
     * Only paths the section already owns are deletable — a path just picked
     * from the gallery still belongs to somebody else.
     *
     * @param  array<int, string>  $owned
     */
    private static function replacedPath(?string $submitted, array $owned): ?string
    {
        return in_array($submitted, $owned, true) ? $submitted : null;
    }

    /** Los campos vacíos del formulario llegan como '' y se guardan como null. */
    private static function blankToNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * Clones a section right below the original, hidden so the public page does
     * not show it twice until the copy is edited and made visible.
     */
    public function duplicate(Section $section): RedirectResponse
    {
        DB::transaction(function () use ($section) {
            Section::where('page_id', $section->page_id)
                ->where('position', '>', $section->position)
                ->increment('position');

            Section::create([
                'page_id' => $section->page_id,
                'type' => $section->type,
                'key' => self::copyKey($section),
                'position' => $section->position + 1,
                'visible' => false,
                'content' => SectionImages::duplicate($section->type, $section->content ?? []),
            ]);
        });

        return back()->with('success', 'Sección clonada. La copia quedó oculta, justo debajo del original.');
    }

    /**
     * "hero" → "hero-copia" → "hero-copia-2". Cloning a copy numbers it from the
     * original key instead of piling up suffixes.
     */
    private static function copyKey(Section $section): string
    {
        $base = preg_replace('/-copia(-\d+)?$/', '', $section->key).'-copia';
        $key = $base;
        $n = 1;

        while (Section::where('page_id', $section->page_id)->where('key', $key)->exists()) {
            $key = $base.'-'.++$n;
        }

        return $key;
    }

    public function toggle(Section $section): RedirectResponse
    {
        // La plantilla nunca se publica: el modelo la volvería a ocultar igual,
        // pero cortar acá deja claro por qué no cambió nada.
        abort_if($section->is_template, 403, 'La plantilla no se puede mostrar.');

        $section->update(['visible' => ! $section->visible]);

        return back()->with('success', $section->visible ? 'Sección visible.' : 'Sección oculta.');
    }

    /**
     * Borra una sección y los archivos que subió el dueño para ella. La plantilla
     * de clonado no se puede borrar: es de donde salen las demás.
     */
    public function destroy(Section $section): RedirectResponse
    {
        abort_if($section->is_template, 403, 'La plantilla no se puede eliminar.');

        // Sin la original, las otras páginas volverían a publicar sus tarjetas viejas.
        $usedBy = SharedCards::usedBy($section);

        if ($usedBy->isNotEmpty()) {
            return back()->with('error', 'No se puede eliminar: sus tarjetas se muestran también en '.$usedBy->implode(', ').'. Cambialo primero ahí, en «De dónde salen las tarjetas».');
        }

        SectionImages::delete($section->type, $section->content ?? []);

        $section->delete();

        return back()->with('success', 'Sección eliminada.');
    }

    public function move(Request $request, Section $section): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $sibling = Section::where('page_id', $section->page_id)
            ->when($direction === 'up',
                fn ($q) => $q->where('position', '<', $section->position)->orderByDesc('position'),
                fn ($q) => $q->where('position', '>', $section->position)->orderBy('position'),
            )
            ->first();

        if ($sibling) {
            [$section->position, $sibling->position] = [$sibling->position, $section->position];
            $section->save();
            $sibling->save();
        }

        return back();
    }
}
