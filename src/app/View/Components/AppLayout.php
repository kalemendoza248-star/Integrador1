<?php

namespace App\View\Components;

use App\Models\Formulario;
use App\Models\Trabajador;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    public static function isSuperAdmin(User $user): bool
    {
        if ($user->trabajador?->rol === 'SUPER_ADMIN') {
            return true;
        }

        $flags = [
            data_get($user, 'superuser'),
            data_get($user, 'is_superadmin'),
            data_get($user, 'is_super_admin'),
            data_get($user, 'es_super_admin'),
        ];

        return collect($flags)->contains(fn($value) => filter_var($value, FILTER_VALIDATE_BOOLEAN) === true);
    }

    public static function resolveTrabajador(): ?Trabajador
    {
        if (! Auth::check()) {
            return null;
        }

        return Trabajador::with(['restaurante', 'local'])
            ->where('user_id', Auth::id())
            ->first();
    }

    public static function resolveMenuItems(): \Illuminate\Support\Collection
    {
        if (! Auth::check()) {
            return collect();
        }

        $user = Auth::user();
        $trabajador = self::resolveTrabajador();

        if (self::isSuperAdmin($user)) {
            $items = Formulario::query()->orderBy('formulario')->get();
        } elseif (! $trabajador) {
            return collect();
        } else {
            $items = Formulario::query()
                ->whereIn('id', function ($query) use ($trabajador) {
                    $query->select('pf.formulario_id')
                        ->from('perfilesFormularios as pf')
                        ->join('perfilAccesos as pa', 'pf.perfilAcceso_id', '=', 'pa.id')
                        ->where('pa.perfil', $trabajador->rol);
                })
                ->orderBy('formulario')
                ->get();
        }

        return self::aplicarMenuReducido($items, $trabajador?->rol);
    }

    /** Los perfiles de gestión ven solo los formularios definidos en config/menu.php. */
    private static function aplicarMenuReducido(\Illuminate\Support\Collection $items, ?string $rol): \Illuminate\Support\Collection
    {
        $rol = strtoupper((string) $rol);

        if (! in_array($rol, config('menu.perfiles_gestion', []), true)) {
            return $items;
        }

        $ocultos = array_merge(config('menu.ocultos_gestion', []), config('menu.ocultos_por_rol.' . $rol, []));
        $orden = config('menu.orden', []);

        return $items
            ->reject(fn($item) => in_array($item->formulario, $ocultos, true))
            ->sortBy(fn($item) => ($posicion = array_search($item->formulario, $orden, true)) === false ? 999 : $posicion)
            ->values();
    }

    public static function resolveMenuUrl(?string $controller, ?string $label): string
    {
        $exactRoutes = [
            'Dashboard'             => 'dashboard',
            'DashboardController'   => 'dashboard',
            'ProfileController'     => 'profile.edit',

            'CajaController'        => 'caja.index',
            'Caja'                  => 'caja.index',
            'Pedidos Caja'          => 'caja.index',

            'CocinaController'      => 'cocina.index',
            'Cocina'                => 'cocina.index',
            'Pedidos Cocina'        => 'cocina.index',

            'DespachoController'    => 'despacho.index',
            'Despacho'              => 'despacho.index',
            'Pedidos Despacho'      => 'despacho.index',

            'RestaurantController'  => 'restaurantes.index',
            'Restaurant'            => 'restaurantes.index',

            'LocalesController'     => 'locales.index',
            'Locales'               => 'locales.index',

            //'ReporteController' => 'reporte.index',
            //'Reporte' => 'reporte.index',

            'ClienteController'     => 'clientes.index',
            'Clientes'              => 'clientes.index',

            'TrabajadoresController' => 'trabajadores.index',
            'Trabajadores'          => 'trabajadores.index',
            'Trabajador'            => 'trabajadores.index',

            'Perfil'                => 'trabajadores.index',
            'Perfiles'              => 'trabajadores.index',
            'Gestion de perfiles'   => 'trabajadores.index',
        ];

        foreach ([$controller, $label] as $value) {
            if (blank($value)) {
                continue;
            }

            $candidate = trim($value);
            if (isset($exactRoutes[$candidate])) {
                return route($exactRoutes[$candidate]);
            }

            $normalized = Str::of($candidate)
                ->replaceMatches('/Controller$/', '')
                ->replaceMatches('/(?<!^)[A-Z]/', '-$0')
                ->replaceMatches('/[_\s]+/', '-')
                ->trim('-')
                ->lower()
                ->toString();

            if (isset($exactRoutes[$candidate]) || $normalized === '') {
                continue;
            }

            if (Route::has($normalized)) {
                return route($normalized);
            }

            if (Route::has($normalized . '.index')) {
                return route($normalized . '.index');
            }

            if (Route::has(Str::plural($normalized))) {
                return route(Str::plural($normalized));
            }
        }

        return '#';
    }

    public function render(): View
    {
        return view('layouts.app', [
            'menuItems' => self::resolveMenuItems(),
            'trabajador' => self::resolveTrabajador(),
        ]);
    }
}
