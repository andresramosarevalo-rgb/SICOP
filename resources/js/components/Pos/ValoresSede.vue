<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import ValorSedeController from '@/actions/App/Http/Controllers/Pos/ValorSedeController';
import InputDinero from '@/components/InputDinero.vue';
import InputError from '@/components/InputError.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { FilaValorSede } from '@/types';

defineProps<{
    valorFupa: string | null;
    filas: FilaValorSede[];
}>();

const sedeAgregandoFupas = ref<number | null>(null);
</script>

<template>
    <Form
        v-bind="ValorSedeController.store.form()"
        :options="{ preserveScroll: true }"
        class="flex flex-col gap-5"
        v-slot="{ errors, processing }"
    >
        <p class="text-[15px] leading-[1.6] text-muted-foreground">
            La FUPA se suma automáticamente a los cursos de las sedes que la
            cobran. La base de caja es el efectivo con que abre cada día. Los
            cambios aplican desde ahora; los cursos ya registrados no cambian.
            Cada curso registrado gasta una FUPA de su sede.
        </p>

        <div
            class="rv flex flex-wrap items-end gap-4 rounded-[20px] border bg-card px-6 py-5"
            style="--i: 3"
        >
            <div class="flex min-w-[280px] flex-col gap-2">
                <Label
                    for="valor_fupa"
                    class="text-sm leading-[normal] font-semibold"
                    >Valor de la FUPA</Label
                >
                <InputDinero
                    id="valor_fupa"
                    name="valor_fupa"
                    class="campo-sicop"
                    placeholder="Sin valor"
                    :default-value="valorFupa"
                />
                <InputError :message="errors.valor_fupa" />
            </div>
        </div>

        <PanelTabla titulo="Valores por sede" :indice="4" relleno="16px">
            <table class="min-w-[720px]">
                <thead>
                    <tr>
                        <th scope="col">Sede</th>
                        <th scope="col">Base de caja</th>
                        <th scope="col">Cobra FUPA</th>
                        <th scope="col">FUPAs disponibles</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(sede, indice) in filas" :key="sede.id">
                        <td>
                            <span class="font-semibold">{{ sede.nombre }}</span>
                            <span class="block text-sm text-muted-foreground">{{
                                sede.ciudad
                            }}</span>
                            <input
                                type="hidden"
                                :name="`sedes[${indice}][id]`"
                                :value="sede.id"
                            />
                        </td>
                        <td class="!py-3">
                            <InputDinero
                                :name="`sedes[${indice}][valor_base_caja]`"
                                class="campo-sicop max-w-[200px] [--alto-campo:42px]"
                                :aria-label="`Base de caja de ${sede.nombre}`"
                                :default-value="sede.valor_base_caja"
                                required
                            />
                            <InputError
                                :message="
                                    errors[`sedes.${indice}.valor_base_caja`]
                                "
                            />
                        </td>
                        <td>
                            <input
                                type="hidden"
                                :name="`sedes[${indice}][cobra_fupa]`"
                                value="0"
                            />
                            <input
                                type="checkbox"
                                :name="`sedes[${indice}][cobra_fupa]`"
                                value="1"
                                class="m-0 size-5 accent-primary"
                                :aria-label="`${sede.nombre} cobra FUPA`"
                                :checked="sede.cobra_fupa"
                            />
                        </td>
                        <td>
                            <div class="flex items-center gap-3">
                                <span
                                    class="min-w-10 font-heading text-lg font-bold"
                                    :class="{
                                        'text-danger':
                                            sede.fupas_disponibles < 0,
                                    }"
                                    >{{ sede.fupas_disponibles }}</span
                                >
                                <Dialog
                                    :open="sedeAgregandoFupas === sede.id"
                                    @update:open="
                                        (abierto) =>
                                            (sedeAgregandoFupas = abierto
                                                ? sede.id
                                                : null)
                                    "
                                >
                                    <DialogTrigger as-child>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            class="min-h-9 rounded-[10px] border-line-strong bg-card px-3.5 text-[13px] font-semibold shadow-none hover:bg-card dark:bg-card dark:hover:bg-card"
                                            >Agregar</Button
                                        >
                                    </DialogTrigger>
                                    <DialogContent>
                                        <Form
                                            v-bind="
                                                ValorSedeController.agregarFupas.form(
                                                    sede.id,
                                                )
                                            "
                                            :options="{ preserveScroll: true }"
                                            class="space-y-6"
                                            @success="sedeAgregandoFupas = null"
                                            v-slot="{
                                                errors: erroresFupa,
                                                processing: agregando,
                                            }"
                                        >
                                            <DialogHeader>
                                                <DialogTitle
                                                    >Agregar FUPAs ·
                                                    {{
                                                        sede.nombre
                                                    }}</DialogTitle
                                                >
                                                <DialogDescription
                                                    >Hoy tiene
                                                    {{
                                                        sede.fupas_disponibles
                                                    }}. Se suman a las
                                                    disponibles.</DialogDescription
                                                >
                                            </DialogHeader>
                                            <div class="flex flex-col gap-2">
                                                <Label
                                                    :for="`cantidad_fupas_${sede.id}`"
                                                    class="text-sm font-semibold"
                                                    >Cantidad</Label
                                                >
                                                <Input
                                                    :id="`cantidad_fupas_${sede.id}`"
                                                    name="cantidad"
                                                    type="number"
                                                    min="1"
                                                    step="1"
                                                    class="campo-sicop"
                                                    required
                                                />
                                                <InputError
                                                    :message="
                                                        erroresFupa.cantidad
                                                    "
                                                />
                                            </div>
                                            <DialogFooter class="gap-2">
                                                <DialogClose as-child>
                                                    <Button
                                                        type="button"
                                                        variant="secondary"
                                                        >Cancelar</Button
                                                    >
                                                </DialogClose>
                                                <Button
                                                    type="submit"
                                                    :disabled="agregando"
                                                    >Agregar FUPAs</Button
                                                >
                                            </DialogFooter>
                                        </Form>
                                    </DialogContent>
                                </Dialog>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="filas.length === 0">
                        <td
                            colspan="4"
                            class="text-center text-muted-foreground"
                        >
                            No hay sedes registradas.
                        </td>
                    </tr>
                </tbody>
            </table>
        </PanelTabla>

        <div class="flex justify-end">
            <Button
                :disabled="processing || filas.length === 0"
                class="boton-plano h-12 rounded-full px-[26px] text-[15px] font-bold hover:bg-primary"
                >Guardar valores</Button
            >
        </div>
    </Form>
</template>
