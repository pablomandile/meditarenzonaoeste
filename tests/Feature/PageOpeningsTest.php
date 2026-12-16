<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Section;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Gratis y Abonos abren como Voluntariado: encabezado de página y portada debajo. */
class PageOpeningsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(ContentSeeder::class);
    }

    private function migrate(): void
    {
        (require database_path('migrations/2026_12_15_000003_add_missing_page_openings.php'))->up();
    }

    private function page(string $slug): Page
    {
        return Page::where('slug', $slug)->firstOrFail();
    }

    /** @return array<int, string> */
    private function types(string $slug): array
    {
        return $this->page($slug)->sections()->pluck('type')->all();
    }

    public function test_a_new_site_opens_the_three_pages_the_same_way(): void
    {
        foreach (['voluntariado', 'gratis', 'abonos'] as $slug) {
            $this->assertSame(['page_header', 'hero'], array_slice($this->types($slug), 0, 2), $slug);
        }
    }

    public function test_the_migration_adds_what_was_missing_and_keeps_the_rest_in_order(): void
    {
        $this->page('gratis')->sections()->where('type', 'hero')->delete();
        $this->page('abonos')->sections()->where('type', 'page_header')->delete();
        // Como en los servidores: Abonos arranca en la posición 1.
        $this->page('abonos')->sections()->decrement('position');
        $gratis = $this->types('gratis');
        $abonos = $this->types('abonos');

        Storage::disk('public')->put('sections/banner.png', 'banner');
        $source = $this->page('voluntariado')->sections()->where('type', 'hero')->firstOrFail();
        $source->update(['content' => [...$source->content, 'image' => 'sections/banner.png']]);

        $this->migrate();

        $this->assertSame(['page_header', 'hero', ...array_slice($gratis, 1)], $this->types('gratis'));
        $this->assertSame(['page_header', ...$abonos], $this->types('abonos'));

        foreach (['gratis', 'abonos'] as $slug) {
            $positions = $this->page($slug)->sections()->pluck('position')->all();
            $this->assertSame(array_unique($positions), $positions, $slug);
            $this->get("/{$slug}")->assertOk();
        }

        $this->assertSame('ABONOS', $this->page('abonos')->sections()->where('type', 'page_header')->firstOrFail()->content['heading']);

        // La imagen es una copia: cambiarla en una página no borra la de la otra.
        $image = $this->page('gratis')->sections()->where('type', 'hero')->firstOrFail()->content['image'];
        $this->assertNotSame('sections/banner.png', $image);
        $this->assertSame('banner', Storage::disk('public')->get($image));
    }

    public function test_the_migration_leaves_alone_pages_that_already_have_them(): void
    {
        $before = Section::orderBy('id')->get()->toArray();

        $this->migrate();

        $this->assertSame($before, Section::orderBy('id')->get()->toArray());
    }
}
