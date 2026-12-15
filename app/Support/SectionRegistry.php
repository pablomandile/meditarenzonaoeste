<?php

namespace App\Support;

/**
 * Single source of truth for section types: which fields each type has,
 * how the admin form renders them and how updates are validated.
 *
 * Field primitive types:
 *  - text, textarea, url, select: scalar strings stored in content JSON.
 *  - checkbox: booleano (el FormData lo manda "1"/"0").
 *  - teacher: id de un maestr@ de "Datos recurrentes" (o null).
 *  - cards_source: id de la grilla de otra página de la que salen las tarjetas
 *    (o null: las propias). Ver App\Support\SharedCards.
 *
 * 'unless' => 'otra_clave' esconde el campo en el formulario mientras esa otra
 * clave tenga valor (ver SectionForm.vue).
 *  - image: storage path string in content; replacement file arrives under files[key].
 *  - links: repeater of {label, url}.
 *  - cards: repeater of {image, title, text, url}; card image files arrive under files[key][i][image].
 *  - items: repeater of plain strings.
 *  - reviews: repeater of {quote, author, rating 1..5}.
 *  - images: repeater of storage paths; files arrive under files[key][i].
 *  - faq_picker: ordered array of faq ids stored under content[faq_ids].
 *  - occurrences: repeater de reglas de fecha para el calendario
 *    {type: weekly|date, weekday 1..7, date, from, until, start, end, label};
 *    las resuelve App\Support\Occurrences. El horario que se lee en la tarjeta
 *    sigue siendo el texto libre de `schedule`.
 *  - program_days: días del programa de la landing de evento
 *    {weekday, day, featured, items: [{time, name, highlight}]}.
 *  - prices: precios de la landing de evento {note, amount}.
 *
 * Un tipo con 'landing' => true es una sección de la landing de evento.
 */
class SectionRegistry
{
    public const TYPES = [
        'hero' => [
            'label' => 'Portada (hero)',
            'fields' => [
                ['key' => 'image', 'type' => 'image', 'label' => 'Imagen'],
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'subheading', 'type' => 'text', 'label' => 'Subtítulo'],
            ],
        ],
        'page_header' => [
            'label' => 'Encabezado de página',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'intro', 'type' => 'textarea', 'label' => 'Introducción'],
                ['key' => 'style', 'type' => 'select', 'label' => 'Color de fondo', 'options' => ['orange' => 'Naranja', 'sky' => 'Celeste']],
            ],
        ],
        'text_block' => [
            'label' => 'Bloque de texto',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'body', 'type' => 'textarea', 'label' => 'Texto'],
                ['key' => 'image', 'type' => 'image', 'label' => 'Imagen (opcional)'],
                ['key' => 'image_side', 'type' => 'select', 'label' => 'Lado de la imagen', 'options' => ['left' => 'Izquierda', 'right' => 'Derecha']],
                ['key' => 'links', 'type' => 'links', 'label' => 'Enlaces'],
            ],
        ],
        'text_image' => [
            'label' => 'Texto con imagen',
            'fields' => [
                // Igual que en "Maestro / persona": elegido un maestr@, el título es
                // su nombre y el texto y la imagen, su descripción y su foto
                // (PageController::withTeacher), aunque estén vacías. Lo guardado
                // abajo vuelve sólo si se lo desvincula o se lo borra de la lista.
                [
                    'key' => 'teacher_id',
                    'type' => 'teacher',
                    'label' => 'Maestr@ de Datos recurrentes (opcional)',
                    'empty' => 'Ninguno (cargar título, texto e imagen acá)',
                ],
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título', 'unless' => 'teacher_id'],
                ['key' => 'body', 'type' => 'textarea', 'label' => 'Texto', 'unless' => 'teacher_id'],
                ['key' => 'image', 'type' => 'image', 'label' => 'Imagen', 'unless' => 'teacher_id'],
                ['key' => 'image_side', 'type' => 'select', 'label' => 'Lado de la imagen', 'options' => ['left' => 'Izquierda', 'right' => 'Derecha']],
                ['key' => 'link_label', 'type' => 'text', 'label' => 'Texto del enlace'],
                ['key' => 'link_url', 'type' => 'url', 'label' => 'URL del enlace'],
            ],
        ],
        'reviews' => [
            'label' => 'Reseñas',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título (opcional)'],
                ['key' => 'reviews', 'type' => 'reviews', 'label' => 'Reseñas'],
            ],
        ],
        'card_grid' => [
            'label' => 'Grilla de tarjetas',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'cards_from', 'type' => 'cards_source', 'label' => 'De dónde salen las tarjetas'],
                ['key' => 'cards', 'type' => 'cards', 'label' => 'Tarjetas', 'unless' => 'cards_from'],
            ],
        ],
        'bullet_list' => [
            'label' => 'Lista de ítems',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'intro', 'type' => 'textarea', 'label' => 'Introducción'],
                ['key' => 'items', 'type' => 'items', 'label' => 'Ítems'],
            ],
        ],
        'gallery' => [
            'label' => 'Galería de imágenes',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'images', 'type' => 'images', 'label' => 'Imágenes'],
            ],
        ],
        'class_info' => [
            'label' => 'Información de clase',
            // 'group' reparte los campos en secciones del formulario (ver
            // SectionForm.vue). Los tipos sin grupo se editan en una sola.
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título', 'group' => 'Contenido'],
                // 'tags' y 'suggest' se completan eligiendo de "Datos recurrentes"
                // (o a mano). Se guardan igual que un texto: coma para varios.
                ['key' => 'teachers', 'type' => 'tags', 'label' => 'Maestr@ (varios separados por coma)', 'pool' => 'teachers', 'group' => 'Contenido'],
                ['key' => 'body', 'type' => 'textarea', 'label' => 'Descripción', 'group' => 'Contenido'],
                // Sólo importa en desktop y con imagen: ahí el alto de la ficha lo
                // fija el afiche y una descripción larga no entra. Manda el modo de
                // Ajustes del sitio (class_description_mode) cuando hay uno elegido;
                // esta elección vale sólo si ahí se dejó "que elija cada ficha".
                [
                    'key' => 'body_overflow',
                    'group' => 'Contenido',
                    'type' => 'select',
                    'label' => 'Si la descripción no entra junto al afiche (Ajustes del sitio puede pisar esto)',
                    'empty' => 'Sin elegir (se corta, con “más…”)',
                    'options' => [
                        'more' => 'Se corta, con “más…” para desplegarla',
                        'scroll' => 'Se desplaza dentro de la ficha, sin cambiar el alto',
                        'flip' => 'Va en el dorso del afiche, que se da vuelta (necesita imagen)',
                    ],
                ],
                ['key' => 'schedule', 'type' => 'text', 'label' => 'Horario (opcional, se arma solo)', 'group' => 'Horario, fechas y lugar'],
                ['key' => 'occurrences', 'type' => 'occurrences', 'label' => 'Fechas para el calendario', 'group' => 'Horario, fechas y lugar'],
                ['key' => 'location', 'type' => 'suggest', 'label' => 'Lugar', 'pool' => 'venues', 'group' => 'Horario, fechas y lugar'],
                ['key' => 'price', 'type' => 'suggest', 'label' => 'Precio', 'pool' => 'prices', 'group' => 'Horario, fechas y lugar'],
                // Tildada, la ficha aparece también en la página Gratis, en el bloque
                // 'free_classes' (ver PageController::render). Sin precio escrito se
                // publica "Gratuito".
                ['key' => 'free', 'type' => 'checkbox', 'label' => 'Gratuito (aparece también en la página Gratis)', 'group' => 'Horario, fechas y lugar'],
                ['key' => 'cta_label', 'type' => 'text', 'label' => 'Texto del botón', 'group' => 'Botón'],
                ['key' => 'cta_url', 'type' => 'url', 'label' => 'URL del botón', 'group' => 'Botón'],
                ['key' => 'image', 'type' => 'image', 'label' => 'Imagen', 'group' => 'Imagen'],
                // Pasada la última fecha, el afiche se tiñe para que se distinga de
                // lo que sigue vigente. Acá se decide si se tiñe; el color se elige
                // en Ajustes del sitio (App\Support\PastTint). El botón de
                // inscripción se apaga igual: esto controla sólo la imagen.
                [
                    'key' => 'past_filter',
                    'group' => 'Imagen',
                    'type' => 'select',
                    'label' => 'Filtro de color en la imagen cuando ya pasó la fecha (el color se elige en Ajustes del sitio)',
                    'empty' => 'Activado',
                    'options' => [
                        'off' => 'Desactivado (la imagen queda con sus colores)',
                    ],
                ],
                // Independiente del filtro: se puede tener una, la otra o las dos.
                [
                    'key' => 'past_badge',
                    'group' => 'Imagen',
                    'type' => 'select',
                    'label' => 'Pastilla «Evento finalizado» sobre la imagen cuando ya pasó la fecha',
                    'empty' => 'Activada',
                    'options' => [
                        'off' => 'Desactivada',
                    ],
                ],
                ['key' => 'cycle', 'type' => 'textarea', 'label' => 'Clases del ciclo', 'group' => 'Otros'],
                [
                    'key' => 'anchor',
                    'group' => 'Otros',
                    'type' => 'text',
                    'label' => 'Ancla para enlazar (opcional)',
                    // Va en una URL después del #, así que sin espacios, acentos ni
                    // signos. Empieza con letra o número; los números sueltos valen.
                    'rules' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/'],
                ],
            ],
        ],
        // Se llena sola al publicar: las fichas de clase de las otras páginas que
        // tienen tildado "Gratuito", leídas del original (PageController::render).
        // No tiene nada que editar; se mueve u oculta como cualquier sección.
        'free_classes' => [
            'label' => 'Fichas gratuitas de otras páginas',
            'auto' => true,
            'fields' => [],
        ],
        'person' => [
            'label' => 'Maestro / persona',
            'fields' => [
                ['key' => 'role', 'type' => 'text', 'label' => 'Rol (ej. Fundador, Directora)'],
                // Elegido un maestr@ de "Datos recurrentes", el nombre, la biografía
                // y la foto salen de ahí, aunque estén vacías (PageController::withTeacher),
                // y los tres campos de abajo se esconden ('unless'). Lo que tengan
                // guardado vuelve sólo si se lo desvincula o se lo borra de la lista.
                ['key' => 'teacher_id', 'type' => 'teacher', 'label' => 'Maestr@ de Datos recurrentes'],
                ['key' => 'name', 'type' => 'text', 'label' => 'Nombre', 'unless' => 'teacher_id'],
                ['key' => 'subtitle', 'type' => 'text', 'label' => 'Cargo / subtítulo'],
                ['key' => 'body', 'type' => 'textarea', 'label' => 'Biografía', 'unless' => 'teacher_id'],
                ['key' => 'image', 'type' => 'image', 'label' => 'Foto', 'unless' => 'teacher_id'],
                ['key' => 'image_side', 'type' => 'select', 'label' => 'Lado de la foto', 'options' => ['left' => 'Izquierda', 'right' => 'Derecha']],
            ],
        ],
        'figure' => [
            'label' => 'Imagen destacada',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'image', 'type' => 'image', 'label' => 'Imagen'],
                ['key' => 'caption', 'type' => 'textarea', 'label' => 'Texto al pie (opcional)'],
            ],
        ],
        'pricing' => [
            'label' => 'Planes / Abonos',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'intro', 'type' => 'textarea', 'label' => 'Introducción'],
                ['key' => 'plans', 'type' => 'plans', 'label' => 'Planes / tarjetas'],
                ['key' => 'footnote', 'type' => 'textarea', 'label' => 'Nota al pie'],
                ['key' => 'cta_label', 'type' => 'text', 'label' => 'Texto del botón'],
                ['key' => 'cta_url', 'type' => 'url', 'label' => 'URL del botón'],
            ],
        ],
        'event_strip' => [
            'label' => 'Eventos destacados (home)',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
            ],
        ],
        'event_list' => [
            'label' => 'Listado de eventos',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'empty_text', 'type' => 'text', 'label' => 'Texto si no hay eventos (en Clases y en Cursos no se usa: sin eventos, la sección no aparece)'],
            ],
        ],
        'event_calendar' => [
            'label' => 'Calendario mensual',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'intro', 'type' => 'textarea', 'label' => 'Introducción'],
                ['key' => 'empty_text', 'type' => 'text', 'label' => 'Texto si el mes no tiene actividades'],
            ],
        ],
        'map' => [
            'label' => 'Mapa (Google Maps)',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'query', 'type' => 'text', 'label' => 'Dirección o búsqueda en Google Maps'],
            ],
        ],
        'faq' => [
            'label' => 'Preguntas frecuentes',
            'fields' => [
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'faq_ids', 'type' => 'faq_picker', 'label' => 'Preguntas a mostrar'],
            ],
        ],

        /*
         * Las secciones de la landing de evento (Link interno). Tienen su propio
         * diseño —resources/css/landing.css, copiado de la página de Tara Verde de
         * Meditar en Perú— y sólo se usan en la plantilla y en las landings.
         * El "kicker" es la línea chica en mayúsculas que va arriba del título.
         */
        'landing_hero' => [
            'label' => 'Landing · Banner con botón',
            'landing' => true,
            'fields' => [
                ['key' => 'image', 'type' => 'image', 'label' => 'Imagen de fondo'],
                ['key' => 'eyebrow', 'type' => 'text', 'label' => 'Línea superior (ej. el centro y la ciudad)'],
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'heading_accent', 'type' => 'text', 'label' => 'Título destacado (segunda línea, en itálica dorada)'],
                ['key' => 'subheading', 'type' => 'textarea', 'label' => 'Subtítulo'],
                ['key' => 'date', 'type' => 'text', 'label' => 'Fecha'],
                // Como el Lugar de la Reserva: de "Datos recurrentes", y arranca con
                // el lugar del evento (EventLanding::LOCATION_FIELDS).
                ['key' => 'place', 'type' => 'suggest', 'label' => 'Lugar', 'pool' => 'venues'],
                ['key' => 'cta_label', 'type' => 'text', 'label' => 'Texto del botón'],
                ['key' => 'cta_url', 'type' => 'url', 'label' => 'URL del botón (vacía: baja a “Reserva tu lugar”)'],
            ],
        ],
        'landing_intro' => [
            'label' => 'Landing · Texto con tarjetas numeradas',
            'landing' => true,
            'fields' => [
                ['key' => 'kicker', 'type' => 'text', 'label' => 'Línea superior'],
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'body', 'type' => 'textarea', 'label' => 'Texto (un párrafo por bloque, separados por una línea en blanco)'],
                ['key' => 'cards', 'type' => 'cards', 'label' => 'Tarjetas (se numeran solas: 01, 02, 03…)', 'simple' => true],
            ],
        ],
        'landing_about' => [
            'label' => 'Landing · Imagen y texto',
            'landing' => true,
            'fields' => [
                ['key' => 'image', 'type' => 'image', 'label' => 'Imagen'],
                ['key' => 'image_side', 'type' => 'select', 'label' => 'Lado de la imagen', 'options' => ['left' => 'Izquierda', 'right' => 'Derecha']],
                ['key' => 'kicker', 'type' => 'text', 'label' => 'Línea superior'],
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'body', 'type' => 'textarea', 'label' => 'Texto (un párrafo por bloque, separados por una línea en blanco)'],
            ],
        ],
        'landing_quote' => [
            'label' => 'Landing · Frase',
            'landing' => true,
            'fields' => [
                ['key' => 'quote', 'type' => 'textarea', 'label' => 'Frase'],
                ['key' => 'author', 'type' => 'text', 'label' => 'Autor'],
            ],
        ],
        'landing_benefits' => [
            'label' => 'Landing · Lista con tildes',
            'landing' => true,
            'fields' => [
                ['key' => 'kicker', 'type' => 'text', 'label' => 'Línea superior'],
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'intro', 'type' => 'textarea', 'label' => 'Introducción'],
                ['key' => 'items', 'type' => 'items', 'label' => 'Ítems'],
                ['key' => 'closing', 'type' => 'textarea', 'label' => 'Texto de cierre'],
            ],
        ],
        'landing_teacher' => [
            'label' => 'Landing · Maestro',
            'landing' => true,
            'fields' => [
                ['key' => 'kicker', 'type' => 'text', 'label' => 'Línea superior (ej. LA MAESTRA)'],
                // Como en "Maestro / persona": elegido un maestr@ de "Datos
                // recurrentes", el nombre, la biografía y la foto salen de ahí
                // (PageController::withTeacher) y los campos de abajo se esconden.
                // Lo guardado en ellos vuelve sólo si se lo desvincula.
                [
                    'key' => 'teacher_id',
                    'type' => 'teacher',
                    'label' => 'Maestr@ de Datos recurrentes',
                    'empty' => 'Ninguno (cargar nombre, foto y biografía acá)',
                ],
                ['key' => 'heading', 'type' => 'text', 'label' => 'Nombre', 'unless' => 'teacher_id'],
                ['key' => 'image', 'type' => 'image', 'label' => 'Foto (se recorta vertical, 4:5)', 'unless' => 'teacher_id'],
                ['key' => 'body', 'type' => 'textarea', 'label' => 'Biografía (un párrafo por bloque, separados por una línea en blanco)', 'unless' => 'teacher_id'],
            ],
        ],
        'landing_program' => [
            'label' => 'Landing · Programa',
            'landing' => true,
            'fields' => [
                ['key' => 'kicker', 'type' => 'text', 'label' => 'Línea superior (ej. las fechas)'],
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'intro', 'type' => 'textarea', 'label' => 'Introducción'],
                ['key' => 'days', 'type' => 'program_days', 'label' => 'Días'],
            ],
        ],
        'landing_booking' => [
            'label' => 'Landing · Reserva (precio, botón y lugar)',
            'landing' => true,
            'fields' => [
                ['key' => 'kicker', 'type' => 'text', 'label' => 'Línea superior'],
                ['key' => 'heading', 'type' => 'text', 'label' => 'Título'],
                ['key' => 'intro', 'type' => 'textarea', 'label' => 'Subtítulo'],
                ['key' => 'price_label', 'type' => 'text', 'label' => 'Rótulo de la tarjeta de precio (ej. CONTRIBUCIÓN)'],
                ['key' => 'prices', 'type' => 'prices', 'label' => 'Precios (el primero se ve más grande)'],
                ['key' => 'cta_label', 'type' => 'text', 'label' => 'Texto del botón'],
                ['key' => 'cta_url', 'type' => 'url', 'label' => 'URL del botón (inscripción)'],
                ['key' => 'place_label', 'type' => 'text', 'label' => 'Rótulo de la tarjeta de lugar (ej. LUGAR)'],
                // Un solo campo, con los lugares de "Datos recurrentes" (ya traen la
                // dirección). Antes eran dos, 'venue' (nombre) y 'address'; el
                // 'venue' que quedó guardado en landings viejas ya no se muestra.
                ['key' => 'address', 'type' => 'suggest', 'label' => 'Lugar', 'pool' => 'venues'],
                ['key' => 'map_query', 'type' => 'text', 'label' => 'Búsqueda para el mapa (vacía: se usa la dirección)'],
            ],
        ],
    ];

    /** Los tipos que se usan en la landing de evento, en el orden de la plantilla. */
    public static function landingTypes(): array
    {
        return array_keys(array_filter(self::TYPES, fn ($type) => $type['landing'] ?? false));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function fields(string $type): array
    {
        return self::TYPES[$type]['fields'] ?? [];
    }

    public static function label(string $type): string
    {
        return self::TYPES[$type]['label'] ?? $type;
    }

    /** Las secciones que se arman solas al publicar y no tienen nada que editar. */
    public static function isAuto(string $type): bool
    {
        return self::TYPES[$type]['auto'] ?? false;
    }

    /**
     * Every storage path stored in a section's content, sin importar el tipo:
     * el campo simple, las galerías y las imágenes de las tarjetas.
     *
     * @param  array<string, mixed>  $content
     * @return array<int, string>
     */
    public static function imagePaths(string $type, array $content): array
    {
        $paths = [];

        foreach (self::fields($type) as $field) {
            $value = $content[$field['key']] ?? null;

            switch ($field['type']) {
                case 'image':
                    $paths[] = $value;
                    break;

                case 'images':
                    $paths = [...$paths, ...array_values((array) $value)];
                    break;

                case 'cards':
                    $paths = [...$paths, ...array_column((array) $value, 'image')];
                    break;
            }
        }

        return array_values(array_filter($paths, fn ($path) => is_string($path) && $path !== ''));
    }

    /**
     * Validation rules for the `content` payload and the parallel `files` payload.
     *
     * @return array<string, mixed>
     */
    public static function rules(string $type): array
    {
        $rules = [
            'content' => ['nullable', 'array'],
            'files' => ['nullable', 'array'],
        ];

        $imageRule = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'];

        foreach (self::fields($type) as $field) {
            $key = $field['key'];

            // Un campo puede traer sus propias reglas cuando el tipo no alcanza (el
            // ancla, por ejemplo, es texto pero tiene que servir dentro de una URL).
            if (isset($field['rules'])) {
                $rules["content.$key"] = $field['rules'];

                continue;
            }

            match ($field['type']) {
                // tags y suggest son texto: la lista de "Datos recurrentes" es sólo
                // la ayuda para elegir, lo que se guarda sigue siendo un string.
                'text', 'tags', 'suggest' => $rules["content.$key"] = ['nullable', 'string', 'max:255'],
                'textarea' => $rules["content.$key"] = ['nullable', 'string', 'max:10000'],
                'url' => $rules["content.$key"] = ['nullable', 'string', 'max:500'],
                'select' => $rules["content.$key"] = ['nullable', 'string', 'in:'.implode(',', array_keys($field['options'] ?? []))],
                'checkbox' => $rules["content.$key"] = ['nullable', 'boolean'],
                'teacher' => $rules["content.$key"] = ['nullable', 'integer', 'exists:teachers,id'],
                // Que se pueda elegir esa grilla lo mira UpdateSectionRequest.
                'cards_source' => $rules["content.$key"] = ['nullable', 'integer'],
                'image' => [
                    $rules["content.$key"] = ['nullable', 'string', 'max:500'],
                    $rules["files.$key"] = $imageRule,
                ],
                'links' => [
                    $rules["content.$key"] = ['nullable', 'array', 'max:12'],
                    $rules["content.$key.*.label"] = ['nullable', 'string', 'max:255'],
                    $rules["content.$key.*.url"] = ['nullable', 'string', 'max:500'],
                ],
                'cards' => [
                    $rules["content.$key"] = ['nullable', 'array', 'max:12'],
                    $rules["content.$key.*.image"] = ['nullable', 'string', 'max:500'],
                    $rules["content.$key.*.title"] = ['nullable', 'string', 'max:255'],
                    $rules["content.$key.*.text"] = ['nullable', 'string', 'max:2000'],
                    $rules["content.$key.*.url"] = ['nullable', 'string', 'max:500'],
                    $rules["files.$key.*.image"] = $imageRule,
                ],
                'items' => [
                    $rules["content.$key"] = ['nullable', 'array', 'max:24'],
                    $rules["content.$key.*"] = ['nullable', 'string', 'max:500'],
                ],
                'reviews' => [
                    $rules["content.$key"] = ['nullable', 'array', 'max:24'],
                    $rules["content.$key.*.quote"] = ['nullable', 'string', 'max:2000'],
                    $rules["content.$key.*.author"] = ['nullable', 'string', 'max:255'],
                    $rules["content.$key.*.rating"] = ['nullable', 'integer', 'between:1,5'],
                ],
                'plans' => [
                    $rules["content.$key"] = ['nullable', 'array', 'max:6'],
                    $rules["content.$key.*.name"] = ['nullable', 'string', 'max:120'],
                    $rules["content.$key.*.price"] = ['nullable', 'string', 'max:60'],
                    $rules["content.$key.*.period"] = ['nullable', 'string', 'max:60'],
                    $rules["content.$key.*.features"] = ['nullable', 'string', 'max:2000'],
                    $rules["content.$key.*.note"] = ['nullable', 'string', 'max:255'],
                    $rules["content.$key.*.highlighted"] = ['nullable', 'boolean'],
                ],
                'images' => [
                    $rules["content.$key"] = ['nullable', 'array', 'max:24'],
                    $rules["content.$key.*"] = ['nullable', 'string', 'max:500'],
                    $rules["files.$key.*"] = $imageRule,
                ],
                'faq_picker' => [
                    $rules["content.$key"] = ['nullable', 'array'],
                    $rules["content.$key.*"] = ['integer', 'exists:faqs,id'],
                ],
                // Las ocho claves tienen que estar: Laravel excluye de validated()
                // las sub-claves sin regla, así que la que falte se borraría al guardar.
                'occurrences' => [
                    $rules["content.$key"] = ['nullable', 'array', 'max:24'],
                    $rules["content.$key.*.type"] = ['nullable', 'string', 'in:weekly,date'],
                    $rules["content.$key.*.weekday"] = ['nullable', 'integer', 'between:1,7', "required_if:content.$key.*.type,weekly"],
                    $rules["content.$key.*.date"] = ['nullable', 'date_format:Y-m-d', "required_if:content.$key.*.type,date"],
                    $rules["content.$key.*.from"] = ['nullable', 'date_format:Y-m-d'],
                    $rules["content.$key.*.until"] = ['nullable', 'date_format:Y-m-d'],
                    $rules["content.$key.*.start"] = ['nullable', 'date_format:H:i'],
                    $rules["content.$key.*.end"] = ['nullable', 'date_format:H:i'],
                    $rules["content.$key.*.label"] = ['nullable', 'string', 'max:120'],
                ],
                // Igual que occurrences: cada sub-clave con su regla, o se pierde.
                'program_days' => [
                    $rules["content.$key"] = ['nullable', 'array', 'max:10'],
                    $rules["content.$key.*.weekday"] = ['nullable', 'string', 'max:40'],
                    $rules["content.$key.*.day"] = ['nullable', 'string', 'max:10'],
                    $rules["content.$key.*.featured"] = ['nullable', 'boolean'],
                    $rules["content.$key.*.items"] = ['nullable', 'array', 'max:20'],
                    $rules["content.$key.*.items.*.time"] = ['nullable', 'string', 'max:60'],
                    $rules["content.$key.*.items.*.name"] = ['nullable', 'string', 'max:255'],
                    $rules["content.$key.*.items.*.highlight"] = ['nullable', 'boolean'],
                ],
                'prices' => [
                    $rules["content.$key"] = ['nullable', 'array', 'max:6'],
                    $rules["content.$key.*.note"] = ['nullable', 'string', 'max:255'],
                    $rules["content.$key.*.amount"] = ['nullable', 'string', 'max:60'],
                ],
                default => null,
            };
        }

        return $rules;
    }
}
