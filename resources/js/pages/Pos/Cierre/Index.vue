<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import FiltroVentas from '@/components/Pos/FiltroVentas.vue';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import PestanasConsolidado from '@/components/Pos/PestanasConsolidado.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import { Button } from '@/components/ui/button';
import {
    claseDiferencia,
    describirDiferencia,
    formatearFecha,
    formatearPesos,
} from '@/lib/formato';
import pos from '@/routes/pos';
import type { FilaCierreCaja, Sede } from '@/types';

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
    filas: FilaCierreCaja[];
    valorTotalAConsignar: number;
}>();
</script>

<template>
    <Head title="Cierres de caja" />

    <PaginaPos>
        <PestanasConsolidado activa="Cierres de caja" />

        <header
            class="rv flex flex-wrap items-end justify-between gap-5"
            style="--i: 1"
        >
            <div class="flex flex-col gap-2">
                <h1
                    class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
                >
                    Cierres de caja
                </h1>
                <p class="text-[17px] leading-[1.6] text-muted-foreground">
                    Estado del cierre y arqueo de cada sede en los días del
                    rango elegido.
                </p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <Button
                    variant="outline"
                    as-child
                    class="boton-plano h-12 rounded-full border-line-strong bg-card px-[22px] text-[15px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card"
                >
                    <a
                        :href="
                            pos.cierres.exportar.url({
                                query: { desde, hasta, sede_id: sedeId },
                            })
                        "
                        title="Descargar CSV"
                        >Exportar</a
                    >
                </Button>
            </div>
        </header>

        <FiltroVentas
            :ruta="pos.cierres.index.url()"
            :desde="desde"
            :hasta="hasta"
            :sede-id="sedeId"
            :sedes="sedes"
        />

        <div class="rv flex flex-wrap justify-end gap-4" style="--i: 2">
            <div
                class="flex items-center gap-3.5 rounded-[18px] border border-brand-gold/55 bg-cream px-[22px] py-4"
            >
                <span class="text-sm text-muted-foreground"
                    >Total a consignar de las sedes cerradas:</span
                >
                <span
                    class="font-heading text-2xl leading-[normal] font-extrabold"
                    >{{ formatearPesos(valorTotalAConsignar) }}</span
                >
            </div>
        </div>

        <PanelTabla
            titulo="Arqueos por sede"
            :indice="3"
            relleno="16px"
            ocultar-titulo
        >
            <table class="min-w-[1000px]">
                <thead>
                    <tr>
                        <th scope="col">Sede</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="text-right">Efectivo contado</th>
                        <th scope="col">Arqueo efectivo</th>
                        <th scope="col">Arqueo datáfono</th>
                        <th scope="col">Arqueo QR</th>
                        <th scope="col" class="text-right">A consignar</th>
                        <th scope="col">
                            <span class="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="fila in filas"
                        :key="`${fila.sede.id}-${fila.fecha}`"
                    >
                        <td class="font-semibold">{{ fila.sede.nombre }}</td>
                        <td class="whitespace-nowrap">
                            {{ formatearFecha(fila.fecha) }}
                        </td>
                        <td>
                            <span
                                class="inline-flex rounded-full px-3 py-[5px] text-[13px] leading-[normal] font-semibold"
                                :class="
                                    fila.cierre
                                        ? 'bg-ok-bg text-success'
                                        : 'bg-cream text-warning'
                                "
                                >{{
                                    fila.cierre ? 'Cerrado' : 'Sin cerrar'
                                }}</span
                            >
                        </td>
                        <template v-if="fila.cierre">
                            <td
                                class="text-right font-heading whitespace-nowrap"
                            >
                                {{
                                    formatearPesos(
                                        fila.cierre.valor_efectivo_contado,
                                    )
                                }}
                            </td>
                            <td
                                class="font-semibold"
                                :class="
                                    claseDiferencia(
                                        fila.cierre.valor_diferencia_efectivo,
                                    )
                                "
                            >
                                {{
                                    describirDiferencia(
                                        fila.cierre.valor_diferencia_efectivo,
                                    )
                                }}
                            </td>
                            <td
                                class="font-semibold"
                                :class="
                                    claseDiferencia(
                                        fila.cierre.valor_diferencia_datafono,
                                    )
                                "
                            >
                                {{
                                    describirDiferencia(
                                        fila.cierre.valor_diferencia_datafono,
                                    )
                                }}
                            </td>
                            <td
                                class="font-semibold"
                                :class="
                                    claseDiferencia(
                                        fila.cierre.valor_diferencia_qr,
                                    )
                                "
                            >
                                {{
                                    describirDiferencia(
                                        fila.cierre.valor_diferencia_qr,
                                    )
                                }}
                            </td>
                            <td
                                class="text-right font-heading whitespace-nowrap"
                            >
                                {{
                                    formatearPesos(
                                        Math.max(
                                            0,
                                            Number(
                                                fila.cierre.valor_a_consignar,
                                            ),
                                        ),
                                    )
                                }}
                                <span
                                    v-if="
                                        Number(fila.cierre.valor_a_consignar) <
                                        0
                                    "
                                    class="block font-sans text-xs text-warning"
                                    >Faltante
                                    {{
                                        formatearPesos(
                                            -Number(
                                                fila.cierre.valor_a_consignar,
                                            ),
                                        )
                                    }}</span
                                >
                            </td>
                        </template>
                        <td v-else colspan="5" class="text-muted-foreground">
                            —
                        </td>
                        <td>
                            <Button
                                variant="outline"
                                as-child
                                class="min-h-9 rounded-[10px] border-line-strong bg-transparent px-3.5 text-[13px] font-semibold shadow-none hover:bg-transparent dark:bg-transparent dark:hover:bg-transparent"
                            >
                                <Link
                                    :href="
                                        pos.sedes.cierre.show(fila.sede.id, {
                                            query: { fecha: fila.fecha },
                                        })
                                    "
                                    >Ver</Link
                                >
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="filas.length === 0">
                        <td
                            colspan="9"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No hay cierres con estos filtros.
                        </td>
                    </tr>
                </tbody>
            </table>
        </PanelTabla>
    </PaginaPos>
</template>
