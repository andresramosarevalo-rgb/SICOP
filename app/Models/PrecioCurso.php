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
 * Valor vigente de cada tipo de comparendo, igual en todas las sedes. De él sale el valor del curso;
 * los cursos ya registrados guardan su propio valor y no cambian con él.
 *
 * @property int $id
 * @property CodigoInfraccion $codigo_infraccion
 * @property string $valor_comparendo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['codigo_infraccion', 'valor_comparendo'])]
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
     * Parte del comparendo ya descontado que vale el curso, en porcentaje.
     */
    private const PORCENTAJE_CURSO = 25;

    /**
     * Valor del curso para el descuento que obtiene el cliente en el comparendo, aproximado hacia
     * arriba a la centena. Se calcula con enteros para que un decimal sobrante no suba otra centena.
     */
    public function valorCurso(int $porcentajeDescuento): string
    {
        $centavos = (int) round((float) $this->valor_comparendo * 100);
        $centenas = (int) ceil($centavos * (100 - $porcentajeDescuento) * self::PORCENTAJE_CURSO / 100_000_000);

        return number_format($centenas * 100, 2, '.', '');
    }

    /**
     * Valor del curso por tipo de comparendo y porcentaje de descuento; los tipos sin valor no aparecen.
     *
     * @return array<string, array<int, string>>
     */
    public static function vigentes(): array
    {
        return self::query()->get()
            ->mapWithKeys(fn (self $precio) => [$precio->codigo_infraccion->value => $precio->valoresCurso()])
            ->all();
    }

    /**
     * Valor del curso con cada porcentaje de descuento.
     *
     * @return array<int, string>
     */
    public function valoresCurso(): array
    {
        return collect(Curso::PORCENTAJES_DESCUENTO)
            ->mapWithKeys(fn (int $porcentaje) => [$porcentaje => $this->valorCurso($porcentaje)])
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
            'etiqueta' => 'Valor del comparendo',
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
            'valor_comparendo' => 'decimal:2',
        ];
    }
}
