<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { formatearFecha } from '@/lib/formato';
import pos from '@/routes/pos';

const DIAS_VISIBLES = 5;

const page = usePage();

const dias = computed(() => page.props.diasSinCerrar ?? []);

const fechas = computed(() => {
    const visibles = dias.value.slice(0, DIAS_VISIBLES).map(formatearFecha);
    const restantes = dias.value.length - visibles.length;

    return visibles.join(', ') + (restantes > 0 ? ` y ${restantes} más` : '');
});
</script>

<template>
    <div
        v-if="dias.length > 0 && page.props.auth.sedeId"
        role="status"
        class="mx-auto w-full max-w-[1280px] px-4 pt-4 md:px-10 print:hidden"
    >
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-[18px] border border-brand-gold/55 bg-cream px-5 py-3.5"
        >
            <p class="flex items-center gap-3 text-[15px] font-semibold">
                <TriangleAlert
                    class="size-5 shrink-0 text-warning"
                    aria-hidden="true"
                />
                Pendiente cierre de caja ({{ fechas }})
            </p>
            <Button
                as-child
                class="boton-plano h-11 rounded-full px-6 text-[15px] font-bold hover:bg-primary"
            >
                <Link
                    :href="
                        pos.sedes.cierre.show(page.props.auth.sedeId, {
                            query: { fecha: dias[0] },
                        })
                    "
                    >Cerrar caja</Link
                >
            </Button>
        </div>
    </div>
</template>
