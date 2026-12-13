<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\CodigoInfraccion;
use Database\Factories\PrecioCursoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Valor vigente de un curso según el tipo de comparendo, igual en todas las sedes. Los cursos ya
 * registrados guardan su propio valor y no cambian con él.
 *
 * @property int $id
 * @property CodigoInfraccion $codigo_infraccion
 * @property string $valor_curso
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['codigo_infraccion', 'valor_curso'])]
class PrecioCurso extends Model
{
    /** @use HasFactory<PrecioCursoFactory> */
    use Auditable, HasFactory;

    /**
     * La tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'precios_curso';

    /**
     * Precio vigente por tipo de comparendo; los tipos sin precio no aparecen.
     *
     * @return array<string, string>
     */
    public static function vigentes(): array
    {
        return self::query()->get()
            ->mapWithKeys(fn (self $precio) => [$precio->codigo_infraccion->value => $precio->valor_curso])
            ->all();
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
            'etiqueta' => 'Precio del curso',
            'descripcion' => $this->codigo_infraccion->etiqueta(),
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
            'codigo_infraccion' => CodigoInfraccion::class,
            'valor_curso' => 'decimal:2',
        ];
    }
}
