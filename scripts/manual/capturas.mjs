/**
 * Saca las capturas del manual (resources/manual/capturas/*.jpg) recorriendo el panel
 * local. SÓLO NAVEGA: no toca ningún botón de guardar, enviar ni eliminar. En
 * Newsletter, menos que en ningún lado.
 *
 *   npm run manual:capturas
 *
 * Los nombres tienen que coincidir con los <x-manual-figura archivo="..."> de
 * resources/views/manual.blade.php.
 */
import { mkdirSync } from 'node:fs';
import { resolve } from 'node:path';
import { conSesion, ir, ROOT } from './sesion.mjs';

const OUT = resolve(ROOT, 'resources/manual/capturas');
mkdirSync(OUT, { recursive: true });

const hechas = [];

async function guardar(target, nombre, opciones = {}) {
    await target.screenshot({ path: resolve(OUT, `${nombre}.jpg`), type: 'jpeg', quality: 82, ...opciones });
    hechas.push(nombre);
}

/** La pantalla tal como se ve al entrar. */
async function pantalla(page, path, nombre, opciones = {}) {
    await ir(page, path);
    await guardar(page, nombre, opciones);
}

/** Un bloque del panel (los recuadros con la franja de título), recortado. */
function bloque(page, titulo) {
    return page.locator('section.admin-section', { has: page.locator('h2', { hasText: titulo }) }).first();
}

/** Lleva el bloque al borde de arriba y captura lo que entra en pantalla. */
async function desdeBloque(page, titulo, nombre) {
    await bloque(page, titulo).evaluate((el) => el.scrollIntoView({ block: 'start' }));
    await page.waitForTimeout(200);
    await guardar(page, nombre);
}

/** El href del primer enlace que cumpla el selector, o null si no hay. */
async function primerHref(page, selector) {
    const link = page.locator(selector).first();
    return (await link.count()) ? link.getAttribute('href') : null;
}

await conSesion(async (page) => {
    // Páginas
    await pantalla(page, '/admin/pages', 'paginas');

    const clases = page.locator('a[href^="/admin/pages/"]', { hasText: 'Clases semanales' }).first();
    const paginaHref = (await clases.count()) ? await clases.getAttribute('href') : await primerHref(page, 'a[href^="/admin/pages/"] >> nth=2');

    if (paginaHref) {
        await ir(page, paginaHref);
        await guardar(bloque(page, 'Datos de la página'), 'pagina-datos');
        await desdeBloque(page, 'Secciones de la página', 'pagina-secciones');

        // El manual explica la ficha de clase: se busca la fila de ese tipo.
        const seccionHref = await page.evaluate(() => {
            for (const a of document.querySelectorAll('a[href^="/admin/sections/"][href$="/edit"]')) {
                if (a.closest('div[class*="lg:flex-row"]')?.textContent.includes('Información de clase')) return a.getAttribute('href');
            }
            return document.querySelector('a[href^="/admin/sections/"][href$="/edit"]')?.getAttribute('href') ?? null;
        });
        if (seccionHref) await pantalla(page, seccionHref, 'seccion-editar');
    }

    // Eventos y plantilla
    await pantalla(page, '/admin/events', 'eventos');
    await pantalla(page, '/admin/events/create', 'evento-form', { fullPage: true });
    await pantalla(page, '/admin/landing-eventos/plantilla', 'plantilla-landing');

    // El resto del menú
    await pantalla(page, '/admin/calendar', 'calendario');
    await pantalla(page, '/admin/gallery', 'galeria');

    await pantalla(page, '/admin/newsletters', 'newsletter');
    const newsletterHref = await primerHref(page, 'a[href^="/admin/newsletters/"][href$="/edit"]');
    if (newsletterHref) await pantalla(page, newsletterHref, 'newsletter-editar', { fullPage: true });

    await pantalla(page, '/admin/faqs', 'faqs');
    // Con una ficha elegida, que es lo que hay que explicar. Se elige y no se guarda.
    await ir(page, '/admin/popup');
    await page.getByRole('button', { name: /^Clase, curso o retiro/ }).click();
    const fichas = page.locator('#popup_class');
    if ((await fichas.locator('option').count()) > 1) await fichas.selectOption({ index: 1 });
    await guardar(page, 'popup', { fullPage: true });
    await pantalla(page, '/admin/datos-recurrentes', 'datos-recurrentes');
    await pantalla(page, '/admin/tutorials', 'tutoriales');

    // Ajustes del sitio: un recorte por bloque.
    await ir(page, '/admin/settings');
    // Las capturas van a un repo público: las cuentas con acceso al panel se tapan con
    // ejemplos. Sólo cambia lo que se ve en este navegador; no se guarda nada.
    await page.locator('#google_allowed_emails').evaluate((el) => (el.value = 'maestra@ejemplo.com\nsecretaria@ejemplo.com'));
    const ajustes = {
        'ajustes-contacto': 'Datos de contacto y logo',
        'ajustes-fuente': 'Fuente de los títulos',
        'ajustes-fichas': 'Descripción de las fichas de clase',
        'ajustes-terminadas': 'Fichas terminadas',
        'ajustes-pie': 'Pie de página',
        'ajustes-google': 'Acceso con Google',
        'ajustes-newsletter': 'Newsletter',
        'ajustes-estado': 'Estado del sitio',
    };
    for (const [nombre, titulo] of Object.entries(ajustes)) {
        await guardar(bloque(page, titulo), nombre);
    }
});

console.log(`${hechas.length} capturas en resources/manual/capturas: ${hechas.join(', ')}`);
