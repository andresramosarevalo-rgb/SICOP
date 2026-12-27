<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ConsignacionController from '@/actions/App/Http/Controllers/Pos/ConsignacionController';
import FiltroVentas from '@/components/Pos/FiltroVentas.vue';
import FormularioConsignacion from '@/components/Pos/FormularioConsignacion.vue';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import PestanasConsolidado from '@/components/Pos/PestanasConsolidado.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import { Button } from '@/components/ui/button';
import { formatearFecha, formatearPesos } from '@/lib/formato';
import pos from '@/routes/pos';
import type {
    Consignacion,
    DiaCerrado,
    FilaSaldoConsignacion,
    Sede,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Punto de venta', href: pos.inicio.index() },
            { title: 'Consignaciones', href: '' },
        ],
    },
});

const page = usePage();

const props = defineProps<{
    desde: string | null;
    hasta: string | null;
    sedes: Pick<Sede, 'id' | 'nombre'>[];
    filas: FilaSaldoConsignacion[];
    sedeId: number | null;
    consignaciones: Consignacion[];
    dias: DiaCerrado[];
}>();

const filaElegida = computed(() =>
    props.filas.find((fila) => fila.sede.id === props.sedeId),
);
</script>

<template>
    <Head title="Consignaciones" />

    <PaginaPos>
        <PestanasConsolidado activa="Consignaciones" />

        <header
            class="rv flex flex-wrap items-end justify-between gap-5"
            style="--i: 1"
        >
            <div class="flex flex-col gap-2">
                <h1
                    class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
                >
                    Consignaciones
                </h1>
                <p class="text-[17px] leading-[1.6] text-muted-foreground">
                    Efectivo acumulado de los días cerrados que falta consignar.
                    Se puede consignar todo o una parte, cualquier día.
                </p>
            </div>
            <Button
                v-if="
                    page.props.auth.permisos.gestionarPos &&
                    consignaciones.length > 0
                "
                variant="outline"
                as-child
                class="boton-plano h-12 rounded-full border-line-strong bg-card px-[22px] text-[15px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card"
            >
                <a
                    :href="
                        pos.consignaciones.zip.url({
                            query: { desde, hasta, sede_id: sedeId },
                        })
                    "
                    >Descargar .zip</a
                >
            </Button>
        </header>

        <FiltroVentas
            :ruta="pos.consignaciones.index.url()"
            :desde="desde"
            :hasta="hasta"
            :sede-id="sedeId"
            :sedes="sedes.length > 1 ? sedes : undefined"
        />

        <PanelTabla
            v-if="filas.length !== 1"
            titulo="Saldos por sede"
            compacta
            relleno="16px"
        >
            <table class="min-w-[900px]">
                <thead>
                    <tr>
                        <th scope="col">Sede</th>
                        <th scope="col" class="text-right">Acumulado</th>
                        <th scope="col" class="text-right">Consignado</th>
                        <th scope="col" class="text-right">Saldo pendiente</th>
                        <th scope="col">
                            <span class="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="fila in filas"
                        :key="fila.sede.id"
                        :class="{ 'bg-hover-row': fila.sede.id === sedeId }"
                    >
                        <td class="font-semibold">{{ fila.sede.nombre }}</td>
                        <td class="text-right font-heading whitespace-nowrap">
                            {{ formatearPesos(fila.valor_acumulado) }}
                        </td>
                        <td class="text-right font-heading whitespace-nowrap">
                            {{ formatearPesos(fila.valor_consignado) }}
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <span
                                class="font-heading font-bold"
                                :class="
                                    fila.valor_saldo > 0
                                        ? 'text-warning'
                                        : 'text-success'
                                "
                                >{{
                                    formatearPesos(
                                        Math.max(0, fila.valor_saldo),
                                    )
                                }}</span
                            >
                        </td>
                        <td>
                            <Button
                                variant="outline"
                                as-child
                                class="min-h-9 rounded-[10px] border-line-strong bg-transparent px-3.5 text-[13px] font-semibold shadow-none hover:bg-transparent dark:bg-transparent dark:hover:bg-transparent"
                            >
                                <Link
                                    :href="
                                        pos.consignaciones.index({
                                            query: {
                                                sede_id: fila.sede.id,
                                                desde,
                                                hasta,
                                            },
                                        })
                                    "
                                    >Consignar</Link
                                >
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="filas.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No hay sedes registradas.
                        </td>
                    </tr>
                </tbody>
            </table>
        </PanelTabla>

        <template v-if="filaElegida">
            <section
                class="rv flex flex-col gap-[18px] rounded-[22px] border bg-card px-7 py-6"
                style="--i: 3"
            >
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0 flex-[1_1_320px]">
                        <h2
                            class="font-heading text-lg leading-[normal] font-bold"
                        >
                            Consignar · {{ filaElegida.sede.nombre }}
                        </h2>
                        <p
                            v-if="filaElegida.valor_gastado_sin_cerrar > 0"
                            class="mt-2 text-sm text-muted-foreground"
                        >
                            Ya se descontaron
                            {{
                                formatearPesos(
                                    filaElegida.valor_gastado_sin_cerrar,
                                )
                            }}
                            de gastos de días sin cerrar.
                        </p>
                        <p
                            v-if="filaElegida.valor_saldo < 0"
                            class="mt-2 text-sm font-semibold text-warning"
                        >
                            Base de caja por reponer:
                            {{ formatearPesos(-filaElegida.valor_saldo) }}. Las
                            próximas ventas en efectivo la reponen.
                        </p>
                        <p
                            v-if="filaElegida.valor_saldo <= 0"
                            class="mt-2 text-sm text-muted-foreground"
                        >
                            No hay efectivo por consignar. El efectivo de un día
                            se suma aquí cuando se cierra la caja.
                        </p>
                    </div>
                    <div
                        class="rounded-[18px] border border-brand-gold/55 bg-cream px-[22px] py-4"
                    >
                        <p class="text-sm text-muted-foreground">
                            Acumulado por consignar
                        </p>
                        <p
                            class="mt-1 font-heading text-2xl leading-[normal] font-extrabold"
                        >
                            {{
                                formatearPesos(
                                    Math.max(0, filaElegida.valor_saldo),
                                )
                            }}
                        </p>
                    </div>
                </div>
                <FormularioConsignacion
                    v-if="filaElegida.valor_saldo > 0"
                    :key="`${filaElegida.sede.id}-${filaElegida.valor_saldo}`"
                    :sede-id="filaElegida.sede.id"
                    :saldo="filaElegida.valor_saldo"
                />
            </section>

            <PanelTabla
                titulo="Consignaciones registradas"
                :indice="4"
                compacta
            >
                <table class="min-w-[900px]">
                    <thead>
                        <tr>
                            <th scope="col">Fecha</th>
                            <th scope="col" class="text-right">Valor</th>
                            <th scope="col">Referencia</th>
                            <th scope="col">Comprobante</th>
                            <th scope="col">Registró</th>
                            <th scope="col">
                                <span class="sr-only">Acciones</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="consignacion in consignaciones"
                            :key="consignacion.id"
                        >
                            <td class="whitespace-nowrap">
                                {{
                                    formatearFecha(
                                        consignacion.fecha_consignacion,
                                    )
                                }}
                            </td>
                            <td
                                class="text-right font-heading whitespace-nowrap"
                            >
                                {{
                                    formatearPesos(
                                        consignacion.valor_consignado,
                                    )
                                }}
                            </td>
                            <td>{{ consignacion.referencia }}</td>
                            <td>
                                <a
                                    :href="
                                        pos.consignaciones.soporte.url(
                                            consignacion.id,
                                        )
                                    "
                                    class="rounded-sm font-semibold text-success hover:underline"
                                    >{{ consignacion.nombre_soporte }}</a
                                >
                            </td>
                            <td>{{ consignacion.registrado_por.name }}</td>
                            <td>
                                <Form
                                    v-if="page.props.auth.permisos.gestionarPos"
                                    v-bind="
                                        ConsignacionController.destroy.form(
                                            consignacion.id,
                                        )
                                    "
                                    class="flex justify-end"
                                    v-slot="{ processing }"
                                >
                                    <Button
                                        variant="outline"
                                        :disabled="processing"
                                        class="boton-plano min-h-9 rounded-[10px] border-line-strong bg-card px-3.5 text-[13px] font-semibold text-danger shadow-none hover:bg-card hover:text-danger dark:bg-card dark:hover:bg-card"
                                        >Eliminar</Button
                                    >
                                </Form>
                            </td>
                        </tr>
                        <tr v-if="consignaciones.length === 0">
                            <td
                                colspan="6"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                Esta sede aún no ha registrado consignaciones.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </PanelTabla>

            <PanelTabla titulo="Días cerrados" :indice="5" compacta>
                <table class="min-w-0">
                    <thead>
                        <tr>
                            <th scope="col">Día</th>
                            <th scope="col" class="text-right">
                                Efectivo del día
                            </th>
                            <th scope="col">
                                <span class="sr-only">Acciones</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="dia in dias" :key="dia.id">
                            <td class="whitespace-nowrap">
                                {{ formatearFecha(dia.fecha) }}
                            </td>
                            <td
                                class="text-right font-heading whitespace-nowrap"
                            >
                                {{
                                    formatearPesos(
                                        Math.max(
                                            0,
                                            Number(dia.valor_a_consignar),
                                        ),
                                    )
                                }}
                                <span
                                    v-if="Number(dia.valor_a_consignar) < 0"
                                    class="block font-sans text-xs text-warning"
                                    >Faltante
                                    {{
                                        formatearPesos(
                                            -Number(dia.valor_a_consignar),
                                        )
                                    }}</span
                                >
                            </td>
                            <td class="text-right">
                                <Button
                                    variant="outline"
                                    as-child
                                    class="min-h-9 rounded-[10px] border-line-strong bg-transparent px-3.5 text-[13px] font-semibold shadow-none hover:bg-transparent dark:bg-transparent dark:hover:bg-transparent"
                                >
                                    <Link
                                        :href="
                                            pos.sedes.cierre.show(
                                                filaElegida.sede.id,
                                                { query: { fecha: dia.fecha } },
                                            )
                                        "
                                        >Ver cierre</Link
                                    >
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="dias.length === 0">
                            <td
                                colspan="3"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                Esta sede aún no tiene días cerrados.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </PanelTabla>
        </template>
    </PaginaPos>
</template>
