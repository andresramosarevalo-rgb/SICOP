<?php

use App\Enums\Rol;
use App\Models\CierreCaja;
use App\Models\ComprobanteCurso;
use App\Models\Consignacion;
use App\Models\Curso;
use App\Models\GastoCaja;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Storage::fake('local');
    $this->gerente = User::factory()->conRol(Rol::SuperAdmin)->create();
    $this->sede = Sede::factory()->create(['nombre' => 'Sede/Norte']);
});

/**
 * Nombres de los archivos dentro del .zip descargado.
 *
 * @return list<string>
 */
function archivosDelZip(TestResponse $respuesta): array
{
    $zip = new ZipArchive;
    $zip->open($respuesta->baseResponse->getFile()->getPathname());
    $nombres = array_map(fn (int $indice) => (string) $zip->getNameIndex($indice), range(0, $zip->numFiles - 1));
    $zip->close();
    sort($nombres);

    return $nombres;
}

function guardarArchivo(string $ruta): string
{
    Storage::put($ruta, 'contenido');

    return $ruta;
}

test('el zip de comprobantes trae los comprobantes y soportes del filtro, por sede y fecha', function () {
    $hoy = today()->toDateString();
    $comprobante = ComprobanteCurso::factory()->for(Curso::factory()->for($this->sede)->create(['fecha' => $hoy]))
        ->create(['ruta' => guardarArchivo('comprobantes-curso/a.jpg'), 'nombre' => '../../pago.jpg']);
    ComprobanteCurso::factory()->for(Curso::factory()->for($this->sede)->create(['fecha' => today()->subDays(3)]))
        ->create(['ruta' => guardarArchivo('comprobantes-curso/viejo.jpg')]);
    ComprobanteCurso::factory()->for(Curso::factory()->for(Sede::factory())->create(['fecha' => $hoy]))
        ->create(['ruta' => guardarArchivo('comprobantes-curso/otra.jpg')]);
    $cierre = CierreCaja::factory()->for($this->sede)->create(['fecha' => $hoy]);
    $gasto = GastoCaja::factory()->for($cierre)->create(['ruta_soporte' => guardarArchivo('soportes-caja/g.pdf'), 'nombre_soporte' => 'factura.pdf']);
    GastoCaja::factory()->for($cierre)->create(['ruta_soporte' => null, 'nombre_soporte' => null]);

    $respuesta = $this->actingAs($this->gerente)
        ->get(route('pos.comprobantes.zip', ['sede_id' => $this->sede->id]))
        ->assertOk()
        ->assertDownload("comprobantes-{$hoy}.zip");

    expect(archivosDelZip($respuesta))->toBe([
        "Sede-Norte/{$hoy}/curso-{$comprobante->curso_id}-{$comprobante->id}-..-..-pago.jpg",
        "Sede-Norte/{$hoy}/gasto-{$gasto->id}-factura.pdf",
    ]);
});

test('el zip de consignaciones trae los soportes del rango y de la sede elegida', function () {
    $ayer = today()->subDay()->toDateString();
    $consignacion = Consignacion::factory()->for($this->sede)->create(['fecha_consignacion' => $ayer, 'ruta_soporte' => guardarArchivo('soportes-consignacion/c.pdf')]);
    Consignacion::factory()->for($this->sede)->create(['fecha_consignacion' => today(), 'ruta_soporte' => guardarArchivo('soportes-consignacion/hoy.pdf')]);
    Consignacion::factory()->create(['fecha_consignacion' => $ayer, 'ruta_soporte' => guardarArchivo('soportes-consignacion/otra.pdf')]);

    $respuesta = $this->actingAs($this->gerente)
        ->get(route('pos.consignaciones.zip', ['desde' => $ayer, 'hasta' => $ayer, 'sede_id' => $this->sede->id]))
        ->assertOk();

    expect(archivosDelZip($respuesta))->toBe(["Sede-Norte/{$ayer}/consignacion-{$consignacion->id}-comprobante.pdf"]);
});

test('sin archivos en el filtro vuelve a la página con un aviso', function () {
    $this->actingAs($this->gerente)
        ->from(route('pos.comprobantes.index'))
        ->get(route('pos.comprobantes.zip'))
        ->assertRedirect(route('pos.comprobantes.index'));
});

test('solo quien gestiona POS descarga los zip', function () {
    $usuarioSede = User::factory()->paraSede($this->sede)->create();

    $this->actingAs($usuarioSede)->get(route('pos.comprobantes.zip'))->assertForbidden();
    $this->actingAs($usuarioSede)->get(route('pos.consignaciones.zip'))->assertForbidden();
});
