<script setup lang="ts">
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import CierreCajaController from '@/actions/App/Http/Controllers/Pos/CierreCajaController';
import GastoCajaController from '@/actions/App/Http/Controllers/Pos/GastoCajaController';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import FormularioArqueo from '@/components/Pos/FormularioArqueo.vue';
import FormularioGasto from '@/components/Pos/FormularioGasto.vue';
import ResultadoArqueo from '@/components/Pos/ResultadoArqueo.vue';
import ResumenCaja from '@/components/Pos/ResumenCaja.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatearPesos, hoy } from '@/lib/formato';
import pos from '@/routes/pos';
import type {
    CierreCaja,
    GastoCaja,
    ResumenCaja as ResumenCajaDelDia,
    ResumenFupa,
    Sede,
} from '@/types';

const page = usePage();

const props = defineProps<{
    sede: Sede;
    fecha: string;
    resumen: ResumenCajaDelDia;
    gastos: GastoCaja[];
    valorGastos: number;
    valorEfectivoEsperado: number;
    valorAcumuladoPorConsignar: number;
    valorDisponibleParaGastos: number;
    estaCerrado: boolean;
    fupa: ResumenFupa;
    cierre: CierreCaja | null;
    yaSeConsigno: boolean;
    cursosIncompletos: number;
}>();

const gastoAbierto = ref(false);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Punto de venta', href: pos.inicio.index() },
            { title: 'Cierre de caja', href: '' },
        ],
    },
});

function cambiarDia(fecha: string | number): void {
    if (fecha) {
        router.get(
            pos.sedes.cierre.show(props.sede.id),
            { fecha },
            { preserveScroll: true },
        );
    }
}
</script>

<template>
    <Head :title="`Cierre de caja · ${sede.nombre}`" />

    <PaginaPos>
        <header
            class="rv flex flex-wrap items-end justify-between gap-5"
            style="--i: 1"
        >
            <div class="flex flex-col gap-2.5">
                <div class="flex flex-wrap items-center gap-3">
                    <h1
                        class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
                    >
                        Cierre de caja
                    </h1>
                    <span
                        class="inline-flex rounded-full px-3 py-[5px] text-[13px] leading-[normal] font-semibold"
                        :class="
                            estaCerrado
                                ? 'bg-ok-bg text-success'
                                : 'bg-cream text-warning'
                        "
                        >{{ estaCerrado ? 'Día cerrado' : 'Día abierto' }}</span
                    >
                </div>
                <p class="text-[17px] leading-[1.6] text-muted-foreground">
                    {{ sede.nombre }} · {{ sede.ciudad }}
                </p>
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <div class="flex min-w-[200px] flex-col gap-2">
                    <Label
                        for="fecha"
                        class="text-sm leading-[normal] font-semibold"
                        >Día</Label
                    >
                    <Input
                        id="fecha"
                        type="date"
                        class="campo-sicop"
                        :max="hoy()"
                        :model-value="fecha"
                        @update:model-value="cambiarDia"
                    />
                </div>
                <Form
                    v-if="
                        cierre &&
                        !yaSeConsigno &&
                        page.props.auth.permisos.gestionarPos
                    "
                    v-bind="CierreCajaController.reabrir.form(sede.id)"
                    v-slot="{ processing }"
                >
                    <input type="hidden" name="fecha" :value="fecha" />
                    <Button
                        variant="outline"
                        :disabled="processing"
                        title="Descarta el arqueo para corregir y volver a cerrar."
                        class="boton-plano h-[50px] rounded-full border-line-strong bg-card px-[22px] text-[15px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card"
                        >Reabrir el día</Button
                    >
                </Form>
            </div>
        </header>

        <ResumenCaja
            :resumen="resumen"
            :valor-gastos="valorGastos"
            :valor-efectivo-esperado="valorEfectivoEsperado"
            :valor-acumulado-por-consignar="valorAcumuladoPorConsignar"
        />

        <section class="rv flex flex-col gap-3.5" style="--i: 3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-heading text-lg leading-[normal] font-bold">
                    Gastos del día
                </h2>
                <Dialog
                    v-if="sede.es_activa && !estaCerrado"
                    v-model:open="gastoAbierto"
                >
                    <DialogTrigger as-child>
                        <Button
                            variant="outline"
                            class="boton-plano h-11 rounded-full border-line-strong bg-card px-[22px] text-[15px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card"
                            >Registrar gasto</Button
                        >
                    </DialogTrigger>
                    <DialogContent class="sm:max-w-[640px]">
                        <DialogHeader>
                            <DialogTitle>Gasto del día</DialogTitle>
                            <DialogDescription
                                >Se paga con el efectivo de la caja y se ve en
                                el cierre de este día.</DialogDescription
                            >
                        </DialogHeader>
                        <FormularioGasto
                            :sede-id="sede.id"
                            :fecha="fecha"
                            :disponible="valorDisponibleParaGastos"
                            @registrado="gastoAbierto = false"
                        />
                    </DialogContent>
                </Dialog>
            </div>
            <PanelTabla titulo="Gastos del día" sin-animacion ocultar-titulo>
                <table class="min-w-0">
                    <thead>
                        <tr>
                            <th scope="col">Concepto</th>
                            <th scope="col" class="text-right">Valor</th>
                            <th scope="col">Soporte</th>
                            <th scope="col">
                                <span class="sr-only">Acciones</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="gasto in gastos" :key="gasto.id">
                            <td>{{ gasto.concepto }}</td>
                            <td
                                class="text-right font-heading whitespace-nowrap"
                            >
                                {{ formatearPesos(gasto.valor_gasto) }}
                            </td>
                            <td>
                                <a
                                    v-if="gasto.nombre_soporte"
                                    :href="
                                        pos.cierre.gastos.soporte.url(gasto.id)
                                    "
                                    class="rounded-sm font-semibold text-success hover:underline"
                                    >{{ gasto.nombre_soporte }}</a
                                >
                                <span v-else class="text-muted-foreground"
                                    >Sin soporte</span
                                >
                            </td>
                            <td>
                                <Form
                                    v-if="!estaCerrado"
                                    v-bind="
                                        GastoCajaController.destroy.form(
                                            gasto.id,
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
                        <tr v-if="gastos.length === 0">
                            <td
                                colspan="4"
                                class="px-4 py-6 text-center text-muted-foreground"
                            >
                                No hay gastos registrados este día.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </PanelTabla>
        </section>

        <section class="rv flex flex-col gap-3.5" style="--i: 4">
            <h2 class="font-heading text-lg leading-[normal] font-bold">
                FUPA
            </h2>
            <div
                class="grid grid-cols-[repeat(auto-fit,minmax(min(200px,100%),1fr))] gap-4"
            >
                <div
                    v-for="dato in [
                        { titulo: 'Al iniciar el día', valor: fupa.al_iniciar },
                        {
                            titulo: 'Cursos del día',
                            valor: fupa.cursos_del_dia,
                        },
                        { titulo: 'Quedan para mañana', valor: fupa.quedan },
                    ]"
                    :key="dato.titulo"
                    class="rounded-[18px] border bg-card p-[22px]"
                >
                    <p class="text-sm text-muted-foreground">
                        {{ dato.titulo }}
                    </p>
                    <p
                        class="mt-1.5 font-heading text-[32px] leading-[normal] font-bold"
                        :class="{ 'text-danger': dato.valor < 0 }"
                    >
                        {{ dato.valor }}
                    </p>
                </div>
            </div>
            <p v-if="cierre?.nombre_pantallazo_fupa" class="text-sm">
                Pantallazo:
                <a
                    :href="pos.cierres.pantallazoFupa.url(cierre.id)"
                    class="rounded-sm font-semibold text-success hover:underline"
                    >{{ cierre.nombre_pantallazo_fupa }}</a
                >
            </p>
            <p v-else-if="!estaCerrado" class="text-sm text-muted-foreground">
                Al cerrar el día adjunte el pantallazo de las FUPAs.
            </p>
        </section>

        <section class="rv flex flex-col gap-3.5" style="--i: 4">
            <h2 class="font-heading text-lg leading-[normal] font-bold">
                Asistencia
            </h2>
            <p v-if="cierre?.nombre_asistencia" class="text-sm">
                Archivo:
                <a
                    :href="pos.cierres.asistencia.url(cierre.id)"
                    class="rounded-sm font-semibold text-success hover:underline"
                    >{{ cierre.nombre_asistencia }}</a
                >
            </p>
            <p v-else-if="!estaCerrado" class="text-sm text-muted-foreground">
                Al cerrar el día adjunte el archivo de asistencia.
            </p>
        </section>

        <ResultadoArqueo v-if="cierre" :cierre="cierre" />

        <section
            v-if="cierre"
            class="rv flex flex-wrap items-center justify-between gap-4 rounded-[22px] border bg-card px-7 py-6"
            style="--i: 5"
        >
            <p class="text-sm text-muted-foreground">
                Este día ya cuenta en el acumulado de la sede. Puede consignarlo
                cuando quiera.
            </p>
            <Button
                as-child
                class="boton-plano h-12 rounded-full px-[26px] text-[15px] font-bold hover:bg-primary"
            >
                <Link
                    :href="
                        pos.consignaciones.index({
                            query: { sede_id: sede.id },
                        })
                    "
                    >Ir a consignaciones</Link
                >
            </Button>
        </section>

        <section
            v-if="!cierre && !estaCerrado && sede.es_activa"
            class="rv flex flex-col gap-[18px] rounded-[22px] border bg-card px-7 py-6"
            style="--i: 5"
        >
            <h2 class="font-heading text-lg leading-[normal] font-bold">
                Cerrar el día
            </h2>
            <FormularioArqueo
                :sede-id="sede.id"
                :fecha="fecha"
                :cursos-incompletos="cursosIncompletos"
            />
        </section>
    </PaginaPos>
</template>
