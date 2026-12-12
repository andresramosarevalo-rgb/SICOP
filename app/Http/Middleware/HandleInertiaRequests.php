<?php

namespace App\Http\Middleware;

use App\Actions\Pos\ConsultarDiasSinCerrar;
use App\Enums\Rol;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'sedeId' => $request->user()?->sede_id,
                'esCajero' => $request->user()?->rol === Rol::Cajero,
                'permisos' => [
                    'gestionarNomina' => $request->user()?->can('gestionar-nomina') ?? false,
                    'reabrirPeriodoNomina' => $request->user()?->can('reabrir-periodo-nomina') ?? false,
                    'gestionarPos' => $request->user()?->can('gestionar-pos') ?? false,
                    'verAuditoria' => $request->user()?->can('ver-auditoria') ?? false,
                    'usarPos' => $request->user()?->can('usar-pos') ?? false,
                    'gestionarUsuarios' => $request->user()?->can('gestionar-usuarios') ?? false,
                    'gestionarSedes' => $request->user()?->can('gestionar-sedes') ?? false,
                ],
            ],
            'diasSinCerrar' => fn (): array => $this->diasSinCerrar($request->user()),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Días sin cerrar de la caja que opera el usuario. El super administrador no pertenece a una
     * sede: los consulta en Cierres de caja.
     *
     * @return list<string>
     */
    private function diasSinCerrar(?User $usuario): array
    {
        return $usuario?->sede !== null && $usuario->can('usar-pos')
            ? app(ConsultarDiasSinCerrar::class)->ejecutar($usuario->sede)
            : [];
    }
}
