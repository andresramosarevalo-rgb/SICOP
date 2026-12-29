export type Sede = {
    id: number;
    nombre: string;
    ciudad: string;
    direccion: string;
    valor_base_caja: string;
    cobra_fupa: boolean;
    es_activa: boolean;
    usuarios_count?: number;
};

export type Curso = {
    id: number;
    sede_id: number;
    fecha: string;
    tipo_documento: string | null;
    numero_documento: string | null;
    celular: string | null;
    numero_certificado: string | null;
    numero_comparendo: string | null;
    secretaria_transito: string | null;
    hora_inicio: string | null;
    hora_fin: string | null;
    referido: string | null;
    codigo_infraccion: string | null;
    valor_curso: string;
    valor_descuento: string;
    valor_fupa: string;
    porcentaje_descuento: string;
    valor_pago_gestor?: string;
    forma_pago: string | null;
    valor_efectivo: string;
    valor_datafono: string;
    valor_qr: string;
    esta_completo: boolean;
    /** Solo llega en los listados: la caja de su día ya se cerró. */
    dia_cerrado?: boolean;
    comprobantes?: ComprobanteCurso[];
    sede?: Pick<Sede, 'id' | 'nombre' | 'ciudad'>;
};

export type ComprobanteCurso = {
    id: number;
    nombre: string;
};

export type Soat = {
    id: number;
    sede_id: number;
    fecha: string;
    /** Solo llega en los listados: la caja de su día ya se cerró. */
    dia_cerrado?: boolean;
    tipo_documento: string;
    numero_documento: string;
    nombre_cliente: string;
    celular: string;
    correo: string;
    placa: string;
    valor_soat: string;
    forma_pago: string;
    valor_efectivo: string;
    valor_qr: string;
    sede?: Pick<Sede, 'id' | 'nombre' | 'ciudad'>;
};

export type FilaTarifaGestor = {
    codigo: string;
    valor_base: string;
    ajuste: { id: number; valor_pago_gestor: string } | null;
};

export type FilaValorSede = Pick<
    Sede,
    'id' | 'nombre' | 'ciudad' | 'valor_base_caja' | 'cobra_fupa'
> & { fupas_disponibles: number };

export type ResumenFupa = {
    al_iniciar: number;
    cursos_del_dia: number;
    quedan: number;
};

export type FilaPrecioCurso = {
    codigo: string;
    valor_comparendo: string | null;
    valores_curso: Record<string, string> | null;
};

/** Valor del curso por tipo de comparendo y porcentaje de descuento. */
export type PreciosCurso = Record<string, Record<string, string>>;

export type ResumenCaja = {
    valor_base_caja: string;
    valor_efectivo_ventas: string;
    valor_ventas_datafono: string;
    valor_ventas_qr: string;
    valor_pago_gestores: string;
    cantidad_cursos: number;
    cantidad_soats: number;
};

export type GastoCaja = {
    id: number;
    concepto: string;
    valor_gasto: string;
    nombre_soporte: string | null;
};

export type CierreCaja = {
    id: number;
    nombre_pantallazo_fupa: string | null;
    nombre_asistencia: string | null;
    valor_efectivo_esperado: string;
    valor_efectivo_contado: string;
    valor_diferencia_efectivo: string;
    valor_ventas_datafono: string;
    valor_reportado_datafono: string;
    valor_diferencia_datafono: string;
    valor_ventas_qr: string;
    valor_reportado_qr: string;
    valor_diferencia_qr: string;
    valor_a_consignar: string;
    justificacion: string | null;
    cerrado_en: string | null;
    cerrado_por: { id: number; name: string } | null;
};

export type FilaCierreCaja = {
    fecha: string;
    sede: Pick<Sede, 'id' | 'nombre' | 'ciudad'>;
    cierre: CierreCaja | null;
};

export type Consignacion = {
    id: number;
    fecha_consignacion: string;
    valor_consignado: string;
    referencia: string;
    nombre_soporte: string;
    registrado_por: { id: number; name: string };
};

export type FilaSaldoConsignacion = {
    sede: Pick<Sede, 'id' | 'nombre' | 'ciudad'>;
    valor_acumulado: number;
    valor_consignado: number;
    valor_gastado_sin_cerrar: number;
    valor_saldo: number;
};

export type DiaCerrado = {
    id: number;
    fecha: string;
    valor_a_consignar: string;
};
