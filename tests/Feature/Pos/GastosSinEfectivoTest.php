<?php

use App\Models\CierreCaja;
use App\Models\Consignacion;
use App\Models\Curso;
use App\Models\GastoCaja;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    $this->sede = Sede::factory()->create(['valor_base_caja' => 200000]);
    $this->actingAs(User::factory()->paraSede($this->sede)->create());
});

function registrarGasto(Sede $sede, int|string $valor)
{
    return test()->post(route('pos.sedes.cierre.gastos.store', $sede), [
        'fecha' => today()->toDateString(),
        'concepto' => 'Papelería',
        'valor_gasto' => $valor,
        'soporte' => UploadedFile::fake()->create('factura.pdf', 100, 'application/pdf'),
    ]);
}

function venderEnEfectivo(Sede $sede, int $efectivo, int $gestor = 0): void
{
    Curso::factory()->for($sede)->create(['fecha' => today(), 'valor_efectivo' => $efectivo, 'valor_pago_gestor' => $gestor]);
}

function acumular(Sede $sede, int $valor): CierreCaja
{
    return CierreCaja::factory()->cerrado()->for($sede)->create(['fecha' => today()->subDay(), 'valor_a_consignar' => $valor]);
}

test('sin efectivo no se registra el gasto aunque haya base de caja y ventas por datáfono', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => today(), 'forma_pago' => 'datafono', 'valor_efectivo' => 0, 'valor_datafono' => 300000]);

    registrarGasto($this->sede, 15000)
        ->assertSessionHasErrors(['valor_gasto' => 'No hay efectivo suficiente para este gasto. Disponible: $ 0.']);

    expect(GastoCaja::count())->toBe(0)
        ->and(CierreCaja::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('los gastos del día se pagan hasta agotar el efectivo que queda después de los gestores', function () {
    venderEnEfectivo($this->sede, 100000, gestor: 20000);

    registrarGasto($this->sede, 50000)->assertSessionHasNoErrors();
    registrarGasto($this->sede, 30001)->assertSessionHasErrors(['valor_gasto' => 'No hay efectivo suficiente para este gasto. Disponible: $ 30.000.']);
    registrarGasto($this->sede, 30000)->assertSessionHasNoErrors();

    expect(GastoCaja::count())->toBe(2);
});

test('el acumulado sin consignar cubre gastos, y lo ya consignado o gastado no', function () {
    acumular($this->sede, 100000);
    Consignacion::factory()->for($this->sede)->create(['valor_consignado' => 40000]);

    registrarGasto($this->sede, 60001)->assertSessionHasErrors('valor_gasto');
    registrarGasto($this->sede, 50000)->assertSessionHasNoErrors();
    registrarGasto($this->sede, 10001)->assertSessionHasErrors('valor_gasto');

    $this->get(route('pos.sedes.cursos.index', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->where('valorDisponibleParaGastos', 10000));
});

test('lo que un gasto tomó del acumulado ya no se puede consignar, ni antes ni después de cerrar', function () {
    acumular($this->sede, 100000);
    registrarGasto($this->sede, 70000)->assertSessionHasNoErrors();
    $saldo = fn () => $this->get(route('pos.consignaciones.index'))->viewData('page')['props']['filas'][0]['valor_saldo'];

    expect((float) $saldo())->toBe(30000.0);

    $this->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['fecha' => today()->toDateString()]))->assertSessionHasNoErrors();

    expect((float) $saldo())->toBe(30000.0);
});

test('si falta base de caja las ventas la reponen antes de permitir gastos', function () {
    acumular($this->sede, -20000);
    venderEnEfectivo($this->sede, 50000);

    registrarGasto($this->sede, 30001)->assertSessionHasErrors('valor_gasto');
    registrarGasto($this->sede, 30000)->assertSessionHasNoErrors();
});

test('un día con faltante no resta del total a consignar y se exporta en su propia columna', function () {
    acumular($this->sede, -20000);
    $otra = Sede::factory()->create();
    acumular($otra, 50000);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('pos.cierres.index', ['fecha' => today()->subDay()->toDateString()]))
        ->assertInertia(fn (Assert $page) => $page->where('valorTotalAConsignar', 50000));

    $lineas = collect(explode("\n", $this->get(route('pos.cierres.exportar', ['fecha' => today()->subDay()->toDateString()]))->streamedContent()))
        ->map(fn (string $linea) => str_getcsv($linea, ';'));
    $fila = $lineas->first(fn (array $celdas) => ($celdas[1] ?? null) === $this->sede->nombre);

    expect(array_combine($lineas[0], $fila))->toMatchArray(['A consignar' => '0', 'Faltante del día' => '20000']);
});
