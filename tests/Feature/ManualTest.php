<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ManualController;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_reads_the_manual_its_captures_and_the_pdf(): void
    {
        $this->skipIfMissing(ManualController::dir('manual.pdf'));
        $this->skipIfMissing(ManualController::dir('capturas/paginas.jpg'));

        $this->get('/admin/manual')
            ->assertOk()
            ->assertSee('Manual del panel de administración')
            ->assertSee('noindex', false)
            ->assertDontSee('Volver al panel');
        $this->get('/admin/manual/pdf')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('/admin/manual/capturas/paginas.jpg')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_the_manual_stays_open_while_the_site_is_under_construction(): void
    {
        Setting::set('under_construction', '1');

        $this->get('/')->assertStatus(503);
        $this->get('/admin/manual')->assertOk();
    }

    public function test_opening_the_manual_does_not_open_the_panel(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/pages')->assertRedirect('/login');
        $this->get('/admin/settings')->assertRedirect('/login');
    }

    public function test_the_admin_sees_the_manual_with_its_index(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/manual')
            ->assertOk()
            ->assertSee('Manual del panel de administración')
            ->assertSee('Volver al panel')
            ->assertSee('href="#ajustes-estado"', false)
            ->assertSee('id="ajustes-estado"', false);
    }

    public function test_the_pdf_downloads_when_it_was_generated(): void
    {
        $this->skipIfMissing(ManualController::dir('manual.pdf'));

        $this->actingAs(User::factory()->create())
            ->get('/admin/manual/pdf')
            ->assertOk()
            ->assertDownload(ManualController::pdfName());
    }

    public function test_a_capture_is_served_only_by_its_exact_name(): void
    {
        $admin = User::factory()->create();

        $this->skipIfMissing(ManualController::dir('capturas/paginas.jpg'));
        $this->actingAs($admin)->get('/admin/manual/capturas/paginas.jpg')->assertOk();

        // Otro archivo, otra extensión o un intento de salir de la carpeta: 404.
        $this->actingAs($admin)->get('/admin/manual/capturas/no-existe.jpg')->assertNotFound();
        $this->actingAs($admin)->get('/admin/manual/capturas/paginas.png')->assertNotFound();
        $this->actingAs($admin)->get('/admin/manual/capturas/..%2F..%2F..%2F.env')->assertNotFound();
    }

    private function skipIfMissing(string $path): void
    {
        if (! is_file($path)) {
            $this->markTestSkipped("Falta {$path}: se genera con npm run manual.");
        }
    }
}
