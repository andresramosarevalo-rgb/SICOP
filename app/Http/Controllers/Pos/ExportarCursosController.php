<?php

namespace App\Http\Controllers\Pos;

use App\Actions\Pos\EscribirCsv;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\FiltrarVentasRequest;
use App\Models\Curso;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportarCursosController extends Controller
{
    /**
     * Descarga en CSV los cursos de las sedes en un rango de fechas; sin fechas, los de hoy.
     */
    public function __invoke(FiltrarVentasRequest $request, EscribirCsv $escribirCsv): StreamedResponse
    {
        $sedeId = $request->sedeId();

        $cursos = Curso::query()
            ->visiblesPara($request->user())
            ->with('sede:id,nombre,ciudad')
            ->whereBetween('fecha', $request->rango())
            ->when($sedeId, fn ($query) => $query->where('sede_id', $sedeId))
            ->orderBy('sede_id')
            ->orderBy('fecha')
            ->orderBy('id')
            ->lazy();

        return $escribirCsv->ejecutar(
            $request->nombreArchivo('cursos'),
            [
                'Fecha', 'Sede', 'Ciudad', 'Tipo de documento', 'Número de documento', 'Celular',
                'Número de certificado', 'Número de comparendo', 'Secretaría de tránsito', 'Hora de inicio',
                'Hora de fin', 'Tipo de comparendo', 'Valor cobrado', 'Descuento del comparendo (%)', 'Forma de pago',
                'Valor en efectivo', 'Valor en datáfono', 'Valor en QR', 'Referido', 'Pago al gestor', 'Descuento ($)',
                'FUPA ($)',
            ],
            $cursos->map(fn (Curso $curso) => [
                $curso->fecha->toDateString(),
                $curso->sede->nombre,
                $curso->sede->ciudad,
                $curso->tipo_documento->value ?? '',
                $curso->numero_documento,
                $curso->celular,
                $curso->numero_certificado,
                $curso->numero_comparendo,
                $curso->secretaria_transito,
                substr((string) $curso->hora_inicio, 0, 5),
                substr((string) $curso->hora_fin, 0, 5),
                $curso->codigo_infraccion->value ?? '',
                (float) $curso->valor_curso,
                (float) $curso->porcentaje_descuento,
                $curso->forma_pago?->etiqueta() ?? '',
                (float) $curso->valor_efectivo,
                (float) $curso->valor_datafono,
                (float) $curso->valor_qr,
                $curso->referido?->etiqueta() ?? '',
                (float) $curso->valor_pago_gestor,
                (float) $curso->valor_descuento,
                (float) $curso->valor_fupa,
            ]),
        );
    }
}
