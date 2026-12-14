<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Los precios guardados son valores de curso, no de comparendo: se borran para que el súper
     * administrador ingrese los del comparendo.
     */
    public function up(): void
    {
        DB::table('precios_curso')->delete();

        Schema::table('precios_curso', function (Blueprint $table) {
            $table->renameColumn('valor_curso', 'valor_comparendo');
        });
    }

    /**
     * Los precios borrados no se recuperan, y los valores de comparendo tampoco sirven como precios.
     */
    public function down(): void
    {
        DB::table('precios_curso')->delete();

        Schema::table('precios_curso', function (Blueprint $table) {
            $table->renameColumn('valor_comparendo', 'valor_curso');
        });
    }
};
