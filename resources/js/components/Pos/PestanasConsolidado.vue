<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import pos from '@/routes/pos';

defineProps<{ activa: string }>();

const page = usePage();

/** El filtro de la pestaña actual viaja a las demás. */
const filtro = computed(() => {
    const consulta = new URLSearchParams(page.url.split('?')[1] ?? '');

    return Object.fromEntries(
        ['desde', 'hasta', 'sede_id'].flatMap((campo) => {
            const valor = consulta.get(campo);

            return valor ? [[campo, valor]] : [];
        }),
    );
});

const pestanas = computed(() => [
    {
        titulo: 'Consolidado sedes',
        href: pos.cursos.index({ query: filtro.value }),
    },
    {
        titulo: 'Cierres de caja',
        href: pos.cierres.index({ query: filtro.value }),
    },
    {
        titulo: 'Consignaciones',
        href: pos.consignaciones.index({ query: filtro.value }),
    },
    {
        titulo: 'Comprobantes',
        href: pos.comprobantes.index({ query: filtro.value }),
    },
]);
</script>

<template>
    <nav
        v-if="page.props.auth.permisos.gestionarPos"
        aria-label="Secciones del consolidado"
        class="rv flex flex-wrap gap-2 border-b border-line-faint pb-3"
        style="--i: 1"
    >
        <Link
            v-for="pestana in pestanas"
            :key="pestana.titulo"
            :href="pestana.href"
            :aria-current="pestana.titulo === activa ? 'page' : undefined"
            class="rounded-full px-4 py-2 text-[15px] font-semibold text-muted-foreground hover:bg-secondary hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring aria-[current=page]:bg-primary aria-[current=page]:text-primary-foreground"
            >{{ pestana.titulo }}</Link
        >
    </nav>
</template>
