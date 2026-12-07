<?php

namespace Tests\Feature;

use App\Models\Price;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\ContentSeeder;
use Database\Seeders\DatosRecurrentesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class RecurringDataTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_admin_can_add_and_delete_teachers_and_venues(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/datos-recurrentes/maestros', ['name' => 'Kelsang Dema'])
            ->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->post('/admin/datos-recurrentes/lugares', ['name' => 'Pasaje Cajaraville 173'])
            ->assertRedirect();

        $this->assertDatabaseHas('teachers', ['name' => 'Kelsang Dema']);
        $this->assertDatabaseHas('venues', ['name' => 'Pasaje Cajaraville 173']);

        // Repetido: rechazado.
        $this->actingAs($admin)->post('/admin/datos-recurrentes/maestros', ['name' => 'Kelsang Dema'])
            ->assertSessionHasErrors('name');
        $this->assertSame(1, Teacher::count());

        $teacher = Teacher::firstOrFail();
        $this->actingAs($admin)->delete("/admin/datos-recurrentes/maestros/{$teacher->id}")->assertRedirect();
        $this->assertDatabaseMissing('teachers', ['id' => $teacher->id]);
    }

    public function test_the_lists_need_a_session(): void
    {
        $this->get('/admin/datos-recurrentes')->assertRedirect('/login');
        $this->post('/admin/datos-recurrentes/maestros', ['name' => 'Colado'])->assertRedirect('/login');
        $this->assertSame(0, Teacher::count());
    }

    public function test_the_class_info_form_gets_the_recurring_lists_as_pools(): void
    {
        $this->seed(ContentSeeder::class);
        $admin = $this->admin();

        Teacher::create(['name' => 'Kelsang Panchen']);
        Venue::create(['name' => 'Psj. Cajaraville 173, Barrio Martin, Rosario']);

        $ficha = Section::whereHas('page', fn ($q) => $q->where('slug', 'clases-semanales'))
            ->where('key', 'clase-principal')->firstOrFail();

        $props = $this->actingAs($admin)->get("/admin/sections/{$ficha->id}/edit")->assertOk()->viewData('page')['props'];

        $this->assertSame(['Kelsang Panchen'], $props['pools']['teachers']);
        $this->assertContains(['key' => 'teachers', 'type' => 'tags', 'label' => 'Maestr@ (varios separados por coma)', 'pool' => 'teachers', 'group' => 'Contenido'], $props['fields']);

        // Y guardar la ficha sigue almacenando el texto tal cual (coma para varios).
        $this->actingAs($admin)->put("/admin/sections/{$ficha->id}", [
            'content' => [...$ficha->content, 'teachers' => 'Kelsang Panchen, Kelsang Dema', 'location' => 'Otro lugar'],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('Kelsang Panchen, Kelsang Dema', $ficha->fresh()->content['teachers']);
        $this->assertSame('Otro lugar', $ficha->fresh()->content['location']);
    }

    public function test_the_event_form_gets_the_venues_to_pick_the_location(): void
    {
        $admin = $this->admin();
        Venue::create(['name' => 'Olivos']);
        Venue::create(['name' => 'Centro Kadampa']);

        \App\Models\Price::create(['name' => 'GRATUITO']);

        $this->actingAs($admin)->get('/admin/events/create')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('venues', ['Centro Kadampa', 'Olivos'])->where('prices', ['GRATUITO']));

        $event = \App\Models\Event::create(['title' => 'Retiro', 'visible' => true]);

        $this->actingAs($admin)->get("/admin/events/{$event->id}/edit")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('venues', ['Centro Kadampa', 'Olivos'])->where('prices', ['GRATUITO']));
    }

    public function test_the_landing_teacher_section_picks_from_the_teachers(): void
    {
        $this->seed(ContentSeeder::class);
        Teacher::create(['name' => 'Guen Kelsang Namdrol']);
        $section = \App\Support\EventLanding::template()->sections()->where('type', 'landing_teacher')->first();

        $this->actingAs($this->admin())->get("/admin/sections/{$section->id}/edit")
            ->assertInertia(fn (AssertableInertia $page) => $page->where(
                'fields',
                fn ($fields) => collect($fields)->firstWhere('key', 'teacher_id')['choices'][0]['name'] === 'Guen Kelsang Namdrol'
                    && collect($fields)->whereIn('key', ['heading', 'image', 'body'])->every(fn ($field) => $field['unless'] === 'teacher_id'),
            ));
    }

    public function test_the_landing_booking_section_picks_the_place_from_the_venues(): void
    {
        $this->seed(ContentSeeder::class);
        Venue::create(['name' => 'Alsina 298, San Isidro']);
        $section = \App\Support\EventLanding::template()->sections()->where('type', 'landing_booking')->first();

        $this->actingAs($this->admin())->get("/admin/sections/{$section->id}/edit")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('pools.venues', ['Alsina 298, San Isidro'])
                ->where('fields', fn ($fields) => collect($fields)->contains(
                    fn ($field) => $field['key'] === 'address' && $field['type'] === 'suggest' && $field['pool'] === 'venues',
                ) && ! collect($fields)->contains('key', 'venue')));
    }

    public function test_seeder_fills_the_lists_from_the_existing_class_cards(): void
    {
        $this->seed(ContentSeeder::class);
        $this->seed(DatosRecurrentesSeeder::class);

        $this->assertTrue(Teacher::where('name', 'Kelsang Panchen')->exists());
        $this->assertTrue(Venue::where('name', 'Psj. Cajaraville 173, Barrio Martin, Rosario')->exists());

        // No mete los textos de relleno de la plantilla.
        $this->assertFalse(Teacher::where('name', 'Quién lo dicta')->exists());
        $this->assertFalse(Venue::where('name', 'Dirección donde se dicta')->exists());

        // Idempotente.
        $before = Teacher::count();
        $this->seed(DatosRecurrentesSeeder::class);
        $this->assertSame($before, Teacher::count());
    }

    public function test_the_recurring_data_screen_renders_both_lists(): void
    {
        $admin = $this->admin();
        Teacher::create(['name' => 'Kelsang Panchen']);
        Venue::create(['name' => 'Rosario']);

        $this->actingAs($admin)->get('/admin/datos-recurrentes')->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('Admin/RecurringData/Index')
                ->where('teachers.0.name', 'Kelsang Panchen')
                ->where('venues.0.name', 'Rosario'),
        );
    }

    public function test_admin_can_add_and_delete_prices(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/datos-recurrentes/precios', ['name' => '$5.000 (Bono 4 clases $15.000)'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('prices', ['name' => '$5.000 (Bono 4 clases $15.000)']);

        // Repetido: rechazado.
        $this->actingAs($admin)->post('/admin/datos-recurrentes/precios', ['name' => '$5.000 (Bono 4 clases $15.000)'])
            ->assertSessionHasErrors('name');
        $this->assertSame(1, Price::count());

        $this->actingAs($admin)->get('/admin/datos-recurrentes')->assertInertia(
            fn (AssertableInertia $page) => $page->where('prices.0.name', '$5.000 (Bono 4 clases $15.000)'),
        );

        $price = Price::firstOrFail();
        $this->actingAs($admin)->delete("/admin/datos-recurrentes/precios/{$price->id}")->assertRedirect();
        $this->assertDatabaseMissing('prices', ['id' => $price->id]);

        // Sin sesión, nada.
        auth()->logout();
        $this->post('/admin/datos-recurrentes/precios', ['name' => 'Colado'])->assertRedirect('/login');
        $this->assertSame(0, Price::count());
    }

    public function test_the_class_info_price_suggests_the_recurring_prices_and_still_saves_free_text(): void
    {
        $this->seed(ContentSeeder::class);
        $admin = $this->admin();
        Price::create(['name' => '$6.000']);
        Price::create(['name' => 'Aporte voluntario']);

        $ficha = Section::whereHas('page', fn ($q) => $q->where('slug', 'clases-semanales'))
            ->where('key', 'clase-principal')->firstOrFail();

        $this->actingAs($admin)->get("/admin/sections/{$ficha->id}/edit")->assertInertia(
            fn (AssertableInertia $page) => $page->where('pools.prices', ['$6.000', 'Aporte voluntario']),
        );

        $this->actingAs($admin)->put("/admin/sections/{$ficha->id}", [
            'content' => [...$ficha->content, 'price' => 'Un precio que no está en la lista'],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('Un precio que no está en la lista', $ficha->fresh()->content['price']);
    }

    public function test_seeder_fills_the_prices_from_the_existing_class_cards(): void
    {
        $this->seed(ContentSeeder::class);
        $this->seed(DatosRecurrentesSeeder::class);

        $this->assertTrue(Price::where('name', '$5.000 (Bono 4 clases $15.000)')->exists());
        // El texto de relleno de la plantilla no es un precio.
        $this->assertFalse(Price::where('name', 'Precio o bono')->exists());

        $before = Price::count();
        $this->seed(DatosRecurrentesSeeder::class);
        $this->assertSame($before, Price::count());
    }
}
