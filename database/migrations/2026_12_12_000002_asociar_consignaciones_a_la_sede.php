<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La consignación pasa a ser de la sede y cubre el acumulado, no un día. Las ya registradas
     * conservan su cierre solo como histórico.
     */
    public function up(): void
    {
        Schema::table('consignaciones', function (Blueprint $table) {
            $table->foreignId('sede_id')->nullable()->index()->constrained('sedes')->restrictOnDelete();
            $table->foreignId('cierre_caja_id')->nullable()->change();
        });

        DB::table('consignaciones')->update([
            'sede_id' => DB::raw('(select sede_id from cierres_caja where cierres_caja.id = consignaciones.cierre_caja_id)'),
        ]);

        Schema::table('consignaciones', function (Blueprint $table) {
            $table->foreignId('sede_id')->nullable(false)->change();
        });
    }

    /**
     * El cierre queda opcional: las consignaciones del acumulado no tienen un día al cual volver.
     */
    public function down(): void
    {
        Schema::table('consignaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sede_id');
        });
    }
};
