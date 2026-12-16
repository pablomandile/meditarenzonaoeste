<?php

namespace Tests\Feature;

use App\Models\Event;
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
            ->where('popup.event.id', $event->id));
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
}
