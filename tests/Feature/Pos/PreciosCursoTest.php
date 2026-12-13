<?php

use App\Enums\Rol;
use App\Models\Curso;
use App\Models\PrecioCurso;
use App\Models\Sede;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->gerente = User::factory()->superAdmin()->create();
    $this->sede = Sede::factory()->create();
    $this->cajero = User::factory()->paraSede($this->sede)->create();
});

test('la pantalla lista los diez tipos de comparendo con su precio o sin él', function () {
    PrecioCurso::factory()->create(['codigo_infraccion' => 'B', 'valor_curso' => 81600]);

    $this->actingAs($this->gerente)
        ->get(route('pos.precios.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pos/Precios/Index')
            ->has('filas', 10)
            ->where('filas.0', ['codigo' => 'A', 'valor_curso' => null])
            ->where('filas.1', ['codigo' => 'B', 'valor_curso' => '81600.00']));
});

test('el súper administrador fija y cambia un precio sin duplicarlo', function () {
    foreach (['81600', '85000'] as $valor) {
        $this->actingAs($this->gerente)
            ->post(route('pos.precios.store'), ['codigo_infraccion' => 'A', 'valor_curso' => $valor])
            ->assertRedirect(route('pos.precios.index'));
    }

    expect(PrecioCurso::sole()->valor_curso)->toBe('85000.00');
});

test('el precio exige un tipo válido y un valor mayor que cero', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.precios.store'), ['codigo_infraccion' => 'K', 'valor_curso' => 0])
        ->assertSessionHasErrors(['codigo_infraccion', 'valor_curso']);

    expect(PrecioCurso::count())->toBe(0);
});

test('el administrador y el cajero de una sede no ven ni cambian los precios', function (Rol $rol) {
    $usuario = User::factory()->paraSede($this->sede)->create(['rol' => $rol]);

    $this->actingAs($usuario)->get(route('pos.precios.index'))->assertForbidden();
    $this->actingAs($usuario)
        ->post(route('pos.precios.store'), ['codigo_infraccion' => 'A', 'valor_curso' => 1])
        ->assertForbidden();

    expect(PrecioCurso::count())->toBe(0);
})->with([Rol::Administrador, Rol::Cajero]);

test('el curso toma el precio de su tipo aunque se envíe otro valor', function () {
    PrecioCurso::factory()->create(['codigo_infraccion' => 'C', 'valor_curso' => 81600]);

    $this->actingAs($this->cajero)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['valor_curso' => 1]))
        ->assertSessionHasNoErrors();

    expect(Curso::sole())
        ->valor_curso->toBe('81600.00')
        ->valor_efectivo->toBe('81600.00');
});

test('un tipo de comparendo sin precio no se puede registrar', function () {
    PrecioCurso::factory()->create(['codigo_infraccion' => 'B']);

    $this->actingAs($this->cajero)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso())
        ->assertSessionHasErrors(['codigo_infraccion' => 'Este tipo de comparendo no tiene precio. Pídalo al súper administrador.']);

    expect(Curso::count())->toBe(0);
});

test('al editar, el curso conserva su precio y solo toma el vigente si cambia el tipo', function () {
    PrecioCurso::factory()->create(['codigo_infraccion' => 'C', 'valor_curso' => 90000]);
    PrecioCurso::factory()->create(['codigo_infraccion' => 'D', 'valor_curso' => 120000]);
    $curso = Curso::factory()->for($this->sede)->create(['codigo_infraccion' => 'C', 'valor_curso' => 81600, 'fecha' => today()]);

    $this->actingAs($this->cajero)
        ->get(route('pos.cursos.edit', $curso))
        ->assertInertia(fn (Assert $page) => $page->where('precios', ['C' => '81600.00', 'D' => '120000.00']));

    $this->actingAs($this->cajero)
        ->put(route('pos.cursos.update', $curso), datosCurso(['celular' => '3200000000']))
        ->assertSessionHasNoErrors();
    expect($curso->fresh())->celular->toBe('3200000000')->valor_curso->toBe('81600.00');

    $this->actingAs($this->cajero)
        ->put(route('pos.cursos.update', $curso), datosCurso(['codigo_infraccion' => 'D']))
        ->assertSessionHasNoErrors();
    expect($curso->fresh())->valor_curso->toBe('120000.00')->valor_efectivo->toBe('120000.00');
});
