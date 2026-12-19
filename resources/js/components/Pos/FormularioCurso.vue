<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { computed, nextTick, reactive } from 'vue';
import CamposCurso from '@/components/Pos/CamposCurso.vue';
import { Button } from '@/components/ui/button';
import { formatearPesos } from '@/lib/formato';
import pos from '@/routes/pos';
import type {
    Curso,
    Opcion,
    OpcionTipoDocumento,
    PreciosCurso,
    Sede,
} from '@/types';

const props = defineProps<{
    accion: { action: string; method: 'post' };
    sede: Sede;
    tiposDocumento: OpcionTipoDocumento[];
    codigosInfraccion: Opcion[];
    formasPago: Opcion[];
    referidos: Opcion[];
    porcentajesDescuento: number[];
    precios: PreciosCurso;
    valorFupa: string;
    curso?: Curso;
    etiquetaGuardar: string;
    soloLectura?: boolean;
}>();

const cobro = reactive({
    valor: props.curso
        ? valorCurso(
              props.curso.codigo_infraccion ?? '',
              Number(props.curso.porcentaje_descuento),
          )
        : 0,
    descuento: Number(props.curso?.valor_descuento ?? 0),
    formaPago: props.curso
        ? (props.curso.forma_pago ?? '')
        : (props.formasPago[0]?.valor ?? ''),
});

const etiquetaFormaPago = computed(
    () =>
        props.formasPago.find((opcion) => opcion.valor === cobro.formaPago)
            ?.etiqueta ?? '—',
);

function valorCurso(codigo: string, porcentaje: number): number {
    return Number(props.precios[codigo]?.[porcentaje] ?? 0);
}

/**
 * Mantiene el resumen del cobro al día con lo que se escribe en el formulario.
 */
function alEscribir(evento: Event): void {
    const formulario = evento.currentTarget as HTMLFormElement;

    // Los campos con v-model se actualizan en el siguiente ciclo.
    nextTick(() => {
        const datos = new FormData(formulario);

        cobro.valor = valorCurso(
            String(datos.get('codigo_infraccion') ?? ''),
            Number(datos.get('porcentaje_descuento')),
        );
        // GoPass reemplaza el descuento manual por el 5 % del valor del curso.
        cobro.descuento =
            datos.get('referido') === 'gopass'
                ? Math.round(cobro.valor * 5) / 100
                : Number(datos.get('valor_descuento')) || 0;
        cobro.formaPago = String(datos.get('forma_pago') ?? '');
    });
}
</script>

<template>
    <div class="flex flex-wrap items-start gap-6">
        <Form
            v-bind="accion"
            class="rv flex min-w-0 flex-[2_1_560px] flex-col gap-[22px] rounded-[22px] border bg-card p-8"
            style="--i: 2"
            v-slot="{ errors, processing }"
            @input="alEscribir"
            @change="alEscribir"
        >
            <fieldset :disabled="soloLectura" class="contents">
                <CamposCurso
                    :errors="errors"
                    :tipos-documento="tiposDocumento"
                    :codigos-infraccion="codigosInfraccion"
                    :formas-pago="formasPago"
                    :referidos="referidos"
                    :porcentajes-descuento="porcentajesDescuento"
                    :precios="precios"
                    :curso="curso"
                />
            </fieldset>
            <div
                class="flex flex-wrap justify-end gap-3 border-t border-line-faint pt-3"
            >
                <Button
                    variant="outline"
                    as-child
                    class="boton-plano h-12 rounded-full border-line-strong bg-card px-[22px] text-[15px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card"
                >
                    <Link :href="pos.sedes.cursos.index(sede.id)">{{
                        soloLectura ? 'Volver' : 'Cancelar'
                    }}</Link>
                </Button>
                <Button
                    v-if="!soloLectura"
                    :disabled="processing"
                    class="boton-plano h-12 rounded-full px-[26px] text-[15px] font-bold hover:bg-primary"
                >
                    {{ etiquetaGuardar }}
                </Button>
            </div>
        </Form>

        <aside
            class="rv flex min-w-0 flex-[1_1_280px] flex-col gap-[18px] rounded-[22px] border border-brand-gold/55 bg-cream p-7"
            style="--i: 3"
            aria-labelledby="resumen-cobro-title"
        >
            <h2
                id="resumen-cobro-title"
                class="font-heading text-lg leading-[normal] font-bold"
            >
                Resumen del cobro
            </h2>
            <div
                class="flex justify-between gap-3 text-[15px] leading-[normal]"
            >
                <span class="text-muted-foreground">Valor del curso</span>
                <span class="font-heading font-bold">{{
                    formatearPesos(cobro.valor)
                }}</span>
            </div>
            <div
                class="flex justify-between gap-3 text-[15px] leading-[normal]"
            >
                <span class="text-muted-foreground">Descuento</span>
                <span class="font-heading font-bold">{{
                    cobro.descuento > 0
                        ? `− ${formatearPesos(cobro.descuento)}`
                        : formatearPesos(0)
                }}</span>
            </div>
            <div
                v-if="Number(valorFupa) > 0"
                class="flex justify-between gap-3 text-[15px] leading-[normal]"
            >
                <span class="text-muted-foreground">FUPA</span>
                <span class="font-heading font-bold">{{
                    formatearPesos(valorFupa)
                }}</span>
            </div>
            <div
                class="flex justify-between gap-3 text-[15px] leading-[normal]"
            >
                <span class="text-muted-foreground">Forma de pago</span>
                <span class="font-heading font-bold">{{
                    etiquetaFormaPago
                }}</span>
            </div>
            <div
                class="flex justify-between gap-3 border-t border-line-cream pt-3.5 text-base leading-[normal]"
            >
                <span class="font-semibold">Total a cobrar</span>
                <span class="font-heading font-extrabold">{{
                    formatearPesos(
                        Math.max(0, cobro.valor - cobro.descuento) +
                            Number(valorFupa),
                    )
                }}</span>
            </div>
        </aside>
    </div>
</template>
