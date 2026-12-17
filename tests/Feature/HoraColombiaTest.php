<?php

use App\Models\CierreCaja;
use App\Models\Curso;
use App\Models\Sede;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // 8:30 p. m. del 12 de diciembre en Colombia; en UTC ya es día 13.
    $this->travelTo(CarbonImmutable::parse('2026-12-13 01:30:00', 'UTC'));
    $this->sede = Sede::factory()->create();
    $this->actingAs(User::factory()->superAdmin()->create());
});

test('de noche el cierre y los consolidados abren en el día de Colombia', function (string $ruta, string $campo) {
    $this->get(route($ruta, $ruta === 'pos.sedes.cierre.show' ? $this->sede : []))
        ->assertInertia(fn (Assert $page) => $page->where($campo, '2026-12-12'));
})->with([
    'cierre de la sede' => ['pos.sedes.cierre.show', 'fecha'],
    'cierres de caja' => ['pos.cierres.index', 'fecha'],
    'consolidado de cursos' => ['pos.cursos.index', 'hasta'],
    'consolidado de SOAT' => ['pos.soats.index', 'hasta'],
]);

test('de noche no se puede cerrar el día siguiente', function () {
    $this->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['fecha' => '2026-12-13']))
        ->assertSessionHasErrors(['fecha' => 'La fecha no puede ser futura.']);
});

test('la hora del cierre se guarda en hora de Colombia', function () {
    $this->post(route('pos.sedes.cierre.store', $this->sede), datosCierre(['fecha' => '2026-12-12']))->assertSessionHasNoErrors();

    expect(DB::table('cierres_caja')->value('cerrado_en'))->toBe('2026-12-12 20:30:00')
        ->and(DB::selectOne('show timezone')->TimeZone)->toBe('America/Bogota');
});

test('la migración convierte las horas ya guardadas sin tocar las fechas ni las horas vacías', function () {
    $cierre = CierreCaja::factory()->for($this->sede)->create(['fecha' => '2026-12-11']);
    $curso = Curso::factory()->for($this->sede)->create(['fecha' => '2026-12-11', 'hora_inicio' => '08:00']);
    DB::table('cierres_caja')->update(['cerrado_en' => '2026-12-12 02:15:00', 'reabierto_en' => null]);

    $migracion = require database_path('migrations/2026_12_12_000003_pasar_horas_guardadas_a_hora_de_colombia.php');
    $migracion->up();

    expect(DB::table('cierres_caja')->find($cierre->id))
        ->cerrado_en->toBe('2026-12-11 21:15:00')
        ->reabierto_en->toBeNull()
        ->fecha->toBe('2026-12-11')
        ->and($curso->fresh()->hora_inicio)->toBe('08:00:00');

    $migracion->down();

    expect(DB::table('cierres_caja')->value('cerrado_en'))->toBe('2026-12-12 02:15:00');
});
