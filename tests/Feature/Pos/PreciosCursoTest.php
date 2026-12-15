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

test('la pantalla lista los diez tipos de comparendo con su valor o sin él', function () {
    PrecioCurso::factory()->create(['codigo_infraccion' => 'B', 'valor_comparendo' => 633200]);

    $this->actingAs($this->gerente)
        ->get(route('pos.valores.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pos/Valores/Index')
            ->where('seccion', 'comparendos')
            ->has('comparendos.filas', 10)
            ->where('comparendos.filas.0', ['codigo' => 'A', 'valor_comparendo' => null, 'valores_curso' => null])
            ->where('comparendos.filas.1', ['codigo' => 'B', 'valor_comparendo' => '633200.00', 'valores_curso' => ['25' => '118800.00', '50' => '79200.00']]));
});

test('el súper administrador fija y cambia un precio sin duplicarlo', function () {
    foreach (['81600', '85000'] as $valor) {
        $this->actingAs($this->gerente)
            ->post(route('pos.precios.store'), ['codigo_infraccion' => 'A', 'valor_comparendo' => $valor])
            ->assertRedirect(route('pos.valores.index', ['seccion' => 'comparendos']));
    }

    expect(PrecioCurso::sole()->valor_comparendo)->toBe('85000.00');
});

test('el precio exige un tipo válido y un valor mayor que cero', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.precios.store'), ['codigo_infraccion' => 'K', 'valor_comparendo' => 0])
        ->assertSessionHasErrors(['codigo_infraccion', 'valor_comparendo']);

    expect(PrecioCurso::count())->toBe(0);
});

test('el administrador y el cajero de una sede no ven ni cambian los precios', function (Rol $rol) {
    $usuario = User::factory()->paraSede($this->sede)->create(['rol' => $rol]);

    $respuesta = $this->actingAs($usuario)->get(route('pos.valores.index', ['seccion' => 'comparendos']));
    $rol === Rol::Cajero ? $respuesta->assertForbidden() : $respuesta->assertInertia(fn (Assert $page) => $page->missing('comparendos'));
    $this->actingAs($usuario)
        ->post(route('pos.precios.store'), ['codigo_infraccion' => 'A', 'valor_comparendo' => 1])
        ->assertForbidden();

    expect(PrecioCurso::count())->toBe(0);
})->with([Rol::Administrador, Rol::Cajero]);

test('el curso toma el precio de su tipo aunque se envíe otro valor', function () {
    PrecioCurso::factory()->create(['codigo_infraccion' => 'C', 'valor_comparendo' => 652800]);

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
        ->assertSessionHasErrors(['codigo_infraccion' => 'Este tipo de comparendo no tiene valor. Pídalo al súper administrador.']);

    expect(Curso::count())->toBe(0);
});

test('al editar, el curso conserva su precio y solo toma el vigente si cambia el tipo o el descuento del comparendo', function () {
    PrecioCurso::factory()->create(['codigo_infraccion' => 'C', 'valor_comparendo' => 720000]);
    PrecioCurso::factory()->create(['codigo_infraccion' => 'D', 'valor_comparendo' => 960000]);
    $curso = Curso::factory()->for($this->sede)->create(['codigo_infraccion' => 'C', 'valor_curso' => 81600, 'porcentaje_descuento' => 50, 'fecha' => today()]);

    $this->actingAs($this->cajero)
        ->get(route('pos.cursos.edit', $curso))
        ->assertInertia(fn (Assert $page) => $page->where('precios', [
            'C' => ['25' => '135000.00', '50' => '81600.00'],
            'D' => ['25' => '180000.00', '50' => '120000.00'],
        ]));

    $this->actingAs($this->cajero)
        ->put(route('pos.cursos.update', $curso), datosCurso(['celular' => '3200000000']))
        ->assertSessionHasNoErrors();
    expect($curso->fresh())->celular->toBe('3200000000')->valor_curso->toBe('81600.00');

    $this->actingAs($this->cajero)
        ->put(route('pos.cursos.update', $curso), datosCurso(['porcentaje_descuento' => 25]))
        ->assertSessionHasNoErrors();
    expect($curso->fresh())->valor_curso->toBe('135000.00');

    $this->actingAs($this->cajero)
        ->put(route('pos.cursos.update', $curso), datosCurso(['codigo_infraccion' => 'D']))
        ->assertSessionHasNoErrors();
    expect($curso->fresh())->valor_curso->toBe('120000.00')->valor_efectivo->toBe('120000.00');
});

test('el curso vale la cuarta parte del comparendo ya descontado, aproximada hacia arriba a la centena', function (float $comparendo, int $porcentaje, string $valor) {
    PrecioCurso::factory()->create(['codigo_infraccion' => 'C', 'valor_comparendo' => $comparendo]);

    $this->actingAs($this->cajero)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['porcentaje_descuento' => $porcentaje]))
        ->assertSessionHasNoErrors();

    expect(Curso::sole()->valor_curso)->toBe($valor);
})->with([
    'con 50 %' => [633200, 50, '79200.00'],
    'con 25 %' => [633200, 25, '118800.00'],
    'centena exacta' => [652800, 50, '81600.00'],
    'un centavo por encima de la centena' => [652800.01, 50, '81700.00'],
]);
