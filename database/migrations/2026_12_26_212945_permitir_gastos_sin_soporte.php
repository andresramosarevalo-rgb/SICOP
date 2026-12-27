<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El soporte del gasto deja de ser obligatorio.
     */
    public function up(): void
    {
        Schema::table('gastos_caja', function (Blueprint $table) {
            $table->string('ruta_soporte')->nullable()->change();
            $table->string('nombre_soporte')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gastos_caja', function (Blueprint $table) {
            $table->string('ruta_soporte')->nullable(false)->change();
            $table->string('nombre_soporte')->nullable(false)->change();
        });
    }
};
