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
        Schema::table('sedes', function (Blueprint $table) {
            $table->unsignedInteger('fupas_cargadas')->default(0)->after('cobra_fupa');
            $table->timestamp('fupas_desde')->nullable()->after('fupas_cargadas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sedes', function (Blueprint $table) {
            $table->dropColumn(['fupas_cargadas', 'fupas_desde']);
        });
    }
};
