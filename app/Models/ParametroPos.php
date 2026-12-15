<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\ParametroPosFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Valores del punto de venta comunes a todas las sedes. La tabla tiene una sola fila.
 *
 * @property int $id
 * @property string|null $valor_fupa Lo que suman al curso las sedes que cobran FUPA.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['valor_fupa'])]
class ParametroPos extends Model
{
    /** @use HasFactory<ParametroPosFactory> */
    use Auditable, HasFactory;

    /**
     * La tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'parametros_pos';

    /**
     * Los parámetros vigentes; sin guardar si aún no se han fijado.
     */
    public static function vigentes(): self
    {
        return self::query()->firstOrNew();
    }

    /**
     * FUPA que se suma a un curso nuevo de la sede: cero si la sede no la cobra o no tiene valor.
     */
    public static function fupaPara(Sede $sede): string
    {
        return $sede->cobra_fupa ? (self::vigentes()->valor_fupa ?? '0.00') : '0.00';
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
            'etiqueta' => 'Valores del punto de venta',
            'descripcion' => 'FUPA',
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
            'valor_fupa' => 'decimal:2',
        ];
    }
}
