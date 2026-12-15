<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import TarifasGestor from '@/components/Pos/TarifasGestor.vue';
import ValoresComparendo from '@/components/Pos/ValoresComparendo.vue';
import ValoresSede from '@/components/Pos/ValoresSede.vue';
import pos from '@/routes/pos';
import type {
    FilaPrecioCurso,
    FilaTarifaGestor,
    FilaValorSede,
    Sede,
} from '@/types';

type Seccion = 'comparendos' | 'gestor' | 'sedes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Punto de venta', href: pos.inicio.index() },
            { title: 'Valores', href: '' },
        ],
    },
});

defineProps<{
    secciones: Seccion[];
    seccion: Seccion;
    comparendos?: { porcentajesDescuento: number[]; filas: FilaPrecioCurso[] };
    gestor?: {
        sedes: Pick<Sede, 'id' | 'nombre'>[];
        sedeId: number | null;
        filas: FilaTarifaGestor[];
        puedeEditarBase: boolean;
    };
    sedes?: { valorFupa: string | null; filas: FilaValorSede[] };
}>();

const nombres: Record<Seccion, string> = {
    comparendos: 'Comparendos',
    gestor: 'Gestor',
    sedes: 'Sedes y FUPA',
};
</script>

<template>
    <Head title="Valores" />

    <PaginaPos>
        <header class="rv flex flex-col gap-2" style="--i: 1">
            <h1
                class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
            >
                Valores
            </h1>
            <p class="text-[17px] leading-[1.6] text-muted-foreground">
                Valores con que se calculan los cobros y pagos del punto de
                venta.
            </p>
        </header>

        <nav
            v-if="secciones.length > 1"
            aria-label="Secciones de valores"
            class="rv flex flex-wrap gap-2"
            style="--i: 2"
        >
            <Link
                v-for="opcion in secciones"
                :key="opcion"
                :href="pos.valores.index({ query: { seccion: opcion } })"
                :aria-current="opcion === seccion ? 'page' : undefined"
                class="inline-flex min-h-11 items-center rounded-full border px-5 text-[15px] font-semibold"
                :class="
                    opcion === seccion
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-line-strong bg-card hover:bg-secondary'
                "
                preserve-scroll
                >{{ nombres[opcion] }}</Link
            >
        </nav>

        <ValoresComparendo
            v-if="seccion === 'comparendos' && comparendos"
            v-bind="comparendos"
        />
        <TarifasGestor
            v-else-if="seccion === 'gestor' && gestor"
            v-bind="gestor"
        />
        <ValoresSede v-else-if="seccion === 'sedes' && sedes" v-bind="sedes" />
    </PaginaPos>
</template>
