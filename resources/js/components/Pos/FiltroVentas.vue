<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Sede } from '@/types';

defineProps<{
    ruta: string;
    desde: string | null;
    hasta: string | null;
    sedeId?: number | null;
    sedes?: Pick<Sede, 'id' | 'nombre'>[];
}>();

const claseCampo = 'campo-sicop [--alto-campo:46px] [--relleno-campo:14px]';

const claseEtiqueta = 'text-sm leading-[normal] font-semibold';
</script>

<template>
    <Form
        :action="ruta"
        method="get"
        :options="{ preserveScroll: true }"
        class="rv flex flex-wrap items-end gap-4 rounded-[20px] border bg-card px-6 py-5"
        style="--i: 2"
        v-slot="{ errors }"
    >
        <div class="flex min-w-[180px] flex-col gap-2">
            <Label for="desde" :class="claseEtiqueta">Desde</Label>
            <Input
                id="desde"
                :key="desde ?? ''"
                name="desde"
                type="date"
                :class="claseCampo"
                :default-value="desde ?? undefined"
            />
            <InputError :message="errors.desde" />
        </div>
        <div class="flex min-w-[180px] flex-col gap-2">
            <Label for="hasta" :class="claseEtiqueta">Hasta</Label>
            <Input
                id="hasta"
                :key="hasta ?? ''"
                name="hasta"
                type="date"
                :class="claseCampo"
                :default-value="hasta ?? undefined"
            />
            <InputError :message="errors.hasta" />
        </div>
        <div v-if="sedes" class="flex min-w-[200px] flex-col gap-2">
            <Label for="sede_id" :class="claseEtiqueta">Sede</Label>
            <select
                id="sede_id"
                name="sede_id"
                :class="claseCampo"
                :value="sedeId ?? ''"
            >
                <option value="">Todas</option>
                <option v-for="sede in sedes" :key="sede.id" :value="sede.id">
                    {{ sede.nombre }}
                </option>
            </select>
            <InputError :message="errors.sede_id" />
        </div>
        <Button
            class="boton-plano h-[46px] rounded-full px-[26px] text-[15px] font-bold hover:bg-primary"
            >Filtrar</Button
        >
        <Button
            variant="ghost"
            as-child
            class="boton-plano h-[46px] rounded-full px-5 text-[15px] font-semibold text-muted-foreground hover:bg-transparent hover:text-muted-foreground"
        >
            <Link :href="ruta">Limpiar filtros</Link>
        </Button>
    </Form>
</template>
