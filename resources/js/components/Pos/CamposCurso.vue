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

const porcentaje = ref(
    props.curso ? Number(props.curso.porcentaje_descuento) : 50,
);

const valorCurso = computed(
    () => props.precios[codigo.value]?.[porcentaje.value],
);

const referido = ref<string>(props.curso?.referido ?? '');

/**
 * GoPass rebaja el 5 % del valor del curso y reemplaza el descuento manual; el servidor lo recalcula.
 */
const esGoPass = computed(() => referido.value === 'gopass');

const descuentoGoPass = computed(() =>
    valorCurso.value ? Math.round(Number(valorCurso.value) * 5) / 100 : null,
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
            >
                <option value="" :selected="curso && !curso.tipo_documento">
                    Seleccione el tipo
                </option>
                <option
                    v-for="tipo in tiposDocumento"
                    :key="tipo.valor"
                    :value="tipo.valor"
                    :selected="
                        tipo.valor ===
                        (curso
                            ? curso.tipo_documento
                            : tiposDocumento[0]?.valor)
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
                :default-value="curso?.numero_documento ?? undefined"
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
            >
                <option value="">Seleccione el tipo</option>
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
        <div v-if="esGoPass" class="flex flex-col gap-2">
            <Label for="descuento_gopass" :class="claseEtiqueta"
                >Descuento GoPass (5 %)</Label
            >
            <Input
                class="campo-sicop"
                id="descuento_gopass"
                :model-value="
                    descuentoGoPass === null
                        ? ''
                        : formatearPesos(descuentoGoPass)
                "
                placeholder="Según el valor del curso"
                readonly
            />
        </div>
        <div v-if="!esGoPass" class="flex flex-col gap-2">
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
        <div v-if="conDescuento && !esGoPass" class="flex flex-col gap-2">
            <Label for="valor_descuento" :class="claseEtiqueta"
                >Valor del descuento</Label
            >
            <InputDinero
                class="campo-sicop"
                id="valor_descuento"
                name="valor_descuento"
                placeholder="Pesos que se rebajan"
                :default-value="descuentoInicial || null"
            />
            <InputError :message="errors.valor_descuento" />
        </div>
        <div class="flex flex-col gap-2">
            <Label for="celular" :class="claseEtiqueta">Celular</Label>
            <Input
                class="campo-sicop"
                id="celular"
                name="celular"
                type="tel"
                :default-value="curso?.celular ?? undefined"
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
                :aria-invalid="!!errors.numero_certificado"
                :default-value="curso?.numero_certificado ?? undefined"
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
                :aria-invalid="!!errors.numero_comparendo"
                :default-value="curso?.numero_comparendo ?? undefined"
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
                :default-value="curso?.secretaria_transito ?? undefined"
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
            <select
                id="referido"
                v-model="referido"
                name="referido"
                :class="claseSelect"
            >
                <option value="">Sin referido</option>
                <option
                    v-for="opcion in referidos"
                    :key="opcion.valor"
                    :value="opcion.valor"
                >
                    {{ opcion.etiqueta }}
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
                    :obligatorio="false"
                    con-comprobantes
                    :comprobantes="curso?.comprobantes"
                />
            </div>
        </fieldset>
    </div>
</template>
