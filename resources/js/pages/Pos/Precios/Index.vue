<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import PrecioCursoController from '@/actions/App/Http/Controllers/Pos/PrecioCursoController';
import InputDinero from '@/components/InputDinero.vue';
import InputError from '@/components/InputError.vue';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import { Button } from '@/components/ui/button';
import pos from '@/routes/pos';
import type { FilaPrecioCurso } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Punto de venta', href: pos.inicio.index() },
            { title: 'Precios de los cursos', href: '' },
        ],
    },
});

defineProps<{ filas: FilaPrecioCurso[] }>();
</script>

<template>
    <Head title="Precios de los cursos" />

    <PaginaPos>
        <header class="rv flex flex-col gap-2" style="--i: 1">
            <h1
                class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
            >
                Precios de los cursos
            </h1>
            <p class="text-[17px] leading-[1.6] text-muted-foreground">
                Valor del curso según el tipo de comparendo, igual en todas las
                sedes. Un cambio aplica a los cursos que se registren desde ese
                momento; los ya registrados conservan su valor.
            </p>
        </header>

        <PanelTabla
            titulo="Precio por tipo de comparendo"
            :indice="2"
            relleno="16px"
        >
            <table class="min-w-[560px]">
                <thead>
                    <tr>
                        <th scope="col">Tipo</th>
                        <th scope="col">Valor del curso</th>
                        <th scope="col">
                            <span class="sr-only">Acciones</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="fila in filas" :key="fila.codigo">
                        <td class="font-semibold">Tipo {{ fila.codigo }}</td>
                        <td class="!py-3">
                            <Form
                                :id="`precio-${fila.codigo}`"
                                v-bind="PrecioCursoController.store.form()"
                                :options="{ preserveScroll: true }"
                                class="flex flex-col gap-1"
                                v-slot="{ errors }"
                            >
                                <input
                                    type="hidden"
                                    name="codigo_infraccion"
                                    :value="fila.codigo"
                                />
                                <InputDinero
                                    name="valor_curso"
                                    class="campo-sicop max-w-[200px] [--alto-campo:42px]"
                                    :aria-label="`Valor del curso para el tipo ${fila.codigo}`"
                                    placeholder="Sin precio"
                                    :default-value="fila.valor_curso"
                                    required
                                />
                                <InputError :message="errors.valor_curso" />
                            </Form>
                        </td>
                        <td class="!py-3 text-right">
                            <Button
                                type="submit"
                                :form="`precio-${fila.codigo}`"
                                class="boton-plano min-h-[38px] rounded-[10px] px-4 text-[13px] font-bold hover:bg-primary"
                                >Guardar</Button
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </PanelTabla>
    </PaginaPos>
</template>
