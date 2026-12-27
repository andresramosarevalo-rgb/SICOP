<?php

use App\Enums\Rol;
use App\Models\CierreCaja;
use App\Models\Consignacion;
use App\Models\Curso;
use App\Models\GastoCaja;
use App\Models\Sede;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->gerente = User::factory()->conRol(Rol::SuperAdmin)->create();
    $this->sede = Sede::factory()->create(['nombre' => 'Aaa sede']);
    $this->usuarioSede = User::factory()->paraSede($this->sede)->create();
    $this->cierre = CierreCaja::factory()->cerrado()->for($this->sede)->create(['fecha' => today()->subDay(), 'valor_a_consignar' => 300000]);
});

// Issue #80, criterios 1 y 2
test('el saldo de cada sede suma sus días cerrados y descuenta lo consignado', function () {
    CierreCaja::factory()->cerrado()->for($this->sede)->create(['fecha' => today()->subDays(2), 'valor_a_consignar' => 100000]);
    CierreCaja::factory()->for($this->sede)->create(['fecha' => today(), 'valor_a_consignar' => null]);
    Consignacion::factory()->for($this->sede)->create(['valor_consignado' => 250000]);

    $otra = Sede::factory()->create(['nombre' => 'Zzz otra']);
    CierreCaja::factory()->cerrado()->for($otra)->create(['valor_a_consignar' => 50000]);

    $this->actingAs($this->gerente)
        ->get(route('pos.consignaciones.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pos/Consignaciones/Index')
            ->has('filas', 2)
            ->where('filas.0.sede.id', $this->sede->id)
            ->where('filas.0.valor_acumulado', 400000)
            ->where('filas.0.valor_consignado', 250000)
            ->where('filas.0.valor_saldo', 150000)
            ->where('filas.1.valor_saldo', 50000)
            ->where('sedeId', null)
            ->has('dias', 0)
            ->has('consignaciones', 0));
});

test('el faltante de un día por gestores se descuenta del acumulado', function () {
    CierreCaja::factory()->cerrado()->for($this->sede)->create(['fecha' => today()->subDays(2), 'valor_a_consignar' => -20000]);

    $this->actingAs($this->gerente)
        ->get(route('pos.consignaciones.index'))
        ->assertInertia(fn (Assert $page) => $page->where('filas.0.valor_saldo', 280000));
});

test('sin acumulado el faltante queda como base de caja por reponer', function () {
    $this->cierre->update(['valor_a_consignar' => -20000]);

    $this->actingAs($this->gerente)
        ->get(route('pos.consignaciones.index'))
        ->assertInertia(fn (Assert $page) => $page->where('filas.0.valor_saldo', -20000));
});

test('los gastos de un día abierto que superan su efectivo ya no se pueden consignar', function () {
    $abierto = CierreCaja::factory()->for($this->sede)->create(['fecha' => today()]);
    GastoCaja::factory()->for($abierto)->create(['valor_gasto' => 90000]);
    Curso::factory()->for($this->sede)->create(['fecha' => today(), 'valor_efectivo' => 50000, 'valor_pago_gestor' => 10000]);

    $this->actingAs($this->gerente)
        ->get(route('pos.consignaciones.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filas.0.valor_gastado_sin_cerrar', 50000)
            ->where('filas.0.valor_saldo', 250000));
});

// Issue #80, criterio 3
test('al elegir una sede muestra sus consignaciones y sus días cerrados', function () {
    $otra = Sede::factory()->create();
    Consignacion::factory()->for($otra)->create();
    Consignacion::factory()->for($this->sede)->create(['referencia' => 'REF-XYZ', 'registrado_por' => $this->usuarioSede->id]);

    $this->actingAs($this->gerente)
        ->get(route('pos.consignaciones.index', ['sede_id' => $this->sede->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sedeId', $this->sede->id)
            ->has('consignaciones', 1)
            ->where('consignaciones.0.referencia', 'REF-XYZ')
            ->where('consignaciones.0.registrado_por.name', $this->usuarioSede->name)
            ->has('dias', 1)
            ->where('dias.0.fecha', today()->subDay()->toDateString()));
});

test('el filtro por fechas limita las consignaciones y los días cerrados de la sede', function () {
    $ayer = today()->subDay()->toDateString();
    CierreCaja::factory()->cerrado()->for($this->sede)->create(['fecha' => today()->subDays(5), 'valor_a_consignar' => 100000]);
    Consignacion::factory()->for($this->sede)->create(['fecha_consignacion' => today()->subDays(5)]);
    Consignacion::factory()->for($this->sede)->create(['fecha_consignacion' => $ayer, 'referencia' => 'REF-AYER']);

    $this->actingAs($this->usuarioSede)
        ->get(route('pos.consignaciones.index', ['desde' => $ayer, 'hasta' => $ayer]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('desde', $ayer)
            ->has('consignaciones', 1)
            ->where('consignaciones.0.referencia', 'REF-AYER')
            ->has('dias', 1)
            ->where('dias.0.fecha', $ayer)
            ->where('filas.0.valor_acumulado', 400000));

    $this->actingAs($this->usuarioSede)
        ->get(route('pos.consignaciones.index'))
        ->assertInertia(fn (Assert $page) => $page->has('consignaciones', 2)->has('dias', 2));
});

test('el cajero entra directo al acumulado de su sede y no ve el de otra', function () {
    $otra = Sede::factory()->create();

    $this->actingAs($this->usuarioSede)
        ->get(route('pos.consignaciones.index', ['sede_id' => $otra->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('filas', 1)
            ->where('sedeId', $this->sede->id)
            ->where('filas.0.valor_saldo', 300000));
});
