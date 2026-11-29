<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El nombre debajo del ícono de la app instalada sale de «Nombre de la app» en
 * Ajustes del sitio. Antes estaba fijo en "Meditar ZN" y el clon de Zona Oeste
 * se instalaba con el nombre de Zona Norte.
 */
class AppNameTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_manifest_y_ios_usan_el_nombre_de_la_app(): void
    {
        Setting::set('site_name', 'Meditar en Zona Oeste');
        Setting::set('app_name', 'Meditar ZO');

        $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertJsonPath('name', 'Meditar en Zona Oeste')
            ->assertJsonPath('short_name', 'Meditar ZO');

        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="apple-mobile-web-app-title" content="Meditar ZO">', $html);
        $this->assertStringNotContainsString('Meditar ZN', $html);
    }

    public function test_sin_nombre_de_la_app_usa_el_del_sitio(): void
    {
        Setting::set('site_name', 'Meditar en Zona Oeste');

        $this->get('/manifest.webmanifest')->assertJsonPath('short_name', 'Meditar en Zona Oeste');
    }

    public function test_se_guarda_desde_ajustes(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/settings', ['app_name' => 'Meditar ZO'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Meditar ZO', Setting::get('app_name'));
    }
}
