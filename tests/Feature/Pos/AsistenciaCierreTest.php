<?php

use App\Models\CierreCaja;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->sede = Sede::factory()->create(['valor_base_caja' => 0]);
    $this->cajero = User::factory()->paraSede($this->sede)->create();
});

test('el cierre exige la asistencia', function () {
    $this->actingAs($this->cajero)
        ->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['asistencia' => null]))
        ->assertSessionHasErrors('asistencia');

    expect(CierreCaja::query()->where('estado', 'cerrado')->exists())->toBeFalse();
});

test('la asistencia no acepta otros formatos', function () {
    $this->actingAs($this->cajero)
        ->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['asistencia' => UploadedFile::fake()->create('asistencia.txt', 10, 'text/plain')]))
        ->assertSessionHasErrors('asistencia');
});

test('el cierre guarda la asistencia en Excel y se descarga', function () {
    $excel = UploadedFile::fake()->create('asistencia.xlsx', 20, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $this->actingAs($this->cajero)
        ->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['asistencia' => $excel]))
        ->assertSessionHasNoErrors();

    $cierre = CierreCaja::sole();
    expect($cierre->nombre_asistencia)->toBe('asistencia.xlsx');
    Storage::disk('local')->assertExists($cierre->ruta_asistencia);
    $this->get(route('pos.cierres.asistencia', $cierre))->assertDownload('asistencia.xlsx');
});

test('reabrir el día borra la asistencia para pedirla de nuevo al cerrar', function () {
    $this->actingAs($this->cajero)->post(route('pos.sedes.cierre.store', $this->sede), datosCierre());
    $ruta = CierreCaja::sole()->ruta_asistencia;

    $this->actingAs(User::factory()->superAdmin()->create())
        ->post(route('pos.sedes.cierre.reabrir', $this->sede), ['fecha' => today()->toDateString()])
        ->assertSessionHasNoErrors();

    expect(CierreCaja::sole()->ruta_asistencia)->toBeNull();
    Storage::disk('local')->assertMissing($ruta);
});

test('la asistencia de otra sede no se descarga', function () {
    $this->actingAs($this->cajero)->post(route('pos.sedes.cierre.store', $this->sede), datosCierre());

    $this->actingAs(User::factory()->paraSede(Sede::factory()->create())->create())
        ->get(route('pos.cierres.asistencia', CierreCaja::sole()))
        ->assertForbidden();
});
