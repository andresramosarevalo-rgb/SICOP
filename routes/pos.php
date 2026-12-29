<?php

use App\Http\Controllers\Pos\CierreCajaController;
use App\Http\Controllers\Pos\CierreCajaGeneralController;
use App\Http\Controllers\Pos\ComprobanteController;
use App\Http\Controllers\Pos\ConsignacionController;
use App\Http\Controllers\Pos\CursoConsolidadoController;
use App\Http\Controllers\Pos\CursoController;
use App\Http\Controllers\Pos\ExportarCierresController;
use App\Http\Controllers\Pos\ExportarCursosController;
use App\Http\Controllers\Pos\ExportarSoatsController;
use App\Http\Controllers\Pos\GastoCajaController;
use App\Http\Controllers\Pos\ImportacionExcelController;
use App\Http\Controllers\Pos\InicioController;
use App\Http\Controllers\Pos\PrecioCursoController;
use App\Http\Controllers\Pos\SaldoConsignacionController;
use App\Http\Controllers\Pos\SedeController;
use App\Http\Controllers\Pos\SoatConsolidadoController;
use App\Http\Controllers\Pos\SoatController;
use App\Http\Controllers\Pos\TarifaGestorController;
use App\Http\Controllers\Pos\ValorController;
use App\Http\Controllers\Pos\ValorSedeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])
    ->prefix('pos')
    ->name('pos.')
    ->group(function () {
        Route::middleware('can:usar-pos')->group(function () {
            Route::get('/', InicioController::class)->name('inicio.index');

            Route::resource('sedes.cursos', CursoController::class)->except(['show'])->shallow();
            Route::resource('sedes.soats', SoatController::class)->except(['show', 'destroy'])->shallow();

            Route::get('sedes/{sede}/importar/{tipo}/plantilla', [ImportacionExcelController::class, 'plantilla'])->name('sedes.importacion.plantilla');
            Route::post('sedes/{sede}/importar/{tipo}', [ImportacionExcelController::class, 'store'])->name('sedes.importacion.store');

            Route::get('sedes/{sede}/cierre', [CierreCajaController::class, 'show'])->name('sedes.cierre.show');
            Route::post('sedes/{sede}/cierre', [CierreCajaController::class, 'store'])->name('sedes.cierre.store');
            Route::post('sedes/{sede}/cierre/gastos', [GastoCajaController::class, 'store'])->name('sedes.cierre.gastos.store');
            Route::delete('cierre/gastos/{gasto}', [GastoCajaController::class, 'destroy'])->name('cierre.gastos.destroy');
            Route::get('consignaciones', SaldoConsignacionController::class)->name('consignaciones.index');
            Route::post('sedes/{sede}/consignaciones', [ConsignacionController::class, 'store'])->name('sedes.consignaciones.store');
            Route::get('consignaciones/{consignacion}/soporte', [ConsignacionController::class, 'soporte'])->name('consignaciones.soporte');
            Route::get('cierres/{cierre}/pantallazo-fupa', [CierreCajaController::class, 'pantallazoFupa'])->name('cierres.pantallazo-fupa');
            Route::get('cierres/{cierre}/asistencia', [CierreCajaController::class, 'asistencia'])->name('cierres.asistencia');
            Route::get('cierre/gastos/{gasto}/soporte', [GastoCajaController::class, 'soporte'])->name('cierre.gastos.soporte');
            Route::get('cursos/comprobantes/{comprobante}', [CursoController::class, 'comprobante'])->name('cursos.comprobantes.show');
        });

        Route::middleware('can:gestionar-sedes')->group(function () {
            Route::resource('sedes', SedeController::class)->except(['show', 'destroy']);
            Route::resource('precios', PrecioCursoController::class)->only(['store']);
            Route::post('valores/sedes', [ValorSedeController::class, 'store'])->name('valores.sedes.store');
            Route::post('sedes/{sede}/fupas', [ValorSedeController::class, 'agregarFupas'])->name('sedes.fupas.store');
        });

        Route::middleware('can:gestionar-pos')->group(function () {
            Route::get('valores', [ValorController::class, 'index'])->name('valores.index');
            Route::resource('tarifas', TarifaGestorController::class)->only(['store', 'destroy']);
            Route::get('cursos', CursoConsolidadoController::class)->name('cursos.index');
            Route::get('cursos/exportar', ExportarCursosController::class)->name('cursos.exportar');
            Route::get('soats/exportar', ExportarSoatsController::class)->name('soats.exportar');
            Route::get('soats', SoatConsolidadoController::class)->name('soats.index');
            Route::get('cierres', CierreCajaGeneralController::class)->name('cierres.index');
            Route::get('cierres/exportar', ExportarCierresController::class)->name('cierres.exportar');
            Route::get('comprobantes', [ComprobanteController::class, 'index'])->name('comprobantes.index');
            Route::get('comprobantes/zip', [ComprobanteController::class, 'zip'])->name('comprobantes.zip');
            Route::get('consignaciones/zip', [ConsignacionController::class, 'zip'])->name('consignaciones.zip');
            Route::delete('consignaciones/{consignacion}', [ConsignacionController::class, 'destroy'])->name('consignaciones.destroy');
            Route::post('sedes/{sede}/cierre/reabrir', [CierreCajaController::class, 'reabrir'])->name('sedes.cierre.reabrir');
        });
    });
