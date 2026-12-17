<?php

use App\Models\Curso;
use App\Models\Sede;
use App\Models\Soat;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->sedeA = Sede::factory()->create(['nombre' => 'Sede A']);
    $this->sedeB = Sede::factory()->create(['nombre' => 'Sede B']);
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->administradorA = User::factory()->enSede($this->sedeA)->create();
    $this->cajeroA = User::factory()->paraSede($this->sedeA)->create();
});

/**
 * Una venta por día del 9 al 12 de octubre en la sede A y una el día 10 en la sede B.
 */
function registrarVentasDelRango(string $modelo, Sede $sedeA, Sede $sedeB): void
{
    foreach (['2026-10-09', '2026-10-10', '2026-10-11', '2026-10-12'] as $fecha) {
        $modelo::factory()->for($sedeA)->create(['fecha' => $fecha]);
    }

    $modelo::factory()->for($sedeB)->create(['fecha' => '2026-10-10']);
}

dataset('ventas', [
    'cursos' => [Curso::class, 'cursos'],
    'SOAT' => [Soat::class, 'soats'],
]);

test('el consolidado filtra por rango con los dos extremos incluidos y por sede', function (string $modelo, string $recurso) {
    registrarVentasDelRango($modelo, $this->sedeA, $this->sedeB);

    $this->actingAs($this->superAdmin)
        ->get(route("pos.{$recurso}.index", ['desde' => '2026-10-10', 'hasta' => '2026-10-11']))
        ->assertInertia(fn (Assert $page) => $page->has($recurso, 3)->has('sedes', 2));

    $this->get(route("pos.{$recurso}.index", ['desde' => '2026-10-10', 'hasta' => '2026-10-11', 'sede_id' => $this->sedeA->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has($recurso, 2)
            ->where('sedeId', $this->sedeA->id)
            ->where("{$recurso}.0.fecha", '2026-10-10')
            ->where("{$recurso}.1.fecha", '2026-10-11'));
})->with('ventas');

test('la exportación descarga solo el rango y la sede elegidos', function (string $modelo, string $recurso) {
    registrarVentasDelRango($modelo, $this->sedeA, $this->sedeB);

    $respuesta = $this->actingAs($this->superAdmin)
        ->get(route("pos.{$recurso}.exportar", ['desde' => '2026-10-10', 'hasta' => '2026-10-11', 'sede_id' => $this->sedeA->id]));

    $respuesta->assertDownload(($recurso === 'soats' ? 'soat' : $recurso).'-2026-10-10-a-2026-10-11.csv');

    expect($respuesta->streamedContent())
        ->toContain('2026-10-10', '2026-10-11', 'Sede A')
        ->not->toContain('2026-10-09')
        ->not->toContain('2026-10-12')
        ->not->toContain('Sede B');
})->with('ventas');

test('un administrador no ve ni exporta otra sede aunque la pida en el filtro', function (string $modelo, string $recurso) {
    registrarVentasDelRango($modelo, $this->sedeA, $this->sedeB);
    $filtros = ['desde' => '2026-10-09', 'hasta' => '2026-10-12', 'sede_id' => $this->sedeB->id];

    $this->actingAs($this->administradorA)
        ->get(route("pos.{$recurso}.index", $filtros))
        ->assertInertia(fn (Assert $page) => $page->has($recurso, 0)->has('sedes', 1));

    expect($this->get(route("pos.{$recurso}.exportar", $filtros))->streamedContent())->not->toContain('Sede B');
})->with('ventas');

test('el cajero filtra el listado de su sede y las cifras de hoy no cambian con el filtro', function (string $modelo, string $recurso) {
    $this->travelTo('2026-10-20 15:00:00');
    registrarVentasDelRango($modelo, $this->sedeA, $this->sedeB);
    $modelo::factory()->for($this->sedeA)->create(['fecha' => '2026-10-20']);

    // Sin filtro, los cursos abren en los de hoy; los SOAT, en todos.
    $this->actingAs($this->cajeroA)
        ->get(route("pos.sedes.{$recurso}.index", $this->sedeA))
        ->assertInertia(fn (Assert $page) => $page->has($recurso, $recurso === 'cursos' ? 1 : 5)->where('resumenHoy.cantidad', 1));

    $this->get(route("pos.sedes.{$recurso}.index", ['sede' => $this->sedeA, 'desde' => '2026-10-10', 'hasta' => '2026-10-11']))
        ->assertInertia(fn (Assert $page) => $page->has($recurso, 2)->where('resumenHoy.cantidad', 1));

    $this->get(route("pos.sedes.{$recurso}.index", ['sede' => $this->sedeA, 'hasta' => '2026-10-09']))
        ->assertInertia(fn (Assert $page) => $page->has($recurso, 1));

    $this->get(route("pos.sedes.{$recurso}.index", $this->sedeB))->assertForbidden();
})->with('ventas');

test('las cifras de hoy usan el día de Colombia aunque en UTC ya sea mañana', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-21 01:00:00', 'UTC'));
    Curso::factory()->for($this->sedeA)->create(['fecha' => '2026-10-20', 'valor_curso' => 200000]);
    Curso::factory()->for($this->sedeA)->create(['fecha' => '2026-10-20', 'valor_curso' => 100000, 'valor_descuento' => 10000]);

    $this->actingAs($this->cajeroA)
        ->get(route('pos.sedes.cursos.index', $this->sedeA))
        ->assertInertia(fn (Assert $page) => $page
            ->where('resumenHoy', ['cantidad' => 2, 'valor' => 300000, 'con_descuento' => 1]));
});

test('el rango no puede terminar antes de empezar', function () {
    $this->actingAs($this->superAdmin)
        ->get(route('pos.cursos.index', ['desde' => '2026-10-11', 'hasta' => '2026-10-10']))
        ->assertSessionHasErrors(['hasta' => 'La fecha final no puede ser anterior a la inicial.']);
});
