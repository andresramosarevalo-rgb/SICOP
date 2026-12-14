<?php

use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\Sede;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->sede = Sede::factory()->create(['valor_base_caja' => 0]);
    $this->cajero = User::factory()->paraSede($this->sede)->create();
    fijarPrecios(80000);
    $this->actingAs($this->cajero);
});

test('la FUPA se suma al valor del curso y la caja la cuenta', function () {
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['referido' => null, 'valor_fupa' => '20000']))
        ->assertSessionHasNoErrors();

    expect(Curso::sole())
        ->valor_curso->toBe('100000.00')
        ->valor_fupa->toBe('20000.00')
        ->valor_efectivo->toBe('100000.00');

    $this->post(route('pos.sedes.cierre.store', $this->sede), ['fecha' => today()->toDateString()])->assertSessionHasNoErrors();

    expect(CierreCaja::sole()->valor_a_consignar)->toBe('100000.00');
});

test('el pago mixto debe sumar el valor con descuento y FUPA', function () {
    $mixto = fn (int $efectivo) => datosCurso([
        'valor_descuento' => '10000', 'valor_fupa' => '20000', 'forma_pago' => 'mixto',
        'valor_efectivo' => $efectivo, 'valor_datafono' => 0, 'valor_qr' => 40000,
    ]);

    $this->post(route('pos.sedes.cursos.store', $this->sede), $mixto(40000))->assertSessionHasErrors('forma_pago');
    $this->post(route('pos.sedes.cursos.store', $this->sede), $mixto(50000))->assertSessionHasNoErrors();

    expect(Curso::sole()->valor_curso)->toBe('90000.00');
});

test('la FUPA debe ser un valor mayor que cero', function (string $fupa) {
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['valor_fupa' => $fupa]))
        ->assertSessionHasErrors('valor_fupa');

    expect(Curso::count())->toBe(0);
})->with(['cero' => '0', 'negativa' => '-1', 'texto' => 'abc']);

test('el descuento no puede cubrir el curso aunque la FUPA lo compense', function () {
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['valor_descuento' => '80000', 'valor_fupa' => '20000']))
        ->assertSessionHasErrors('valor_descuento');
});

test('al editar, la FUPA no se mezcla con el valor del curso y se puede quitar', function () {
    $curso = Curso::factory()->for($this->sede)->create([
        'codigo_infraccion' => 'C', 'porcentaje_descuento' => 50, 'fecha' => today(),
        'valor_curso' => 85000, 'valor_descuento' => 5000, 'valor_fupa' => 20000,
    ]);

    $this->get(route('pos.cursos.edit', $curso))
        ->assertInertia(fn (Assert $page) => $page->where('precios.C.50', '70000.00'));

    $this->put(route('pos.cursos.update', $curso), datosCurso())->assertSessionHasNoErrors();

    expect($curso->fresh())->valor_curso->toBe('70000.00')->valor_fupa->toBe('0.00');
});
