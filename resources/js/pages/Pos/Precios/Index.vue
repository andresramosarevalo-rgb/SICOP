<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import PrecioCursoController from '@/actions/App/Http/Controllers/Pos/PrecioCursoController';
import InputDinero from '@/components/InputDinero.vue';
import InputError from '@/components/InputError.vue';
import PaginaPos from '@/components/Pos/PaginaPos.vue';
import PanelTabla from '@/components/Pos/PanelTabla.vue';
import { Button } from '@/components/ui/button';
import { formatearPesos } from '@/lib/formato';
import pos from '@/routes/pos';
import type { FilaPrecioCurso } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Punto de venta', href: pos.inicio.index() },
            { title: 'Valores de los comparendos', href: '' },
        ],
    },
});

defineProps<{
    porcentajesDescuento: number[];
    filas: FilaPrecioCurso[];
}>();
</script>

<template>
    <Head title="Valores de los comparendos" />

    <PaginaPos>
        <header class="rv flex flex-col gap-2" style="--i: 1">
            <h1
                class="font-heading text-3xl leading-[1.15] font-extrabold md:text-[34px]"
            >
                Valores de los comparendos
            </h1>
            <p class="text-[17px] leading-[1.6] text-muted-foreground">
                Valor de cada tipo de comparendo, igual en todas las sedes. El
                curso vale la cuarta parte del comparendo ya descontado,
                aproximada hacia arriba a la centena. Un cambio aplica a los
                cursos que se registren desde ese momento; los ya registrados
                conservan su valor.
            </p>
        </header>

        <PanelTabla
            titulo="Valor por tipo de comparendo"
            :indice="2"
            relleno="16px"
        >
            <table class="min-w-[560px]">
                <thead>
                    <tr>
                        <th scope="col">Tipo</th>
                        <th scope="col">Valor del comparendo</th>
                        <th
                            v-for="porcentaje in porcentajesDescuento"
                            :key="porcentaje"
                            scope="col"
                        >
                            Curso con {{ porcentaje }} %
                        </th>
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
                                    name="valor_comparendo"
                                    class="campo-sicop max-w-[200px] [--alto-campo:42px]"
                                    :aria-label="`Valor del comparendo tipo ${fila.codigo}`"
                                    placeholder="Sin valor"
                                    :default-value="fila.valor_comparendo"
                                    required
                                />
                                <InputError
                                    :message="errors.valor_comparendo"
                                />
                            </Form>
                        </td>
                        <td
                            v-for="porcentaje in porcentajesDescuento"
                            :key="porcentaje"
                            class="whitespace-nowrap"
                        >
                            {{
                                fila.valores_curso
                                    ? formatearPesos(
                                          fila.valores_curso[porcentaje],
                                      )
                                    : '—'
                            }}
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
