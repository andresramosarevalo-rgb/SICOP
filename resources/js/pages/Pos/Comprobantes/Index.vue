<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import FiltroVentas from '@/components/Pos/FiltroVentas.vue';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import { Button } from '@/components/ui/button';
import PestanasConsolidado from '@/components/Pos/PestanasConsolidado.vue';
import {
    etiquetaFormaPago,
    formatearFecha,
    formatearPesos,
} from '@/lib/formato';
import pos from '@/routes/pos';
import type { ComprobanteCurso, Curso, GastoCaja, Sede } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Punto de venta', href: pos.inicio.index() },
            { title: 'Consolidado', href: '' },
        ],
    },
});

defineProps<{
    desde: string;
    hasta: string;
    sedeId: number | null;
    sedes: Pick<Sede, 'id' | 'nombre'>[];
    comprobantesCurso: (ComprobanteCurso & {
        curso: Pick<
            Curso,
            | 'id'
            | 'fecha'
            | 'forma_pago'
            | 'valor_curso'
            | 'tipo_documento'
            | 'numero_documento'
        > & { sede: Pick<Sede, 'id' | 'nombre'> };
    })[];
    gastos: (GastoCaja & {
        cierre_caja: { fecha: string; sede: Pick<Sede, 'id' | 'nombre'> };
    })[];
}>();
</script>

<template>
    <Head title="Comprobantes" />

    <PaginaPos>
        <PestanasConsolidado activa="Comprobantes" />

        <header
            class="rv flex flex-wrap items-end justify-between gap-5"
            style="--i: 1"
        >
            <div class="flex flex-col gap-2">
                <h1
                    class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
                >
                    Comprobantes
                </h1>
                <p class="text-[17px] leading-[1.6] text-muted-foreground">
                    Comprobantes de los pagos por datáfono y QR y soportes de
                    los gastos en el rango de fechas elegido.
                </p>
            </div>
            <Button
                v-if="
                    comprobantesCurso.length > 0 ||
                    gastos.some((gasto) => gasto.nombre_soporte)
                "
                variant="outline"
                as-child
                class="boton-plano h-12 rounded-full border-line-strong bg-card px-[22px] text-[15px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card"
            >
                <a
                    :href="
                        pos.comprobantes.zip.url({
                            query: { desde, hasta, sede_id: sedeId },
                        })
                    "
                    >Descargar .zip</a
                >
            </Button>
        </header>

        <FiltroVentas
            :ruta="pos.comprobantes.index.url()"
            :desde="desde"
            :hasta="hasta"
            :sede-id="sedeId"
            :sedes="sedes"
        />

        <PanelTabla titulo="Pagos por datáfono y QR" :indice="3">
            <table class="min-w-[800px]">
                <thead>
                    <tr>
                        <th scope="col">Sede</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Documento</th>
                        <th scope="col">Pago</th>
                        <th scope="col" class="text-right">Valor</th>
                        <th scope="col">Comprobante</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="comprobante in comprobantesCurso"
                        :key="comprobante.id"
                    >
                        <td class="font-semibold">
                            {{ comprobante.curso.sede.nombre }}
                        </td>
                        <td class="whitespace-nowrap">
                            {{ formatearFecha(comprobante.curso.fecha) }}
                        </td>
                        <td class="whitespace-nowrap">
                            {{ comprobante.curso.tipo_documento }}
                            {{ comprobante.curso.numero_documento }}
                        </td>
                        <td>
                            {{
                                etiquetaFormaPago(comprobante.curso.forma_pago)
                            }}
                        </td>
                        <td class="text-right font-heading whitespace-nowrap">
                            {{ formatearPesos(comprobante.curso.valor_curso) }}
                        </td>
                        <td>
                            <a
                                :href="
                                    pos.cursos.comprobantes.show.url(
                                        comprobante.id,
                                    )
                                "
                                class="rounded-sm font-semibold text-success hover:underline"
                                >{{ comprobante.nombre }}</a
                            >
                        </td>
                    </tr>
                    <tr v-if="comprobantesCurso.length === 0">
                        <td
                            colspan="6"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No hay comprobantes de pago con estos filtros.
                        </td>
                    </tr>
                </tbody>
            </table>
        </PanelTabla>

        <PanelTabla titulo="Gastos" :indice="4">
            <table class="min-w-[700px]">
                <thead>
                    <tr>
                        <th scope="col">Sede</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Concepto</th>
                        <th scope="col" class="text-right">Valor</th>
                        <th scope="col">Soporte</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="gasto in gastos" :key="gasto.id">
                        <td class="font-semibold">
                            {{ gasto.cierre_caja.sede.nombre }}
                        </td>
                        <td class="whitespace-nowrap">
                            {{ formatearFecha(gasto.cierre_caja.fecha) }}
                        </td>
                        <td>{{ gasto.concepto }}</td>
                        <td class="text-right font-heading whitespace-nowrap">
                            {{ formatearPesos(gasto.valor_gasto) }}
                        </td>
                        <td>
                            <a
                                v-if="gasto.nombre_soporte"
                                :href="pos.cierre.gastos.soporte.url(gasto.id)"
                                class="rounded-sm font-semibold text-success hover:underline"
                                >{{ gasto.nombre_soporte }}</a
                            >
                            <span v-else class="text-muted-foreground"
                                >Sin soporte</span
                            >
                        </td>
                    </tr>
                    <tr v-if="gastos.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No hay gastos con estos filtros.
                        </td>
                    </tr>
                </tbody>
            </table>
        </PanelTabla>
    </PaginaPos>
</template>
