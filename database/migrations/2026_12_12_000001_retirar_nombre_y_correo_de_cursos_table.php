<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Elimina el nombre y el correo del cliente, con los datos ya registrados.
     */
    public function up(): void
    {
        Schema::table('cursos', function (Blueprint $table) {
            $table->dropColumn(['nombre_cliente', 'correo']);
        });
    }

    /**
     * Recrea las columnas vacías: los datos eliminados no se recuperan.
     */
    public function down(): void
    {
        Schema::table('cursos', function (Blueprint $table) {
            $table->string('nombre_cliente', 200)->default('');
            $table->string('correo', 255)->default('');
        });
    }
};
