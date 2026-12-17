<?php

use App\Enums\Rol;
use App\Models\ComprobanteCurso;
use App\Models\Curso;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    $this->gerente = User::factory()->conRol(Rol::SuperAdmin)->create();
    $this->sede = Sede::factory()->create();
    fijarPrecios();
});

function comprobante(string $nombre = 'voucher.pdf'): UploadedFile
{
    return UploadedFile::fake()->create($nombre, 100, 'application/pdf');
}

test('un curso con casillas vacías se guarda como incompleto y al completarlo queda completo', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), ['fecha' => today()->toDateString(), 'porcentaje_descuento' => 50])
        ->assertSessionHasNoErrors();

    $curso = Curso::firstOrFail();
    expect($curso)->esta_completo->toBeFalse()->codigo_infraccion->toBeNull()->hora_fin->toBeNull();

    $this->actingAs($this->gerente)
        ->put(route('pos.cursos.update', $curso), datosCurso())
        ->assertSessionHasNoErrors();

    expect($curso->fresh())->esta_completo->toBeTrue()->valor_curso->toBe('350000.00');
});

test('el curso acepta la tarjeta de identidad', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['tipo_documento' => 'TI']))
        ->assertSessionHasNoErrors();

    expect(Curso::firstOrFail())->tipo_documento->value->toBe('TI')->esta_completo->toBeTrue();
});

test('un pago que no es en efectivo queda incompleto hasta subir su comprobante', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['forma_pago' => 'datafono']));

    $curso = Curso::firstOrFail();
    expect($curso->esta_completo)->toBeFalse();

    $this->actingAs($this->gerente)
        ->put(route('pos.cursos.update', $curso), datosCurso(['forma_pago' => 'datafono', 'comprobantes' => [comprobante()]]))
        ->assertSessionHasNoErrors();

    $guardado = $curso->comprobantes()->sole();
    expect($curso->fresh()->esta_completo)->toBeTrue();
    expect($guardado->nombre)->toBe('voucher.pdf');
    Storage::disk('local')->assertExists($guardado->ruta);
});

test('el pago mixto admite máximo dos comprobantes y los demás pagos uno', function () {
    $mixto = ['forma_pago' => 'mixto', 'valor_efectivo' => 100000, 'valor_datafono' => 150000, 'valor_qr' => 100000];

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso([...$mixto, 'comprobantes' => [comprobante(), comprobante(), comprobante()]]))
        ->assertSessionHasErrors('comprobantes');

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['forma_pago' => 'qr', 'comprobantes' => [comprobante(), comprobante()]]))
        ->assertSessionHasErrors('comprobantes');

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso([...$mixto, 'comprobantes' => [comprobante(), comprobante()]]))
        ->assertSessionHasNoErrors();

    expect(Curso::firstOrFail())->esta_completo->toBeTrue()->comprobantes->toHaveCount(2);
});

test('al pasar el pago a efectivo se borran los comprobantes', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['forma_pago' => 'qr', 'comprobantes' => [comprobante()]]));
    $curso = Curso::firstOrFail();
    $ruta = $curso->comprobantes()->sole()->ruta;

    $this->actingAs($this->gerente)->put(route('pos.cursos.update', $curso), datosCurso());

    expect($curso->comprobantes()->count())->toBe(0);
    Storage::disk('local')->assertMissing($ruta);
});

test('el listado indica qué cursos tienen información pendiente', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => today(), 'esta_completo' => false]);

    $this->actingAs($this->gerente)
        ->get(route('pos.sedes.cursos.index', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->where('cursos.0.esta_completo', false));
});

test('no se cierra la caja mientras un curso del día esté incompleto', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => today(), 'esta_completo' => false]);

    $this->actingAs($this->gerente)
        ->get(route('pos.sedes.cierre.show', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->where('cursosIncompletos', 1));

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['fecha' => today()->toDateString()]))
        ->assertSessionHasErrors(['fecha' => 'Falta completar la información de un curso. Complételo antes de cerrar el día.']);

    expect($this->sede->cierresCaja()->where('estado', 'cerrado')->exists())->toBeFalse();
});

test('el comprobante lo descarga quien opera la sede del curso y no otra sede', function () {
    $comprobante = ComprobanteCurso::factory()->for(Curso::factory()->for($this->sede))->create();
    Storage::disk('local')->put($comprobante->ruta, 'pdf');

    $this->actingAs(User::factory()->paraSede($this->sede)->create())
        ->get(route('pos.cursos.comprobantes.show', $comprobante))
        ->assertOk();

    $this->actingAs(User::factory()->paraSede(Sede::factory()->create())->create())
        ->get(route('pos.cursos.comprobantes.show', $comprobante))
        ->assertForbidden();
});
