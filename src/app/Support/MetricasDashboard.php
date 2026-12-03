<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consultas del dashboard. Todo se calcula en SQL agrupando por local o por empresa,
 * así una empresa con muchos locales no carga miles de pedidos en memoria.
 */
class MetricasDashboard
{
    public const RANGOS = [
        'hoy' => ['etiqueta' => 'Hoy', 'dias' => 1],
        '7' => ['etiqueta' => '7 días', 'dias' => 7],
        '30' => ['etiqueta' => '30 días', 'dias' => 30],
    ];

    /** Fin (exclusivo) del periodo cuando se consulta un día puntual; null = hasta ahora. */
    public static ?Carbon $hasta = null;

    public static function rango(?string $valor): string
    {
        return array_key_exists((string) $valor, self::RANGOS) ? (string) $valor : 'hoy';
    }

    /**
     * Resuelve el periodo pedido: Hoy / 7 / 30 días, o un día puntual ('dia' + fecha).
     *
     * @return array{0:string,1:Carbon,2:?string} [rango, desde, fecha]
     */
    public static function periodo(?string $rango, ?string $fecha): array
    {
        self::$hasta = null;

        if ($rango === 'dia' && $fecha && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            try {
                $dia = Carbon::createFromFormat('Y-m-d', $fecha)->startOfDay();
            } catch (\Throwable) {
                $dia = null;
            }
            if ($dia && $dia->lte(today())) {
                self::$hasta = $dia->copy()->addDay();

                return ['dia', $dia, $dia->toDateString()];
            }
        }

        $rango = self::rango($rango);

        return [$rango, self::desde($rango), null];
    }

    public static function desde(string $rango): Carbon
    {
        return today()->subDays(self::RANGOS[$rango]['dias'] - 1)->startOfDay();
    }

    /**
     * Métricas agrupadas por local ('local') o por empresa ('empresa').
     *
     * @param  array<int>|null  $localIds  null = todos los locales
     * @return Collection<int, object>  indexada por id del local o de la empresa
     */
    public static function agrupadas(string $por, ?array $localIds, Carbon $desde): Collection
    {
        $etapa = fn(string $estado) => "(SELECT pedido_id, MIN(fecha_cambio) AS t FROM historial_estados WHERE estado_nuevo = '{$estado}' GROUP BY pedido_id)";
        $clave = $por === 'empresa' ? 'l.restaurante_id' : 'p.local_id';

        $q = DB::table('pedidos as p')
            ->join('locales as l', 'l.id', '=', 'p.local_id')
            ->leftJoin(DB::raw($etapa('PREPARANDO') . ' hp'), 'hp.pedido_id', '=', 'p.id')
            ->leftJoin(DB::raw($etapa('LISTO') . ' hl'), 'hl.pedido_id', '=', 'p.id')
            ->leftJoin(DB::raw($etapa('ENTREGADO') . ' he'), 'he.pedido_id', '=', 'p.id')
            ->whereNull('p.deleted_at')
            ->where('p.fecha_pedido', '>=', $desde)->when(self::$hasta, fn($q, $h) => $q->where('p.fecha_pedido', '<', $h))
            ->when($localIds !== null, fn($q) => $q->whereIn('p.local_id', $localIds ?: [0]))
            ->groupBy(DB::raw($clave))
            ->selectRaw("{$clave} AS clave")
            ->selectRaw('COUNT(*) AS pedidos')
            ->selectRaw("SUM(p.estado = 'ENTREGADO') AS entregados")
            ->selectRaw("SUM(p.estado = 'CANCELADO') AS cancelados")
            ->selectRaw("SUM(p.estado IN ('REGISTRADO','PREPARANDO','LISTO')) AS en_curso")
            ->selectRaw("COALESCE(SUM(CASE WHEN p.estado <> 'CANCELADO' THEN p.total END), 0) AS ventas")
            // registro -> cocina recibe el pedido
            ->selectRaw('AVG(CASE WHEN hp.t >= p.fecha_pedido THEN TIMESTAMPDIFF(SECOND, p.fecha_pedido, hp.t) END) AS t_espera')
            // cocina recibe -> listo (tiempo en cocina)
            ->selectRaw('AVG(CASE WHEN hl.t >= hp.t THEN TIMESTAMPDIFF(SECOND, hp.t, hl.t) END) AS t_cocina')
            // listo -> entregado (despacho)
            ->selectRaw('AVG(CASE WHEN he.t >= hl.t THEN TIMESTAMPDIFF(SECOND, hl.t, he.t) END) AS t_despacho')
            // listo -> aviso al cliente
            ->selectRaw('AVG(CASE WHEN p.fecha_notificacion_cliente >= hl.t THEN TIMESTAMPDIFF(SECOND, hl.t, p.fecha_notificacion_cliente) END) AS t_aviso')
            // registro -> entregado (lo que vive el cliente)
            ->selectRaw('AVG(CASE WHEN he.t >= p.fecha_pedido THEN TIMESTAMPDIFF(SECOND, p.fecha_pedido, he.t) END) AS t_total');

        return $q->get()->mapWithKeys(function ($f) {
            foreach (['pedidos', 'entregados', 'cancelados', 'en_curso'] as $k) {
                $f->$k = (int) $f->$k;
            }
            $f->ventas = (float) $f->ventas;
            foreach (['t_espera', 't_cocina', 't_despacho', 't_aviso', 't_total'] as $k) {
                $f->$k = $f->$k === null ? null : (int) round((float) $f->$k);
            }
            $validos = $f->pedidos - $f->cancelados;
            $f->ticket = $validos > 0 ? $f->ventas / $validos : 0.0;

            return [(int) $f->clave => $f];
        });
    }

    /** Fila vacía para locales/empresas sin pedidos en el rango. */
    public static function vacia(): object
    {
        return (object) [
            'pedidos' => 0, 'entregados' => 0, 'cancelados' => 0, 'en_curso' => 0, 'ventas' => 0.0, 'ticket' => 0.0,
            't_espera' => null, 't_cocina' => null, 't_despacho' => null, 't_aviso' => null, 't_total' => null,
        ];
    }

    /** Suma/promedio de varias filas (para el total de una empresa o del sistema). */
    public static function total(Collection $filas): object
    {
        $t = self::vacia();
        foreach (['pedidos', 'entregados', 'cancelados', 'en_curso', 'ventas'] as $k) {
            $t->$k = $filas->sum($k);
        }
        $validos = $t->pedidos - $t->cancelados;
        $t->ticket = $validos > 0 ? $t->ventas / $validos : 0.0;
        foreach (['t_espera', 't_cocina', 't_despacho', 't_aviso', 't_total'] as $k) {
            // promedio ponderado por pedidos entregados
            $con = $filas->filter(fn($f) => $f->$k !== null && $f->pedidos > 0);
            $peso = $con->sum('pedidos');
            $t->$k = $peso > 0 ? (int) round($con->sum(fn($f) => $f->$k * $f->pedidos) / $peso) : null;
        }

        return $t;
    }

    /** Pedidos y ventas por hora (rango "hoy") o por día. */
    public static function serie(?array $localIds, Carbon $desde, string $rango): array
    {
        $base = DB::table('pedidos as p')
            ->whereNull('p.deleted_at')
            ->where('p.fecha_pedido', '>=', $desde)->when(self::$hasta, fn($q, $h) => $q->where('p.fecha_pedido', '<', $h))
            ->when($localIds !== null, fn($q) => $q->whereIn('p.local_id', $localIds ?: [0]));

        $serie = [];
        if ($rango === 'hoy' || $rango === 'dia') {
            $filas = (clone $base)
                ->selectRaw("HOUR(p.fecha_pedido) AS h, COUNT(*) AS pedidos, COALESCE(SUM(CASE WHEN p.estado <> 'CANCELADO' THEN p.total END),0) AS ventas")
                ->groupBy(DB::raw('HOUR(p.fecha_pedido)'))->get()->keyBy('h');
            $ini = min(8, (int) ($filas->keys()->min() ?? 8));
            $fin = max(21, (int) ($filas->keys()->max() ?? 21));
            for ($h = $ini; $h <= $fin; $h++) {
                $f = $filas->get($h);
                $serie[] = ['etiqueta' => sprintf('%02d', $h), 'pedidos' => (int) ($f->pedidos ?? 0), 'ventas' => (float) ($f->ventas ?? 0)];
            }

            return $serie;
        }

        $filas = (clone $base)
            ->selectRaw("DATE(p.fecha_pedido) AS d, COUNT(*) AS pedidos, COALESCE(SUM(CASE WHEN p.estado <> 'CANCELADO' THEN p.total END),0) AS ventas")
            ->groupBy(DB::raw('DATE(p.fecha_pedido)'))->get()->keyBy('d');
        $dias = self::RANGOS[$rango]['dias'] ?? 1;
        for ($i = 0; $i < $dias; $i++) {
            $dia = $desde->copy()->addDays($i);
            $f = $filas->get($dia->toDateString());
            $serie[] = ['etiqueta' => $dia->format('d/m'), 'pedidos' => (int) ($f->pedidos ?? 0), 'ventas' => (float) ($f->ventas ?? 0)];
        }

        return $serie;
    }

    /** Pedidos por estado. */
    public static function porEstado(?array $localIds, Carbon $desde): array
    {
        $filas = DB::table('pedidos as p')
            ->whereNull('p.deleted_at')
            ->where('p.fecha_pedido', '>=', $desde)->when(self::$hasta, fn($q, $h) => $q->where('p.fecha_pedido', '<', $h))
            ->when($localIds !== null, fn($q) => $q->whereIn('p.local_id', $localIds ?: [0]))
            ->selectRaw('p.estado, COUNT(*) AS n')->groupBy('p.estado')->pluck('n', 'estado');

        return collect(['REGISTRADO', 'PREPARANDO', 'LISTO', 'ENTREGADO', 'CANCELADO'])
            ->mapWithKeys(fn($e) => [$e => (int) ($filas[$e] ?? 0)])->all();
    }

    /** Productos más vendidos. */
    public static function topProductos(?array $localIds, Carbon $desde, int $limite = 6): Collection
    {
        return DB::table('detalle_pedidos as d')
            ->join('pedidos as p', 'p.id', '=', 'd.pedido_id')
            ->whereNull('p.deleted_at')
            ->where('p.estado', '<>', 'CANCELADO')
            ->where('p.fecha_pedido', '>=', $desde)->when(self::$hasta, fn($q, $h) => $q->where('p.fecha_pedido', '<', $h))
            ->when($localIds !== null, fn($q) => $q->whereIn('p.local_id', $localIds ?: [0]))
            ->selectRaw('d.detalleProducto AS producto, SUM(d.cantidad) AS unidades')
            ->groupBy('d.detalleProducto')->orderByDesc('unidades')->limit($limite)->get();
    }

    /** Formato legible de segundos: "4 min 12 s". */
    public static function duracion(?int $segundos): string
    {
        if ($segundos === null) {
            return '—';
        }
        $segundos = max(0, $segundos);
        if ($segundos < 60) {
            return $segundos . ' s';
        }
        if ($segundos < 3600) {
            return intdiv($segundos, 60) . ' min' . ($segundos % 60 ? ' ' . ($segundos % 60) . ' s' : '');
        }

        return intdiv($segundos, 3600) . ' h ' . intdiv($segundos % 3600, 60) . ' min';
    }

    /** Actividad de cada trabajador (quién registró, recibió, dejó listo y entregó) en los locales dados. */
    public static function actividadPorTrabajador(array $localIds, Carbon $desde): Collection
    {
        return DB::table('historial_estados as h')
            ->join('pedidos as p', 'p.id', '=', 'h.pedido_id')
            ->join('trabajadores as t', 't.id', '=', 'h.trabajador_id')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('historial_estados as hp', function ($j) {
                $j->on('hp.pedido_id', '=', 'h.pedido_id')->where('hp.estado_nuevo', 'PREPARANDO')->where('h.estado_nuevo', 'LISTO');
            })
            ->whereIn('p.local_id', $localIds)
            ->where('h.fecha_cambio', '>=', $desde)->when(self::$hasta, fn($q, $h) => $q->where('h.fecha_cambio', '<', $h))
            ->groupBy('t.id', 'u.name', 't.rol')
            ->selectRaw("t.id, u.name AS nombre, t.rol,
                SUM(h.estado_nuevo = 'REGISTRADO') AS registrados,
                SUM(h.estado_nuevo = 'PREPARANDO') AS recibidos,
                SUM(h.estado_nuevo = 'LISTO') AS listos,
                SUM(h.estado_nuevo = 'ENTREGADO') AS entregados,
                COUNT(*) AS acciones,
                MAX(h.fecha_cambio) AS ultima,
                AVG(CASE WHEN h.estado_nuevo = 'LISTO' THEN TIMESTAMPDIFF(SECOND, hp.fecha_cambio, h.fecha_cambio) END) AS t_cocina")
            ->orderByDesc('acciones')
            ->get();
    }

    /** Bitácora: últimos movimientos con el trabajador que los hizo. */
    public static function bitacora(array $localIds, Carbon $desde, int $limite = 25): Collection
    {
        return DB::table('historial_estados as h')
            ->join('pedidos as p', 'p.id', '=', 'h.pedido_id')
            ->leftJoin('trabajadores as t', 't.id', '=', 'h.trabajador_id')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->whereIn('p.local_id', $localIds)
            ->where('h.fecha_cambio', '>=', $desde)->when(self::$hasta, fn($q, $h) => $q->where('h.fecha_cambio', '<', $h))
            ->orderByDesc('h.fecha_cambio')->orderByDesc('h.id')
            ->limit($limite)
            ->get(['h.fecha_cambio', 'h.estado_nuevo', 'p.codigo_pedido', 'u.name AS nombre', 't.rol']);
    }
}
