<?php

use App\Enums\FormaPago;
use App\Enums\Referido;
use App\Enums\Rol;
use App\Enums\TipoDocumento;
use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\Sede;
use App\Models\TarifaGestor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->gerente = User::factory()->conRol(Rol::SuperAdmin)->create();
    $this->sede = Sede::factory()->create();
    fijarPrecios();
});

// Issue #69, criterio 1
test('la sede registra un curso y este aparece en su listado', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso())
        ->assertRedirect(route('pos.sedes.cursos.index', $this->sede));

    $this->actingAs($this->gerente)
        ->get(route('pos.sedes.cursos.index', $this->sede))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pos/Cursos/Index')
            ->where('sede.id', $this->sede->id)
            ->has('cursos', 1)
            ->where('cursos.0.fecha', today()->toDateString())
            ->where('cursos.0.codigo_infraccion', 'C')
            ->where('cursos.0.valor_curso', '350000.00')
            ->where('cursos.0.porcentaje_descuento', '50.00')
            ->where('cursos.0.tipo_documento', 'CC')
            ->where('cursos.0.numero_documento', '1006123456'));
});

// Issue #69, criterio 5
test('el listado de una sede no muestra los cursos de otra', function () {
    Curso::factory()->create(['fecha' => today()]);
    Curso::factory()->for($this->sede)->create(['fecha' => today()]);

    $this->actingAs($this->gerente)
        ->get(route('pos.sedes.cursos.index', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->has('cursos', 1));
});

// Issue #69, criterio 2
test('el formulario ofrece los tipos de documento y los descuentos de 25 % y 50 %', function () {
    $this->actingAs($this->gerente)
        ->get(route('pos.sedes.cursos.create', $this->sede))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pos/Cursos/Create')
            ->has('tiposDocumento', count(TipoDocumento::cases()))
            ->where('porcentajesDescuento', [25, 50]));
});

// Issue #69, criterio 2
test('del curso solo son obligatorios la fecha y el descuento del comparendo, que el formulario trae llenos', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), [])
        ->assertSessionHasErrors(['fecha', 'porcentaje_descuento'])
        ->assertSessionDoesntHaveErrors(['tipo_documento', 'numero_documento', 'celular', 'numero_certificado', 'numero_comparendo', 'secretaria_transito', 'hora_inicio', 'codigo_infraccion', 'forma_pago']);

    expect(Curso::count())->toBe(0);
});

// Issue #69, criterio 2
test('el descuento solo puede ser 25 % o 50 %', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['porcentaje_descuento' => 30]))
        ->assertSessionHasErrors(['porcentaje_descuento' => 'El descuento del comparendo debe ser 25 % o 50 %.']);
});

// Issue #69, criterio 2
test('la fecha no puede ser futura', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['fecha' => today()->addDay()->toDateString()]))
        ->assertSessionHasErrors('fecha');
});

// Issue #69, criterio 3
test('una sede inactiva no puede registrar cursos', function () {
    $sede = Sede::factory()->create(['es_activa' => false]);

    $this->actingAs($this->gerente)->get(route('pos.sedes.cursos.create', $sede))->assertForbidden();
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $sede), datosCurso())
        ->assertForbidden();

    expect(Curso::count())->toBe(0);
});

// Issue #69, criterio 4
test('se pueden editar los datos de un curso', function () {
    $curso = Curso::factory()->for($this->sede)->create(['codigo_infraccion' => 'A']);

    $this->actingAs($this->gerente)
        ->put(route('pos.cursos.update', $curso), datosCurso(['porcentaje_descuento' => 25]))
        ->assertRedirect(route('pos.sedes.cursos.index', $this->sede));

    expect($curso->fresh())
        ->valor_curso->toBe('525000.00')
        ->porcentaje_descuento->toBe('25.00')
        ->numero_documento->toBe('1006123456');
});

test('no se registra un curso con un número de comparendo o de certificado que ya existe en otra sede', function (string $campo) {
    Curso::factory()->create([$campo => datosCurso()[$campo]]);

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso())
        ->assertSessionHasErrors([$campo => $campo === 'numero_comparendo'
            ? 'Ya existe un curso con este número de comparendo.'
            : 'Ya existe un curso con este número de certificado.']);

    expect(Curso::count())->toBe(1);
})->with(['numero_comparendo', 'numero_certificado']);

test('un curso se edita conservando sus propios números de comparendo y certificado', function () {
    $curso = Curso::factory()->for($this->sede)->create(['numero_comparendo' => datosCurso()['numero_comparendo'], 'numero_certificado' => datosCurso()['numero_certificado']]);

    $this->actingAs($this->gerente)
        ->put(route('pos.cursos.update', $curso), datosCurso())
        ->assertSessionHasNoErrors();
});

// Issue #67, criterio 2
test('el cajero recibe 403 en los cursos', function () {
    $cajero = User::factory()->conRol(Rol::Cajero)->create();

    $this->actingAs($cajero)->get(route('pos.sedes.cursos.index', $this->sede))->assertForbidden();
    $this->actingAs($cajero)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso())
        ->assertForbidden();
});

// Issue #69, criterio 2
test('el tipo de documento debe ser válido y el número solo lleva letras y números', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['tipo_documento' => 'XX', 'numero_documento' => '1.006 123']))
        ->assertSessionHasErrors(['tipo_documento', 'numero_documento']);
});

// Issue #73, criterio 1
test('el curso guarda los datos de contacto, el comparendo, el horario y el referido', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso())
        ->assertSessionHasNoErrors();

    expect(Curso::first())
        ->celular->toBe('3101234567')
        ->numero_certificado->toBe('CERT-001')
        ->numero_comparendo->toBe('50001000000012345678')
        ->secretaria_transito->toBe('Secretaría de Tránsito de Villavicencio')
        ->hora_inicio->toStartWith('08:00')
        ->hora_fin->toStartWith('10:00')
        ->referido->toBe(Referido::Gestor);
});

// Issue #73, criterio 3
test('el referido es opcional pero debe ser R5 o Gestor', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['referido' => null]))
        ->assertSessionHasNoErrors();

    expect(Curso::first()->referido)->toBeNull();

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['referido' => 'otro']))
        ->assertSessionHasErrors('referido');
});

// Issue #73, criterios 2 y 4
test('la hora de fin es dos horas después de la de inicio, también al editar', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['hora_inicio' => '21:59', 'hora_fin' => '12:00']))
        ->assertSessionHasNoErrors();

    $curso = Curso::sole();
    expect($curso->hora_fin)->toBe('23:59:00');

    $this->actingAs($this->gerente)
        ->put(route('pos.cursos.update', $curso), datosCurso(['hora_inicio' => '14:30']))
        ->assertSessionHasNoErrors();

    expect($curso->fresh()->hora_fin)->toBe('16:30:00');
});

test('un curso que terminaría al día siguiente se rechaza', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['hora_inicio' => '22:00']))
        ->assertSessionHasErrors('hora_inicio');
});

// Issue #74, criterio 1
test('con una forma de pago simple todo el valor va al medio elegido', function (string $forma, array $esperado) {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['forma_pago' => $forma]))
        ->assertSessionHasNoErrors();

    expect(Curso::first())
        ->forma_pago->toBe(FormaPago::from($forma))
        ->valor_efectivo->toBe($esperado[0])
        ->valor_datafono->toBe($esperado[1])
        ->valor_qr->toBe($esperado[2]);
})->with([
    'efectivo' => ['efectivo', ['350000.00', '0.00', '0.00']],
    'datáfono' => ['datafono', ['0.00', '350000.00', '0.00']],
    'QR' => ['qr', ['0.00', '0.00', '350000.00']],
]);

// Issue #74, criterio 2
test('el pago mixto guarda el valor por medio y debe sumar el valor del curso', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso([
            'forma_pago' => 'mixto', 'valor_efectivo' => 100000, 'valor_datafono' => 150000, 'valor_qr' => 100000,
        ]))
        ->assertSessionHasNoErrors();

    expect(Curso::first())
        ->valor_efectivo->toBe('100000.00')
        ->valor_datafono->toBe('150000.00')
        ->valor_qr->toBe('100000.00');
});

// Issue #74, criterio 2
test('el pago mixto con una suma distinta al valor del curso se rechaza', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso([
            'forma_pago' => 'mixto', 'valor_efectivo' => 100000, 'valor_datafono' => 100000, 'valor_qr' => 100000,
        ]))
        ->assertSessionHasErrors(['forma_pago' => 'Los valores por medio deben sumar el valor total.']);

    expect(Curso::count())->toBe(0);
});

// Issue #74, criterio 2
test('el pago mixto sin valores por medio queda incompleto y la forma de pago debe ser válida', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['forma_pago' => 'mixto']))
        ->assertSessionHasNoErrors();

    expect(Curso::first()->esta_completo)->toBeFalse();

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['forma_pago' => 'cheque']))
        ->assertSessionHasErrors('forma_pago');
});

// Issue #74, criterio 1
test('al editar el curso cambiando a una forma simple se reasignan los valores por medio', function () {
    $curso = Curso::factory()->for($this->sede)->create(['codigo_infraccion' => 'C', 'porcentaje_descuento' => 50, 'valor_curso' => 420000]);

    $this->actingAs($this->gerente)
        ->put(route('pos.cursos.update', $curso), datosCurso(['forma_pago' => 'qr']))
        ->assertSessionHasNoErrors();

    expect($curso->fresh())
        ->valor_efectivo->toBe('0.00')
        ->valor_qr->toBe('420000.00');
});

// Issue #75, criterio 1
test('el tipo de comparendo debe ser una letra de la A a la J', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['codigo_infraccion' => 'K']))
        ->assertSessionHasErrors('codigo_infraccion');

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['codigo_infraccion' => 'J']))
        ->assertSessionHasNoErrors();
});

// Issue #75, criterio 2
test('un curso con referido Gestor guarda el pago de la tarifa base del tipo de comparendo', function () {
    TarifaGestor::factory()->create(['codigo_infraccion' => 'C', 'valor_pago_gestor' => 20000]);

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['codigo_infraccion' => 'C', 'referido' => 'gestor']))
        ->assertSessionHasNoErrors();

    expect(Curso::first()->valor_pago_gestor)->toBe('20000.00');
});

// Issue #75, criterio 2
test('el ajuste de la sede tiene prioridad sobre la tarifa base', function () {
    TarifaGestor::factory()->create(['codigo_infraccion' => 'C', 'valor_pago_gestor' => 20000]);
    TarifaGestor::factory()->paraSede($this->sede)->create(['codigo_infraccion' => 'C', 'valor_pago_gestor' => 25000]);

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['codigo_infraccion' => 'C', 'referido' => 'gestor']))
        ->assertSessionHasNoErrors();

    expect(Curso::first()->valor_pago_gestor)->toBe('25000.00');
});

// Issue #75, criterio 2
test('el ajuste de otra sede no afecta a esta sede', function () {
    TarifaGestor::factory()->create(['codigo_infraccion' => 'C', 'valor_pago_gestor' => 20000]);
    TarifaGestor::factory()->paraSede(Sede::factory()->create())->create(['codigo_infraccion' => 'C', 'valor_pago_gestor' => 99000]);

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['referido' => 'gestor']))
        ->assertSessionHasNoErrors();

    expect(Curso::first()->valor_pago_gestor)->toBe('20000.00');
});

// Issue #75, criterio 3
test('sin referido Gestor o sin tarifa el pago al gestor es cero', function (?string $referido) {
    TarifaGestor::factory()->create(['codigo_infraccion' => 'C', 'valor_pago_gestor' => 20000]);

    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['referido' => $referido]))
        ->assertSessionHasNoErrors();

    expect(Curso::first()->valor_pago_gestor)->toBe('0.00');
})->with(['sin referido' => [null], 'R5' => ['r5']]);

// Issue #75, criterio 3
test('un tipo de comparendo sin tarifa deja el pago al gestor en cero', function () {
    $this->actingAs($this->gerente)
        ->post(route('pos.sedes.cursos.store', $this->sede), datosCurso(['codigo_infraccion' => 'E', 'referido' => 'gestor']))
        ->assertSessionHasNoErrors();

    expect(Curso::first()->valor_pago_gestor)->toBe('0.00');
});

// Issue #75, criterio 4
test('al editar el curso el pago al gestor se recalcula si cambia el tipo o el referido', function () {
    TarifaGestor::factory()->create(['codigo_infraccion' => 'C', 'valor_pago_gestor' => 20000]);
    TarifaGestor::factory()->create(['codigo_infraccion' => 'D', 'valor_pago_gestor' => 30000]);
    $curso = Curso::factory()->for($this->sede)->create(['codigo_infraccion' => 'C', 'referido' => 'gestor', 'valor_pago_gestor' => 20000]);

    $this->actingAs($this->gerente)
        ->put(route('pos.cursos.update', $curso), datosCurso(['codigo_infraccion' => 'D', 'referido' => 'gestor']));

    expect($curso->fresh()->valor_pago_gestor)->toBe('30000.00');

    $this->actingAs($this->gerente)
        ->put(route('pos.cursos.update', $curso), datosCurso(['codigo_infraccion' => 'D', 'referido' => 'r5']));

    expect($curso->fresh()->valor_pago_gestor)->toBe('0.00');
});

// Issue #75, criterio 4
test('al editar otros datos el pago al gestor ya calculado no cambia aunque la tarifa haya cambiado', function () {
    $tarifa = TarifaGestor::factory()->create(['codigo_infraccion' => 'C', 'valor_pago_gestor' => 20000]);
    $curso = Curso::factory()->for($this->sede)->create(['codigo_infraccion' => 'C', 'referido' => 'gestor', 'valor_pago_gestor' => 20000]);
    $tarifa->update(['valor_pago_gestor' => 50000]);

    $this->actingAs($this->gerente)
        ->put(route('pos.cursos.update', $curso), datosCurso(['codigo_infraccion' => 'C', 'referido' => 'gestor', 'celular' => '3200000000']));

    expect($curso->fresh())
        ->celular->toBe('3200000000')
        ->valor_pago_gestor->toBe('20000.00');
});

// Issue #75, criterio 6
test('el usuario de la sede no recibe el pago al gestor y el gerente sí', function () {
    $curso = Curso::factory()->for($this->sede)->create(['fecha' => today(), 'referido' => 'gestor', 'valor_pago_gestor' => 20000]);
    $usuarioSede = User::factory()->paraSede($this->sede)->create();

    $this->actingAs($usuarioSede)
        ->get(route('pos.sedes.cursos.index', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->missing('cursos.0.valor_pago_gestor'));

    $this->actingAs($usuarioSede)
        ->get(route('pos.cursos.edit', $curso))
        ->assertInertia(fn (Assert $page) => $page->missing('curso.valor_pago_gestor'));

    $this->actingAs($this->gerente)
        ->get(route('pos.sedes.cursos.index', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->where('cursos.0.valor_pago_gestor', '20000.00'));
});

// Issue #74, criterio 5
test('el listado de cursos muestra la forma de pago de cada registro', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => today(), 'forma_pago' => 'qr', 'valor_efectivo' => 0, 'valor_qr' => 350000]);

    $this->actingAs($this->gerente)
        ->get(route('pos.sedes.cursos.index', $this->sede))
        ->assertInertia(fn (Assert $page) => $page
            ->where('cursos.0.forma_pago', 'qr')
            ->where('cursos.0.valor_qr', '350000.00'));
});

test('el listado filtrado muestra los cursos de la sede, los más recientes primero', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => '2026-10-14', 'numero_documento' => '111', 'valor_curso' => 350000, 'porcentaje_descuento' => 50]);
    Curso::factory()->for($this->sede)->create(['fecha' => '2026-10-15', 'numero_documento' => '222']);

    $this->actingAs($this->gerente)
        ->get(route('pos.sedes.cursos.index', ['sede' => $this->sede, 'desde' => '2026-10-14', 'hasta' => '2026-10-15']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Pos/Cursos/Index')
            ->where('sede.id', $this->sede->id)
            ->has('cursos', 2)
            ->where('cursos.0.numero_documento', '222')
            ->where('cursos.1.numero_documento', '111')
            ->where('cursos.1.valor_curso', '350000.00')
            ->where('cursos.1.porcentaje_descuento', '50.00'));
});

test('sin filtro el listado muestra solo los cursos de hoy', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => today(), 'numero_documento' => '111']);
    Curso::factory()->for($this->sede)->create(['fecha' => today()->subDay(), 'numero_documento' => '222']);

    $this->actingAs($this->gerente)
        ->get(route('pos.sedes.cursos.index', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->has('cursos', 1)->where('cursos.0.numero_documento', '111'));
});

test('la sede elimina un curso no concretado con sus comprobantes y deja de contar en la caja', function () {
    Storage::fake('local');
    $usuarioSede = User::factory()->paraSede($this->sede)->create();
    $this->actingAs($usuarioSede)->post(route('pos.sedes.cursos.store', $this->sede), datosCurso([
        'forma_pago' => 'qr',
        'comprobantes' => [UploadedFile::fake()->image('qr.png')],
    ]))->assertSessionHasNoErrors();
    $curso = Curso::sole();
    $ruta = $curso->comprobantes()->sole()->ruta;

    $this->delete(route('pos.cursos.destroy', $curso))->assertSessionHasNoErrors();

    expect(Curso::count())->toBe(0);
    Storage::disk('local')->assertMissing($ruta);
    $this->get(route('pos.sedes.cierre.show', $this->sede))
        ->assertInertia(fn (Assert $page) => $page->where('resumen.cantidad_cursos', 0));
});

test('no se elimina un curso de un día cerrado ni de otra sede', function () {
    $curso = Curso::factory()->for($this->sede)->create(['fecha' => today()]);
    CierreCaja::factory()->cerrado()->for($this->sede)->create(['fecha' => today()]);
    $deOtraSede = Curso::factory()->create(['fecha' => today()]);

    $this->actingAs(User::factory()->paraSede($this->sede)->create());
    $this->delete(route('pos.cursos.destroy', $curso))->assertForbidden();
    $this->delete(route('pos.cursos.destroy', $deOtraSede))->assertForbidden();

    expect(Curso::count())->toBe(2);
});
