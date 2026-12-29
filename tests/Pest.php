<?php

use App\Enums\CodigoInfraccion;
use App\Enums\PeriodicidadPago;
use App\Enums\TipoContrato;
use App\Models\PrecioCurso;
use App\Models\Sede;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Fija en todos los tipos el comparendo cuyo curso, con el 50 % de descuento, vale lo indicado.
 */
function fijarPrecios(int $valor = 350000): void
{
    foreach (CodigoInfraccion::cases() as $codigo) {
        PrecioCurso::factory()->create(['codigo_infraccion' => $codigo, 'valor_comparendo' => $valor * 8]);
    }
}

/**
 * Datos válidos para registrar un empleado junto con su contrato.
 *
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function datosEmpleado(array $cambios = []): array
{
    return [
        'tipo_documento' => 'CC',
        'numero_documento' => '1012345678',
        'nombres' => 'Laura',
        'apellidos' => 'Gómez',
        'email' => 'laura@example.com',
        'telefono' => '3001234567',
        'direccion' => 'Calle 1 # 2-3',
        'fecha_nacimiento' => '1995-04-10',
        'cargo' => 'Asesora',
        'banco' => 'Banco de prueba',
        'numero_cuenta_bancaria' => '001234567890',
        'tipo_cuenta_bancaria' => 'ahorros',
        'sede_id' => Sede::factory()->create()->id,
        'contrato' => [
            'tipo_contrato' => 'termino_indefinido',
            'periodicidad_pago' => 'mensual',
            'fecha_inicio' => '2026-01-01',
            'valor_salario_base' => '1750905',
        ],
        ...$cambios,
    ];
}

/**
 * Datos válidos para registrar un contrato.
 *
 * @param  array<string, mixed>  $cambios
 * @return array<string, mixed>
 */
function datosContrato(array $cambios = []): array
{
    return [
        'tipo_contrato' => TipoContrato::TerminoIndefinido->value,
        'periodicidad_pago' => PeriodicidadPago::Quincenal->value,
        'fecha_inicio' => '2026-02-01',
        'valor_salario_base' => '2000000',
        ...$cambios,
    ];
}

/**
 * Datos válidos para registrar un curso; su tipo de comparendo necesita valor.
 *
 * @param  array<string, mixed>  $sobrescribir
 * @return array<string, mixed>
 */
function datosCurso(array $sobrescribir = []): array
{
    return [
        'fecha' => today()->toDateString(),
        'tipo_documento' => 'CC',
        'numero_documento' => '1006123456',
        'celular' => '3101234567',
        'numero_certificado' => 'CERT-001',
        'numero_comparendo' => '50001000000012345678',
        'secretaria_transito' => 'Secretaría de Tránsito de Villavicencio',
        'hora_inicio' => '08:00',
        'referido' => 'gestor',
        'codigo_infraccion' => 'C',
        'porcentaje_descuento' => 50,
        'forma_pago' => 'efectivo',
        ...$sobrescribir,
    ];
}

/**
 * Datos para cerrar la caja de hoy, con el pantallazo de las FUPAs y la asistencia que se exigen.
 *
 * @param  array<string, mixed>  $sobrescribir
 * @return array<string, mixed>
 */
function datosCierre(array $sobrescribir = []): array
{
    return [
        'fecha' => today()->toDateString(),
        'pantallazo_fupa' => UploadedFile::fake()->image('fupas.png'),
        'asistencia' => UploadedFile::fake()->image('asistencia.png'),
        ...$sobrescribir,
    ];
}
