<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import FiltroVentas from '@/components/Pos/FiltroVentas.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import PestanasConsolidado from '@/components/Pos/PestanasConsolidado.vue';
import { Button } from '@/components/ui/button';
import {
    etiquetaFormaPago,
    formatearFecha,
    formatearPesos,
} from '@/lib/formato';
import pos from '@/routes/pos';
import type { Curso, Sede } from '@/types';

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
    cursos: Curso[];
    valorTotal: number;
}>();
</script>

<template>
    <Head title="Consolidado Sedes" />

    <PaginaPos>
        <PestanasConsolidado activa="Consolidado sedes" />

        <header
            class="rv flex flex-wrap items-end justify-between gap-5"
            style="--i: 1"
        >
            <div class="flex flex-col gap-2">
                <h1
                    class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
                >
                    Consolidado Sedes
                </h1>
                <p class="text-[17px] leading-[1.6] text-muted-foreground">
                    Cursos registrados en las sedes en el rango de fechas
                    elegido.
                </p>
            </div>
            <Button
                variant="outline"
                as-child
                class="boton-plano h-12 rounded-full border-line-strong bg-card px-[22px] text-[15px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card"
            >
                <a
                    :href="
                        pos.cursos.exportar.url({
                            query: { desde, hasta, sede_id: sedeId },
                        })
                    "
                    title="Descargar CSV"
                    >Exportar</a
                >
            </Button>
        </header>

        <FiltroVentas
            :ruta="pos.cursos.index.url()"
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
                        <th scope="col">Tipo</th>
                        <th scope="col">N.º comparendo</th>
                        <th scope="col">Pago</th>
                        <th scope="col" class="text-right">Pago gestor</th>
                        <th scope="col" class="text-right">Valor</th>
                        <th scope="col">Desc. comparendo</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="curso in cursos" :key="curso.id">
                        <td class="font-semibold">{{ curso.sede?.nombre }}</td>
                        <td class="whitespace-nowrap">
                            {{ formatearFecha(curso.fecha) }}
                        </td>
                        <td class="whitespace-nowrap">
                            {{ curso.tipo_documento }}
                            {{ curso.numero_documento }}
                        </td>
                        <td>{{ curso.codigo_infraccion }}</td>
                        <td>{{ curso.numero_comparendo }}</td>
                        <td>{{ etiquetaFormaPago(curso.forma_pago) }}</td>
                        <td class="text-right whitespace-nowrap">
                            {{
                                Number(curso.valor_pago_gestor) > 0
                                    ? formatearPesos(
                                          curso.valor_pago_gestor ?? 0,
                                      )
                                    : '—'
                            }}
                        </td>
                        <td class="text-right font-heading whitespace-nowrap">
                            {{ formatearPesos(curso.valor_curso) }}
                            <span
                                v-if="Number(curso.valor_descuento) > 0"
                                class="block font-sans text-xs text-warning"
                                >Descuento
                                {{
                                    formatearPesos(curso.valor_descuento)
                                }}</span
                            >
                            <span
                                v-if="Number(curso.valor_fupa) > 0"
                                class="block font-sans text-xs text-muted-foreground"
                                >Incluye FUPA
                                {{ formatearPesos(curso.valor_fupa) }}</span
                            >
                        </td>
                        <td>
                            <span
                                v-if="Number(curso.porcentaje_descuento) > 0"
                                class="inline-flex rounded-full bg-cream px-2.5 py-1 text-xs font-semibold text-warning"
                                >{{
                                    Number(curso.porcentaje_descuento)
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
                                <Link :href="pos.cursos.edit(curso.id)">{{
                                    curso.dia_cerrado ? 'Ver' : 'Editar'
                                }}</Link>
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="cursos.length === 0">
                        <td
                            colspan="10"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No hay cursos registrados con estos filtros.
                        </td>
                    </tr>
                </tbody>
                <tfoot v-if="cursos.length > 0" class="border-t bg-secondary">
                    <tr>
                        <td colspan="7" class="py-4 font-bold">
                            Total · {{ cursos.length }}
                            {{ cursos.length === 1 ? 'curso' : 'cursos' }}
                        </td>
                        <td class="py-4 text-right font-heading">
                            {{ formatearPesos(valorTotal) }}
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </PanelTabla>
    </PaginaPos>
</template>
