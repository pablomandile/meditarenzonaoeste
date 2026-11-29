<script setup lang="ts">
import AdminSection from '@/components/admin/AdminSection.vue';
import CardsField from '@/components/admin/fields/CardsField.vue';
import ImageField from '@/components/admin/fields/ImageField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { type CardItem } from '@/lib/site';
import { Head, useForm } from '@inertiajs/vue3';
import {
    CalendarClock,
    Check,
    ChevronDown,
    Construction,
    Contact,
    Eye,
    Globe,
    Hand,
    KeyRound,
    ListChecks,
    LoaderCircle,
    Mail,
    Palette,
    PanelBottom,
    RotateCw,
    ScrollText,
    Type,
} from 'lucide-vue-next';
import { computed } from 'vue';

/** Una fuente del catálogo del servidor. Ver App\Support\Typography. */
type FontOption = { key: string; name: string; family: string; stack: string; pageTitleStack: string; url: string };

/** Un color de las fichas terminadas: el velo (null en gris) y el fondo de la pastilla. */
type PastTintOption = { key: string; name: string; veil: string | null; opacity: number; badge: string };

const props = defineProps<{
    settings: Record<string, any>;
    fonts: FontOption[];
    /** Los colores de las fichas terminadas. Ver App\Support\PastTint. */
    pastTints: PastTintOption[];
    /** Los textos de fábrica del cartel de obra. Ver App\Support\Construction. */
    construction: { title: string; message: string };
    /** Estado del login con Google. Ver App\Support\GoogleAccess. */
    google: { configured: boolean; owner_emails: string[] };
    /** Las audiencias leídas de la cuenta de Mailchimp. Ver App\Support\Mailchimp. */
    newsletter: {
        configured: boolean;
        audiences: { id: string; name: string; stats?: { member_count?: number } }[];
        error: string | null;
    };
}>();

const breadcrumbs = [{ title: 'Ajustes del sitio', href: '/admin/settings' }];

const form = useForm<Record<string, any>>({
    site_name: props.settings.site_name ?? '',
    app_name: props.settings.app_name ?? '',
    phone_display: props.settings.phone_display ?? '',
    phone_link: props.settings.phone_link ?? '',
    whatsapp_url: props.settings.whatsapp_url ?? '',
    whatsapp_message: props.settings.whatsapp_message ?? '',
    email: props.settings.email ?? '',
    instagram_url: props.settings.instagram_url ?? '',
    address: props.settings.address ?? '',
    heading_font: (props.settings.heading_font ?? null) as string | null,
    // Vacío = que elija cada ficha.
    class_description_mode: ['more', 'scroll', 'flip'].includes(props.settings.class_description_mode) ? props.settings.class_description_mode : '',
    // Sin elegir (o una clave que ya no existe) es el ocre de siempre.
    past_tint: props.pastTints.some((tono) => tono.key === props.settings.past_tint) ? props.settings.past_tint : 'ocre',
    // El ajuste se guarda como '1' o nada, así que la comparación exacta alcanza.
    under_construction: props.settings.under_construction === '1',
    construction_title: props.settings.construction_title ?? '',
    construction_message: props.settings.construction_message ?? '',
    google_allowed_emails: props.settings.google_allowed_emails ?? '',
    newsletter_mode: props.settings.newsletter_mode === 'manual' ? 'manual' : 'auto',
    newsletter_list_id: props.settings.newsletter_list_id ?? '',
    newsletter_from_name: props.settings.newsletter_from_name ?? '',
    newsletter_reply_to: props.settings.newsletter_reply_to ?? '',
    footer_resources: JSON.parse(JSON.stringify(props.settings.footer_resources ?? [])) as CardItem[],
    logo_path: props.settings.logo_path ?? null,
    footer_logo_path: props.settings.footer_logo_path ?? null,
    files: {} as Record<string, any>,
});

function submit() {
    form.transform((data) => {
        const files: Record<string, any> = { ...data.files };
        if (files.logo === null) delete files.logo;
        if (files.footer_logo === null) delete files.footer_logo;

        return { ...data, files };
    }).post(route('admin.settings.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            // Re-sync with the values the server just persisted so the logo and
            // footer images refresh in the panel without needing a page reload.
            form.files = {};
            form.logo_path = props.settings.logo_path ?? null;
            form.footer_logo_path = props.settings.footer_logo_path ?? null;
            form.footer_resources = JSON.parse(JSON.stringify(props.settings.footer_resources ?? []));
            // El servidor normaliza la lista (minúscula, sin repetidos, uno por
            // línea): mostrar lo guardado y no lo que se tipeó.
            form.google_allowed_emails = props.settings.google_allowed_emails ?? '';
            form.defaults();
        },
    });
}

/**
 * Las tarjetas del selector: primero la salida para volver al aspecto de siempre
 * —mientras esté elegida, el sitio no descarga ninguna fuente— y después las del
 * catálogo. El ejemplo se dibuja en font-light porque es el peso que usan los
 * títulos de sección, que es donde más se nota el cambio.
 */
const fontCards = computed(() => [
    { key: null, name: 'Como está ahora', family: 'Helvetica, Arial, sans-serif', note: 'Del sistema, sin descargar nada' },
    ...props.fonts.map((font) => ({ key: font.key, name: font.name, family: font.stack, note: 'Google Fonts' })),
]);

/**
 * El interruptor se dibuja como dos tarjetas y no como una casilla: así cada estado
 * dice en una línea qué pasa con las visitas, que es lo que hay que tener claro
 * antes de tocarlo. Mismo gesto que el selector de fuentes de más arriba.
 */
const estados = [
    { value: false, icon: Globe, name: 'Publicado', note: 'Cualquiera puede entrar y ver las páginas.' },
    { value: true, icon: Construction, name: 'En construcción', note: 'Las visitas ven el cartel; vos seguís viendo el sitio.' },
];

/** Cómo se muestra, por defecto, una descripción larga en las fichas de clase. */
const modosDescripcion = [
    {
        value: '',
        icon: ListChecks,
        name: 'Que elija cada ficha',
        note: 'Cada ficha usa el modo que tenga elegido en su edición; si no eligió, se corta con «más…».',
    },
    {
        value: 'more',
        icon: ChevronDown,
        name: 'Cortada, con «más…»',
        note: 'Se muestra lo que entra junto al afiche y «más…» despliega el resto, estirando la ficha.',
    },
    { value: 'scroll', icon: ScrollText, name: 'Con scroll', note: 'El texto se desplaza dentro de la ficha, que mantiene siempre el mismo alto.' },
    {
        value: 'flip',
        icon: RotateCw,
        name: 'En el dorso del afiche',
        note: 'El afiche se da vuelta y la descripción ocupa su lugar. Las fichas sin imagen la muestran con «más…».',
    },
];

/**
 * Mismo gesto que el interruptor de arriba: dos fichas que dicen en una línea qué pasa
 * con cada opción, en vez de una casilla que hay que interpretar.
 */
const modosEnvio = [
    { value: 'auto', icon: CalendarClock, name: 'Automático', note: 'Los que programes salen solos el día y la hora que fijaste.' },
    { value: 'manual', icon: Hand, name: 'Manual', note: 'Nada sale solo: cada envío lo disparás vos desde el botón.' },
];

/** Lo que está publicado ahora mismo, que no es lo mismo que lo elegido sin guardar. */
const cerrado = computed(() => props.settings.under_construction === '1');

const textFields: { key: string; label: string; placeholder?: string; hint?: string }[] = [
    { key: 'site_name', label: 'Nombre del sitio' },
    {
        key: 'app_name',
        label: 'Nombre de la app',
        placeholder: 'Meditar ZO',
        hint: 'El que aparece debajo del ícono al instalarla en el celular. Entran unos 12 caracteres; vacío, usa el nombre del sitio.',
    },
    { key: 'phone_display', label: 'Teléfono (como se muestra)', placeholder: '341 6 989430' },
    { key: 'phone_link', label: 'Enlace del teléfono', placeholder: 'tel:+543416989430' },
    {
        key: 'whatsapp_url',
        label: 'Enlace de WhatsApp',
        placeholder: 'https://wa.me/549341...',
        hint: 'Solo el número: el mensaje se escribe en el campo de al lado.',
    },
    {
        key: 'whatsapp_message',
        label: 'Mensaje de WhatsApp',
        placeholder: 'Hola me gustaría recibir info sobre las actividades.',
        hint: 'Con qué texto arranca el chat. Vacío, arranca sin ningún mensaje escrito.',
    },
    { key: 'email', label: 'Email' },
    { key: 'instagram_url', label: 'Instagram', placeholder: '@tu-cuenta o https://instagram.com/tu-cuenta' },
    { key: 'address', label: 'Dirección' },
];
</script>

<template>
    <AdminLayout :breadcrumbs="breadcrumbs">
        <!-- Las fuentes se cargan sólo acá, para la vista previa: el resto del panel no las descarga. -->
        <Head title="Ajustes del sitio">
            <link v-for="font in fonts" :key="font.key" rel="stylesheet" :href="font.url" />
        </Head>

        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4">
            <div>
                <h1 class="text-xl font-semibold">Ajustes del sitio</h1>
                <p class="text-sm text-muted-foreground">Datos de contacto, logo y recursos del pie de página.</p>
            </div>

            <!--
                Con el sitio cerrado hay que enterarse sin buscar: el interruptor vive
                al final de la página, así que el estado se anuncia acá arriba. Mira el
                ajuste guardado y no el del formulario, que puede estar sin guardar.
            -->
            <div v-if="cerrado" class="flex items-start gap-3 rounded-lg border border-brand-orange/40 bg-brand-cream px-4 py-3">
                <Construction class="mt-0.5 h-5 w-5 shrink-0 text-brand-orange-dark" />
                <div class="text-sm">
                    <p class="font-medium text-foreground">El sitio está en construcción</p>
                    <p class="text-muted-foreground">
                        Las visitas ven el cartel en lugar de las páginas.
                        <a href="#estado-del-sitio" class="underline underline-offset-2">Cambiarlo abajo</a>.
                    </p>
                </div>
            </div>

            <form class="admin-sections flex flex-col gap-4" @submit.prevent="submit">
                <AdminSection title="Datos de contacto y logo" :icon="Contact">
                    <ImageField v-model="form.logo_path" v-model:file="form.files.logo" label="Logo del menú" :error="form.errors['files.logo']" />

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div v-for="field in textFields" :key="field.key" class="grid gap-2">
                            <Label>{{ field.label }}</Label>
                            <Input v-model="form[field.key]" :placeholder="field.placeholder" />
                            <p v-if="field.hint" class="text-xs text-muted-foreground">{{ field.hint }}</p>
                            <p v-if="form.errors[field.key]" class="text-sm text-red-600">{{ form.errors[field.key] }}</p>
                        </div>
                    </div>
                </AdminSection>

                <AdminSection
                    title="Fuente de los títulos"
                    :icon="Type"
                    description="Cambia los títulos de sección del sitio público y el de la banda que encabeza cada página. El texto de los párrafos no se toca."
                    body-class="grid gap-4"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        <button
                            v-for="card in fontCards"
                            :key="card.key ?? 'actual'"
                            type="button"
                            class="grid gap-2 rounded-lg border bg-card p-4 text-left transition hover:bg-accent"
                            :class="form.heading_font === card.key ? 'border-primary ring-1 ring-primary' : 'border-input'"
                            @click="form.heading_font = card.key"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-medium">{{ card.name }}</span>
                                <Check v-if="form.heading_font === card.key" class="h-4 w-4 shrink-0 text-primary" />
                            </div>
                            <span class="text-2xl font-light leading-tight" :style="{ fontFamily: card.family }"> Clases semanales </span>
                            <span class="text-xs text-muted-foreground">{{ card.note }}</span>
                        </button>
                    </div>

                    <p v-if="form.errors.heading_font" class="text-sm text-red-600">{{ form.errors.heading_font }}</p>
                </AdminSection>

                <AdminSection
                    title="Descripción de las fichas de clase"
                    :icon="ListChecks"
                    description="Qué pasa con una descripción que no entra junto al afiche (en celular siempre se ve completa). Si elegís un modo, vale para todas las fichas y pisa lo que cada una tenga elegido; con «Que elija cada ficha» se respeta la elección de cada una."
                    body-class="grid gap-4"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        <button
                            v-for="modo in modosDescripcion"
                            :key="modo.value"
                            type="button"
                            class="grid gap-2 rounded-lg border bg-card p-4 text-left transition hover:bg-accent"
                            :class="form.class_description_mode === modo.value ? 'border-primary ring-1 ring-primary' : 'border-input'"
                            @click="form.class_description_mode = modo.value"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-2 font-medium">
                                    <component :is="modo.icon" class="h-4 w-4" /> {{ modo.name }}
                                </span>
                                <Check v-if="form.class_description_mode === modo.value" class="h-4 w-4 text-primary" />
                            </div>
                            <span class="text-xs text-muted-foreground">{{ modo.note }}</span>
                        </button>
                    </div>

                    <p v-if="form.errors.class_description_mode" class="text-sm text-red-600">{{ form.errors.class_description_mode }}</p>
                </AdminSection>

                <AdminSection
                    title="Fichas terminadas"
                    :icon="Palette"
                    description="El color del afiche y de la pastilla «Evento finalizado» en las fichas que ya pasaron su última fecha. Vale para todas; cada ficha puede apagar el filtro desde su edición."
                    body-class="grid gap-4"
                >
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <button
                            v-for="tono in pastTints"
                            :key="tono.key"
                            type="button"
                            class="grid gap-3 rounded-lg border bg-card p-4 text-left transition hover:bg-accent"
                            :class="form.past_tint === tono.key ? 'border-primary ring-1 ring-primary' : 'border-input'"
                            @click="form.past_tint = tono.key"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-medium">{{ tono.name }}</span>
                                <Check v-if="form.past_tint === tono.key" class="h-4 w-4 shrink-0 text-primary" />
                            </div>

                            <!--
                                La muestra: un degradado de grises, que es como queda el
                                afiche, con el velo multiplicado encima y la pastilla,
                                igual que en la ficha pública.
                            -->
                            <span
                                class="relative block h-20 overflow-hidden rounded-md bg-gradient-to-br from-neutral-200 via-neutral-500 to-neutral-800"
                            >
                                <span
                                    v-if="tono.veil"
                                    class="absolute inset-0 mix-blend-multiply"
                                    :style="{ backgroundColor: tono.veil, opacity: tono.opacity }"
                                ></span>
                                <span
                                    class="absolute right-2 top-2 rounded-full px-2 py-0.5 text-[10px] font-medium uppercase tracking-wide text-white shadow"
                                    :style="{ backgroundColor: tono.badge }"
                                >
                                    Evento finalizado
                                </span>
                            </span>
                        </button>
                    </div>

                    <p v-if="form.errors.past_tint" class="text-sm text-red-600">{{ form.errors.past_tint }}</p>
                </AdminSection>

                <AdminSection title="Pie de página" :icon="PanelBottom" body-class="grid gap-6">
                    <div class="grid gap-1">
                        <ImageField
                            v-model="form.footer_logo_path"
                            v-model:file="form.files.footer_logo"
                            label="Logo del pie de página"
                            :error="form.errors['files.footer_logo']"
                        />
                        <p class="text-xs text-muted-foreground">
                            Si lo dejás vacío, el pie usa el logo del menú. Con "Quitar" volvés a ese comportamiento.
                        </p>
                    </div>

                    <CardsField
                        v-model="form.footer_resources"
                        v-model:files="form.files.footer_resources"
                        label="Recursos del pie de página (libros / descargas)"
                        :error="form.errors.footer_resources"
                    />
                </AdminSection>

                <AdminSection title="Acceso con Google" :icon="KeyRound" body-class="grid gap-4">
                    <template #description>
                        Estas cuentas de Google pueden entrar con «Continuar con Google» en la pantalla de acceso. Cada una entra al
                        <span class="font-medium text-foreground">panel completo</span>: puede editar todo el sitio. Agregá solo cuentas de confianza.
                    </template>

                    <div v-if="!google.configured" class="rounded-lg border border-brand-orange/40 bg-brand-cream px-3 py-2 text-xs text-foreground">
                        El login con Google todavía no está configurado en el servidor, así que el botón no aparece en la pantalla de acceso. La lista
                        de acá abajo queda guardada y lista para cuando se active.
                    </div>

                    <div v-if="google.owner_emails.length" class="text-xs text-muted-foreground">
                        Con acceso fijo (no se puede quitar desde acá):
                        <span class="font-medium text-foreground">{{ google.owner_emails.join(', ') }}</span>
                    </div>

                    <div class="grid gap-2">
                        <Label for="google_allowed_emails">Cuentas habilitadas</Label>
                        <textarea
                            id="google_allowed_emails"
                            v-model="form.google_allowed_emails"
                            rows="3"
                            placeholder="otra-persona@gmail.com&#10;tercera-persona@gmail.com"
                            class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        ></textarea>
                        <p class="text-xs text-muted-foreground">
                            Una dirección por línea. Al entrar por primera vez, la cuenta se crea sola; para sacarle el acceso, borrala de la lista.
                        </p>
                        <p v-if="form.errors.google_allowed_emails" class="text-sm text-red-600">
                            {{ form.errors.google_allowed_emails }}
                        </p>
                    </div>
                </AdminSection>

                <AdminSection
                    id="newsletter"
                    title="Newsletter"
                    :icon="Mail"
                    description="A quién se le manda y con qué nombre sale firmado. La clave de Mailchimp la configura el servidor y no se edita desde acá."
                    body-class="grid gap-4"
                >
                    <div
                        v-if="!props.newsletter.configured"
                        class="rounded-lg border border-brand-orange/40 bg-brand-cream px-3 py-2 text-xs text-foreground"
                    >
                        Falta la clave de Mailchimp en el servidor (<span class="font-mono">MAILCHIMP_API_KEY</span>). Hasta que esté, no se puede
                        elegir la audiencia ni enviar.
                    </div>

                    <div v-else-if="props.newsletter.error" class="rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-xs text-red-700">
                        No se pudo leer la cuenta de Mailchimp: {{ props.newsletter.error }}
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <button
                            v-for="modo in modosEnvio"
                            :key="modo.value"
                            type="button"
                            class="grid gap-2 rounded-lg border bg-card p-4 text-left transition hover:bg-accent"
                            :class="form.newsletter_mode === modo.value ? 'border-primary ring-1 ring-primary' : 'border-input'"
                            @click="form.newsletter_mode = modo.value"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-2 font-medium">
                                    <component :is="modo.icon" class="h-4 w-4" /> {{ modo.name }}
                                </span>
                                <Check v-if="form.newsletter_mode === modo.value" class="h-4 w-4 text-primary" />
                            </div>
                            <span class="text-xs text-muted-foreground">{{ modo.note }}</span>
                        </button>
                    </div>

                    <p class="text-xs text-muted-foreground">
                        En manual, lo que ya esté programado <span class="font-medium text-foreground">no se pierde ni se cancela</span>: queda
                        esperando en la lista con la leyenda de que está listo para que lo mandes.
                    </p>

                    <div class="grid gap-2 border-t pt-4">
                        <Label for="newsletter_list_id">Audiencia</Label>
                        <select
                            id="newsletter_list_id"
                            v-model="form.newsletter_list_id"
                            :disabled="!props.newsletter.audiences.length"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:opacity-50"
                        >
                            <option value="">— Elegir audiencia —</option>
                            <option v-for="audiencia in props.newsletter.audiences" :key="audiencia.id" :value="audiencia.id">
                                {{ audiencia.name }} ({{ audiencia.stats?.member_count ?? 0 }} suscriptores)
                            </option>
                        </select>
                        <p class="text-xs text-muted-foreground">
                            El envío semanal y el mensual usan la misma audiencia: cambian en el contenido y en el asunto, no en a quién le llegan.
                        </p>
                        <p v-if="form.errors.newsletter_list_id" class="text-sm text-red-600">{{ form.errors.newsletter_list_id }}</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="newsletter_from_name">Nombre del remitente</Label>
                            <Input id="newsletter_from_name" v-model="form.newsletter_from_name" placeholder="Meditar en Zona Oeste" />
                            <p class="text-xs text-muted-foreground">Lo que se lee como remitente en la bandeja de entrada.</p>
                            <p v-if="form.errors.newsletter_from_name" class="text-sm text-red-600">{{ form.errors.newsletter_from_name }}</p>
                        </div>

                        <div class="grid gap-2">
                            <Label for="newsletter_reply_to">Casilla de respuesta</Label>
                            <Input id="newsletter_reply_to" v-model="form.newsletter_reply_to" type="email" placeholder="info@tudominio.org" />
                            <p class="text-xs text-muted-foreground">Adónde llega lo que responda quien reciba el correo.</p>
                            <p v-if="form.errors.newsletter_reply_to" class="text-sm text-red-600">{{ form.errors.newsletter_reply_to }}</p>
                        </div>
                    </div>
                </AdminSection>

                <AdminSection
                    id="estado-del-sitio"
                    title="Estado del sitio"
                    :icon="Globe"
                    description="En construcción, las visitas ven un cartel en lugar de las páginas. Vos, con la sesión iniciada, seguís viendo el sitio completo, y el panel no se cierra nunca."
                    body-class="grid gap-4"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        <button
                            v-for="estado in estados"
                            :key="String(estado.value)"
                            type="button"
                            class="grid gap-2 rounded-lg border bg-card p-4 text-left transition hover:bg-accent"
                            :class="form.under_construction === estado.value ? 'border-primary ring-1 ring-primary' : 'border-input'"
                            @click="form.under_construction = estado.value"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-2 text-sm font-medium">
                                    <component :is="estado.icon" class="h-4 w-4 shrink-0" />
                                    {{ estado.name }}
                                </span>
                                <Check v-if="form.under_construction === estado.value" class="h-4 w-4 shrink-0 text-primary" />
                            </div>
                            <span class="text-xs text-muted-foreground">{{ estado.note }}</span>
                        </button>
                    </div>

                    <div class="grid gap-5 border-t pt-4">
                        <div class="grid gap-2">
                            <Label>Título del cartel</Label>
                            <Input v-model="form.construction_title" :placeholder="construction.title" />
                            <p v-if="form.errors.construction_title" class="text-sm text-red-600">
                                {{ form.errors.construction_title }}
                            </p>
                        </div>

                        <div class="grid gap-2">
                            <Label>Mensaje del cartel</Label>
                            <textarea
                                v-model="form.construction_message"
                                rows="3"
                                :placeholder="construction.message"
                                class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            ></textarea>
                            <p class="text-xs text-muted-foreground">
                                Vacíos, el cartel usa los textos que se ven en gris. El teléfono, el WhatsApp y el resto del contacto salen solos de
                                los datos de más arriba.
                            </p>
                            <p v-if="form.errors.construction_message" class="text-sm text-red-600">
                                {{ form.errors.construction_message }}
                            </p>
                        </div>

                        <!-- Enlace común y no <Link>: el cartel es una página entera, va en otra pestaña. -->
                        <a
                            :href="route('admin.settings.construction')"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex w-fit items-center gap-2 text-sm font-medium text-primary underline-offset-4 hover:underline"
                        >
                            <Eye class="h-4 w-4" />
                            Ver cómo queda el cartel
                            <span class="text-xs font-normal text-muted-foreground">(con lo último guardado)</span>
                        </a>
                    </div>
                </AdminSection>

                <div>
                    <Button type="submit" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                        Guardar ajustes
                    </Button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
