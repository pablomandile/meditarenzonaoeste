<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Page;
use App\Models\Section;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** El pop-up de la portada: se configura en Admin › Mensaje Pop-up. */
class PopupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ContentSeeder::class);
    }

    private function event(string $title): Event
    {
        return Event::create(['title' => $title, 'visible' => true]);
    }

    private function save(Event $event, bool $enabled): TestResponse
    {
        return $this->actingAs(User::factory()->create())->post('/admin/popup', [
            'enabled' => $enabled ? 1 : 0,
            'mode' => 'until_dismissed',
            'kind' => 'event',
            'event_id' => $event->id,
        ])->assertRedirect();
    }

    public function test_saving_it_turned_off_says_nobody_sees_it(): void
    {
        $this->save($this->event('Mi paz, mi prioridad'), enabled: false)
            ->assertSessionHas('success', 'Pop-up guardado, pero está apagado: no le aparece a nadie.');

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('popup', null));
    }

    public function test_turned_on_it_reaches_the_home_page(): void
    {
        $event = $this->event('Mi paz, mi prioridad');

        $this->save($event, enabled: true)->assertSessionHas('success', 'Pop-up guardado.');

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('popup.mode', 'until_dismissed')
            ->where('popup.item.id', $event->id));
    }

    /** El navegador recuerda "No mostrar más" por versión: otro evento tiene que traer una nueva. */
    public function test_another_event_shows_again_to_whoever_dismissed_the_previous_one(): void
    {
        $this->save($this->event('Tara Verde'), enabled: true);
        $previous = Setting::get('popup_version');

        $this->travel(1)->minutes();
        $this->save($this->event('Mi paz, mi prioridad'), enabled: true);

        $this->assertNotSame($previous, Setting::get('popup_version'));
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('popup.version', Setting::get('popup_version')));
    }

    /** @param  array<string, mixed>  $content */
    private function course(array $content = [], array $attributes = []): Section
    {
        return Page::where('slug', 'cursos-y-retiros')->firstOrFail()->sections()->create([
            'type' => 'class_info',
            'key' => 'curso-popup-'.Section::count(),
            'position' => 99,
            'visible' => true,
            'content' => [
                'heading' => 'Retiro de fin de año',
                'image' => 'sections/retiro.jpg',
                'anchor' => 'retiro',
                'occurrences' => [['type' => 'date', 'date' => '2026-12-19', 'start' => '10:00', 'end' => '18:00']],
                'cta_label' => 'Inscripción',
                'cta_url' => 'https://example.com/inscripcion',
                ...$content,
            ],
            ...$attributes,
        ]);
    }

    private function saveClass(Section $section, bool $enabled = true): TestResponse
    {
        return $this->actingAs(User::factory()->create())->post('/admin/popup', [
            'enabled' => $enabled ? 1 : 0,
            'mode' => 'once',
            'kind' => 'class',
            'section_id' => $section->id,
        ]);
    }

    public function test_a_course_is_promoted_with_its_poster_schedule_and_button(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        $course = $this->course();

        $this->saveClass($course)->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('popup.kind', 'class')
            ->where('popup.item.id', $course->id)
            ->where('popup.item.title', 'Retiro de fin de año')
            ->where('popup.item.date_label', 'Sábado 19 de diciembre de 10 a 18 hs')
            ->where('popup.item.image_path', 'sections/retiro.jpg')
            ->where('popup.item.image_url', '/cursos-y-retiros#retiro')
            ->where('popup.item.cta_label', 'Inscripción')
            ->where('popup.item.cta_url', 'https://example.com/inscripcion'));
    }

    public function test_without_a_button_of_its_own_it_links_to_the_course(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        $this->saveClass($this->course(['cta_url' => null]))->assertSessionHasNoErrors();

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('popup.item.cta_label', 'Más información')
            ->where('popup.item.cta_url', '/cursos-y-retiros#retiro'));
    }

    /** El último día todavía sale; al siguiente, en hora argentina, ya no. */
    public function test_it_stops_by_itself_once_the_course_is_over(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        $this->saveClass($this->course());

        $this->travelTo('2026-12-20 02:00:00'); // 19/12 a las 23 hs en Argentina
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->whereNot('popup', null));

        $this->travelTo('2026-12-20 12:00:00');
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('popup', null));
    }

    public function test_hiding_the_course_or_its_page_stops_it(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        $course = $this->course();
        $this->saveClass($course);

        $course->update(['visible' => false]);
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('popup', null));

        $course->update(['visible' => true]);
        $course->page->update(['visible' => false]);
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('popup', null));
    }

    public function test_the_panel_offers_only_what_can_be_promoted(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        $current = $this->course();
        $finished = $this->course(['occurrences' => [['type' => 'date', 'date' => '2026-12-05']]]);
        $hidden = $this->course(attributes: ['visible' => false]);
        $template = $this->course(attributes: ['is_template' => true]);

        $this->actingAs(User::factory()->create())->get('/admin/popup')
            ->assertInertia(function (AssertableInertia $page) use ($current, $finished, $hidden, $template) {
                $ids = collect($page->toArray()['props']['classes'])->pluck('id');

                $this->assertContains($current->id, $ids);
                $this->assertEmpty($ids->intersect([$finished->id, $hidden->id, $template->id]));
            });
    }

    /** Encenderlo con un curso terminado no sirve; apagarlo se tiene que poder siempre. */
    public function test_a_finished_course_cannot_be_turned_on_but_can_be_turned_off(): void
    {
        $this->travelTo('2026-12-17 12:00:00');
        $finished = $this->course(['occurrences' => [['type' => 'date', 'date' => '2026-12-05']]]);

        $this->saveClass($finished)->assertSessionHasErrors('section_id');
        $this->saveClass($finished, enabled: false)->assertSessionHasNoErrors();
    }

    public function test_it_asks_which_class_when_none_is_chosen(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/popup', [
            'enabled' => 1,
            'mode' => 'once',
            'kind' => 'class',
        ])->assertSessionHasErrors(['section_id' => 'Elegí la clase, el curso o el retiro que va en el pop-up.']);
    }
}
