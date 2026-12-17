<?php

use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    $this->superAdmin = User::factory()->superAdmin()->create();
    $this->sede = Sede::factory()->create(['valor_base_caja' => 0]);
    $this->cajero = User::factory()->paraSede($this->sede)->create();
});

test('el súper administrador agrega FUPAs y cada curso registrado después gasta una', function () {
    Curso::factory()->for($this->sede)->create(['fecha' => today()]);
    $this->travel(1)->minutes();

    $this->actingAs($this->superAdmin)
        ->post(route('pos.sedes.fupas.store', $this->sede), ['cantidad' => 10])
        ->assertRedirect(route('pos.valores.index', ['seccion' => 'sedes']));
    $this->travel(1)->minutes();
    Curso::factory()->for($this->sede)->count(3)->create(['fecha' => today()]);
    $this->post(route('pos.sedes.fupas.store', $this->sede), ['cantidad' => 5]);

    $this->get(route('pos.valores.index', ['seccion' => 'sedes']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sedes.filas.0.id', $this->sede->id)
            ->where('sedes.filas.0.fupas_disponibles', 12));
});

test('solo el súper administrador agrega FUPAs y la cantidad debe ser un entero positivo', function () {
    $this->actingAs($this->cajero)
        ->post(route('pos.sedes.fupas.store', $this->sede), ['cantidad' => 10])
        ->assertForbidden();

    $this->actingAs($this->superAdmin)
        ->post(route('pos.sedes.fupas.store', $this->sede), ['cantidad' => 0])
        ->assertSessionHasErrors('cantidad');

    expect($this->sede->fresh()->fupas_cargadas)->toBe(0);
});

test('el cierre exige el pantallazo y guarda las FUPAs que quedan para el día siguiente', function () {
    $this->sede->update(['fupas_cargadas' => 20, 'fupas_desde' => now()->subHour()]);
    Curso::factory()->for($this->sede)->count(2)->create(['fecha' => today(), 'esta_completo' => true]);
    $this->actingAs($this->cajero);

    $this->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['pantallazo_fupa' => null]))
        ->assertSessionHasErrors('pantallazo_fupa');
    $this->get(route('pos.sedes.cierre.show', $this->sede))
        ->assertInertia(fn (Assert $page) => $page
            ->where('fupa.al_iniciar', 20)
            ->where('fupa.cursos_del_dia', 2)
            ->where('fupa.quedan', 18));

    $this->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['pantallazo_fupa' => UploadedFile::fake()->image('fupas.png')]))
        ->assertSessionHasNoErrors();

    $cierre = CierreCaja::sole();
    expect($cierre)->fupas_restantes->toBe(18)->nombre_pantallazo_fupa->toBe('fupas.png');
    Storage::disk('local')->assertExists($cierre->ruta_pantallazo_fupa);
    $this->get(route('pos.cierres.pantallazo-fupa', $cierre))->assertDownload('fupas.png');
});

test('reabrir el día borra el pantallazo para pedirlo de nuevo al cerrar', function () {
    $this->actingAs($this->cajero)->post(route('pos.sedes.cierre.store', $this->sede), datosCierre());
    $ruta = CierreCaja::sole()->ruta_pantallazo_fupa;

    $this->actingAs($this->superAdmin)
        ->post(route('pos.sedes.cierre.reabrir', $this->sede), ['fecha' => today()->toDateString()])
        ->assertSessionHasNoErrors();

    expect(CierreCaja::sole())->fupas_restantes->toBeNull()->ruta_pantallazo_fupa->toBeNull();
    Storage::disk('local')->assertMissing($ruta);
});

test('el pantallazo de otra sede no se descarga', function () {
    $this->actingAs($this->cajero)->post(route('pos.sedes.cierre.store', $this->sede), datosCierre());

    $this->actingAs(User::factory()->paraSede(Sede::factory()->create())->create())
        ->get(route('pos.cierres.pantallazo-fupa', CierreCaja::sole()))
        ->assertForbidden();
});
