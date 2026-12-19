<?php

namespace App\Http\Requests\Pos;

use App\Concerns\ReglasPago;
use App\Enums\CodigoInfraccion;
use App\Enums\FormaPago;
use App\Enums\Referido;
use App\Enums\TipoDocumento;
use App\Models\Curso;
use App\Models\ParametroPos;
use App\Models\PrecioCurso;
use App\Models\Sede;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCursoRequest extends FormRequest
{
    use ReglasPago;

    /**
     * Lo que paga el cliente, resuelto al validar: el valor del curso menos el descuento más la FUPA.
     */
    private string $valorCobrado;

    /**
     * Descuento resuelto al validar cuando no lo escribe el cajero: el de GoPass.
     */
    private ?string $descuentoAutomatico = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('operar-sede', $this->route('sede'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'tipo_documento' => ['nullable', Rule::enum(TipoDocumento::class)],
            'numero_documento' => ['nullable', 'alpha_num', 'max:20'],
            'celular' => ['nullable', 'string', 'max:20'],
            'numero_certificado' => ['nullable', 'string', 'max:50', Rule::unique('cursos')->ignore($this->route('curso'))],
            'numero_comparendo' => ['nullable', 'string', 'max:50', Rule::unique('cursos')->ignore($this->route('curso'))],
            'secretaria_transito' => ['nullable', 'string', 'max:150'],
            'hora_inicio' => ['nullable', 'date_format:H:i', 'before:22:00'],
            'referido' => ['nullable', Rule::enum(Referido::class)],
            'codigo_infraccion' => ['nullable', Rule::enum(CodigoInfraccion::class)],
            'valor_descuento' => ['nullable', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999'],
            'porcentaje_descuento' => ['required', Rule::in(Curso::PORCENTAJES_DESCUENTO)],
            ...$this->reglasPago(FormaPago::cases(), obligatorio: false),
            'comprobantes' => ['nullable', 'array', 'max:'.($this->input('forma_pago') === FormaPago::Mixto->value ? 2 : 1)],
            'comprobantes.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * Get the "after" validation callables for the request.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $valor = 0.0;
            $esGoPass = $this->input('referido') === Referido::GoPass->value;

            if ($esGoPass) {
                $this->descuentoAutomatico = '0.00';
            }

            // Sin tipo de comparendo el curso queda pendiente: solo cobra la FUPA mientras tanto.
            if ($this->filled('codigo_infraccion')) {
                $precio = $this->buscarPrecio();

                if ($precio === null) {
                    $validator->errors()->add('codigo_infraccion', 'Este tipo de comparendo no tiene valor. Pídalo al súper administrador.');

                    return;
                }

                // GoPass reemplaza el descuento manual por un porcentaje fijo del valor del curso.
                if ($esGoPass) {
                    $this->descuentoAutomatico = number_format(round((float) $precio * Curso::PORCENTAJE_DESCUENTO_GOPASS / 100, 2), 2, '.', '');
                }

                $valor = (float) $precio - (float) ($this->descuentoAutomatico ?? $this->input('valor_descuento'));

                if ($valor <= 0) {
                    $validator->errors()->add('valor_descuento', 'El descuento debe ser menor que el valor del curso.');

                    return;
                }
            }

            $this->valorCobrado = number_format($valor + (float) $this->buscarFupa(), 2, '.', '');

            // Con algún valor por medio vacío el mixto queda pendiente; la suma se revisa al llenarlos.
            if ($this->filled(['valor_efectivo', 'valor_datafono', 'valor_qr'])) {
                $this->validarSumaMixta($validator, $this->valorCobrado, FormaPago::cases());
            }
        }];
    }

    /**
     * Datos del curso listos para guardar, con el valor que paga el cliente, la hora de fin y los
     * valores por medio de pago resueltos. Los comprobantes se guardan aparte.
     *
     * @return array<string, mixed>
     */
    public function datosParaGuardar(): array
    {
        $datos = $this->datosConPago($this->valorCobrado, FormaPago::cases());
        $datos['valor_curso'] = $this->valorCobrado;
        $datos['valor_descuento'] = $this->descuentoAutomatico ?? $datos['valor_descuento'] ?? 0;
        $datos['valor_fupa'] = $this->buscarFupa();
        $datos['hora_fin'] = isset($datos['hora_inicio'])
            ? CarbonImmutable::parse($datos['hora_inicio'])->addHours(Curso::DURACION_HORAS)->format('H:i')
            : null;
        unset($datos['comprobantes']);

        return $datos;
    }

    /**
     * Comprobantes enviados, si la forma de pago los pide: en efectivo o sin forma no se guardan.
     *
     * @return list<UploadedFile>
     */
    public function comprobantes(): array
    {
        $forma = FormaPago::tryFrom((string) $this->input('forma_pago'));

        return $forma === null || $forma === FormaPago::Efectivo ? [] : array_values($this->file('comprobantes', []));
    }

    /**
     * Valor vigente del curso para el tipo y el descuento del comparendo; nulo si no se ha fijado.
     */
    protected function buscarPrecio(): ?string
    {
        return PrecioCurso::query()->firstWhere('codigo_infraccion', $this->input('codigo_infraccion'))
            ?->valorCurso((int) $this->input('porcentaje_descuento'));
    }

    /**
     * FUPA que se suma al curso: la vigente si la sede la cobra; si no, cero.
     */
    protected function buscarFupa(): string
    {
        $sede = $this->route('sede');

        return $sede instanceof Sede ? ParametroPos::fupaPara($sede) : '0.00';
    }

    /**
     * Get the custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'numero_documento.alpha_num' => 'Use solo letras y números, sin puntos ni espacios.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'hora_inicio.before' => 'El curso dura dos horas y debe terminar el mismo día: use una hora anterior a las 22:00.',
            'numero_certificado.unique' => 'Ya existe un curso con este número de certificado.',
            'numero_comparendo.unique' => 'Ya existe un curso con este número de comparendo.',
            'valor_descuento.gt' => 'El descuento debe ser mayor que cero.',
            'porcentaje_descuento.in' => 'El descuento del comparendo debe ser 25 % o 50 %.',
            'comprobantes.max' => 'Suba máximo :max comprobantes.',
            'comprobantes.*.mimes' => 'El comprobante debe ser una imagen JPG o PNG, o un PDF.',
            'comprobantes.*.max' => 'Cada comprobante debe pesar máximo 5 MB.',
        ];
    }
}
