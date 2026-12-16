<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Columnas que pueden quedar vacías mientras el curso se termina de registrar.
     *
     * @var array<string, int>
     */
    private const PENDIENTES = [
        'tipo_documento' => 3,
        'numero_documento' => 20,
        'celular' => 20,
        'numero_certificado' => 50,
        'numero_comparendo' => 50,
        'secretaria_transito' => 150,
        'codigo_infraccion' => 1,
        'forma_pago' => 20,
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cursos', function (Blueprint $table) {
            foreach (self::PENDIENTES as $columna => $largo) {
                $table->string($columna, $largo)->nullable()->change();
            }

            $table->time('hora_inicio')->nullable()->change();
            $table->time('hora_fin')->nullable()->change();
            // Los cursos ya registrados cuentan como completos.
            $table->boolean('esta_completo')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cursos', function (Blueprint $table) {
            $table->dropColumn('esta_completo');
        });
    }
};
