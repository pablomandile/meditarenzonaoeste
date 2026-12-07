<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Link } from '@inertiajs/vue3';
import { onClickOutside, useEventListener } from '@vueuse/core';
import { Check } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

/**
 * Campo de texto con una lista de sugerencias que se despliega debajo. No usa
 * <datalist> a propósito: en el Safari de iOS no funciona. La lista se filtra con
 * lo que se escribe y siempre se puede escribir un valor que no está.
 *
 * La lista va a <body> con posición fija: las secciones del panel (AdminSection)
 * tienen overflow-hidden por las esquinas redondeadas, y un campo en la última
 * fila de una sección dejaba la lista recortada, sin verse.
 */
const props = defineProps<{ label: string; error?: string; hint?: string; options?: string[] }>();

const model = defineModel<string | null>();

const root = ref<HTMLElement | null>(null);
const anchor = ref<HTMLElement | null>(null);
const list = ref<HTMLElement | null>(null);
const open = ref(false);
const position = ref<Record<string, string>>({});

onClickOutside(root, () => (open.value = false), { ignore: [list] });

const matches = computed(() => {
    const all = props.options ?? [];
    const q = (model.value ?? '').trim().toLowerCase();

    // Lista completa cuando no hay nada escrito o cuando lo escrito coincide
    // exacto con una opción (para poder cambiar de elección).
    if (!q || all.some((option) => option.toLowerCase() === q)) return all;

    const filtered = all.filter((option) => option.toLowerCase().includes(q));

    // Si lo escrito no coincide con ninguna (una dirección propia, o a mitad de
    // tipear una nueva), mostramos igual la lista entera: para eso se abrió.
    return filtered.length ? filtered : all;
});

/** Debajo del campo; si abajo no entra y arriba hay más lugar, arriba. */
function place() {
    if (!anchor.value) return;
    const rect = anchor.value.getBoundingClientRect();
    const below = window.innerHeight - rect.bottom - 8;
    const above = rect.top - 8;
    const up = below < 160 && above > below;
    const max = Math.min(224, Math.max(up ? above : below, 96));

    position.value = {
        left: `${rect.left}px`,
        width: `${rect.width}px`,
        maxHeight: `${max}px`,
        ...(up ? { bottom: `${window.innerHeight - rect.top + 4}px` } : { top: `${rect.bottom + 4}px` }),
    };
}

function show() {
    open.value = true;
    nextTick(place);
}

useEventListener(window, 'scroll', () => open.value && place(), { capture: true, passive: true });
useEventListener(window, 'resize', () => open.value && place());

function pick(option: string) {
    model.value = option;
    open.value = false;
}
</script>

<template>
    <div ref="root" class="grid gap-2">
        <Label>{{ label }}</Label>

        <div ref="anchor">
            <Input
                :model-value="model ?? ''"
                autocomplete="off"
                @update:model-value="model = ($event as string) || null"
                @focus="show"
                @click="show"
                @keydown.esc="open = false"
                @keydown.tab="open = false"
            />
        </div>

        <Teleport to="body">
            <ul
                v-if="open && matches.length"
                ref="list"
                :style="position"
                class="fixed z-50 overflow-auto rounded-md border bg-popover p-1 text-sm text-popover-foreground shadow-md"
            >
                <li
                    v-for="option in matches"
                    :key="option"
                    class="flex cursor-pointer items-start gap-2 rounded px-2 py-2 hover:bg-accent"
                    @mousedown.prevent
                    @click="pick(option)"
                >
                    <Check class="mt-0.5 h-4 w-4 shrink-0" :class="option === model ? 'text-primary opacity-100' : 'opacity-0'" />
                    <span class="min-w-0">{{ option }}</span>
                </li>
            </ul>
        </Teleport>

        <p v-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>
        <p v-else-if="options && options.length" class="text-xs text-muted-foreground">
            Elegí de <Link href="/admin/datos-recurrentes" class="underline">Datos recurrentes</Link> o escribí otro.
        </p>
        <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
    </div>
</template>
