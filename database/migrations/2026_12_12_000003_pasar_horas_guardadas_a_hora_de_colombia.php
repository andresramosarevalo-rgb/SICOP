<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * La aplicación pasa de guardar las horas en UTC a guardarlas en hora de Colombia: las ya
     * registradas se convierten para que sigan señalando el mismo momento.
     */
    public function up(): void
    {
        $this->convertir('UTC', 'America/Bogota');
    }

    /**
     * Devuelve las horas a UTC.
     */
    public function down(): void
    {
        $this->convertir('America/Bogota', 'UTC');
    }

    /**
     * Convierte todas las columnas de fecha y hora, que no guardan su zona horaria.
     */
    private function convertir(string $desde, string $hacia): void
    {
        $columnas = DB::table('information_schema.columns')
            ->whereRaw('table_schema = current_schema()')
            ->where('data_type', 'timestamp without time zone')
            ->get(['table_name', 'column_name'])
            ->groupBy('table_name');

        foreach ($columnas as $tabla => $deLaTabla) {
            $cambios = $deLaTabla->map(fn (object $columna): string => "\"{$columna->column_name}\" = (\"{$columna->column_name}\" at time zone '{$desde}') at time zone '{$hacia}'");

            DB::update("update \"{$tabla}\" set ".$cambios->implode(', '));
        }
    }
};
