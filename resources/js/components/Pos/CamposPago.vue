<script setup lang="ts">
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import InputDinero from '@/components/InputDinero.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import pos from '@/routes/pos';
import type { ComprobanteCurso, Opcion } from '@/types';

const props = withDefaults(
    defineProps<{
        errors: Record<string, string | undefined>;
        formasPago: Opcion[];
        formaPago?: string | null;
        valorEfectivo?: string;
        valorDatafono?: string;
        valorQr?: string;
        obligatorio?: boolean;
        conComprobantes?: boolean;
        comprobantes?: ComprobanteCurso[];
    }>(),
    { obligatorio: true, conComprobantes: false, comprobantes: () => [] },
);

// Sin valor guardado (registro nuevo) se propone la primera forma; uno guardado sin forma queda vacío.
const forma = ref(
    props.formaPago === undefined
        ? (props.formasPago[0]?.valor ?? '')
        : (props.formaPago ?? ''),
);

const pideComprobante = computed(
    () =>
        props.conComprobantes &&
        forma.value !== '' &&
        forma.value !== 'efectivo',
);

const errorComprobantes = computed(
    () =>
        props.errors.comprobantes ??
        props.errors['comprobantes.0'] ??
        props.errors['comprobantes.1'],
);

const medios = [
    {
        campo: 'valor_efectivo',
        etiqueta: 'Valor en efectivo',
        valor: props.valorEfectivo,
        forma: 'efectivo',
    },
    {
        campo: 'valor_datafono',
        etiqueta: 'Valor en datáfono',
        valor: props.valorDatafono,
        forma: 'datafono',
    },
    {
        campo: 'valor_qr',
        etiqueta: 'Valor en QR',
        valor: props.valorQr,
        forma: 'qr',
    },
].filter((medio) => props.formasPago.some((o) => o.valor === medio.forma));

const claseSelect = 'campo-sicop';

const claseEtiqueta = 'text-sm leading-[normal] font-semibold';
</script>

<template>
    <div class="flex flex-col gap-2">
        <Label for="forma_pago" :class="claseEtiqueta">Forma de pago</Label>
        <select
            id="forma_pago"
            v-model="forma"
            name="forma_pago"
            :class="claseSelect"
            :required="obligatorio"
        >
            <option v-if="!obligatorio" value="">Seleccione la forma</option>
            <option
                v-for="opcion in formasPago"
                :key="opcion.valor"
                :value="opcion.valor"
            >
                {{ opcion.etiqueta }}
            </option>
        </select>
        <InputError :message="errors.forma_pago" />
    </div>
    <template v-if="forma === 'mixto'">
        <div
            v-for="medio in medios"
            :key="medio.campo"
            class="flex flex-col gap-2"
        >
            <Label :for="medio.campo" :class="claseEtiqueta">{{
                medio.etiqueta
            }}</Label>
            <InputDinero
                class="campo-sicop"
                :id="medio.campo"
                :name="medio.campo"
                :default-value="Number(medio.valor ?? 0)"
                :required="obligatorio"
            />
            <InputError :message="errors[medio.campo]" />
        </div>
    </template>
    <div v-if="pideComprobante" class="col-span-full flex flex-col gap-2">
        <Label for="comprobantes" :class="claseEtiqueta">{{
            forma === 'mixto'
                ? 'Comprobantes del pago (1 o 2: JPG, PNG o PDF)'
                : 'Comprobante del pago (JPG, PNG o PDF)'
        }}</Label>
        <Input
            :key="forma"
            id="comprobantes"
            name="comprobantes[]"
            type="file"
            accept=".jpg,.jpeg,.png,.pdf"
            :multiple="forma === 'mixto'"
            class="campo-sicop pt-3"
            aria-describedby="ayuda_comprobantes"
        />
        <p id="ayuda_comprobantes" class="text-sm text-muted-foreground">
            <template v-if="comprobantes.length > 0">
                Actuales:
                <template
                    v-for="(comprobante, indice) in comprobantes"
                    :key="comprobante.id"
                    ><template v-if="indice > 0">, </template
                    ><a
                        :href="pos.cursos.comprobantes.show.url(comprobante.id)"
                        class="rounded-sm font-semibold text-success hover:underline"
                        >{{ comprobante.nombre }}</a
                    ></template
                >. Si sube otros, reemplazan a los actuales.
            </template>
            <template v-else>
                Sin comprobante el curso queda con información pendiente.
            </template>
        </p>
        <InputError :message="errorComprobantes" />
    </div>
</template>
