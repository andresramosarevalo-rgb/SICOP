<?php

use App\Enums\Rol;
use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\GastoCaja;
use App\Models\Sede;
use App\Models\Soat;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-12 15:00:00');
    $this->sede = Sede::factory()->create();
    $this->cajero = User::factory()->paraSede($this->sede)->create();
});

function assertDiasSinCerrar(User $usuario, array $dias): void
{
    test()->actingAs($usuario)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page->where('diasSinCerrar', $dias));
}

test('avisa los días anteriores con cursos, SOAT o gastos que no se cerraron, del más antiguo al más reciente', function () {
    Soat::factory()->for($this->sede)->create(['fecha' => '2026-12-11']);
    Curso::factory()->for($this->sede)->count(2)->create(['fecha' => '2026-12-09']);
    GastoCaja::factory()->for(CierreCaja::factory()->for($this->sede)->create(['fecha' => '2026-12-10']))->create();

    assertDiasSinCerrar($this->cajero, ['2026-12-09', '2026-12-10', '2026-12-11']);
    assertDiasSinCerrar(User::factory()->enSede($this->sede)->create(), ['2026-12-09', '2026-12-10', '2026-12-11']);
});

test('no avisa el día de hoy, los días cerrados, los días sin movimiento ni los de otra sede', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => '2026-12-12']);
    Curso::factory()->for($this->sede)->create(['fecha' => '2026-12-11']);
    CierreCaja::factory()->cerrado()->for($this->sede)->create(['fecha' => '2026-12-11']);
    CierreCaja::factory()->for($this->sede)->create(['fecha' => '2026-12-10']);
    Curso::factory()->create(['fecha' => '2026-12-09']);

    assertDiasSinCerrar($this->cajero, []);
});

test('el aviso aparece al pasar la medianoche de Colombia, no la de UTC', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => '2026-12-12']);

    $this->travelTo(CarbonImmutable::parse('2026-12-13 04:59:00', 'UTC'));
    assertDiasSinCerrar($this->cajero, []);

    $this->travelTo(CarbonImmutable::parse('2026-12-13 05:00:00', 'UTC'));
    assertDiasSinCerrar($this->cajero, ['2026-12-12']);
});

test('al cerrar el día pendiente el aviso desaparece', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => '2026-12-11']);

    $this->actingAs($this->cajero)
        ->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['fecha' => '2026-12-11']))
        ->assertSessionHasNoErrors();

    assertDiasSinCerrar($this->cajero, []);
});

test('no reciben el aviso quien no usa la caja de la sede ni el super administrador', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => '2026-12-11']);

    assertDiasSinCerrar(User::factory()->enSede($this->sede, Rol::AuxiliarNomina)->create(), []);
    assertDiasSinCerrar(User::factory()->superAdmin()->create(), []);
});
