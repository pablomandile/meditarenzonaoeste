<script setup lang="ts">
import AdminSection from '@/components/admin/AdminSection.vue';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/composables/useConfirm';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { ZEBRA } from '@/lib/admin';
import { img, type EventData } from '@/lib/site';
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarDays, Eye, EyeOff, Home, LayoutTemplate, Pencil, Plus, Trash2 } from 'lucide-vue-next';

defineProps<{ events: (EventData & { landing: { id: number; url: string; published: boolean } | null })[] }>();

const breadcrumbs = [{ title: 'Eventos', href: '/admin/events' }];

const { confirm } = useConfirm();

/** Las páginas donde sale además de Eventos especiales. */
const alsoOn = (event: EventData) =>
    [event.show_on_home && 'Inicio', event.show_on_classes && 'Clases semanales', event.show_on_courses && 'Cursos y Retiros']
        .filter(Boolean)
        .join(' · ');

function toggle(id: number) {
    router.patch(route('admin.events.toggle', id), {}, { preserveScroll: true });
}

function toggleHome(id: number) {
    router.patch(route('admin.events.toggle-home', id), {}, { preserveScroll: true });
}

async function destroy(event: EventData) {
    const accepted = await confirm({
        title: 'Eliminar evento',
        description: `“${event.title}” se borra del sitio y esta acción no se puede deshacer.`,
        confirmLabel: 'Eliminar',
        destructive: true,
    });

    if (accepted) {
        router.delete(route('admin.events.destroy', event.id), { preserveScroll: true });
    }
}
</script>

<template>
    <AdminLayout :breadcrumbs="breadcrumbs">
        <Head title="Eventos" />

        <div class="admin-sections flex flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl font-semibold">Eventos especiales</h1>
                    <p class="text-sm text-muted-foreground">
                        Se muestran en la página Eventos especiales y, si lo elegís en cada uno, en el inicio, en Clases semanales y en Cursos y
                        Retiros.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button as-child variant="outline">
                        <Link href="/admin/landing-eventos/plantilla"><LayoutTemplate class="mr-1 h-4 w-4" /> Plantilla de landing</Link>
                    </Button>
                    <Button as-child variant="outline">
                        <a href="/admin/landing-eventos/plantilla/vista-previa" target="_blank"
                            ><Eye class="mr-1 h-4 w-4" /> Vista previa de la plantilla</a
                        >
                    </Button>
                    <Button as-child>
                        <Link href="/admin/events/create"><Plus class="mr-1 h-4 w-4" /> Nuevo evento</Link>
                    </Button>
                </div>
            </div>

            <AdminSection title="Eventos" :icon="CalendarDays" flush>
                <p v-if="!events.length" class="px-4 py-8 text-center text-sm text-muted-foreground">
                    No hay eventos. Creá el primero con “Nuevo evento”.
                </p>

                <div class="divide-y" :class="ZEBRA">
                    <div
                        v-for="event in events"
                        :key="event.id"
                        class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:gap-4"
                        :class="{ 'opacity-50': !event.visible }"
                    >
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <img
                                v-if="event.image_path"
                                :src="img(event.image_path)"
                                alt=""
                                class="h-14 w-14 shrink-0 rounded-md border object-cover"
                            />
                            <div v-else class="h-14 w-14 shrink-0 rounded-md border border-dashed"></div>

                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ event.title }}</p>
                                <p class="truncate text-sm text-muted-foreground">{{ event.date_label }}</p>
                                <p v-if="alsoOn(event)" class="text-xs text-muted-foreground">También en: {{ alsoOn(event) }}</p>
                                <p v-if="event.link_type === 'internal'" class="text-xs text-muted-foreground">Link interno · landing propia</p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center justify-end gap-1">
                            <Button
                                variant="ghost"
                                size="sm"
                                :class="{ 'text-brand-sky': event.show_on_home }"
                                :title="event.show_on_home ? 'Quitar del inicio' : 'Destacar en el inicio'"
                                @click="toggleHome(event.id)"
                            >
                                <Home class="h-4 w-4" :class="event.show_on_home ? 'fill-current' : ''" />
                            </Button>

                            <Button variant="ghost" size="sm" :title="event.visible ? 'Ocultar' : 'Mostrar'" @click="toggle(event.id)">
                                <Eye v-if="event.visible" class="h-4 w-4" />
                                <EyeOff v-else class="h-4 w-4 text-red-500" />
                            </Button>

                            <Button
                                v-if="event.link_type === 'internal' && event.landing"
                                as-child
                                size="sm"
                                variant="ghost"
                                title="Editar la landing"
                            >
                                <Link :href="`/admin/pages/${event.landing.id}`"><LayoutTemplate class="h-4 w-4" /></Link>
                            </Button>

                            <Button as-child size="sm" variant="outline">
                                <Link :href="`/admin/events/${event.id}/edit`"><Pencil class="h-4 w-4" /></Link>
                            </Button>

                            <Button variant="ghost" size="sm" class="text-red-600" title="Eliminar" @click="destroy(event)">
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </div>
            </AdminSection>
        </div>
    </AdminLayout>
</template>
