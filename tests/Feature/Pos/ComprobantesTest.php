<?php

use App\Enums\Rol;
use App\Models\CierreCaja;
use App\Models\ComprobanteCurso;
use App\Models\Curso;
use App\Models\GastoCaja;
use App\Models\Sede;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('el gerente ve los comprobantes de pago y los soportes de gastos del rango', function () {
    $sede = Sede::factory()->create();
    $comprobante = ComprobanteCurso::factory()->for(Curso::factory()->for($sede)->create(['fecha' => today()]))->create();
    ComprobanteCurso::factory()->for(Curso::factory()->for($sede)->create(['fecha' => today()->subDays(3)]))->create();
    $gasto = GastoCaja::factory()->for(CierreCaja::factory()->for($sede)->create(['fecha' => today()]))->create();

    $this->actingAs(User::factory()->conRol(Rol::SuperAdmin)->create())
        ->get(route('pos.comprobantes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pos/Comprobantes/Index')
            ->has('comprobantesCurso', 1)
            ->where('comprobantesCurso.0.id', $comprobante->id)
            ->where('comprobantesCurso.0.curso.sede.nombre', $sede->nombre)
            ->has('gastos', 1)
            ->where('gastos.0.id', $gasto->id)
            ->missing('gastos.0.ruta_soporte'));
});

test('el usuario de una sede no ve el consolidado de comprobantes', function () {
    $sede = Sede::factory()->create();

    $this->actingAs(User::factory()->paraSede($sede)->create())
        ->get(route('pos.comprobantes.index'))
        ->assertForbidden();
});
