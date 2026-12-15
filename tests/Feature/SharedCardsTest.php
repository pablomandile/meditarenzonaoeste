<?php

namespace Tests\Feature;

use App\Models\Section;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Las grillas que muestran las tarjetas de otra página: "Eventos Nacionales e Internacionales". */
class SharedCardsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(ContentSeeder::class);
        $this->admin = User::factory()->create();
    }

    private function grid(string $slug): Section
    {
        return Section::whereHas('page', fn ($q) => $q->where('slug', $slug))->where('key', 'festivales')->firstOrFail();
    }

    private function link(string $slug): Section
    {
        $section = $this->grid($slug);
        $section->update(['content' => [...$section->content, 'cards_from' => $this->grid('home')->id]]);

        return $section;
    }

    /** @return array<string, mixed> */
    private function published(string $path, Section $section): array
    {
        $content = [];
        $this->get($path)->assertOk()->assertInertia(function (AssertableInertia $page) use (&$content, $section) {
            $content = collect($page->toArray()['props']['sections'])->firstWhere('id', $section->id)['content'];
        });

        return $content;
    }

    /** @return array<string, mixed> */
    private function form(Section $section): array
    {
        return $this->actingAs($this->admin)->get("/admin/sections/{$section->id}/edit")->assertOk()->viewData('page')['props'];
    }

    public function test_a_change_in_the_home_cards_shows_in_the_linked_page_with_its_own_title(): void
    {
        $home = $this->grid('home');
        $courses = $this->link('cursos-y-retiros');

        $this->actingAs($this->admin)->put("/admin/sections/{$home->id}", [
            'content' => ['heading' => 'Título del inicio', 'cards' => [['title' => 'Festival nuevo', 'url' => 'https://ejemplo.com']]],
            'files' => ['cards' => [0 => ['image' => UploadedFile::fake()->image('afiche.jpg')]]],
        ])->assertSessionHasNoErrors();

        $content = $this->published('/cursos-y-retiros', $courses);
        $this->assertSame(['Festival nuevo'], array_column($content['cards'], 'title'));
        $this->assertSame($home->fresh()->content['cards'][0]['image'], $content['cards'][0]['image']);
        $this->assertSame($courses->content['heading'], $content['heading']);
        $this->assertNotSame('Título del inicio', $content['heading']);
    }

    public function test_the_form_links_and_unlinks_without_losing_the_own_cards(): void
    {
        $home = $this->grid('home');
        $courses = $this->grid('cursos-y-retiros');
        $own = $courses->content['cards'];

        $this->assertContains($home->id, array_column(collect($this->form($courses)['fields'])->firstWhere('key', 'cards_from')['choices'], 'id'));

        $this->actingAs($this->admin)->put("/admin/sections/{$courses->id}", [
            'content' => [...$courses->content, 'cards_from' => (string) $home->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame($home->id, $courses->fresh()->content['cards_from']);
        $this->assertEquals($own, $courses->fresh()->content['cards']);

        $this->actingAs($this->admin)->put("/admin/sections/{$courses->id}", [
            'content' => [...$courses->fresh()->content, 'cards_from' => ''],
        ])->assertSessionHasNoErrors();

        $this->assertEquals($own, $this->published('/cursos-y-retiros', $courses)['cards']);
    }

    public function test_links_cannot_be_chained_nor_point_to_another_kind_of_section(): void
    {
        $home = $this->grid('home');
        $courses = $this->link('cursos-y-retiros');
        $events = $this->grid('eventos-especiales');
        $other = Section::where('type', 'text_block')->firstOrFail();

        foreach ([[$events, $courses->id], [$events, $events->id], [$events, $other->id], [$home, $events->id]] as [$section, $source]) {
            $this->actingAs($this->admin)->put("/admin/sections/{$section->id}", [
                'content' => [...$section->content, 'cards_from' => $source],
            ])->assertSessionHasErrors('content.cards_from');
        }
    }

    public function test_the_original_says_where_it_is_used_and_cannot_be_deleted_meanwhile(): void
    {
        $home = $this->grid('home');
        $courses = $this->link('cursos-y-retiros');

        $props = $this->form($home);
        $this->assertStringContainsString($courses->page->menu_label, $props['hints']['cards']);
        $this->assertNull(collect($props['fields'])->firstWhere('key', 'cards_from'));

        $this->actingAs($this->admin)->delete("/admin/sections/{$home->id}")->assertSessionHas('error');
        $this->assertModelExists($home);

        $courses->update(['content' => [...$courses->content, 'cards_from' => null]]);
        $this->actingAs($this->admin)->delete("/admin/sections/{$home->id}")->assertSessionHas('success');
        $this->assertModelMissing($home);
    }

    public function test_if_the_original_is_gone_the_own_cards_come_back(): void
    {
        $courses = $this->link('cursos-y-retiros');
        $this->grid('home')->delete();

        $this->assertEquals($courses->content['cards'], $this->published('/cursos-y-retiros', $courses)['cards']);
        $this->assertNull($this->form($courses)['section']['content']['cards_from']);
    }

    public function test_the_migration_links_both_pages_to_the_home_cards(): void
    {
        $migration = require database_path('migrations/2026_12_15_000002_share_festival_cards.php');
        $before = $this->grid('cursos-y-retiros')->content;

        $migration->up();

        foreach (['cursos-y-retiros', 'eventos-especiales'] as $slug) {
            $this->assertSame($this->grid('home')->id, $this->grid($slug)->content['cards_from']);
        }
        $this->assertArrayNotHasKey('cards_from', $this->grid('home')->content);
        $this->assertEquals($before, array_diff_key($this->grid('cursos-y-retiros')->content, ['cards_from' => null]));

        $migration->down();
        $this->assertEquals($before, $this->grid('cursos-y-retiros')->content);
    }
}
