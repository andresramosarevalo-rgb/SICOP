<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import CierreCajaController from '@/actions/App/Http/Controllers/Pos/CierreCajaController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import pos from '@/routes/pos';

defineProps<{
    sedeId: number;
    fecha: string;
    cursosIncompletos: number;
}>();
</script>

<template>
    <div
        v-if="cursosIncompletos > 0"
        role="alert"
        class="flex flex-wrap items-center justify-between gap-3 rounded-[18px] border border-brand-gold/55 bg-cream px-5 py-3.5"
    >
        <p class="flex items-center gap-3 text-[15px] font-semibold">
            <TriangleAlert
                class="size-5 shrink-0 text-warning"
                aria-hidden="true"
            />
            {{
                cursosIncompletos === 1
                    ? 'Falta completar la información de un curso. Complételo para cerrar el día.'
                    : `Falta completar la información de ${cursosIncompletos} cursos. Complételos para cerrar el día.`
            }}
        </p>
        <Link
            :href="
                pos.sedes.cursos.index(sedeId, {
                    query: { desde: fecha, hasta: fecha },
                })
            "
            class="rounded-sm font-semibold text-success hover:underline"
            >Ver cursos</Link
        >
    </div>
    <Form
        v-bind="CierreCajaController.store.form(sedeId)"
        class="flex flex-wrap items-center gap-4"
        v-slot="{ errors, processing }"
    >
        <input type="hidden" name="fecha" :value="fecha" />
        <Button
            :disabled="processing || cursosIncompletos > 0"
            class="boton-plano h-12 rounded-full px-[26px] text-[15px] font-bold hover:bg-primary"
            >Cerrar día</Button
        >
        <p class="text-sm text-muted-foreground">
            Congela las cifras del día para consignar el efectivo.
        </p>
        <InputError class="basis-full" :message="errors.fecha" />
    </Form>
</template>
