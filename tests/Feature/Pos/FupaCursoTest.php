<?php

use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\ParametroPos;
use App\Models\Sede;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->sede = Sede::factory()->create(['valor_base_caja' => 0, 'cobra_fupa' => true]);
    $this->cajero = User::factory()->paraSede($this->sede)->create();
    ParametroPos::factory()->create(['valor_fupa' => 20000]);
    fijarPrecios(80000);
    $this->actingAs($this->cajero);
});

test('la sede que cobra FUPA la suma al curso y la caja la cuenta, aunque se envíe otra', function () {
    $this->get(route('pos.sedes.cursos.create', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->where('valorFupa', '20000.00'));

    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['referido' => null, 'valor_fupa' => '1']))
        ->assertSessionHasNoErrors();

    expect(Curso::sole())
        ->valor_curso->toBe('100000.00')
        ->valor_fupa->toBe('20000.00')
        ->valor_efectivo->toBe('100000.00');

    $this->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['fecha' => today()->toDateString()]))->assertSessionHasNoErrors();

    expect(CierreCaja::sole()->valor_a_consignar)->toBe('100000.00');
});

test('la sede que no cobra FUPA no la suma', function () {
    $this->sede->update(['cobra_fupa' => false]);

    $this->get(route('pos.sedes.cursos.create', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->where('valorFupa', '0.00'));
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso())->assertSessionHasNoErrors();

    expect(Curso::sole())->valor_curso->toBe('80000.00')->valor_fupa->toBe('0.00');
});

test('el pago mixto debe sumar el valor con descuento y FUPA', function () {
    $mixto = fn (int $efectivo) => datosCurso([
        'valor_descuento' => '10000', 'forma_pago' => 'mixto',
        'valor_efectivo' => $efectivo, 'valor_datafono' => 0, 'valor_qr' => 40000,
    ]);

    $this->post(route('pos.sedes.cursos.store', $this->sede), $mixto(40000))->assertSessionHasErrors('forma_pago');
    $this->post(route('pos.sedes.cursos.store', $this->sede), $mixto(50000))->assertSessionHasNoErrors();

    expect(Curso::sole()->valor_curso)->toBe('90000.00');
});

test('el descuento no puede cubrir el curso aunque la FUPA lo compense', function () {
    $this->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['valor_descuento' => '80000']))
        ->assertSessionHasErrors('valor_descuento');
});

test('al editar, el curso conserva la FUPA con que se registró aunque cambie el valor o la sede deje de cobrarla', function () {
    $curso = Curso::factory()->for($this->sede)->create([
        'codigo_infraccion' => 'C', 'porcentaje_descuento' => 50, 'fecha' => today(),
        'valor_curso' => 85000, 'valor_descuento' => 5000, 'valor_fupa' => 10000,
    ]);
    ParametroPos::query()->update(['valor_fupa' => 30000]);
    $this->sede->update(['cobra_fupa' => false]);

    $this->get(route('pos.cursos.edit', $curso))
        ->assertInertia(fn (Assert $page) => $page->where('precios.C.50', '80000.00')->where('valorFupa', '10000.00'));

    $this->put(route('pos.cursos.update', $curso), datosCurso())->assertSessionHasNoErrors();

    expect($curso->fresh())->valor_curso->toBe('90000.00')->valor_fupa->toBe('10000.00');
});
