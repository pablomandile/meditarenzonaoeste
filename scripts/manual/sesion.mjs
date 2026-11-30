/**
 * Ayudante común de los scripts del manual: abre Chromium con una sesión del panel.
 *
 * No pide la contraseña de nadie: crea un usuario descartable en la base LOCAL con
 * una clave al azar, entra con él y lo borra al terminar (aunque el script falle).
 * Por eso se niega a correr contra otra cosa que no sea el sitio local.
 */
import { execFileSync } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

export const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '../..');

const ENV = readFileSync(resolve(ROOT, '.env'), 'utf8');

/** El sitio local de esta copia (Zona Norte, Zona Oeste…): el APP_URL del .env. */
const appUrl = ENV.match(/^APP_URL=["']?([^"'\s]+)/m)?.[1];
export const BASE = (process.env.MANUAL_URL ?? appUrl ?? 'http://localhost').replace(/\/$/, '');

const EMAIL = 'manual-capturas@local.test';

function verificarEntornoLocal() {
    const host = new URL(BASE).hostname;

    if (!(host.endsWith('.test') || host === 'localhost' || host === '127.0.0.1')) {
        throw new Error(`El manual se genera sólo contra el sitio local, no contra ${host}.`);
    }

    if (!/^APP_ENV=local\s*$/m.test(ENV)) {
        throw new Error('El .env no es APP_ENV=local: no se crea el usuario descartable.');
    }
}

function tinker(code) {
    execFileSync('php', ['artisan', 'tinker', '--execute', code], { cwd: ROOT, stdio: 'pipe' });
}

/**
 * Corre `fn(page)` con la sesión iniciada. Viewport de escritorio, tema claro y sin
 * service worker, para que las capturas salgan siempre iguales.
 */
export async function conSesion(fn, { viewport = { width: 1280, height: 860 } } = {}) {
    verificarEntornoLocal();

    const password = randomBytes(18).toString('base64url');
    tinker(
        `$u = App\\Models\\User::firstOrNew(['email' => '${EMAIL}']);` +
            `$u->forceFill(['name' => 'Administración', 'password' => Illuminate\\Support\\Facades\\Hash::make('${password}'), 'email_verified_at' => now()])->save();`,
    );

    let browser;

    try {
        browser = await chromium.launch();
        const context = await browser.newContext({ viewport, colorScheme: 'light', locale: 'es-AR', serviceWorkers: 'block' });
        const page = await context.newPage();

        await page.goto(`${BASE}/login`);
        await page.fill('#email', EMAIL);
        await page.fill('#password', password);
        await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.click('button[type="submit"]')]);

        await fn(page);
    } finally {
        await browser?.close();
        tinker(`App\\Models\\User::where('email', '${EMAIL}')->delete();`);
    }
}

/**
 * Navega y espera a que la página termine de cargar. Las imágenes con
 * loading="lazy" fuera de pantalla no cargan nunca (la Galería), así que esas no
 * se esperan: las que están a la vista ya las cubre networkidle.
 */
export async function ir(page, path) {
    await page.goto(`${BASE}${path}`, { waitUntil: 'networkidle' });
    await page.waitForFunction(() => [...document.images].filter((img) => img.loading !== 'lazy').every((img) => img.complete));
}
