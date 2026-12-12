<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\ConsignacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Consignación al banco del efectivo acumulado de una sede. `cierre_caja_id` queda solo en las
 * antiguas, que se registraban por día.
 *
 * @property int $id
 * @property int $sede_id
 * @property int|null $cierre_caja_id
 * @property Carbon $fecha_consignacion
 * @property string $valor_consignado
 * @property string $referencia
 * @property string $ruta_soporte
 * @property string $nombre_soporte
 * @property int $registrado_por
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['sede_id', 'fecha_consignacion', 'valor_consignado', 'referencia', 'ruta_soporte', 'nombre_soporte', 'registrado_por'])]
class Consignacion extends Model
{
    /** @use HasFactory<ConsignacionFactory> */
    use Auditable, HasFactory;

    /**
     * La tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'consignaciones';

    /**
     * Sede que consignó el efectivo.
     *
     * @return BelongsTo<Sede, $this>
     */
    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    /**
     * Usuario que registró la consignación.
     *
     * @return BelongsTo<User, $this>
     */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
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
            'etiqueta' => 'Consignación',
            'descripcion' => "Referencia {$this->referencia}",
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
            'fecha_consignacion' => 'date:Y-m-d',
            'valor_consignado' => 'decimal:2',
        ];
    }
}
