<?php

namespace App\Actions\Pos;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ComprimirArchivos
{
    /**
     * Descarga en un .zip los archivos del disco privado, cada uno en las carpetas que se le indiquen.
     * Sin archivos vuelve a la página con un aviso en lugar de bajar un .zip vacío.
     *
     * @param  iterable<array{carpetas: list<string>, nombre: string, ruta: string}>  $archivos
     */
    public function ejecutar(string $nombreZip, iterable $archivos): BinaryFileResponse|RedirectResponse
    {
        $rutaZip = tempnam(sys_get_temp_dir(), 'zip') ?: throw new RuntimeException('No se pudo crear el archivo temporal.');
        $zip = new ZipArchive;

        if ($zip->open($rutaZip, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el .zip.');
        }

        foreach ($archivos as $archivo) {
            $contenido = Storage::get($archivo['ruta']);

            if ($contenido !== null) {
                $zip->addFromString(implode('/', array_map($this->limpiar(...), [...$archivo['carpetas'], $archivo['nombre']])), $contenido);
            }
        }

        $cantidad = $zip->numFiles;
        $zip->close();

        if ($cantidad === 0) {
            @unlink($rutaZip);
            Inertia::flash('toast', ['type' => 'warning', 'message' => 'No hay archivos con estos filtros.']);

            return back();
        }

        return response()->download($rutaZip, $nombreZip, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /**
     * Quita separadores de carpeta y puntos iniciales de un nombre que viene del usuario, para que
     * al descomprimir ningún archivo quede fuera de su carpeta.
     */
    private function limpiar(string $nombre): string
    {
        return ltrim(str_replace(['/', '\\'], '-', $nombre), '.') ?: 'archivo';
    }
}
