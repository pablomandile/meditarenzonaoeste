<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Page;
use App\Models\Section;
use App\Models\User;
use App\Support\EventCalendar;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Los eventos que eligen mostrarse también en Clases semanales y en Cursos y Retiros. */
class EventPagesTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_12_15_000001_add_page_flags_to_events_table.php';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(ContentSeeder::class);
        Event::query()->delete();
    }

    /** @return array{types: array<int, string>, events: array<int, string>} */
    private function published(string $path): array
    {
        $result = [];

        $this->get($path)->assertOk()->assertInertia(function (AssertableInertia $page) use (&$result) {
            $props = $page->toArray()['props'];
            $result = [
                'types' => array_column($props['sections'], 'type'),
                'events' => array_column($props['events'] ?? [], 'title'),
            ];
        });

        return $result;
    }

    public function test_the_form_stores_where_the_event_is_shown(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/admin/events', [
            'title' => 'Curso especial',
            'visible' => true,
            'show_on_classes' => false,
            'show_on_courses' => true,
        ])->assertSessionHasNoErrors();

        $event = Event::where('title', 'Curso especial')->firstOrFail();
        $this->assertFalse($event->show_on_classes);
        $this->assertTrue($event->show_on_courses);

        $this->actingAs($admin)->put("/admin/events/{$event->id}", [
            'title' => 'Curso especial',
            'visible' => true,
            'show_on_classes' => true,
            'show_on_courses' => false,
        ])->assertSessionHasNoErrors();

        $this->assertTrue($event->fresh()->show_on_classes);
        $this->assertFalse($event->fresh()->show_on_courses);
    }

    public function test_each_page_lists_only_the_events_that_chose_it(): void
    {
        Event::create(['title' => 'En clases', 'visible' => true, 'show_on_classes' => true]);
        Event::create(['title' => 'En cursos', 'visible' => true, 'show_on_courses' => true]);
        Event::create(['title' => 'Sólo en eventos', 'visible' => true]);
        Event::create(['title' => 'Oculto', 'visible' => false, 'show_on_classes' => true, 'show_on_courses' => true]);

        $this->assertSame(['En clases'], $this->published('/clases-semanales')['events']);
        $this->assertSame(['En cursos'], $this->published('/cursos-y-retiros')['events']);
        $this->assertEqualsCanonicalizing(
            ['En clases', 'En cursos', 'Sólo en eventos'],
            $this->published('/eventos-especiales')['events'],
        );
    }

    public function test_the_event_is_drawn_as_a_class_card_except_in_the_events_page(): void
    {
        Event::create(['title' => 'En todas', 'visible' => true, 'show_on_classes' => true, 'show_on_courses' => true]);

        foreach (['/clases-semanales' => true, '/cursos-y-retiros' => true, '/eventos-especiales' => false] as $path => $asCards) {
            $this->get($path)->assertOk()->assertInertia(function (AssertableInertia $page) use ($path, $asCards) {
                $section = collect($page->toArray()['props']['sections'])->firstWhere('type', 'event_list');
                $this->assertSame($asCards, $section['content']['as_cards'], $path);
            });
        }
    }

    public function test_without_chosen_events_the_section_is_not_published(): void
    {
        Event::create(['title' => 'Sólo en eventos', 'visible' => true]);

        $this->assertNotContains('event_list', $this->published('/clases-semanales')['types']);
        $this->assertNotContains('event_list', $this->published('/cursos-y-retiros')['types']);

        // La página de eventos sí se mantiene, con su "próximamente".
        Event::query()->delete();
        $this->assertContains('event_list', $this->published('/eventos-especiales')['types']);
    }

    public function test_the_calendar_links_the_event_to_a_page_that_shows_it(): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        Page::where('slug', 'eventos-especiales')->update(['visible' => false]);

        $base = ['visible' => true, 'show_on_calendar' => true, 'starts_at' => '2026-12-16'];
        Event::create(['title' => 'En cursos', 'show_on_courses' => true, ...$base]);
        Event::create(['title' => 'En ninguna', ...$base]);

        $calendar = EventCalendar::forMonth('2026-12');
        $sources = collect(json_decode(json_encode($calendar), true));
        $found = [];
        array_walk_recursive($calendar, function ($value, $key) use (&$found) {
            if ($key === 'title') {
                $found[] = $value;
            }
        });

        $this->assertContains('En cursos', $found);

        $slugs = array_column($sources['sources'], 'slug');
        $this->assertContains('cursos-y-retiros', $slugs);
        $this->assertContains('eventos', $slugs);
        $this->assertSame($slugs, array_values(array_unique($slugs)));
    }

    public function test_the_migration_adds_the_section_after_the_cards_and_keeps_what_was_published(): void
    {
        $migration = require database_path(self::MIGRATION);
        $migration->down();
        $this->assertFalse(Schema::hasColumn('events', 'show_on_courses'));

        $classes = Page::where('slug', 'clases-semanales')->firstOrFail();
        $classes->sections()->where('type', 'event_list')->delete();
        $before = $classes->sections()->orderBy('position')->pluck('key')->all();
        $lastCard = $classes->sections()->where('type', 'class_info')->reorder('position', 'desc')->value('key');

        Event::create(['title' => 'Publicado', 'visible' => true]);
        Event::create(['title' => 'Oculto', 'visible' => false]);

        $migration->up();

        $after = $classes->sections()->orderBy('position')->pluck('key')->all();
        $this->assertSame('eventos', $after[array_search($lastCard, $after, true) + 1]);
        $this->assertSame($before, array_values(array_diff($after, ['eventos'])));
        $positions = $classes->sections()->pluck('position');
        $this->assertCount($positions->count(), $positions->unique());

        // Cursos ya estaba listando los eventos: lo que se veía sigue viéndose.
        $this->assertTrue(Event::where('title', 'Publicado')->first()->show_on_courses);
        $this->assertFalse(Event::where('title', 'Oculto')->first()->show_on_courses);
        $this->assertFalse(Event::where('title', 'Publicado')->first()->show_on_classes);
    }

    public function test_the_migration_turns_on_the_hidden_section_without_choosing_events(): void
    {
        $migration = require database_path(self::MIGRATION);
        $migration->down();

        $courses = Page::where('slug', 'cursos-y-retiros')->firstOrFail();
        $courses->sections()->where('type', 'event_list')->update(['visible' => false]);
        Event::create(['title' => 'Publicado', 'visible' => true]);

        $migration->up();

        $this->assertTrue(Section::where('page_id', $courses->id)->where('type', 'event_list')->firstOrFail()->visible);
        $this->assertFalse(Event::where('title', 'Publicado')->first()->show_on_courses);
    }
}
