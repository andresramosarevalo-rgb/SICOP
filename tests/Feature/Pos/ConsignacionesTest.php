<?php

use App\Enums\Rol;
use App\Models\CierreCaja;
use App\Models\Consignacion;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->gerente = User::factory()->conRol(Rol::SuperAdmin)->create();
    $this->sede = Sede::factory()->create();
    $this->usuarioSede = User::factory()->paraSede($this->sede)->create();
    $this->cierre = CierreCaja::factory()->cerrado()->for($this->sede)->create(['fecha' => today()->subDay(), 'valor_a_consignar' => 300000]);
});

function datosConsignacion(array $sobrescribir = []): array
{
    return [
        'fecha_consignacion' => today()->toDateString(),
        'valor_consignado' => '300000',
        'referencia' => 'REF-001',
        'soporte' => UploadedFile::fake()->create('comprobante.pdf', 100, 'application/pdf'),
        ...$sobrescribir,
    ];
}

test('el cajero consigna el acumulado de varios días con un solo comprobante', function () {
    CierreCaja::factory()->cerrado()->for($this->sede)->create(['fecha' => today()->subDays(5), 'valor_a_consignar' => 200000]);

    $this->actingAs($this->usuarioSede)
        ->post(route('pos.sedes.consignaciones.store', $this->sede), datosConsignacion(['valor_consignado' => '500000']))
        ->assertRedirect(route('pos.consignaciones.index', ['sede_id' => $this->sede->id]))
        ->assertSessionHasNoErrors();

    $consignacion = Consignacion::sole();

    expect($consignacion)
        ->sede_id->toBe($this->sede->id)
        ->valor_consignado->toBe('500000.00')
        ->referencia->toBe('REF-001')
        ->nombre_soporte->toBe('comprobante.pdf')
        ->registrado_por->toBe($this->usuarioSede->id);
    Storage::disk('local')->assertExists($consignacion->ruta_soporte);
});

test('se puede consignar por partes hasta agotar el acumulado y no más', function () {
    $this->actingAs($this->gerente);

    $this->post(route('pos.sedes.consignaciones.store', $this->sede), datosConsignacion(['valor_consignado' => '100000.50']))->assertSessionHasNoErrors();

    $this->post(route('pos.sedes.consignaciones.store', $this->sede), datosConsignacion(['valor_consignado' => '199999.51']))
        ->assertSessionHasErrors(['valor_consignado' => 'No puede superar el efectivo acumulado por consignar.']);

    $this->post(route('pos.sedes.consignaciones.store', $this->sede), datosConsignacion(['valor_consignado' => '199999.50']))->assertSessionHasNoErrors();

    expect(Consignacion::count())->toBe(2)
        ->and(Storage::disk('local')->allFiles('soportes-consignacion'))->toHaveCount(2);
});

test('el efectivo de un día sin cerrar o de otra sede no se puede consignar', function () {
    $otra = Sede::factory()->create();
    CierreCaja::factory()->for($otra)->create(['fecha' => today()]);

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.consignaciones.store', $otra), datosConsignacion(['valor_consignado' => '1']))
        ->assertSessionHasErrors('valor_consignado');

    expect(Consignacion::count())->toBe(0);
});

// Issue #79, criterio 3
test('la consignación valida fecha, valor, referencia y comprobante', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.consignaciones.store', $this->sede), [])
        ->assertSessionHasErrors(['fecha_consignacion', 'valor_consignado', 'referencia', 'soporte']);

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.consignaciones.store', $this->sede), datosConsignacion(['fecha_consignacion' => today()->addDay()->toDateString(), 'valor_consignado' => 0, 'soporte' => UploadedFile::fake()->create('virus.exe', 10)]))
        ->assertSessionHasErrors(['fecha_consignacion', 'valor_consignado', 'soporte']);

    expect(Consignacion::count())->toBe(0);
});

// Issue #79, criterio 5
test('el gerente elimina una consignación y se borra su comprobante', function () {
    $this->actingAs($this->gerente)->post(route('pos.sedes.consignaciones.store', $this->sede), datosConsignacion());
    $consignacion = Consignacion::firstOrFail();

    $this->actingAs($this->gerente)
        ->delete(route('pos.consignaciones.destroy', $consignacion))
        ->assertRedirect(route('pos.consignaciones.index', ['sede_id' => $this->sede->id]));

    expect(Consignacion::count())->toBe(0);
    Storage::disk('local')->assertMissing($consignacion->ruta_soporte);
});

// Issue #79, criterio 5
test('un día cuyo efectivo ya se consignó no se puede reabrir hasta eliminar la consignación', function () {
    $consignacion = Consignacion::factory()->for($this->sede)->create(['valor_consignado' => 1000]);
    $reabrir = fn () => $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cierre.reabrir', $this->sede), ['fecha' => today()->subDay()->toDateString()]);

    $reabrir()->assertForbidden();
    expect($this->cierre->fresh()->estaCerrado())->toBeTrue();

    $consignacion->delete();

    $reabrir()->assertRedirect();
    expect($this->cierre->fresh()->estaCerrado())->toBeFalse();
});

test('un día se puede reabrir si los demás días cerrados respaldan lo consignado', function () {
    CierreCaja::factory()->cerrado()->for($this->sede)->create(['fecha' => today()->subDays(2), 'valor_a_consignar' => 100000]);
    Consignacion::factory()->for($this->sede)->create(['valor_consignado' => 100000]);

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cierre.reabrir', $this->sede), ['fecha' => today()->subDay()->toDateString()])
        ->assertRedirect();

    expect($this->cierre->fresh()->estaCerrado())->toBeFalse();
});

test('el cajero consigna y descarga comprobantes solo de su sede y no elimina consignaciones', function () {
    $consignacion = Consignacion::factory()->for($this->sede)->create();
    Storage::disk('local')->put($consignacion->ruta_soporte, 'contenido');
    $deOtraSede = User::factory()->paraSede(Sede::factory()->create())->create();

    $this->actingAs($this->usuarioSede)->get(route('pos.consignaciones.soporte', $consignacion))->assertOk();
    $this->actingAs($this->usuarioSede)->delete(route('pos.consignaciones.destroy', $consignacion))->assertForbidden();

    $this->actingAs($deOtraSede)->get(route('pos.consignaciones.soporte', $consignacion))->assertForbidden();
    $this->actingAs($deOtraSede)
        ->post(route('pos.sedes.consignaciones.store', $this->sede), datosConsignacion(['valor_consignado' => '1000']))
        ->assertForbidden();
});

// Issue #134, criterio 1
test('si falla el borrado o el registro de una consignación no se pierde ni sobra un comprobante', function () {
    $this->actingAs($this->gerente)->post(route('pos.sedes.consignaciones.store', $this->sede), datosConsignacion(['valor_consignado' => '100000']));
    $consignacion = Consignacion::firstOrFail();

    Consignacion::deleting(fn () => throw new RuntimeException('falla al borrar'));
    $this->withoutExceptionHandling();

    expect(fn () => $this->actingAs($this->gerente)->delete(route('pos.consignaciones.destroy', $consignacion)))->toThrow(RuntimeException::class);
    Storage::disk('local')->assertExists($consignacion->ruta_soporte);

    Consignacion::creating(fn () => throw new RuntimeException('falla al crear'));

    expect(fn () => $this->actingAs($this->gerente)->post(route('pos.sedes.consignaciones.store', $this->sede), datosConsignacion(['valor_consignado' => '50000'])))->toThrow(RuntimeException::class)
        ->and(Storage::disk('local')->allFiles('soportes-consignacion'))->toHaveCount(1);
});

test('la migración asocia a su sede las consignaciones que se registraron por día', function () {
    $migracion = require database_path('migrations/2026_12_12_000002_asociar_consignaciones_a_la_sede.php');
    $migracion->down();

    DB::table('consignaciones')->insert([
        'cierre_caja_id' => $this->cierre->id,
        'fecha_consignacion' => today(),
        'valor_consignado' => 120000,
        'referencia' => 'REF-ANTIGUA',
        'ruta_soporte' => 'soportes-consignacion/antigua.pdf',
        'nombre_soporte' => 'antigua.pdf',
        'registrado_por' => $this->gerente->id,
    ]);

    $migracion->up();

    expect(Consignacion::sole())
        ->sede_id->toBe($this->sede->id)
        ->cierre_caja_id->toBe($this->cierre->id)
        ->valor_consignado->toBe('120000.00');
});
