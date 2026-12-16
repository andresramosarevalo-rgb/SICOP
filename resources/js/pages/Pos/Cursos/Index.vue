<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import FiltroVentas from '@/components/Pos/FiltroVentas.vue';
import ImportarExcel from '@/components/Pos/ImportarExcel.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import { Button } from '@/components/ui/button';
import {
    etiquetaFormaPago,
    formatearFecha,
    formatearPesos,
} from '@/lib/formato';
import pos from '@/routes/pos';
import type { Curso, Sede } from '@/types';

const props = defineProps<{
    sede: Sede;
    desde: string | null;
    hasta: string | null;
    cursos: Curso[];
    resumenHoy: { cantidad: number; valor: number; con_descuento: number };
}>();

const resumen = computed(() => [
    {
        titulo: 'Cursos registrados hoy',
        valor: String(props.resumenHoy.cantidad),
    },
    {
        titulo: 'Valor del día',
        valor: formatearPesos(props.resumenHoy.valor),
    },
    {
        titulo: 'Con descuento',
        valor: String(props.resumenHoy.con_descuento),
    },
]);

const claseBotonSecundario =
    'boton-plano h-12 rounded-full border-line-strong bg-card px-[22px] text-[15px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Punto de venta', href: pos.inicio.index() },
            { title: 'Cursos', href: '' },
        ],
    },
});
</script>

<template>
    <Head :title="`Cursos · ${props.sede.nombre}`" />

    <PaginaPos>
        <div
            class="rv flex flex-wrap items-start justify-between gap-5 rounded-[22px] border border-brand-gold/55 bg-cream px-7 py-6"
            style="--i: 1"
        >
            <div class="flex flex-col gap-2">
                <h1
                    class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
                >
                    Cursos
                </h1>
                <p class="text-base leading-[1.6] text-muted-foreground">
                    {{ props.sede.nombre }} · {{ props.sede.ciudad }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <Button
                    variant="outline"
                    as-child
                    :class="claseBotonSecundario"
                >
                    <Link :href="pos.sedes.cierre.show(props.sede.id)"
                        >Cierre de caja</Link
                    >
                </Button>
                <Button
                    variant="outline"
                    as-child
                    :class="claseBotonSecundario"
                >
                    <Link
                        :href="
                            pos.consignaciones.index({
                                query: { sede_id: props.sede.id },
                            })
                        "
                        >Consignaciones</Link
                    >
                </Button>
                <Button
                    variant="outline"
                    as-child
                    :class="claseBotonSecundario"
                >
                    <Link :href="pos.sedes.soats.index(props.sede.id)"
                        >SOAT</Link
                    >
                </Button>
                <Button
                    v-if="props.sede.es_activa"
                    as-child
                    class="boton-plano h-12 rounded-full px-6 text-[15px] font-bold hover:bg-primary"
                >
                    <Link :href="pos.sedes.cursos.create(props.sede.id)"
                        >Registrar curso</Link
                    >
                </Button>
            </div>
        </div>

        <div
            class="grid grid-cols-[repeat(auto-fit,minmax(min(220px,100%),1fr))] gap-4"
        >
            <div
                v-for="(dato, indice) in resumen"
                :key="dato.titulo"
                class="lift rv rounded-[18px] border bg-card p-[22px]"
                :style="{ '--i': indice + 2 }"
            >
                <p class="text-sm text-muted-foreground">{{ dato.titulo }}</p>
                <p
                    class="mt-1.5 font-heading text-[32px] leading-[normal] font-bold"
                >
                    {{ dato.valor }}
                </p>
            </div>
        </div>

        <ImportarExcel
            v-if="props.sede.es_activa"
            :sede-id="props.sede.id"
            tipo="cursos"
            etiqueta="cursos"
        />

        <FiltroVentas
            :ruta="pos.sedes.cursos.index.url(props.sede.id)"
            :desde="desde"
            :hasta="hasta"
        />

        <PanelTabla titulo="Cursos registrados" :indice="5">
            <table class="min-w-[900px]">
                <thead>
                    <tr>
                        <th scope="col">
                            <span class="sr-only">Estado</span>
                        </th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Documento</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">N.º comparendo</th>
                        <th scope="col">Pago</th>
                        <th scope="col" class="text-right">Valor</th>
                        <th scope="col">Desc. comparendo</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="registro in cursos" :key="registro.id">
                        <td>
                            <span
                                v-if="!registro.esta_completo"
                                class="inline-flex items-center gap-1.5 rounded-full bg-cream px-2.5 py-1 text-xs font-semibold whitespace-nowrap text-warning"
                                ><TriangleAlert
                                    class="size-3.5"
                                    aria-hidden="true"
                                />Falta información</span
                            >
                        </td>
                        <td class="whitespace-nowrap">
                            {{ formatearFecha(registro.fecha) }}
                        </td>
                        <td class="whitespace-nowrap">
                            {{ registro.tipo_documento }}
                            {{ registro.numero_documento }}
                        </td>
                        <td>{{ registro.codigo_infraccion }}</td>
                        <td>{{ registro.numero_comparendo }}</td>
                        <td>{{ etiquetaFormaPago(registro.forma_pago) }}</td>
                        <td class="text-right font-heading whitespace-nowrap">
                            {{ formatearPesos(registro.valor_curso) }}
                            <span
                                v-if="Number(registro.valor_descuento) > 0"
                                class="block font-sans text-xs text-warning"
                                >Descuento
                                {{
                                    formatearPesos(registro.valor_descuento)
                                }}</span
                            >
                            <span
                                v-if="Number(registro.valor_fupa) > 0"
                                class="block font-sans text-xs text-muted-foreground"
                                >Incluye FUPA
                                {{ formatearPesos(registro.valor_fupa) }}</span
                            >
                        </td>
                        <td>
                            <span
                                v-if="Number(registro.porcentaje_descuento) > 0"
                                class="inline-flex rounded-full bg-cream px-2.5 py-1 text-xs font-semibold text-warning"
                                >{{
                                    Number(registro.porcentaje_descuento)
                                }}
                                %</span
                            >
                            <template v-else>—</template>
                        </td>
                        <td>
                            <Button
                                variant="outline"
                                as-child
                                class="min-h-10 rounded-[10px] border-line-strong bg-transparent px-4 text-[13px] font-semibold shadow-none hover:bg-transparent dark:bg-transparent dark:hover:bg-transparent"
                            >
                                <Link :href="pos.cursos.edit(registro.id)">{{
                                    registro.esta_completo
                                        ? 'Editar'
                                        : 'Continuar'
                                }}</Link>
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="cursos.length === 0">
                        <td
                            colspan="9"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            {{
                                desde || hasta
                                    ? 'No hay registros en el rango elegido.'
                                    : 'Esta sede aún no ha registrado cursos.'
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </PanelTabla>
    </PaginaPos>
</template>
