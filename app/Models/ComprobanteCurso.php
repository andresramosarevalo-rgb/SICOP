<?php

namespace App\Models;

use Database\Factories\ComprobanteCursoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Comprobante de un pago por datáfono, QR o mixto de un curso. El archivo queda en el disco privado.
 *
 * @property int $id
 * @property int $curso_id
 * @property string $ruta
 * @property string $nombre
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['curso_id', 'ruta', 'nombre'])]
class ComprobanteCurso extends Model
{
    /** @use HasFactory<ComprobanteCursoFactory> */
    use HasFactory;

    /**
     * La tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'comprobantes_curso';

    /**
     * Ruta del archivo: no se envía al navegador.
     *
     * @var list<string>
     */
    protected $hidden = ['ruta'];

    /**
     * Curso al que pertenece el comprobante.
     *
     * @return BelongsTo<Curso, $this>
     */
    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }
}
