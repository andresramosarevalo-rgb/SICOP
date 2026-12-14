<script setup lang="ts">
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import InputDinero from '@/components/InputDinero.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatearPesos, hoy } from '@/lib/formato';
import CamposPago from '@/components/Pos/CamposPago.vue';
import type { Curso, Opcion, OpcionTipoDocumento, PreciosCurso } from '@/types';

const props = defineProps<{
    errors: Record<string, string | undefined>;
    tiposDocumento: OpcionTipoDocumento[];
    codigosInfraccion: Opcion[];
    formasPago: Opcion[];
    referidos: Opcion[];
    porcentajesDescuento: number[];
    precios: PreciosCurso;
    curso?: Curso;
}>();

const codigo = ref(props.curso?.codigo_infraccion ?? '');

const descuentoInicial = Number(props.curso?.valor_descuento ?? 0);

const conDescuento = ref(descuentoInicial > 0);

const fupaInicial = Number(props.curso?.valor_fupa ?? 0);

const conFupa = ref(fupaInicial > 0);

const porcentaje = ref(
    props.curso
        ? Number(props.curso.porcentaje_descuento)
        : props.porcentajesDescuento[0],
);

const valorCurso = computed(
    () => props.precios[codigo.value]?.[porcentaje.value],
);

const horaInicio = ref(props.curso?.hora_inicio?.slice(0, 5) ?? '');

/**
 * El servidor calcula la hora de fin; aquí solo se muestra.
 */
const horaFin = computed(() => {
    const [hora, minutos] = horaInicio.value.split(':');

    return minutos && Number(hora) < 22
        ? `${String(Number(hora) + 2).padStart(2, '0')}:${minutos}`
        : '';
});

const claseSelect = 'campo-sicop';

const claseEtiqueta = 'text-sm leading-[normal] font-semibold';
</script>

<template>
    <div
        class="grid grid-cols-[repeat(auto-fit,minmax(min(240px,100%),1fr))] gap-5"
    >
        <h2
            class="col-span-full border-b border-line-faint pb-3 font-heading text-base leading-[normal] font-bold"
        >
            Identificación del cliente
        </h2>
        <div class="flex flex-col gap-2">
            <Label for="tipo_documento" :class="claseEtiqueta"
                >Tipo de documento</Label
            >
            <select
                id="tipo_documento"
                name="tipo_documento"
                :class="claseSelect"
                required
            >
                <option
                    v-for="tipo in tiposDocumento"
                    :key="tipo.valor"
                    :value="tipo.valor"
                    :selected="
                        tipo.valor ===
                        (curso?.tipo_documento ?? tiposDocumento[0]?.valor)
                    "
                >
                    {{ tipo.etiqueta }}
                </option>
            </select>
            <InputError :message="errors.tipo_documento" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="numero_documento" :class="claseEtiqueta"
                >Número de documento</Label
            >
            <Input
                class="campo-sicop"
                id="numero_documento"
                name="numero_documento"
                :default-value="curso?.numero_documento"
                required
            />
            <InputError :message="errors.numero_documento" />
        </div>
        <h2
            class="col-span-full mt-2 border-b border-line-faint pb-3 font-heading text-base leading-[normal] font-bold"
        >
            Curso y datos de contacto
        </h2>
        <div class="flex flex-col gap-2">
            <Label for="fecha" :class="claseEtiqueta">Fecha</Label>
            <Input
                class="campo-sicop"
                id="fecha"
                name="fecha"
                type="date"
                :max="hoy()"
                :default-value="curso?.fecha ?? hoy()"
                required
            />
            <InputError :message="errors.fecha" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="codigo_infraccion" :class="claseEtiqueta"
                >Tipo de comparendo</Label
            >
            <select
                id="codigo_infraccion"
                v-model="codigo"
                name="codigo_infraccion"
                :class="claseSelect"
                required
            >
                <option value="" disabled>Seleccione el tipo</option>
                <option
                    v-for="opcion in codigosInfraccion"
                    :key="opcion.valor"
                    :value="opcion.valor"
                >
                    {{ opcion.etiqueta }}
                </option>
            </select>
            <InputError :message="errors.codigo_infraccion" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="porcentaje_descuento" :class="claseEtiqueta"
                >Descuento del comparendo</Label
            >
            <select
                id="porcentaje_descuento"
                v-model="porcentaje"
                name="porcentaje_descuento"
                :class="claseSelect"
                required
            >
                <option
                    v-for="opcion in porcentajesDescuento"
                    :key="opcion"
                    :value="opcion"
                >
                    {{ opcion }} %
                </option>
            </select>
            <InputError :message="errors.porcentaje_descuento" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="valor_curso" :class="claseEtiqueta"
                >Valor del curso</Label
            >
            <Input
                class="campo-sicop"
                id="valor_curso"
                :model-value="valorCurso ? formatearPesos(valorCurso) : ''"
                placeholder="Según el comparendo y su descuento"
                aria-describedby="sin_precio"
                readonly
            />
            <p
                id="sin_precio"
                class="text-sm text-warning empty:hidden"
                aria-live="polite"
            >
                {{
                    codigo && !valorCurso
                        ? 'Este tipo no tiene valor. Pídalo al súper administrador.'
                        : ''
                }}
            </p>
        </div>
        <div class="flex flex-col gap-2">
            <Label for="con_descuento" :class="claseEtiqueta">Descuento</Label>
            <select
                id="con_descuento"
                v-model="conDescuento"
                :class="claseSelect"
            >
                <option :value="false">Sin descuento</option>
                <option :value="true">Con descuento</option>
            </select>
        </div>
        <div v-if="conDescuento" class="flex flex-col gap-2">
            <Label for="valor_descuento" :class="claseEtiqueta"
                >Valor del descuento</Label
            >
            <InputDinero
                class="campo-sicop"
                id="valor_descuento"
                name="valor_descuento"
                placeholder="Pesos que se rebajan"
                :default-value="descuentoInicial || null"
                required
            />
            <InputError :message="errors.valor_descuento" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="con_fupa" :class="claseEtiqueta">FUPA</Label>
            <select id="con_fupa" v-model="conFupa" :class="claseSelect">
                <option :value="false">Sin FUPA</option>
                <option :value="true">Con FUPA</option>
            </select>
        </div>
        <div v-if="conFupa" class="flex flex-col gap-2">
            <Label for="valor_fupa" :class="claseEtiqueta"
                >Valor de la FUPA</Label
            >
            <InputDinero
                class="campo-sicop"
                id="valor_fupa"
                name="valor_fupa"
                placeholder="Pesos que se suman"
                :default-value="fupaInicial || null"
                required
            />
            <InputError :message="errors.valor_fupa" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="celular" :class="claseEtiqueta">Celular</Label>
            <Input
                class="campo-sicop"
                id="celular"
                name="celular"
                type="tel"
                :default-value="curso?.celular"
                required
            />
            <InputError :message="errors.celular" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="numero_certificado" :class="claseEtiqueta"
                >Número de certificado</Label
            >
            <Input
                class="campo-sicop"
                id="numero_certificado"
                name="numero_certificado"
                :default-value="curso?.numero_certificado"
                required
            />
            <InputError :message="errors.numero_certificado" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="numero_comparendo" :class="claseEtiqueta"
                >Número de comparendo</Label
            >
            <Input
                class="campo-sicop"
                id="numero_comparendo"
                name="numero_comparendo"
                :default-value="curso?.numero_comparendo"
                required
            />
            <InputError :message="errors.numero_comparendo" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="secretaria_transito" :class="claseEtiqueta"
                >Secretaría de tránsito</Label
            >
            <Input
                class="campo-sicop"
                id="secretaria_transito"
                name="secretaria_transito"
                :default-value="curso?.secretaria_transito"
                required
            />
            <InputError :message="errors.secretaria_transito" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="hora_inicio" :class="claseEtiqueta"
                >Hora de inicio</Label
            >
            <Input
                class="campo-sicop"
                id="hora_inicio"
                name="hora_inicio"
                type="time"
                v-model="horaInicio"
                max="21:59"
                aria-describedby="hora_fin"
                required
            />
            <p
                id="hora_fin"
                class="text-sm text-muted-foreground"
                aria-live="polite"
            >
                {{
                    horaFin
                        ? `Termina a las ${horaFin}`
                        : 'Termina dos horas después'
                }}
            </p>
            <InputError :message="errors.hora_inicio" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="referido" :class="claseEtiqueta">Referido</Label>
            <select id="referido" name="referido" :class="claseSelect">
                <option value="" :selected="!curso?.referido">
                    Sin referido
                </option>
                <option
                    v-for="referido in referidos"
                    :key="referido.valor"
                    :value="referido.valor"
                    :selected="referido.valor === curso?.referido"
                >
                    {{ referido.etiqueta }}
                </option>
            </select>
            <InputError :message="errors.referido" />
        </div>
        <fieldset
            class="col-span-full mt-2 min-w-0 rounded-2xl border border-line-cream bg-cream/40 p-5"
        >
            <legend class="px-2 font-heading text-sm font-bold">
                Información de pago
            </legend>
            <div
                class="grid grid-cols-[repeat(auto-fit,minmax(min(240px,100%),1fr))] gap-5"
            >
                <CamposPago
                    :errors="errors"
                    :formas-pago="formasPago"
                    :forma-pago="curso?.forma_pago"
                    :valor-efectivo="curso?.valor_efectivo"
                    :valor-datafono="curso?.valor_datafono"
                    :valor-qr="curso?.valor_qr"
                />
            </div>
        </fieldset>
    </div>
</template>
