<?php

namespace App\Models;

use App\Concerns\Auditable;
use Database\Factories\SedeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Sede de COVIACOL donde se dictan los cursos y se vende el SOAT.
 *
 * @property int $id
 * @property string $nombre
 * @property string $ciudad
 * @property string $direccion
 * @property string $valor_base_caja
 * @property bool $cobra_fupa Si a sus cursos se les suma la FUPA.
 * @property int $fupas_cargadas FUPAs que el súper administrador ha cargado a la sede.
 * @property Carbon|null $fupas_desde Primera carga de FUPAs; los cursos anteriores no las gastan.
 * @property bool $es_activa
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['nombre', 'ciudad', 'direccion', 'valor_base_caja', 'cobra_fupa', 'fupas_cargadas', 'fupas_desde', 'es_activa'])]
class Sede extends Model
{
    /** @use HasFactory<SedeFactory> */
    use Auditable, HasFactory;

    /**
     * La tabla asociada al modelo.
     *
     * @var string
     */
    protected $table = 'sedes';

    /**
     * Limita la consulta a las sedes activas, que son las que pueden registrar ventas.
     *
     * @param  Builder<Sede>  $query
     */
    #[Scope]
    protected function activas(Builder $query): void
    {
        $query->where('es_activa', true);
    }

    /**
     * Limita la consulta a las sedes que el usuario puede ver: la suya, o todas si es super administrador.
     *
     * @param  Builder<Sede>  $query
     */
    #[Scope]
    protected function visiblesPara(Builder $query, User $usuario): void
    {
        if ($usuario->esSuperAdmin()) {
            return;
        }

        $usuario->sede_id === null ? $query->whereRaw('1 = 0') : $query->whereKey($usuario->sede_id);
    }

    /**
     * Cajeros asociados a la sede.
     *
     * @return HasMany<User, $this>
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Cierres de caja diarios de la sede.
     *
     * @return HasMany<CierreCaja, $this>
     */
    public function cierresCaja(): HasMany
    {
        return $this->hasMany(CierreCaja::class);
    }

    /**
     * Cursos dictados en la sede.
     *
     * @return HasMany<Curso, $this>
     */
    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class);
    }

    /**
     * SOAT vendidos en la sede.
     *
     * @return HasMany<Soat, $this>
     */
    public function soats(): HasMany
    {
        return $this->hasMany(Soat::class);
    }

    /**
     * FUPAs que le quedan a la sede: las cargadas menos un curso por cada uno registrado desde la
     * primera carga. Un curso eliminado devuelve la suya. Puede ser negativo si faltó cargar.
     */
    public function fupasDisponibles(): int
    {
        if ($this->fupas_desde === null) {
            return $this->fupas_cargadas;
        }

        return $this->fupas_cargadas - $this->cursos()->where('created_at', '>=', $this->fupas_desde)->count();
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
            'etiqueta' => 'Sede',
            'descripcion' => $this->nombre,
            'sede_id' => $this->exists ? $this->id : null,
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
            'valor_base_caja' => 'decimal:2',
            'cobra_fupa' => 'boolean',
            'fupas_cargadas' => 'integer',
            'fupas_desde' => 'datetime',
            'es_activa' => 'boolean',
        ];
    }
}
