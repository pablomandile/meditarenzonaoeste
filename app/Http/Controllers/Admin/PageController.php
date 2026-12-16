<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PageController as PublicPageController;
use App\Models\Page;
use App\Models\Section;
use App\Models\Teacher;
use App\Support\EventLanding;
use App\Support\SectionRegistry;
use App\Support\SiteMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function index(): Response
    {
        $pages = Page::regular()->withCount('sections')->orderBy('menu_order')->get()
            ->map(fn ($page) => [
                'id' => $page->id,
                'slug' => $page->slug,
                'title' => $page->title,
                'menu_label' => $page->menu_label,
                'visible' => $page->visible,
                'sections_count' => $page->sections_count,
            ]);

        return Inertia::render('Admin/Pages/Index', ['pages' => $pages]);
    }

    public function show(Page $page): Response|RedirectResponse
    {
        // La plantilla tiene su propia dirección, debajo de Eventos en el menú.
        if ($page->kind === Page::KIND_EVENT_TEMPLATE) {
            return redirect($page->adminUrl());
        }

        return $this->sectionsScreen($page);
    }

    /** La plantilla genérica de la landing de evento (Admin › Plantilla de landing). */
    public function eventTemplate(): Response
    {
        return $this->sectionsScreen(EventLanding::template());
    }

    /**
     * Cómo se ve la plantilla, con el diseño público. No tiene dirección pública
     * porque no es de ningún evento: sólo la ve quien tiene sesión.
     */
    public function eventTemplatePreview(): Response
    {
        return PublicPageController::eventLandingResponse(EventLanding::template(), preview: true);
    }

    private function sectionsScreen(Page $page): Response
    {
        $event = $page->kind === Page::KIND_EVENT_LANDING ? $page->event : null;
        $teachers = $page->sections->contains('type', 'landing_teacher') ? Teacher::pluck('name', 'id')->all() : [];

        return Inertia::render('Admin/Pages/Show', [
            'page' => [
                'id' => $page->id,
                'slug' => $page->slug,
                'title' => $page->title,
                // La home es la raíz del sitio: en el menú va siempre primera y con el
                // nombre fijo "Inicio" (SiteHeader), así que no se ofrece para editar.
                'menu_label' => $page->slug === 'home' ? null : $page->menu_label,
                'kind' => $page->kind,
                'breadcrumbs' => $page->adminBreadcrumbs(),
                // El evento dueño de la landing: si no está publicado (oculto o con
                // Link externo) el panel lo avisa, porque la dirección da 404.
                'event' => $event ? [
                    'id' => $event->id,
                    'title' => $event->title,
                    'published' => $event->isInternal() && $event->visible,
                ] : null,
                'meta_description' => $page->meta_description,
                // El nombre del sitio que acompaña al título en Google y al
                // compartir el enlace; el panel arma la vista previa con él.
                'site_name' => SiteMeta::siteName(),
                'url' => url($page->publicPath()),
            ],
            'sections' => $page->sections->map(fn ($section) => [
                'id' => $section->id,
                'type' => $section->type,
                'type_label' => SectionRegistry::label($section->type),
                'auto' => SectionRegistry::isAuto($section->type),
                'key' => $section->key,
                'title' => self::sectionTitle($page, $section, $teachers),
                'position' => $section->position,
                'visible' => $section->visible,
                'is_template' => $section->is_template,
            ])->values(),
        ]);
    }

    /**
     * El nombre con el que la sección figura en el listado del panel: su título.
     *
     * La del maestro de Clases semanales y de Cursos va con un nombre fijo. Su
     * título es el nombre de una persona, y con un maestr@ elegido de "Datos
     * recurrentes" queda guardado el de antes: el listado nombraba a alguien que
     * ya no se publicaba. Es sólo el rótulo del panel; la web no cambia.
     *
     * En las landings puede haber más de un maestr@, así que al rótulo lo sigue el
     * nombre que se publica: el de la lista si hay uno elegido, y si no el escrito
     * en la sección (la misma regla que PageController::withTeacher).
     *
     * @param  array<int, string>  $teachers  id => nombre
     */
    private static function sectionTitle(Page $page, Section $section, array $teachers = []): ?string
    {
        if ($section->type === 'landing_teacher') {
            $name = $teachers[$section->content['teacher_id'] ?? null] ?? $section->content['heading'] ?? null;

            return Str::limit(filled($name) ? 'Maestro del evento · '.$name : 'Maestro del evento', 70);
        }

        if ($section->key === 'maestro' && in_array($page->slug, ['clases-semanales', 'cursos-y-retiros'], true)) {
            return 'Maestro principal';
        }

        return Str::limit(
            str_replace("\n", ' ', $section->content['heading'] ?? $section->content['quote'] ?? $section->content['reviews'][0]['quote'] ?? ''),
            70,
        ) ?: null;
    }

    /**
     * Lo que el dueño edita de la página en sí: el título (el nombre que se ve en
     * la pestaña del navegador y como título en Google), cómo aparece en el menú
     * del sitio y la descripción para buscadores.
     *
     * El slug no se toca acá —cambiarlo rompería los enlaces— y el orden del menú
     * se cambia con las flechas del listado. La home ya va fija en el menú como
     * "Inicio", así que su nombre no se acepta: dejarlo pasar la repetiría.
     *
     * El límite de 500 en la descripción es el de la columna; el consejo de 160
     * vive en el formulario, porque es de los buscadores y no una restricción.
     */
    public function update(Request $request, Page $page): RedirectResponse
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ];

        if ($page->slug !== 'home' && $page->isRegular()) {
            $rules['menu_label'] = ['nullable', 'string', 'max:255'];
        }

        $data = $request->validate($rules);

        // Vacío en el formulario quiere decir "fuera del menú": la columna guarda
        // null y Page::inMenu() filtra por menu_label no nulo.
        if (array_key_exists('menu_label', $data)) {
            $data['menu_label'] = filled($data['menu_label']) ? trim($data['menu_label']) : null;
        }

        $page->update($data);

        return back()->with('success', 'Página guardada.');
    }

    /**
     * Hiding a page drops it from the nav (Page::inMenu filters by visible) and
     * makes its public URL 404. The home page is off limits: it is the site root
     * and is always first in the nav, so hiding or moving it makes no sense.
     */
    public function toggle(Page $page): RedirectResponse
    {
        abort_if($page->slug === 'home' || ! $page->isRegular(), 403);

        $page->update(['visible' => ! $page->visible]);

        return back()->with('success', $page->visible
            ? 'Página visible. Volvió al menú del sitio.'
            : 'Página oculta. Salió del menú del sitio.');
    }

    /**
     * Swaps menu_order with the neighbouring page, which is the order the public
     * nav uses. Home is excluded so it always stays first and keeps order 0.
     */
    public function move(Request $request, Page $page): RedirectResponse
    {
        abort_if($page->slug === 'home' || ! $page->isRegular(), 403);

        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $sibling = Page::regular()->where('slug', '!=', 'home')
            ->when($direction === 'up',
                fn ($q) => $q->where('menu_order', '<', $page->menu_order)->orderByDesc('menu_order'),
                fn ($q) => $q->where('menu_order', '>', $page->menu_order)->orderBy('menu_order'),
            )
            ->first();

        if ($sibling) {
            [$page->menu_order, $sibling->menu_order] = [$sibling->menu_order, $page->menu_order];
            $page->save();
            $sibling->save();
        }

        return back();
    }
}
