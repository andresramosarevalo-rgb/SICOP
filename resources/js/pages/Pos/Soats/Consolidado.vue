<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import FiltroVentas from '@/components/Pos/FiltroVentas.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import { Button } from '@/components/ui/button';
import {
    etiquetaFormaPago,
    formatearFecha,
    formatearPesos,
} from '@/lib/formato';
import pos from '@/routes/pos';
import type { Soat, Sede } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Punto de venta', href: pos.inicio.index() },
            { title: 'Consolidado SOATS', href: '' },
        ],
    },
});

defineProps<{
    desde: string;
    hasta: string;
    sedeId: number | null;
    sedes: Pick<Sede, 'id' | 'nombre'>[];
    soats: Soat[];
    valorTotal: number;
}>();
</script>

<template>
    <Head title="Consolidado SOATS" />

    <PaginaPos>
        <header
            class="rv flex flex-wrap items-end justify-between gap-5"
            style="--i: 1"
        >
            <div class="flex flex-col gap-2">
                <h1
                    class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
                >
                    Consolidado SOATS
                </h1>
                <p class="text-[17px] leading-[1.6] text-muted-foreground">
                    SOAT registrados en las sedes en el rango de fechas elegido.
                </p>
            </div>
            <Button
                variant="outline"
                as-child
                class="boton-plano h-12 rounded-full border-line-strong bg-card px-[22px] text-[15px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card"
            >
                <a
                    :href="
                        pos.soats.exportar.url({
                            query: { desde, hasta, sede_id: sedeId },
                        })
                    "
                    title="Descargar CSV"
                    >Exportar</a
                >
            </Button>
        </header>

        <FiltroVentas
            :ruta="pos.soats.index.url()"
            :desde="desde"
            :hasta="hasta"
            :sede-id="sedeId"
            :sedes="sedes"
        />

        <PanelTabla titulo="Registros del rango" :indice="3" ocultar-titulo>
            <table class="min-w-[900px]">
                <thead>
                    <tr>
                        <th scope="col">Sede</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Documento</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Placa</th>
                        <th scope="col">Pago</th>
                        <th scope="col" class="text-right">Valor</th>
                        <th scope="col">
                            <span class="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="soat in soats" :key="soat.id">
                        <td class="font-semibold">{{ soat.sede?.nombre }}</td>
                        <td class="whitespace-nowrap">
                            {{ formatearFecha(soat.fecha) }}
                        </td>
                        <td class="whitespace-nowrap">
                            {{ soat.tipo_documento }}
                            {{ soat.numero_documento }}
                        </td>
                        <td>{{ soat.nombre_cliente }}</td>
                        <td class="tracking-[0.04em]">{{ soat.placa }}</td>
                        <td>{{ etiquetaFormaPago(soat.forma_pago) }}</td>
                        <td class="text-right font-heading whitespace-nowrap">
                            {{ formatearPesos(soat.valor_soat) }}
                        </td>
                        <td>
                            <Button
                                variant="outline"
                                as-child
                                class="min-h-9 rounded-[10px] border-line-strong bg-transparent px-3.5 text-[13px] font-semibold shadow-none hover:bg-transparent dark:bg-transparent dark:hover:bg-transparent"
                            >
                                <Link :href="pos.soats.edit(soat.id)">{{
                                    soat.dia_cerrado ? 'Ver' : 'Editar'
                                }}</Link>
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="soats.length === 0">
                        <td
                            colspan="8"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No hay SOAT registrados con estos filtros.
                        </td>
                    </tr>
                </tbody>
                <tfoot v-if="soats.length > 0" class="border-t bg-secondary">
                    <tr>
                        <td colspan="6" class="py-4 font-bold">
                            Total · {{ soats.length }} SOAT
                        </td>
                        <td class="py-4 text-right font-heading">
                            {{ formatearPesos(valorTotal) }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </PanelTabla>
    </PaginaPos>
</template>
