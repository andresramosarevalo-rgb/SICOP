<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cierres_caja', function (Blueprint $table) {
            $table->integer('fupas_restantes')->nullable()->after('valor_a_consignar');
            $table->string('ruta_pantallazo_fupa')->nullable()->after('fupas_restantes');
            $table->string('nombre_pantallazo_fupa')->nullable()->after('ruta_pantallazo_fupa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cierres_caja', function (Blueprint $table) {
            $table->dropColumn(['fupas_restantes', 'ruta_pantallazo_fupa', 'nombre_pantallazo_fupa']);
        });
    }
};
