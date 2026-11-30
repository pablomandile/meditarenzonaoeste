/**
 * Imprime /admin/manual a resources/manual/manual.pdf con Chromium: A4, marcadores
 * a partir de los títulos y "Página X de Y" en el pie. Lo que se oculta o corta de
 * página lo decide el @media print de resources/views/manual.blade.php.
 *
 *   npm run manual:pdf
 */
import { mkdirSync } from 'node:fs';
import { resolve } from 'node:path';
import { conSesion, ir, ROOT } from './sesion.mjs';

const OUT = resolve(ROOT, 'resources/manual/manual.pdf');
mkdirSync(resolve(ROOT, 'resources/manual'), { recursive: true });

/** El pie de cada hoja, con el nombre del sitio tal como lo muestra la portada (APP_NAME). */
const pie = (sitio) => `
    <div style="width:100%; padding:0 15mm; font:8px system-ui, sans-serif; color:#5b6672; display:flex; justify-content:space-between;">
        <span>Manual del panel · ${sitio}</span>
        <span>Página <span class="pageNumber"></span> de <span class="totalPages"></span></span>
    </div>`;

await conSesion(async (page) => {
    await ir(page, '/admin/manual');

    // En la página las capturas cargan a medida que se lee (loading="lazy"); para
    // imprimir hacen falta todas, o salen huecos en blanco.
    await page.evaluate(() => document.querySelectorAll('img[loading="lazy"]').forEach((img) => (img.loading = 'eager')));
    await page.waitForFunction(() => [...document.images].every((img) => img.complete && img.naturalWidth > 0));

    await page.emulateMedia({ media: 'print' });

    // innerHTML y no textContent: ya viene escapado para meterlo en el HTML del pie.
    const sitio = (await page.locator('.portada .marca').innerHTML()).trim();

    await page.pdf({
        path: OUT,
        format: 'A4',
        printBackground: true,
        outline: true,
        tagged: true,
        displayHeaderFooter: true,
        headerTemplate: '<span></span>',
        footerTemplate: pie(sitio),
        margin: { top: '16mm', right: '15mm', bottom: '18mm', left: '15mm' },
    });
});

console.log('PDF generado en resources/manual/manual.pdf');
