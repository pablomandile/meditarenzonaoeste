<script setup lang="ts">
import { Label } from '@/components/ui/label';
import { Link } from '@inertiajs/vue3';

defineProps<{ label: string; choices: { id: number; name: string }[]; error?: string }>();

/** El id de la sección de la que salen las tarjetas, o null si son propias. */
const model = defineModel<number | null>();
</script>

<template>
    <div class="grid gap-2">
        <Label for="cards_from">{{ label }}</Label>
        <select
            id="cards_from"
            :value="model ?? ''"
            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
            @change="model = Number(($event.target as HTMLSelectElement).value) || null"
        >
            <option value="">Cargarlas acá</option>
            <option v-for="choice in choices" :key="choice.id" :value="choice.id">Usar las de: {{ choice.name }}</option>
        </select>
        <p class="text-xs text-muted-foreground">
            <template v-if="model">
                Se actualizan solas con las de esa página:
                <Link :href="`/admin/sections/${model}/edit`" class="underline">editar las originales</Link>. Las que había acá quedan guardadas y
                vuelven si elegís «Cargarlas acá».
            </template>
            <template v-else>Si ya están cargadas en otra página, elegila y no hace falta repetirlas.</template>
        </p>
        <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
    </div>
</template>
