<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Concerns\FiltraPorSede;
use App\Enums\EstadoCierre;
use Carbon\CarbonInterface;
use Database\Factories\CierreCajaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cierre de caja (arqueo) de una sede en un día. Mientras está abierto solo guarda los gastos;
 * al cerrarse se congelan las cifras del día.
 *
 * @property int $id
 * @property int $sede_id
 * @property Carbon $fecha
 * @property EstadoCierre $estado
 * @property string|null $valor_base_caja
 * @property string|null $valor_efectivo_ventas
 * @property string|null $valor_pago_gestores
 * @property string|null $valor_gastos
 * @property string|null $valor_efectivo_esperado
 * @property string|null $valor_efectivo_contado
 * @property string|null $valor_diferencia_efectivo
 * @property string|null $valor_ventas_datafono
 * @property string|null $valor_reportado_datafono
 * @property string|null $valor_diferencia_datafono
 * @property string|null $valor_ventas_qr
 * @property string|null $valor_reportado_qr
 * @property string|null $valor_diferencia_qr
 * @property string|null $valor_a_consignar
 * @property int|null $fupas_restantes FUPAs que quedan para el día siguiente: las del inicio del día menos los cursos del día.
 * @property string|null $ruta_pantallazo_fupa
 * @property string|null $nombre_pantallazo_fupa
 * @property string|null $ruta_asistencia
 * @property string|null $nombre_asistencia
 * @property string|null $justificacion
 * @property int|null $cerrado_por
 * @property Carbon|null $cerrado_en
 * @property int|null $reabierto_por
 * @property Carbon|null $reabierto_en
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'sede_id', 'fecha', 'estado', 'valor_base_caja', 'valor_efectivo_ventas', 'valor_pago_gestores',
    'valor_gastos', 'valor_efectivo_esperado', 'valor_efectivo_contado', 'valor_diferencia_efectivo',
    'valor_ventas_datafono', 'valor_reportado_datafono', 'valor_diferencia_datafono', 'valor_ventas_qr',
    'valor_reportado_qr', 'valor_diferencia_qr', 'valor_a_consignar', 'fupas_restantes', 'ruta_pantallazo_fupa',
    'nombre_pantallazo_fupa', 'ruta_asistencia', 'nombre_asistencia', 'justificacion', 'cerrado_por',
    'cerrado_en', 'reabierto_por', 'reabierto_en',
])]
class CierreCaja extends Model
{
    /** @use HasFactory<CierreCajaFactory> */
    use Auditable, FiltraPorSede, HasFactory;

    /**
     * La tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'cierres_caja';

    /**
     * Indica si el día ya fue cerrado y sus ventas y gastos no se pueden modificar.
     */
    public function estaCerrado(): bool
    {
        return $this->estado === EstadoCierre::Cerrado;
    }

    /**
     * Bloquea la sede dentro de la transacción en curso y exige que los días indicados estén abiertos.
     * Con el bloqueo, el cierre del día y los registros del día se ejecutan uno a la vez y no se
     * cuela una venta o un gasto en un día que se está cerrando.
     */
    public static function exigirDiaAbierto(int $sedeId, CarbonInterface|string ...$fechas): void
    {
        Sede::query()->whereKey($sedeId)->lockForUpdate()->first();

        foreach ($fechas as $fecha) {
            abort_if(static::diaCerrado($sedeId, $fecha), 403, 'El día está cerrado.');
        }
    }

    /**
     * Indica si la sede ya cerró la caja de un día: desde entonces no se registran ni modifican
     * sus cursos, SOAT ni gastos.
     */
    public static function diaCerrado(int $sedeId, CarbonInterface|string $fecha): bool
    {
        return static::query()
            ->where('sede_id', $sedeId)
            ->whereDate('fecha', $fecha instanceof CarbonInterface ? $fecha->toDateString() : $fecha)
            ->where('estado', EstadoCierre::Cerrado)
            ->exists();
    }

    /**
     * Marca en cada curso o SOAT si la caja de su día ya se cerró (`dia_cerrado`): entonces solo se puede ver.
     *
     * @template TRegistro of Curso|Soat
     *
     * @param  Collection<int, TRegistro>  $registros
     * @return Collection<int, TRegistro>
     */
    public static function marcarDiasCerrados(Collection $registros): Collection
    {
        $cerrados = static::query()
            ->where('estado', EstadoCierre::Cerrado)
            ->whereIn('sede_id', $registros->pluck('sede_id')->unique())
            ->whereIn('fecha', $registros->map(fn (Curso|Soat $registro) => $registro->fecha->toDateString())->unique())
            ->get(['sede_id', 'fecha'])
            ->map(fn (CierreCaja $cierre) => $cierre->sede_id.'|'.$cierre->fecha->toDateString());

        return $registros->each(fn (Curso|Soat $registro) => $registro->setAttribute('dia_cerrado', $cerrados->contains($registro->sede_id.'|'.$registro->fecha->toDateString())));
    }

    /**
     * Sede a la que pertenece el cierre.
     *
     * @return BelongsTo<Sede, $this>
     */
    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    /**
     * Usuario que cerró el día.
     *
     * @return BelongsTo<User, $this>
     */
    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    /**
     * Gastos pagados con el efectivo de la caja ese día.
     *
     * @return HasMany<GastoCaja, $this>
     */
    public function gastos(): HasMany
    {
        return $this->hasMany(GastoCaja::class);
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
            'etiqueta' => 'Cierre de caja',
            'descripcion' => "Cierre del {$this->fecha->toDateString()}",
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
        $decimales = array_fill_keys([
            'valor_base_caja', 'valor_efectivo_ventas', 'valor_pago_gestores', 'valor_gastos',
            'valor_efectivo_esperado', 'valor_efectivo_contado', 'valor_diferencia_efectivo',
            'valor_ventas_datafono', 'valor_reportado_datafono', 'valor_diferencia_datafono',
            'valor_ventas_qr', 'valor_reportado_qr', 'valor_diferencia_qr', 'valor_a_consignar',
        ], 'decimal:2');

        return [
            ...$decimales,
            'fecha' => 'date:Y-m-d',
            'estado' => EstadoCierre::class,
            'fupas_restantes' => 'integer',
            'cerrado_en' => 'datetime',
            'reabierto_en' => 'datetime',
        ];
    }
}
