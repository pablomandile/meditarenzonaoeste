@php
    /*
     * El índice: se dibuja dos veces con la misma lista, en la columna fija de la
     * pantalla y como página propia en el PDF. Cada id es el ancla de su <section>.
     */
    $indice = [
        ['primeros-pasos', 'Primeros pasos', [
            ['entrar', 'Entrar al panel'],
            ['menu', 'El menú lateral'],
            ['guardar', 'Guardar, ocultar y eliminar'],
        ]],
        ['paginas', 'Páginas', [
            ['paginas-listado', 'El listado de páginas'],
            ['paginas-datos', 'Datos de la página'],
            ['paginas-secciones', 'Las secciones de una página'],
        ]],
        ['secciones', 'Editar una sección', [
            ['secciones-tipos', 'Los tipos de sección'],
            ['secciones-tarjetas', 'Las mismas tarjetas en varias páginas'],
            ['secciones-imagenes', 'Imágenes'],
            ['secciones-fichas', 'Fichas de clase'],
        ]],
        ['eventos', 'Eventos', [
            ['eventos-listado', 'El listado de eventos'],
            ['eventos-formulario', 'Crear o editar un evento'],
            ['eventos-landing', 'El evento y su landing'],
        ]],
        ['plantilla', 'Plantilla de landing', []],
        ['calendario', 'Calendario', []],
        ['galeria', 'Galería', []],
        ['newsletter', 'Newsletter', [
            ['newsletter-listado', 'Los envíos'],
            ['newsletter-armar', 'Armar un envío'],
            ['newsletter-enviar', 'Probar, programar y enviar'],
        ]],
        ['faqs', 'Preguntas frecuentes', []],
        ['popup', 'Mensaje Pop-up', []],
        ['datos-recurrentes', 'Datos recurrentes', []],
        ['ajustes', 'Ajustes del sitio', [
            ['ajustes-contacto', 'Datos de contacto y logo'],
            ['ajustes-fuente', 'Fuente de los títulos'],
            ['ajustes-fichas', 'Descripción de las fichas'],
            ['ajustes-terminadas', 'Fichas terminadas'],
            ['ajustes-pie', 'Pie de página'],
            ['ajustes-google', 'Acceso con Google'],
            ['ajustes-newsletter', 'Newsletter'],
            ['ajustes-estado', 'Estado del sitio'],
        ]],
        ['tutoriales', 'Tutoriales', []],
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Manual del panel · {{ $siteName }}</title>
    <link rel="icon" href="/favicon.ico">
    <style>
        :root {
            --texto: #1f2933;
            --suave: #5b6672;
            --borde: #dfe5ea;
            --fondo: #ffffff;
            --fondo-alt: #f4f8fb;
            --acento: #1f7fb3;
            --acento-claro: #e6f2f9;
            --aviso: #8a5a00;
            --aviso-fondo: #fff6e0;
            --aviso-borde: #f0d48a;
            --peligro: #a8231b;
            --peligro-fondo: #fdecea;
            --peligro-borde: #f2b8b3;
        }

        * { box-sizing: border-box; }


        body {
            margin: 0;
            background: var(--fondo);
            color: var(--texto);
            font: 16px/1.6 system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        a { color: var(--acento); }

        .layout {
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            min-height: 100vh;
        }

        /* --- Índice lateral --- */
        .indice {
            position: sticky;
            top: 0;
            align-self: start;
            max-height: 100vh;
            overflow-y: auto;
            padding: 24px 20px;
            border-right: 1px solid var(--borde);
            background: var(--fondo-alt);
            font-size: 14px;
        }

        .indice summary {
            cursor: pointer;
            font-weight: 600;
            list-style: none;
        }

        .indice summary::-webkit-details-marker { display: none; }

        .indice ol { margin: 0; padding: 0; list-style: none; }
        .indice > details > ol { margin-top: 12px; }
        .indice li { margin: 2px 0; }
        .indice li ol { margin: 2px 0 8px 12px; }
        .indice a { display: block; padding: 3px 8px; border-radius: 6px; color: var(--texto); text-decoration: none; }
        .indice li ol a { color: var(--suave); }
        .indice a:hover { background: var(--acento-claro); color: var(--acento); }

        /* --- Contenido --- */
        main {
            width: 100%;
            max-width: 860px;
            padding: 24px 40px 80px;
        }

        .barra {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 32px;
            font-size: 14px;
        }

        .boton {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border: 1px solid var(--acento);
            border-radius: 8px;
            background: var(--acento);
            color: #fff;
            font-weight: 600;
            text-decoration: none;
        }

        .boton--secundario { background: transparent; color: var(--acento); }

        .portada { padding: 8px 0 24px; border-bottom: 1px solid var(--borde); margin-bottom: 24px; }
        .portada p { margin: 0; color: var(--suave); }
        .portada .marca { font-size: 14px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--acento); }
        .portada h1 { margin: 6px 0 10px; font-size: 36px; line-height: 1.15; }

        h2 { margin: 56px 0 12px; padding-bottom: 8px; border-bottom: 2px solid var(--acento-claro); font-size: 28px; line-height: 1.25; }
        h3 { margin: 32px 0 8px; font-size: 20px; }
        h4 { margin: 20px 0 6px; font-size: 16px; }
        h2, h3, h4 { scroll-margin-top: 16px; }

        p, ul, ol { margin: 0 0 12px; }
        li { margin: 4px 0; }

        .boton-ui {
            display: inline-block;
            padding: 0 6px;
            border: 1px solid var(--borde);
            border-radius: 4px;
            background: var(--fondo-alt);
            font-size: .92em;
            font-weight: 600;
            white-space: nowrap;
        }

        .nota, .aviso, .peligro {
            margin: 16px 0;
            padding: 12px 16px;
            border: 1px solid;
            border-radius: 8px;
            break-inside: avoid;
        }

        .nota { border-color: #b9dcef; background: var(--acento-claro); }
        .aviso { border-color: var(--aviso-borde); background: var(--aviso-fondo); color: var(--aviso); }
        .peligro { border-color: var(--peligro-borde); background: var(--peligro-fondo); color: var(--peligro); }
        .nota > :last-child, .aviso > :last-child, .peligro > :last-child { margin-bottom: 0; }

        figure { margin: 20px 0 24px; break-inside: avoid; }
        figure img { display: block; max-width: 100%; height: auto; border: 1px solid var(--borde); border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        figcaption { margin-top: 6px; color: var(--suave); font-size: 14px; }

        table { width: 100%; margin: 12px 0 20px; border-collapse: collapse; font-size: 15px; }
        th, td { padding: 8px 10px; border-bottom: 1px solid var(--borde); text-align: left; vertical-align: top; }
        th { background: var(--fondo-alt); font-weight: 600; }
        tr { break-inside: avoid; }

        .indice-impreso { display: none; }

        /* --- Celular: el índice pasa arriba y se despliega al tocarlo --- */
        @media (max-width: 900px) {
            .layout { display: block; }
            .indice {
                position: static;
                max-height: none;
                border-right: 0;
                border-bottom: 1px solid var(--borde);
                padding: 12px 16px;
            }
            .indice summary::after { content: " ▾"; color: var(--suave); }
            .indice details[open] summary::after { content: " ▴"; }
            main { padding: 20px 16px 64px; }
            .portada h1 { font-size: 28px; }
            h2 { font-size: 24px; }
            table, thead, tbody, tr, th, td { display: block; }
            thead { display: none; }
            tr { padding: 8px 0; border-bottom: 1px solid var(--borde); }
            td { padding: 2px 0; border: 0; }
            td:first-child { font-weight: 600; }
        }

        @media (min-width: 901px) {
            .indice summary { pointer-events: none; }
        }

        /* --- PDF / impresión --- */
        @page { size: A4; margin: 16mm 15mm 18mm; }

        @media print {
            body { font-size: 11.5pt; line-height: 1.5; }
            .layout { display: block; }
            .indice, .barra { display: none; }
            main { max-width: none; padding: 0; }
            a { color: inherit; text-decoration: none; }

            .portada {
                display: flex;
                flex-direction: column;
                justify-content: center;
                min-height: 240mm;
                border: 0;
                break-after: page;
            }
            .portada h1 { font-size: 34pt; }

            .indice-impreso { display: block; break-after: page; }
            .indice-impreso h2 { break-before: auto; margin-top: 0; }
            .indice-impreso ol { padding-left: 30px; }
            .indice-impreso > ol > li { margin: 6px 0; font-weight: 600; }
            .indice-impreso li ol { font-weight: 400; }

            .capitulo { break-before: page; }
            /*
             * Ojo: con margin-top: 0 Chromium duplica el título en los marcadores del
             * PDF ("Primeros pasosPrimeros pasos"). Un margen mínimo lo evita.
             */
            h2 { margin-top: 2mm; font-size: 22pt; }
            h3 { font-size: 15pt; }
            h2, h3, h4 { break-after: avoid; }
            /* Una captura alta (ej. el pie de página) se achica para entrar en una hoja. */
            figure img { box-shadow: none; max-height: 220mm; width: auto; }
            figure { margin: 12px 0 16px; }
        }
    </style>
</head>
<body>
<div class="layout">
    <aside class="indice">
        <details id="indice-desplegable" open>
            <summary>Índice</summary>
            <ol>
                @foreach ($indice as [$id, $titulo, $hijos])
                    <li>
                        <a href="#{{ $id }}">{{ $titulo }}</a>
                        @if ($hijos)
                            <ol>
                                @foreach ($hijos as [$hid, $htitulo])
                                    <li><a href="#{{ $hid }}">{{ $htitulo }}</a></li>
                                @endforeach
                            </ol>
                        @endif
                    </li>
                @endforeach
            </ol>
        </details>
    </aside>

    <main>
        <div class="barra">
            @auth
                <a href="{{ route('admin.pages.index') }}" class="boton boton--secundario">← Volver al panel</a>
            @endauth
            @if ($hasPdf)
                <a href="{{ route('admin.manual.pdf') }}" class="boton">Descargar PDF</a>
            @endif
        </div>

        <header class="portada">
            <p class="marca">{{ $siteName }}</p>
            <h1>Manual del panel de administración</h1>
            <p>Cómo cargar y mantener el contenido del sitio, sección por sección.</p>
            <p>Actualizado el {{ $updatedAt }}.</p>
        </header>

        <nav class="indice-impreso" aria-hidden="true">
            <h2>Índice</h2>
            <ol>
                @foreach ($indice as [$id, $titulo, $hijos])
                    <li>
                        <a href="#{{ $id }}">{{ $titulo }}</a>
                        @if ($hijos)
                            <ol>
                                @foreach ($hijos as [$hid, $htitulo])
                                    <li><a href="#{{ $hid }}">{{ $htitulo }}</a></li>
                                @endforeach
                            </ol>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="primeros-pasos">Primeros pasos</h2>
            <p>
                El panel es la parte privada del sitio desde donde se carga todo lo que ven las visitas: las páginas, las clases, los
                eventos, el newsletter y los datos de contacto. Lo que cambiás acá se ve en el sitio al instante, sin pasos intermedios.
            </p>

            <h3 id="entrar">Entrar al panel</h3>
            <ol>
                <li>Abrí el sitio en el navegador y agregale <strong>/login</strong> al final de la dirección.</li>
                <li>Escribí tu email y tu contraseña, o tocá <span class="boton-ui">Continuar con Google</span> si tu cuenta de Google está habilitada.</li>
                <li>Al entrar llegás a la lista de <strong>Páginas</strong>.</li>
            </ol>
            <p>
                En el celular podés instalar el panel como una app: desde el menú lateral, con <span class="boton-ui">Instalar app</span>
                (aparece sólo si tu navegador lo permite y todavía no está instalada).
            </p>

            <h3 id="menu">El menú lateral</h3>
            <p>A la izquierda (en el celular, con el botón de menú arriba) están todas las secciones del panel:</p>
            <table>
                <thead><tr><th>Ítem</th><th>Para qué sirve</th></tr></thead>
                <tbody>
                    <tr><td>Páginas</td><td>Las páginas del sitio y las secciones que tiene cada una.</td></tr>
                    <tr><td>Eventos</td><td>Los eventos especiales: retiros, charlas, celebraciones.</td></tr>
                    <tr><td>Plantilla de landing</td><td>El molde de la página propia que recibe cada evento nuevo.</td></tr>
                    <tr><td>Calendario</td><td>Qué clases y eventos aparecen en el calendario del sitio.</td></tr>
                    <tr><td>Galería</td><td>Todas las imágenes subidas al sitio.</td></tr>
                    <tr><td>Newsletter</td><td>Los correos semanales y mensuales a los suscriptores.</td></tr>
                    <tr><td>Preguntas frecuentes</td><td>Las preguntas y respuestas que se muestran en las páginas.</td></tr>
                    <tr><td>Mensaje Pop-up</td><td>La ventana que aparece al entrar a la portada.</td></tr>
                    <tr><td>Datos recurrentes</td><td>Maestr@s, lugares y precios que se eligen en las fichas de clase.</td></tr>
                    <tr><td>Ajustes del sitio</td><td>Contacto, logo, tipografía, pie de página, accesos y estado del sitio.</td></tr>
                    <tr><td>Ayuda</td><td>Los tutoriales en video y este manual.</td></tr>
                </tbody>
            </table>
            <p>Abajo de todo, <span class="boton-ui">Ver sitio</span> abre el sitio público y tu nombre da acceso a tu perfil y a cerrar sesión.</p>

            <h3 id="guardar">Guardar, ocultar y eliminar</h3>
            <ul>
                <li><strong>Guardar:</strong> los formularios largos tienen un botón <span class="boton-ui">Guardar cambios</span>. Hasta que no lo tocás, nada cambia en el sitio. Los botones de mostrar/ocultar y de ordenar con flechas guardan solos.</li>
                <li><strong>Ocultar</strong> (ícono del ojo): lo saca del sitio pero lo conserva en el panel, listo para volver a mostrarlo. Es la opción segura cuando algo no tiene que verse por un tiempo.</li>
                <li><strong>Eliminar</strong> (ícono del tacho, en rojo): lo borra para siempre. Siempre pide confirmación.</li>
            </ul>
            <p>Después de cada acción aparece un aviso breve abajo a la derecha que confirma que salió bien (en verde) o explica qué faltó (en rojo).</p>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="paginas">Páginas</h2>
            <p>Cada página del sitio (Inicio, Clases semanales, Cursos y Retiros, Gratis, etc.) está armada con <strong>secciones</strong> apiladas: una portada, un bloque de texto, unas fichas de clase, un mapa. Desde Páginas elegís cuál editar.</p>

            <h3 id="paginas-listado">El listado de páginas</h3>
            <x-manual-figura archivo="paginas" pie="El listado de páginas, con las flechas para ordenarlas y el ojo para ocultarlas." />
            <ul>
                <li><strong>Flechas ↑ ↓:</strong> cambian el orden de la página en el menú del sitio. La página de inicio va siempre primera, como «Inicio».</li>
                <li><span class="boton-ui">Visible</span> / <span class="boton-ui">Oculta</span>: una página oculta sale del menú y su dirección deja de funcionar para las visitas.</li>
                <li><strong>Flecha que sale del cuadro:</strong> abre la página en el sitio, en otra pestaña.</li>
                <li>Tocá el nombre de la página para editarla.</li>
            </ul>
            <p>Debajo de cada nombre se ve su dirección, cuántas secciones tiene y, si corresponde, la leyenda «fuera del menú».</p>

            <h3 id="paginas-datos">Datos de la página</h3>
            <x-manual-figura archivo="pagina-datos" pie="Título, nombre en el menú y descripción para buscadores, con la vista previa de cómo se ve en Google." />
            <ul>
                <li><strong>Título de la página:</strong> el que se ve en la pestaña del navegador y como título en Google.</li>
                <li><strong>Nombre en el menú:</strong> cómo aparece la página en el menú del sitio. Si lo dejás vacío, la página sale del menú pero su dirección sigue funcionando (sirve para páginas a las que se llega sólo por un enlace).</li>
                <li><strong>Descripción para buscadores:</strong> el texto que aparece debajo del título en Google y al compartir el enlace por WhatsApp. Un contador te avisa cuando pasás el largo recomendado; de ahí en adelante los buscadores lo cortan.</li>
            </ul>
            <p>La <strong>vista previa</strong> muestra cómo se va a ver el resultado. Tocá <span class="boton-ui">Guardar cambios</span> para aplicarlo.</p>
            <div class="nota"><p>La dirección de la página (por ejemplo <em>/gratis</em>) no se puede cambiar desde el panel: cambiarla rompería los enlaces que ya circulan.</p></div>

            <h3 id="paginas-secciones">Las secciones de una página</h3>
            <x-manual-figura archivo="pagina-secciones" pie="Las secciones de una página, en el orden en que aparecen en el sitio." />
            <p>Las secciones están en el mismo orden en que se ven en el sitio, de arriba hacia abajo. Para cada una podés:</p>
            <ul>
                <li><strong>Flechas ↑ ↓:</strong> subirla o bajarla.</li>
                <li><span class="boton-ui">Visible</span> / <span class="boton-ui">Oculta</span>: mostrarla u ocultarla sin perder su contenido.</li>
                <li><span class="boton-ui">Clonar</span>: crear una copia justo debajo. Es la forma más rápida de agregar, por ejemplo, una ficha de clase nueva parecida a otra.</li>
                <li><span class="boton-ui">Editar</span>: abrir su formulario (ver el capítulo siguiente).</li>
                <li><span class="boton-ui">Eliminar</span>: borrarla para siempre.</li>
            </ul>
            <p>Arriba a la derecha, <span class="boton-ui">Ver página</span> abre la página en el sitio para controlar cómo quedó.</p>
            <div class="nota">
                <p><strong>Plantilla (con candado):</strong> algunas páginas tienen una sección marcada como «Plantilla». Es un molde que está siempre oculto y no se puede borrar: se clona para crear secciones nuevas con la estructura ya armada.</p>
                <p><strong>Maestro principal:</strong> en Clases semanales y en Cursos y Retiros, la sección que presenta a quien enseña figura siempre con este nombre en el listado. En el sitio se ve el nombre de la persona. Para cambiarla, tocá <span class="boton-ui">Editar</span> y elegí otro maestr@ de <a href="#datos-recurrentes">Datos recurrentes</a>, o escribí ahí mismo el nombre, el texto y la imagen.</p>
                <p><strong>Fichas gratuitas de otras páginas:</strong> en la página Gratis hay una sección que se arma sola con las fichas de Clases semanales y Cursos y Retiros que tienen tildado «Gratuito». No se edita: para cambiarla, editá esas fichas en su página.</p>
            </div>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="secciones">Editar una sección</h2>
            <p>
                Al tocar <span class="boton-ui">Editar</span> en una sección se abre su formulario. Los campos cambian según el tipo de sección,
                pero el funcionamiento es siempre el mismo: completás lo que haga falta y tocás <span class="boton-ui">Guardar cambios</span>.
                <span class="boton-ui">Volver</span> regresa a la página sin guardar.
            </p>
            <x-manual-figura archivo="seccion-editar" pie="El principio del formulario de una ficha de clase. Sigue con los bloques Horario, fechas y lugar; Botón; Imagen; y Otros." />

            <h3 id="secciones-tipos">Los tipos de sección</h3>
            <table>
                <thead><tr><th>Tipo</th><th>Qué muestra</th></tr></thead>
                <tbody>
                    <tr><td>Portada (hero)</td><td>Una imagen grande con título y subtítulo, al principio de la página.</td></tr>
                    <tr><td>Encabezado de página</td><td>La banda de color con el título y una introducción. Se elige fondo naranja o celeste.</td></tr>
                    <tr><td>Bloque de texto</td><td>Título, texto, una imagen opcional a un costado y enlaces.</td></tr>
                    <tr><td>Texto con imagen</td><td>Texto e imagen lado a lado, con un enlace. Puede tomar la descripción y la foto de un maestr@ de Datos recurrentes.</td></tr>
                    <tr><td>Maestro / persona</td><td>La presentación de una persona: foto, nombre, cargo y biografía. Si elegís un maestr@ de Datos recurrentes, se usan su nombre, su foto y su descripción.</td></tr>
                    <tr><td>Información de clase</td><td>La ficha de una clase, curso o retiro (ver más abajo).</td></tr>
                    <tr><td>Grilla de tarjetas</td><td>Tarjetas con imagen, título, texto y enlace, en columnas. Pueden salir de otra página (ver <a href="#secciones-tarjetas">Las mismas tarjetas en varias páginas</a>).</td></tr>
                    <tr><td>Lista de ítems</td><td>Un título, una introducción y una lista.</td></tr>
                    <tr><td>Galería de imágenes</td><td>Un conjunto de fotos.</td></tr>
                    <tr><td>Imagen destacada</td><td>Una imagen sola con título y texto al pie.</td></tr>
                    <tr><td>Planes / Abonos</td><td>Tarjetas de precios con una nota y un botón.</td></tr>
                    <tr><td>Reseñas</td><td>Comentarios de personas que participaron.</td></tr>
                    <tr><td>Preguntas frecuentes</td><td>Las preguntas que elijas de la lista de Preguntas frecuentes.</td></tr>
                    <tr><td>Eventos destacados (home)</td><td>Los eventos marcados para el inicio. Se elige sólo el título.</td></tr>
                    <tr><td>Listado de eventos</td><td>Todos los eventos visibles, con un texto para cuando no hay ninguno. En Clases semanales y en Cursos y Retiros, sólo los que tengan tildada esa página.</td></tr>
                    <tr><td>Calendario mensual</td><td>El calendario con las clases y eventos (ver <a href="#calendario">Calendario</a>).</td></tr>
                    <tr><td>Mapa (Google Maps)</td><td>Un mapa a partir de una dirección.</td></tr>
                    <tr><td>Landing · …</td><td>Las secciones de las páginas de evento (ver <a href="#plantilla">Plantilla de landing</a>).</td></tr>
                </tbody>
            </table>
            <p>Algunos campos de uso común:</p>
            <ul>
                <li><strong>Textos largos:</strong> dejá una línea en blanco para separar párrafos.</li>
                <li><strong>Enlaces y botones:</strong> se completan con el texto que se lee y la dirección completa (empezando con <em>https://</em>).</li>
                <li><strong>Listas repetibles</strong> (tarjetas, ítems, planes, reseñas): con los botones del propio campo agregás, quitás y reordenás filas.</li>
            </ul>

            <h3 id="secciones-tarjetas">Las mismas tarjetas en varias páginas</h3>
            <p>Una <strong>Grilla de tarjetas</strong> puede mostrar las de otra página, para cargarlas una sola vez. En su formulario, <strong>De dónde salen las tarjetas</strong> tiene dos opciones:</p>
            <ul>
                <li><strong>Usar las de: …</strong> muestra las tarjetas de la página elegida y las sigue: si cambian allá, cambian acá. El título es propio de cada página.</li>
                <li><strong>Cargarlas acá:</strong> la sección vuelve a mostrar sus propias tarjetas, que quedan guardadas aunque no se usen.</li>
            </ul>
            <div class="nota"><p><strong>Eventos Nacionales e Internacionales</strong> funciona así: se carga en la página de inicio, y Cursos y Retiros y Eventos especiales muestran las mismas tarjetas. Al editarla en el inicio, el formulario avisa en qué otras páginas aparece. Para eliminarla, primero hay que elegir «Cargarlas acá» en esas páginas.</p></div>

            <h3 id="secciones-imagenes">Imágenes</h3>
            <p>Los campos de imagen tienen tres botones:</p>
            <ul>
                <li><span class="boton-ui">Subir imagen</span> (o <span class="boton-ui">Reemplazar</span>): elegís un archivo de tu computadora o celular. JPG, PNG o WebP, hasta 4 MB.</li>
                <li><span class="boton-ui">Elegir de galería</span>: reutilizás una imagen que ya está en el sitio, sin volver a subirla.</li>
                <li><span class="boton-ui">Quitar</span>: deja la sección sin imagen.</li>
            </ul>
            <p>La imagen nueva se aplica al tocar <span class="boton-ui">Guardar cambios</span>.</p>

            <h3 id="secciones-fichas">Fichas de clase</h3>
            <p>La <strong>Información de clase</strong> es la sección más completa: es la ficha de cada clase semanal, curso o retiro. Sus campos están en cinco bloques.</p>

            <h4>Contenido</h4>
            <ul>
                <li><strong>Título</strong> y <strong>Descripción</strong> de la clase.</li>
                <li><strong>Maestr@:</strong> elegilo de la lista (sale de <a href="#datos-recurrentes">Datos recurrentes</a>) o escribilo. Si son varios, van separados por coma. En el sitio, al tocar el nombre se ve su descripción y su foto.</li>
                <li><strong>Si la descripción no entra junto al afiche:</strong> en la computadora, una descripción larga puede no entrar al lado de la imagen. Podés elegir que se corte con «más…», que se desplace dentro de la ficha, o que vaya en el dorso del afiche, que se da vuelta. Si en <a href="#ajustes-fichas">Ajustes del sitio</a> hay un modo elegido para todas, ese manda.</li>
            </ul>

            <h4>Horario, fechas y lugar</h4>
            <ul>
                <li><strong>Fechas para el calendario:</strong> los días y horarios de la clase. Con esto la ficha aparece en el calendario y el horario se escribe solo.</li>
                <li><strong>Horario:</strong> opcional. Dejalo vacío para que se arme solo con las fechas; escribí algo sólo si querés otro texto.</li>
                <li><strong>Lugar</strong> y <strong>Precio:</strong> elegilos de Datos recurrentes o escribilos.</li>
                <li><strong>Gratuito:</strong> tildado, la ficha aparece también en la página Gratis. Si no escribiste un precio, se publica «Gratuito».</li>
            </ul>

            <h4>Botón</h4>
            <p>El texto y la dirección del botón de la ficha (por ejemplo «Inscripción aquí» y el enlace al formulario). Cuando pasa la última fecha, el botón se apaga solo.</p>

            <h4>Imagen</h4>
            <ul>
                <li><strong>Imagen:</strong> el afiche de la clase.</li>
                <li><strong>Filtro de color cuando ya pasó la fecha:</strong> activado (lo normal), el afiche se tiñe al terminar para que se distinga de lo que sigue vigente. El color se elige en <a href="#ajustes-terminadas">Ajustes del sitio</a>.</li>
                <li><strong>Pastilla «Evento finalizado»:</strong> una etiqueta sobre la imagen cuando ya pasó la fecha. Se puede apagar por separado del filtro.</li>
            </ul>

            <h4>Otros</h4>
            <ul>
                <li><strong>Clases del ciclo:</strong> el detalle de los encuentros, si la clase es un ciclo.</li>
                <li><strong>Ancla para enlazar:</strong> una palabra corta, sin espacios ni acentos (por ejemplo <em>budismo-moderno</em>), para armar un enlace que lleve directo a esta ficha: <em>/clases-semanales#budismo-moderno</em>.</li>
            </ul>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="eventos">Eventos</h2>
            <p>Los eventos especiales (retiros, charlas, celebraciones) se muestran en la página Eventos especiales y, si lo elegís en cada uno, también en el inicio, en Clases semanales y en Cursos y Retiros.</p>

            <h3 id="eventos-listado">El listado de eventos</h3>
            <x-manual-figura archivo="eventos" pie="El listado de eventos con sus botones." />
            <p>Cada evento muestra su afiche, su título, su fecha y en qué otras páginas sale («También en: …»). A la derecha:</p>
            <ul>
                <li><strong>Casita:</strong> lo muestra en la página de inicio (se pinta de celeste) o lo quita. Clases y Cursos se eligen en el formulario del evento.</li>
                <li><strong>Ojo:</strong> lo muestra u oculta en el sitio.</li>
                <li><strong>Ícono de plantilla:</strong> sólo en los eventos con «Link interno», abre su landing para editarla.</li>
                <li><strong>Lápiz:</strong> edita el evento. <strong>Tacho:</strong> lo elimina.</li>
            </ul>
            <p>Arriba están <span class="boton-ui">Nuevo evento</span>, el acceso a la <a href="#plantilla">Plantilla de landing</a> y su vista previa.</p>

            <h3 id="eventos-formulario">Crear o editar un evento</h3>
            <x-manual-figura archivo="evento-form" pie="El formulario de un evento." />
            <h4>Datos del evento</h4>
            <p>El <strong>título</strong> (obligatorio) y la <strong>descripción</strong>.</p>
            <h4>Fecha, horario y lugar</h4>
            <ul>
                <li><strong>Fecha de inicio:</strong> ordena los eventos y los ubica en el calendario.</li>
                <li><strong>Fecha de fin:</strong> sólo si dura varios días; vacía si empieza y termina el mismo día.</li>
                <li><strong>Hora de inicio</strong> y <strong>de fin</strong>.</li>
                <li><strong>Fecha y horario (texto):</strong> se arma solo con los datos de arriba. Escribí algo sólo si querés otro texto.</li>
                <li><strong>Lugar</strong> y <strong>Precio:</strong> elegilos de <a href="#datos-recurrentes">Datos recurrentes</a> o escribilos (por ejemplo «$5.000» o «GRATUITO»). Si el evento tiene landing, de acá los toma (ver <a href="#eventos-landing">El evento y su landing</a>).</li>
            </ul>
            <h4>Enlace y botón</h4>
            <p>Hay dos formas de enlazar el evento:</p>
            <ul>
                <li><strong>Link externo</strong> (viene elegido al crear un evento): el afiche y el botón llevan a una página de afuera (un formulario de Google, Instagram…). Completás el texto y la dirección del botón. <strong>No se crea landing.</strong></li>
                <li><strong>Link interno:</strong> el evento tiene su propia página dentro del sitio (una <em>landing</em>), armada a partir de la plantilla. Se crea sola al guardar con esta opción elegida, y el panel te lleva directo a editarla. Los botones de inscripción se configuran dentro de la landing. Después, el botón para editarla aparece en este mismo bloque y en el listado.</li>
            </ul>
            <div class="nota"><p>Si creaste un evento con «Link externo» y querés que tenga landing, editalo, elegí «Link interno» y guardá. Si después volvés a «Link externo», la landing no se borra: deja de publicarse y queda guardada.</p></div>
            <h4>Imagen y visibilidad</h4>
            <ul>
                <li><strong>Imagen / afiche</strong> del evento.</li>
                <li><strong>URL de la imagen:</strong> opcional, a dónde lleva el clic sobre el afiche. Vacía, va al mismo lugar que el botón.</li>
                <li><strong>Visible en el sitio</strong> y <strong>Mostrar en el calendario</strong>.</li>
                <li><strong>Mostrarlo también en:</strong> Página de inicio, Clases semanales y Cursos y Retiros. Tildá las que correspondan: un curso especial puede ir en Cursos, y una clase abierta en Clases.</li>
            </ul>
            <div class="nota"><p>En Clases y en Cursos los eventos salen en la sección «Listado de eventos», después de las fichas. Desde <a href="#paginas">Páginas</a> podés moverla, ponerle un título u ocultarla. Sin ningún evento elegido, no se ve en el sitio.</p></div>
            <div class="nota"><p>En esas dos páginas el evento se ve como una ficha de clase, del alto del afiche. Si la descripción es larga, en la computadora se resuelve como en las fichas, según lo elegido en <a href="#ajustes-fichas">Ajustes del sitio</a> (si ahí elige cada ficha, se corta con «más…»). En la página Eventos especiales se ve completa.</p></div>

            <h3 id="eventos-landing">El evento y su landing</h3>
            <p>La landing es una copia de la plantilla que después se edita por separado, pero algunos datos los sigue tomando del evento:</p>
            <ul>
                <li><strong>Al crearla</strong> se completan el título, la fecha, el lugar y el precio con los del evento.</li>
                <li><strong>Lugar:</strong> el del <em>Banner con botón</em> y el de la <em>Reserva</em> siguen al evento. Si cambiás el lugar en el evento, la landing se actualiza sola, salvo en la sección donde hayas elegido otro lugar a mano. Si el campo está vacío, al editar la sección aparece ya elegido el lugar del evento.</li>
                <li><strong>Precio:</strong> si la <em>Reserva</em> no tiene precios cargados, se publica el Precio del evento, siempre el actual. Con precios cargados en la Reserva (por ejemplo uno general y otro con tarjeta), se muestran ésos.</li>
            </ul>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="plantilla">Plantilla de landing</h2>
            <p>
                Es el molde de la página propia que recibe cada evento con «Link interno». Al crear un evento así, se hace una
                <strong>copia</strong> de la plantilla, que después se edita para ese evento. Los cambios en la plantilla no tocan las landings
                que ya existen: sirven para los eventos que crees de acá en adelante.
            </p>
            <x-manual-figura archivo="plantilla-landing" pie="Las secciones de la plantilla de landing." />
            <p>Se edita igual que cualquier página: ordenar, ocultar, clonar y editar secciones. Sus secciones son las de tipo «Landing»:</p>
            <table>
                <thead><tr><th>Sección</th><th>Qué muestra</th></tr></thead>
                <tbody>
                    <tr><td>Banner con botón</td><td>La imagen de fondo con el título, la fecha, el lugar y el botón principal. Si el botón no tiene dirección, baja hasta «Reserva tu lugar». El lugar se elige de Datos recurrentes y sigue al del evento.</td></tr>
                    <tr><td>Texto con tarjetas numeradas</td><td>Un texto de presentación y tarjetas que se numeran solas (01, 02, 03…).</td></tr>
                    <tr><td>Imagen y texto</td><td>Una imagen a un costado y texto al otro.</td></tr>
                    <tr><td>Frase</td><td>Una cita destacada con su autor.</td></tr>
                    <tr><td>Lista con tildes</td><td>Una lista de lo que incluye o para quién es.</td></tr>
                    <tr><td>Maestro</td><td>La foto (se recorta vertical), el nombre y la biografía de quien enseña. Elegí el maestr@ en el select de Datos recurrentes: el nombre, la foto y la biografía salen de ahí, y en el formulario quedan sólo la línea superior y el select. Con «Ninguno» se cargan a mano. En el listado figura como «Maestro del evento» seguido del nombre que se publica, para distinguirlas si hay más de una.</td></tr>
                    <tr><td>Programa</td><td>El cronograma, día por día.</td></tr>
                    <tr><td>Reserva</td><td>Los precios, el botón de inscripción y la tarjeta del lugar con su mapa. El lugar se elige de Datos recurrentes (o se escribe otro) y sigue al del evento. Sin precios cargados, se publica el Precio del evento.</td></tr>
                </tbody>
            </table>
            <p><span class="boton-ui">Vista previa</span> muestra la plantilla como la vería una visita.</p>
            <div class="aviso"><p>Una landing sólo se publica si su evento está visible y tiene «Link interno». Si no, vos la ves (porque tenés la sesión iniciada) pero las visitas reciben «página no encontrada». El panel lo avisa con un cartel amarillo arriba de la landing.</p></div>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="calendario">Calendario</h2>
            <p>Acá elegís qué aparece en el calendario mensual del sitio.</p>
            <x-manual-figura archivo="calendario" pie="Qué se muestra en el calendario: las fichas de clase y los eventos." />
            <ul>
                <li><strong>Mostrar todo en el calendario:</strong> prende o apaga todo de una vez.</li>
                <li><strong>Clases, cursos y actividades:</strong> las fichas de clase de todas las páginas. Las fechas de cada una se cargan en su ficha («Fechas para el calendario»).</li>
                <li><strong>Eventos:</strong> se toman de la fecha de inicio de cada evento.</li>
            </ul>
            <p>Tildá o destildá cada fila; se guarda sola. El lápiz de cada fila lleva a editarla.</p>
            <div class="nota"><p>Si una fila tiene un aviso amarillo, todavía no se puede mostrar: a la ficha le faltan las fechas, o al evento la fecha de inicio. Lo que está oculto en el sitio no se lista, porque tampoco puede aparecer en el calendario.</p></div>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="galeria">Galería</h2>
            <p>Todas las imágenes cargadas al sitio, en un solo lugar.</p>
            <x-manual-figura archivo="galeria" pie="La galería, con el buscador y el filtro de imágenes sin uso." />
            <ul>
                <li><strong>Buscar:</strong> escribí parte del nombre del archivo.</li>
                <li><strong>Mostrar todas / Sin uso:</strong> con «Sin uso» ves sólo las que no están en ninguna parte, para hacer limpieza.</li>
                <li>Tocá una imagen para verla en grande.</li>
                <li><span class="boton-ui">Copiar enlace</span>: copia la dirección de la imagen para pegarla donde la necesites.</li>
                <li><span class="boton-ui">Eliminar</span>: sólo aparece en las imágenes que no se usan. Las que están en uso (se indica dónde) o que vienen con el contenido original del sitio no se pueden borrar.</li>
            </ul>
            <h4>Subir imágenes sueltas</h4>
            <p>
                ¿Necesitás una imagen para una publicidad o un posteo? Tocá <span class="boton-ui">Subir imágenes</span> (podés elegir varias),
                y después <span class="boton-ui">Copiar enlace</span>. La imagen queda alojada en el sitio sin estar ligada a ninguna página.
            </p>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="newsletter">Newsletter</h2>
            <p>Desde acá armás los correos a los suscriptores, eligiendo clases y eventos que ya están cargados en el sitio.</p>
            <div class="peligro"><p><strong>Cuidado:</strong> el newsletter le llega a toda la audiencia real. Antes de programarlo o enviarlo, mandate siempre una prueba y revisala en el celular. Un envío no se puede deshacer.</p></div>

            <h3 id="newsletter-listado">Los envíos</h3>
            <x-manual-figura archivo="newsletter" pie="La lista de envíos y el formulario para crear uno nuevo." />
            <p>Cada envío muestra su asunto y su estado (borrador, programado, enviado o con error). Los botones permiten <strong>ver el mail</strong> (ojo), <strong>duplicarlo</strong> para reutilizarlo y <span class="boton-ui">Editar</span>.</p>
            <p>Para crear uno nuevo, abajo en <strong>Nuevo newsletter</strong>, elegí el <strong>tipo</strong> (Semanal o Mensual), escribí el <strong>asunto</strong> y tocá <span class="boton-ui">Crear</span>.</p>
            <div class="nota"><p>Si arriba aparece <strong>Modo manual</strong>, ningún envío sale solo aunque esté programado: hay que mandarlo desde el botón. El modo se cambia en <a href="#ajustes-newsletter">Ajustes del sitio</a>.</p></div>

            <h3 id="newsletter-armar">Armar un envío</h3>
            <x-manual-figura archivo="newsletter-editar" pie="La edición de un envío: arriba el contenido, abajo la prueba y el envío." />
            <ul>
                <li><strong>Tipo</strong> y <strong>Asunto</strong>.</li>
                <li><strong>Renglón de vista previa:</strong> opcional. Se lee en la lista de correos, al lado del asunto, y no aparece dentro del mail.</li>
                <li><strong>Qué va en este envío:</strong> de la lista de <em>Disponibles</em> (clases y eventos del sitio) agregás los que quieras. Salen en el mail en el orden de la lista <em>En este envío</em>. Si algo dejó de existir en el sitio, aparece en rojo para que lo saques.</li>
            </ul>
            <p>Tocá <span class="boton-ui">Guardar</span>; mientras haya cambios sin guardar, se avisa al lado del botón.</p>

            <h3 id="newsletter-enviar">Probar, programar y enviar</h3>
            <ol>
                <li><strong>Mandarme una prueba:</strong> escribí tu casilla y tocá <span class="boton-ui">Enviar prueba</span>. Le llega sólo a esa casilla.</li>
                <li><strong>Programar el envío:</strong> elegí día y hora (de Argentina). Al programarlo, el mail queda fijado tal como está: si después cambiás una clase en el sitio, sale igual lo que se ve en la vista previa de ese momento. Con <span class="boton-ui">Cancelar</span> lo sacás de la programación.</li>
                <li><strong>Enviar ahora:</strong> sale en ese momento a toda la audiencia. No se puede deshacer.</li>
            </ol>
            <div class="aviso"><p>Si aparece «Falta configurar el envío», todavía no hay una audiencia elegida o falta la conexión con Mailchimp. Revisá <a href="#ajustes-newsletter">Ajustes del sitio → Newsletter</a>.</p></div>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="faqs">Preguntas frecuentes</h2>
            <p>Las preguntas se comparten entre páginas: al editarlas acá, cambian en todas las páginas que las muestran.</p>
            <x-manual-figura archivo="faqs" pie="Las preguntas frecuentes y el formulario para agregar una." />
            <ul>
                <li><strong>Agregar:</strong> en <strong>Agregar pregunta</strong> completá la pregunta y la respuesta, y guardá.</li>
                <li><strong>Editar:</strong> abrí la pregunta, cambiá el texto y guardá.</li>
                <li><strong>Ordenar:</strong> con las flechas.</li>
                <li><strong>Eliminar:</strong> con el tacho; sale de todas las páginas.</li>
            </ul>
            <p>Para que una pregunta se vea en una página, esa página tiene que tener una sección <strong>Preguntas frecuentes</strong> con la pregunta tildada en «Preguntas a mostrar».</p>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="popup">Mensaje Pop-up</h2>
            <p>Una ventana que aparece al entrar a la portada del sitio, para anunciar algo importante.</p>
            <x-manual-figura archivo="popup" pie="La configuración del pop-up: estado, cuántas veces se muestra y contenido." />
            <h4>Estado</h4>
            <p><strong>Apagado</strong> (la portada se ve como siempre) o <strong>Encendido</strong> (las visitas ven el pop-up al entrar). Apagado lo podés preparar y guardar igual, pero no le aparece a nadie hasta que lo enciendas: el panel te lo avisa.</p>
            <h4>Cuántas veces se muestra</h4>
            <ul>
                <li><strong>Mostrar 1 vez:</strong> cada persona lo ve una sola vez, aunque no lo cierre.</li>
                <li><strong>Hasta «No mostrar más»:</strong> vuelve en cada visita hasta que la persona toque «No mostrar más».</li>
            </ul>
            <p>En los dos casos la ventana tiene una X para cerrarla.</p>
            <h4>Contenido</h4>
            <ul>
                <li><strong>Imagen y texto:</strong> una imagen tuya con un texto opcional.</li>
                <li><strong>Evento especial:</strong> uno de los eventos cargados, con su imagen, su fecha y su botón. Sólo se ofrecen los eventos visibles; si lo ocultás después, el pop-up deja de salir.</li>
                <li><strong>Clase, curso o retiro:</strong> una de las fichas de las páginas (Clases semanales, Cursos y Retiros…), con su imagen, su horario y su botón; al tocar la imagen se va a la ficha. Lo que cambies en la ficha se ve también en el pop-up. Sólo se ofrecen las fichas visibles que no terminaron: pasada la última fecha, o si la ocultás, el pop-up deja de salir solo.</li>
            </ul>
            <p>Los cambios se aplican con <span class="boton-ui">Guardar pop-up</span>.</p>
            <div class="nota"><p>Cada vez que guardás, el pop-up vuelve a aparecerle también a quien ya lo había cerrado.</p></div>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="datos-recurrentes">Datos recurrentes</h2>
            <p>
                Los maestr@s, lugares y precios que se repiten. Se cargan una vez acá y después se eligen en los campos «Maestr@», «Lugar» y
                «Precio» de las fichas de clase, de los eventos y de las landings, sin volver a escribirlos. Tocá cada lista para desplegarla.
            </p>
            <x-manual-figura archivo="datos-recurrentes" pie="Las tres listas: Maestr@s, Lugares y Precios." />
            <ul>
                <li><strong>Maestr@s:</strong> con <span class="boton-ui">Editar</span> les cargás una descripción y una foto, que se ven al tocar su nombre en la ficha de clase y en las secciones que los usan (Maestro principal, Maestro / persona, Texto con imagen y el Maestro de las landings). Si una de esas secciones elige un maestr@ sin foto, se publica sin foto.</li>
                <li><strong>Lugares:</strong> escribí la dirección tal como querés que se lea.</li>
                <li><strong>Precios:</strong> escribilo tal como querés que se lea (por ejemplo «$5.000 (Bono 4 clases $15.000)»).</li>
            </ul>
            <p>Para agregar, escribí en el campo de abajo de cada lista y tocá <span class="boton-ui">Agregar</span>. El tacho saca un elemento de la lista; las fichas que ya lo usaban conservan el texto.</p>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="ajustes">Ajustes del sitio</h2>
            <p>Los datos generales del sitio. Todo se guarda junto con el botón <span class="boton-ui">Guardar ajustes</span> al final de la página.</p>

            <h3 id="ajustes-contacto">Datos de contacto y logo</h3>
            <x-manual-figura archivo="ajustes-contacto" />
            <ul>
                <li><strong>Nombre del sitio.</strong></li>
                <li><strong>Nombre de la app:</strong> el que aparece debajo del ícono al instalarla en el celular. Entran unos 12 caracteres; vacío, usa el nombre del sitio.</li>
                <li><strong>Teléfono:</strong> cómo se muestra (por ejemplo «341 6 989430») y su enlace (por ejemplo «tel:+543416989430»), que es lo que se marca al tocarlo.</li>
                <li><strong>Enlace de WhatsApp:</strong> sólo el número, con el formato <em>https://wa.me/549341…</em>. El <strong>Mensaje de WhatsApp</strong> es el texto con el que arranca el chat; vacío, arranca en blanco.</li>
                <li><strong>Email</strong>, <strong>Instagram</strong> (la cuenta o su dirección) y <strong>Dirección</strong>.</li>
                <li><strong>Logo</strong> del menú del sitio.</li>
            </ul>

            <h3 id="ajustes-fuente">Fuente de los títulos</h3>
            <x-manual-figura archivo="ajustes-fuente" />
            <p>Cambia la tipografía de los títulos de sección y de la banda que encabeza cada página. El texto de los párrafos no se toca. Cada tarjeta muestra un ejemplo; «Como está ahora» vuelve al aspecto original.</p>

            <h3 id="ajustes-fichas">Descripción de las fichas de clase</h3>
            <x-manual-figura archivo="ajustes-fichas" />
            <p>Qué pasa con una descripción que no entra junto al afiche en la computadora (en el celular siempre se ve completa). Si elegís un modo, vale para todas las fichas, y también para los eventos que se muestran en Clases semanales y en Cursos y Retiros:</p>
            <ul>
                <li><strong>Que elija cada ficha:</strong> se respeta lo elegido en cada una.</li>
                <li><strong>Cortada, con «más…»:</strong> se ve lo que entra y «más…» despliega el resto.</li>
                <li><strong>Con scroll:</strong> el texto se desplaza dentro de la ficha, que mantiene siempre el mismo alto.</li>
                <li><strong>En el dorso del afiche:</strong> el afiche se da vuelta y la descripción ocupa su lugar.</li>
            </ul>

            <h3 id="ajustes-terminadas">Fichas terminadas</h3>
            <x-manual-figura archivo="ajustes-terminadas" />
            <p>El color del filtro del afiche y de la pastilla «Evento finalizado» en las fichas que ya pasaron su última fecha. Vale para todas; cada ficha puede apagar el filtro desde su edición.</p>

            <h3 id="ajustes-pie">Pie de página</h3>
            <x-manual-figura archivo="ajustes-pie" />
            <ul>
                <li><strong>Logo del pie de página:</strong> si lo dejás vacío, el pie usa el logo del menú. Con <span class="boton-ui">Quitar</span> volvés a ese comportamiento.</li>
                <li><strong>Recursos del pie de página:</strong> tarjetas con libros o descargas, cada una con imagen, título y enlace.</li>
            </ul>

            <h3 id="ajustes-google">Acceso con Google</h3>
            <x-manual-figura archivo="ajustes-google" />
            <p>Las cuentas de Google que pueden entrar al panel con <span class="boton-ui">Continuar con Google</span>. Escribí una dirección por línea. Al entrar por primera vez, la cuenta se crea sola; para sacarle el acceso, borrala de la lista.</p>
            <div class="aviso"><p>Cada cuenta de la lista entra al <strong>panel completo</strong> y puede editar todo el sitio. Agregá sólo cuentas de confianza.</p></div>

            <h3 id="ajustes-newsletter">Newsletter</h3>
            <x-manual-figura archivo="ajustes-newsletter" />
            <ul>
                <li><strong>Modo de envío:</strong> <strong>Automático</strong> (los envíos programados salen solos el día y la hora fijados) o <strong>Manual</strong> (nada sale solo: cada envío se dispara desde el botón). En manual, lo ya programado no se pierde: queda esperando en la lista.</li>
                <li><strong>Audiencia:</strong> la lista de suscriptores de Mailchimp que recibe los correos. El semanal y el mensual usan la misma.</li>
                <li><strong>Nombre del remitente:</strong> lo que se lee como remitente en la bandeja de entrada.</li>
                <li><strong>Casilla de respuesta:</strong> adónde llega lo que responda quien reciba el correo.</li>
            </ul>

            <h3 id="ajustes-estado">Estado del sitio</h3>
            <x-manual-figura archivo="ajustes-estado" />
            <ul>
                <li><strong>Publicado:</strong> cualquiera puede entrar y ver las páginas.</li>
                <li><strong>En construcción:</strong> las visitas ven un cartel en lugar de las páginas. Vos, con la sesión iniciada, seguís viendo el sitio completo, y el panel no se cierra nunca.</li>
            </ul>
            <p>El <strong>título</strong> y el <strong>mensaje del cartel</strong> son opcionales: vacíos, se usan los textos que se ven en gris. El teléfono, el WhatsApp y el resto del contacto salen solos de los datos de más arriba. <span class="boton-ui">Ver cómo queda el cartel</span> lo muestra con lo último guardado.</p>
            <div class="aviso"><p>Mientras el sitio está en construcción, arriba de Ajustes aparece un aviso para que no quede así por olvido.</p></div>
        </div>

        {{-- ============================================================ --}}
        <div class="capitulo">
            <h2 id="tutoriales">Tutoriales</h2>
            <p>Videos de YouTube que explican cómo usar el panel. Sólo los ve quien administra el sitio; no aparecen en la web pública.</p>
            <x-manual-figura archivo="tutoriales" pie="La lista de tutoriales." />
            <ul>
                <li><strong>Agregar:</strong> en <strong>Agregar tutorial</strong>, escribí un nombre y pegá el enlace del video (el de la barra del navegador o el del botón «Compartir» de YouTube).</li>
                <li><strong>Ordenar</strong> con las flechas, <strong>editar</strong> con el lápiz y <strong>eliminar</strong> con el tacho.</li>
            </ul>
            <p>Si un enlace no es de YouTube, se avisa en rojo para que lo corrijas.</p>
        </div>
    </main>
</div>

<script>
    // En el celular el índice arranca plegado y se pliega al elegir un capítulo;
    // en la computadora queda siempre abierto, en su columna.
    (function () {
        var indice = document.getElementById('indice-desplegable');
        var celular = window.matchMedia('(max-width: 900px)');

        function ajustar() { indice.open = !celular.matches; }

        ajustar();
        celular.addEventListener('change', ajustar);
        indice.addEventListener('click', function (e) {
            if (e.target.closest('a') && celular.matches) indice.open = false;
        });
    })();

    // Cada captura la sirve PHP, y el hosting compartido devuelve 500 cuando le
    // llegan muchos pedidos juntos. Si una falla, se vuelve a pedir un rato después
    // (hasta 4 veces, cada vez esperando más) en lugar de quedar rota.
    (function () {
        function reintentar(img) {
            var intentos = Number(img.dataset.intentos || 0);
            if (intentos >= 4) return;
            img.dataset.intentos = intentos + 1;
            setTimeout(function () {
                var url = new URL(img.src);
                url.searchParams.set('intento', intentos + 1);
                img.src = url.href;
            }, 700 * (intentos + 1));
        }

        document.querySelectorAll('figure img').forEach(function (img) {
            img.addEventListener('error', function () { reintentar(img); });
            // La que ya falló antes de que corriera este script.
            if (img.complete && img.naturalWidth === 0 && img.src) reintentar(img);
        });
    })();
</script>
</body>
</html>
