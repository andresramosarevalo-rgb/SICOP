<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\FiltraPorSede;
use App\Enums\CodigoInfraccion;
use App\Enums\FormaPago;
use App\Enums\Referido;
use App\Enums\TipoDocumento;
use Database\Factories\CursoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Curso pedagógico por infracción de tránsito dictado en una sede.
 *
 * @property int $id
 * @property int $sede_id
 * @property TipoDocumento|null $tipo_documento
 * @property string|null $numero_documento
 * @property string|null $celular
 * @property string|null $numero_certificado
 * @property string|null $numero_comparendo
 * @property string|null $secretaria_transito
 * @property string|null $hora_inicio
 * @property string|null $hora_fin
 * @property Referido|null $referido
 * @property Carbon $fecha
 * @property CodigoInfraccion|null $codigo_infraccion
 * @property string $valor_curso Lo que paga el cliente, ya con el descuento y la FUPA.
 * @property string $valor_descuento
 * @property string $valor_fupa Cobro adicional de algunas sedes para registrar el curso.
 * @property string $porcentaje_descuento
 * @property string $valor_pago_gestor
 * @property FormaPago|null $forma_pago
 * @property string $valor_efectivo
 * @property string $valor_datafono
 * @property string $valor_qr
 * @property bool $esta_completo Falso mientras falte algún dato o el comprobante del pago.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'sede_id', 'fecha', 'tipo_documento', 'numero_documento', 'celular',
    'numero_certificado', 'numero_comparendo', 'secretaria_transito', 'hora_inicio', 'hora_fin',
    'referido', 'codigo_infraccion', 'valor_curso', 'valor_descuento', 'valor_fupa', 'porcentaje_descuento', 'valor_pago_gestor', 'forma_pago',
    'valor_efectivo', 'valor_datafono', 'valor_qr', 'esta_completo',
])]
class Curso extends Model
{
    /** @use HasFactory<CursoFactory> */
    use Auditable, FiltraPorSede, HasFactory;

    /**
     * Porcentajes de descuento que la ley permite sobre el comparendo.
     *
     * @var list<int>
     */
    public const PORCENTAJES_DESCUENTO = [25, 50];

    /**
     * Descuento, en porcentaje del valor del curso, de los clientes referidos por GoPass.
     */
    public const PORCENTAJE_DESCUENTO_GOPASS = 5;

    /**
     * Horas que dura un curso; la hora de fin se calcula con ellas.
     */
    public const DURACION_HORAS = 2;

    /**
     * La tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'cursos';

    /**
     * Sede donde se dictó el curso.
     *
     * @return BelongsTo<Sede, $this>
     */
    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    /**
     * Comprobantes del pago por datáfono, QR o mixto.
     *
     * @return HasMany<ComprobanteCurso, $this>
     */
    public function comprobantes(): HasMany
    {
        return $this->hasMany(ComprobanteCurso::class);
    }

    /**
     * Si el curso ya tiene todos sus datos: ninguna casilla vacía, los valores por medio si el
     * pago es mixto, que sumen el valor cobrado, y al menos un comprobante si no se pagó en efectivo.
     */
    public function calcularCompleto(int $cantidadComprobantes): bool
    {
        $campos = ['tipo_documento', 'numero_documento', 'celular', 'numero_certificado', 'numero_comparendo', 'secretaria_transito', 'hora_inicio', 'codigo_infraccion', 'forma_pago'];

        foreach ($campos as $campo) {
            if (blank($this->getAttribute($campo))) {
                return false;
            }
        }

        if ($this->forma_pago === FormaPago::Efectivo) {
            return true;
        }

        $centavos = fn (mixed $valor): int => (int) round((float) $valor * 100);
        $sumaMedios = $centavos($this->valor_efectivo) + $centavos($this->valor_datafono) + $centavos($this->valor_qr);

        if ($this->forma_pago === FormaPago::Mixto && $sumaMedios !== $centavos($this->valor_curso)) {
            return false;
        }

        return $cantidadComprobantes > 0;
    }

    /**
     * Cursos de una sede en un día que aún tienen información pendiente; mientras haya, no se cierra la caja.
     */
    public static function contarIncompletos(int $sedeId, Carbon|string $fecha): int
    {
        return self::query()->where('sede_id', $sedeId)->whereDate('fecha', $fecha)->where('esta_completo', false)->count();
    }

    /**
     * Precio con que se registró el curso, antes del descuento y de la FUPA.
     */
    public function precio(): string
    {
        return number_format((float) $this->valor_curso + (float) $this->valor_descuento - (float) $this->valor_fupa, 2, '.', '');
    }

    /**
     * Cómo se presenta el registro en el historial de auditoría.
     *
     * @return array{modulo: string, etiqueta: string, descripcion: string, sede_id?: int|null}
     */
    public function configuracionAuditoria(): array
    {
        return [
            'modulo' => 'pos',
            'etiqueta' => 'Curso',
            'descripcion' => trim("{$this->tipo_documento?->value} {$this->numero_documento}")." · {$this->fecha->toDateString()}",
            'sede_id' => $this->sede_id,
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date:Y-m-d',
            'tipo_documento' => TipoDocumento::class,
            'valor_curso' => 'decimal:2',
            'valor_descuento' => 'decimal:2',
            'valor_fupa' => 'decimal:2',
            'porcentaje_descuento' => 'decimal:2',
            'referido' => Referido::class,
            'codigo_infraccion' => CodigoInfraccion::class,
            'valor_pago_gestor' => 'decimal:2',
            'forma_pago' => FormaPago::class,
            'valor_efectivo' => 'decimal:2',
            'valor_datafono' => 'decimal:2',
            'valor_qr' => 'decimal:2',
            'esta_completo' => 'boolean',
        ];
    }
}
