<script setup lang="ts">
import { computed } from 'vue';
import { formatearPesos } from '@/lib/formato';
import type { ResumenCaja } from '@/types';

const props = defineProps<{
    resumen: ResumenCaja;
    valorGastos: number;
    valorEfectivoEsperado: number;
    valorAcumuladoPorConsignar: number;
}>();

/**
 * Todo lo que entró en el día por efectivo, datáfono y QR.
 */
const ingresoDelDia = computed(
    () =>
        Number(props.resumen.valor_efectivo_ventas) +
        Number(props.resumen.valor_ventas_datafono) +
        Number(props.resumen.valor_ventas_qr),
);

/**
 * Lo que los pagos del día tomaron por encima de su efectivo y de la base.
 */
const faltante = computed(
    () =>
        -(props.valorEfectivoEsperado + Number(props.resumen.valor_base_caja)),
);
</script>

<template>
    <section class="rv rounded-[22px] border bg-card px-7 py-6" style="--i: 2">
        <dl
            class="grid grid-cols-[repeat(auto-fit,minmax(min(200px,100%),1fr))] gap-5"
        >
            <div>
                <dt class="text-sm leading-[normal] text-muted-foreground">
                    Base de caja
                </dt>
                <dd
                    class="mt-1 font-heading text-[22px] leading-[normal] font-bold"
                >
                    {{ formatearPesos(resumen.valor_base_caja) }}
                </dd>
            </div>
            <div>
                <dt class="text-sm leading-[normal] text-muted-foreground">
                    Ventas en efectivo
                </dt>
                <dd
                    class="mt-1 font-heading text-[22px] leading-[normal] font-bold"
                >
                    {{ formatearPesos(resumen.valor_efectivo_ventas) }}
                </dd>
                <dd class="mt-1 text-xs text-ink-3">
                    {{ resumen.cantidad_cursos }} cursos ·
                    {{ resumen.cantidad_soats }} SOAT
                </dd>
            </div>
            <div>
                <dt class="text-sm leading-[normal] text-muted-foreground">
                    Ventas en datáfono
                </dt>
                <dd
                    class="mt-1 font-heading text-[22px] leading-[normal] font-bold"
                >
                    {{ formatearPesos(resumen.valor_ventas_datafono) }}
                </dd>
            </div>
            <div>
                <dt class="text-sm leading-[normal] text-muted-foreground">
                    Ventas en QR
                </dt>
                <dd
                    class="mt-1 font-heading text-[22px] leading-[normal] font-bold"
                >
                    {{ formatearPesos(resumen.valor_ventas_qr) }}
                </dd>
            </div>
            <div>
                <dt class="text-sm leading-[normal] text-muted-foreground">
                    Pago a gestores
                </dt>
                <dd
                    class="mt-1 font-heading text-[22px] leading-[normal] font-bold"
                >
                    {{ formatearPesos(resumen.valor_pago_gestores) }}
                </dd>
            </div>
            <div>
                <dt class="text-sm leading-[normal] text-muted-foreground">
                    Gastos
                </dt>
                <dd
                    class="mt-1 font-heading text-[22px] leading-[normal] font-bold"
                >
                    − {{ formatearPesos(valorGastos) }}
                </dd>
            </div>
            <div class="col-span-full border-t border-line-faint pt-4">
                <dt class="text-sm leading-[normal] text-muted-foreground">
                    Ingreso del día
                </dt>
                <dd
                    class="mt-1 font-heading text-[26px] leading-[normal] font-extrabold"
                >
                    {{ formatearPesos(ingresoDelDia) }}
                </dd>
                <dd class="mt-1 text-xs text-ink-3">
                    Efectivo, datáfono y QR.
                </dd>
            </div>
            <div>
                <dt class="text-sm leading-[normal] text-muted-foreground">
                    Acumulado por consignar
                </dt>
                <dd
                    class="mt-1 font-heading text-[22px] leading-[normal] font-bold"
                    :class="{ 'text-danger': valorAcumuladoPorConsignar < 0 }"
                >
                    {{ formatearPesos(valorAcumuladoPorConsignar) }}
                </dd>
                <dd class="mt-1 text-xs text-ink-3">
                    De los días cerrados, menos lo consignado.
                </dd>
            </div>
            <div>
                <dt class="text-sm leading-[normal] text-muted-foreground">
                    Efectivo en caja
                </dt>
                <dd
                    class="mt-1 font-heading text-[22px] leading-[normal] font-bold"
                    :class="{ 'text-danger': valorEfectivoEsperado < 0 }"
                >
                    {{ formatearPesos(valorEfectivoEsperado) }}
                </dd>
                <dd class="mt-1 text-xs text-ink-3">
                    Sin contar la base de caja.
                </dd>
                <dd v-if="faltante > 0" class="mt-1 text-sm text-warning">
                    Los pagos del día superaron su efectivo y la base en
                    {{ formatearPesos(faltante) }}, que salen del acumulado sin
                    consignar.
                </dd>
            </div>
        </dl>
    </section>
</template>
