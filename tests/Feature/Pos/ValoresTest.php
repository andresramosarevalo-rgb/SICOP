<?php

use App\Enums\Rol;
use App\Models\ParametroPos;
use App\Models\Sede;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->gerente = User::factory()->superAdmin()->create();
    $this->sedeA = Sede::factory()->create(['nombre' => 'Sede A', 'valor_base_caja' => 100000]);
    $this->sedeB = Sede::factory()->create(['nombre' => 'Sede B']);
});

/**
 * Datos de la pestaña Sedes: la FUPA y, por sede, la base de caja y si la cobra.
 *
 * @return array<string, mixed>
 */
function datosValoresSede(Sede $sedeA, Sede $sedeB, ?string $fupa = '20000', bool $cobraA = true): array
{
    return [
        'valor_fupa' => $fupa,
        'sedes' => [
            ['id' => $sedeA->id, 'valor_base_caja' => '150000', 'cobra_fupa' => $cobraA ? '1' : '0'],
            ['id' => $sedeB->id, 'valor_base_caja' => '0', 'cobra_fupa' => '0'],
        ],
    ];
}

test('el súper administrador ve las tres pestañas y entra por los comparendos', function () {
    $this->actingAs($this->gerente)
        ->get(route('pos.valores.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pos/Valores/Index')
            ->where('secciones', ['comparendos', 'gestor', 'sedes'])
            ->where('seccion', 'comparendos')
            ->has('comparendos')
            ->missing('sedes'));
});

test('la pestaña Sedes muestra la FUPA y la base de caja y si cobra cada sede', function () {
    ParametroPos::factory()->create(['valor_fupa' => 20000]);
    $this->sedeA->update(['cobra_fupa' => true]);

    $this->actingAs($this->gerente)
        ->get(route('pos.valores.index', ['seccion' => 'sedes']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sedes.valorFupa', '20000.00')
            ->has('sedes.filas', 2)
            ->where('sedes.filas.0.nombre', 'Sede A')
            ->where('sedes.filas.0.valor_base_caja', '100000.00')
            ->where('sedes.filas.0.cobra_fupa', true)
            ->where('sedes.filas.1.cobra_fupa', false));
});

test('el súper administrador guarda la FUPA, la base de caja y qué sedes la cobran', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.valores.sedes.store'), datosValoresSede($this->sedeA, $this->sedeB))
        ->assertRedirect(route('pos.valores.index', ['seccion' => 'sedes']));

    $this->post(route('pos.valores.sedes.store'), datosValoresSede($this->sedeA, $this->sedeB, '25000', false))
        ->assertSessionHasNoErrors();

    expect(ParametroPos::sole()->valor_fupa)->toBe('25000.00')
        ->and($this->sedeA->fresh())->valor_base_caja->toBe('150000.00')->cobra_fupa->toBeFalse()
        ->and($this->sedeB->fresh())->valor_base_caja->toBe('0.00')->cobra_fupa->toBeFalse();
});

test('si alguna sede cobra FUPA hay que escribir su valor', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.valores.sedes.store'), datosValoresSede($this->sedeA, $this->sedeB, null))
        ->assertSessionHasErrors(['valor_fupa' => 'Escriba el valor de la FUPA: hay sedes que la cobran.']);

    $this->post(route('pos.valores.sedes.store'), datosValoresSede($this->sedeA, $this->sedeB, null, false))
        ->assertSessionHasNoErrors();

    expect(ParametroPos::sole()->valor_fupa)->toBeNull();
});

test('la FUPA y la base deben ser válidas y de sedes registradas', function () {
    $datos = datosValoresSede($this->sedeA, $this->sedeB, '0');
    $datos['sedes'][1] = ['id' => 999, 'valor_base_caja' => '-1'];

    $this->actingAs($this->gerente)
        ->post(route('pos.valores.sedes.store'), $datos)
        ->assertSessionHasErrors(['valor_fupa', 'sedes.1.id', 'sedes.1.valor_base_caja']);

    expect($this->sedeA->fresh()->cobra_fupa)->toBeFalse();
});

test('el administrador de una sede solo ve el gestor y no cambia los valores de las sedes', function () {
    $administrador = User::factory()->paraSede($this->sedeA)->create(['rol' => Rol::Administrador]);

    $this->actingAs($administrador)
        ->get(route('pos.valores.index', ['seccion' => 'sedes']))
        ->assertInertia(fn (Assert $page) => $page->where('secciones', ['gestor'])->where('seccion', 'gestor')->missing('sedes'));

    $this->post(route('pos.valores.sedes.store'), datosValoresSede($this->sedeA, $this->sedeB))->assertForbidden();

    expect($this->sedeA->fresh()->cobra_fupa)->toBeFalse();
});
