<?php

namespace App\Http\Controllers;

use App\Models\Locale;
use App\Models\Pedido;
use App\Models\Restaurante;
use App\Models\Trabajadore;
use App\Support\MetricasDashboard as M;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard en tres niveles:
 *  - SUPER_ADMIN: empresas (el SaaS) -> clic en una empresa -> sus locales -> clic en un local.
 *  - ADMIN: entra directo a su empresa y compara sus locales.
 *  - GERENTE: entra directo al detalle de su local.
 */
class DashboardController extends Controller
{
    private function trabajador(Request $request): Trabajadore
    {
        $trabajador = $request->user()?->trabajador;
        abort_unless($trabajador && $trabajador->activo, 403);

        return $trabajador;
    }

    public function index(Request $request)
    {
        $t = $this->trabajador($request);
        $rol = strtoupper((string) $t->rol);
        [$rango, , $fecha] = M::periodo($request->query('rango'), $request->query('fecha'));
        $q = ['rango' => $rango, 'fecha' => $fecha];

        if ($rol === 'SUPER_ADMIN') {
            return $this->vistaEmpresas($rango, $fecha);
        }
        if ($rol === 'ADMIN' && $t->restaurante_id) {
            return redirect()->route('dashboard.empresa', ['restaurante' => $t->restaurante_id] + $q);
        }
        if ($t->local_id) {
            return redirect()->route('dashboard.local', ['local' => $t->local_id] + $q);
        }

        abort(403, 'Tu usuario no tiene un local asignado.');
    }

    public function empresa(Request $request, Restaurante $restaurante)
    {
        $t = $this->trabajador($request);
        $rol = strtoupper((string) $t->rol);
        abort_unless(
            $rol === 'SUPER_ADMIN' || ($rol === 'ADMIN' && (int) $t->restaurante_id === (int) $restaurante->id),
            403
        );

        [$rango, $desde, $fecha] = M::periodo($request->query('rango'), $request->query('fecha'));

        $locales = Locale::query()->where('restaurante_id', $restaurante->id)->orderBy('nombre')->get(['id', 'nombre', 'direccion', 'estado']);
        $ids = $locales->pluck('id')->all();

        $porLocal = M::agrupadas('local', $ids, $desde);
        $filas = $locales->map(fn($l) => (object) ['local' => $l, 'm' => $porLocal->get($l->id, M::vacia())]);

        return view('dashboard.empresa', [
            'trabajador' => $t,
            'restaurante' => $restaurante,
            'rango' => $rango,
            'fecha' => $fecha,
            'rangos' => M::RANGOS,
            'desde' => $desde,
            'filas' => $filas,
            'total' => M::total($porLocal),
            'serie' => M::serie($ids, $desde, $rango),
            'porEstado' => M::porEstado($ids, $desde),
            'top' => M::topProductos($ids, $desde),
            'puedeVolver' => $rol === 'SUPER_ADMIN',
        ]);
    }

    public function local(Request $request, Locale $local)
    {
        $t = $this->trabajador($request);
        $rol = strtoupper((string) $t->rol);
        $permitido = match ($rol) {
            'SUPER_ADMIN' => true,
            'ADMIN' => (int) $t->restaurante_id === (int) $local->restaurante_id,
            default => (int) $t->local_id === (int) $local->id,
        };
        abort_unless($permitido, 403);

        [$rango, $desde, $fecha] = M::periodo($request->query('rango'), $request->query('fecha'));
        $ids = [(int) $local->id];

        $mi = M::agrupadas('local', $ids, $desde)->get($local->id, M::vacia());

        // Promedio de la empresa para comparar este local contra sus hermanos.
        $hermanos = Locale::query()->where('restaurante_id', $local->restaurante_id)->pluck('id')->all();
        $empresa = M::total(M::agrupadas('local', $hermanos, $desde));

        $ultimos = Pedido::query()->where('local_id', $local->id)
            ->where('fecha_pedido', '>=', $desde)->when(M::$hasta, fn($q, $h) => $q->where('fecha_pedido', '<', $h))
            ->with('detalle_pedidos:id,pedido_id,cantidad,detalleProducto')
            ->orderByDesc('fecha_pedido')->limit(10)->get();

        $personal = Trabajadore::query()->where('local_id', $local->id)->where('activo', true)
            ->selectRaw('rol, COUNT(*) AS n')->groupBy('rol')->pluck('n', 'rol');

        return view('dashboard.local', [
            'trabajador' => $t,
            'local' => $local->load('restaurante'),
            'rango' => $rango,
            'fecha' => $fecha,
            'rangos' => M::RANGOS,
            'desde' => $desde,
            'm' => $mi,
            'empresa' => $empresa,
            'serie' => M::serie($ids, $desde, $rango),
            'porEstado' => M::porEstado($ids, $desde),
            'top' => M::topProductos($ids, $desde),
            'ultimos' => $ultimos,
            'personal' => $personal,
            'actividad' => M::actividadPorTrabajador($ids, $desde),
            'bitacora' => M::bitacora($ids, $desde),
            'puedeVolver' => in_array($rol, ['SUPER_ADMIN', 'ADMIN'], true),
            'gestionaPersonal' => in_array($rol, ['SUPER_ADMIN', 'ADMIN', 'GERENTE'], true),
        ]);
    }

    private function vistaEmpresas(string $rango, ?string $fecha)
    {
        [$rango, $desde] = M::periodo($rango, $fecha);
        $empresas = Restaurante::query()->orderBy('nombre')->get(['id', 'nombre', 'plan', 'estado']);
        $localesPorEmpresa = Locale::query()->selectRaw('restaurante_id, COUNT(*) AS n')->groupBy('restaurante_id')->pluck('n', 'restaurante_id');
        $porEmpresa = M::agrupadas('empresa', null, $desde);

        $filas = $empresas->map(fn($e) => (object) [
            'empresa' => $e,
            'locales' => (int) ($localesPorEmpresa[$e->id] ?? 0),
            'm' => $porEmpresa->get($e->id, M::vacia()),
        ])->sortByDesc(fn($f) => $f->m->pedidos)->values();

        return view('dashboard.empresas', [
            'rango' => $rango,
            'fecha' => $fecha,
            'rangos' => M::RANGOS,
            'desde' => $desde,
            'filas' => $filas,
            'total' => M::total($porEmpresa),
            'nLocales' => (int) $localesPorEmpresa->sum(),
            'serie' => M::serie(null, $desde, $rango),
        ]);
    }
}
