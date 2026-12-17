<?php

use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\PrecioCurso;
use App\Models\Sede;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->sede = Sede::factory()->create(['valor_base_caja' => 0]);
    $this->cajero = User::factory()->paraSede($this->sede)->create();
    PrecioCurso::factory()->create(['codigo_infraccion' => 'C', 'valor_comparendo' => 652800]);
    $this->actingAs($this->cajero);
});

test('el descuento se resta del precio y la caja y lo consignable cuentan lo que pagó el cliente', function () {
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['referido' => null, 'valor_descuento' => '10000']))
        ->assertSessionHasNoErrors();

    expect(Curso::sole())
        ->valor_curso->toBe('71600.00')
        ->valor_descuento->toBe('10000.00')
        ->valor_efectivo->toBe('71600.00');

    $this->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['fecha' => today()->toDateString()]))->assertSessionHasNoErrors();

    expect(CierreCaja::sole()->valor_a_consignar)->toBe('71600.00');
    $this->get(route('pos.consignaciones.index'))
        ->assertInertia(fn (Assert $page) => $page->where('filas.0.valor_saldo', 71600));
});

test('sin descuento el cliente paga el precio completo', function () {
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso())->assertSessionHasNoErrors();

    expect(Curso::sole())->valor_curso->toBe('81600.00')->valor_descuento->toBe('0.00');
});

test('el descuento debe ser mayor que cero y menor que el precio', function (string $descuento) {
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['valor_descuento' => $descuento]))
        ->assertSessionHasErrors('valor_descuento');

    expect(Curso::count())->toBe(0);
})->with(['cero' => '0', 'negativo' => '-1', 'igual al precio' => '81600', 'mayor que el precio' => '90000']);

test('el pago mixto debe sumar el valor con descuento', function () {
    $mixto = fn (int $efectivo) => datosCurso([
        'valor_descuento' => '10000', 'forma_pago' => 'mixto',
        'valor_efectivo' => $efectivo, 'valor_datafono' => 0, 'valor_qr' => 11600,
    ]);

    $this->post(route('pos.sedes.cursos.store', $this->sede), $mixto(70000))->assertSessionHasErrors('forma_pago');
    $this->post(route('pos.sedes.cursos.store', $this->sede), $mixto(60000))->assertSessionHasNoErrors();

    expect(Curso::sole())->valor_curso->toBe('71600.00')->valor_efectivo->toBe('60000.00');
});

test('al editar se puede quitar el descuento y se vuelve al precio original aunque haya cambiado', function () {
    $curso = Curso::factory()->for($this->sede)->create([
        'codigo_infraccion' => 'C', 'fecha' => today(), 'valor_curso' => 71600, 'valor_descuento' => 10000, 'porcentaje_descuento' => 50,
    ]);
    PrecioCurso::query()->update(['valor_comparendo' => 720000]);

    $this->get(route('pos.cursos.edit', $curso))
        ->assertInertia(fn (Assert $page) => $page->where('precios.C.50', '81600.00'));

    $this->put(route('pos.cursos.update', $curso), datosCurso(['valor_descuento' => '10000']))->assertSessionHasNoErrors();
    expect($curso->fresh())->valor_curso->toBe('71600.00')->valor_descuento->toBe('10000.00');

    $this->put(route('pos.cursos.update', $curso), datosCurso())->assertSessionHasNoErrors();
    expect($curso->fresh())->valor_curso->toBe('81600.00')->valor_descuento->toBe('0.00');
});

test('GoPass rebaja el 5 % del valor del curso y reemplaza el descuento manual', function () {
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['referido' => 'gopass', 'valor_descuento' => '30000']))
        ->assertSessionHasNoErrors();

    expect(Curso::sole())
        ->valor_descuento->toBe('4080.00')
        ->valor_curso->toBe('77520.00')
        ->valor_pago_gestor->toBe('0.00');
});

test('GoPass sin tipo de comparendo aún no rebaja nada', function () {
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['referido' => 'gopass', 'codigo_infraccion' => null]))
        ->assertSessionHasNoErrors();

    expect(Curso::sole())->valor_descuento->toBe('0.00')->valor_curso->toBe('0.00');
});
