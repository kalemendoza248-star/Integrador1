<x-app-layout>
    @include('dashboard.partials.estilos')
    @php
        $dur = fn($s) => \App\Support\MetricasDashboard::duracion($s);
        $sol = fn($v) => 'S/ ' . number_format($v, 2);
        $delta = function ($mio, $emp) {
            if ($mio === null || $emp === null || $emp == 0) return '';
            $p = round(($mio - $emp) / $emp * 100);
            if (abs($p) < 3) return '<span class="delta">= promedio</span>';
            return '<span class="delta ' . ($p > 0 ? 'up' : 'down') . '">' . ($p > 0 ? '▲ +' : '▼ ') . $p . '% vs empresa</span>';
        };
        $roles = ['GERENTE' => 'Gerentes', 'CAJA' => 'Caja', 'COCINA' => 'Cocina', 'DESPACHO' => 'Despacho', 'ADMIN' => 'Administradores', 'POS' => 'POS'];
    @endphp

    <div class="db">
        <header class="db-head">
            <div>
                @if ($puedeVolver)
                    <div class="db-crumbs">
                        @if (strtoupper((string) $trabajador->rol) === 'SUPER_ADMIN')<a href="{{ route('dashboard', ['rango' => $rango, 'fecha' => $fecha ?? null]) }}">Empresas</a> › @endif
                        <a href="{{ route('dashboard.empresa', ['restaurante' => $local->restaurante_id, 'rango' => $rango, 'fecha' => $fecha ?? null]) }}">{{ $local->restaurante?->nombre }}</a> › <span>{{ $local->nombre }}</span>
                    </div>
                @endif
                <h1>{{ $local->nombre }}</h1>
                <p>{{ $local->restaurante?->nombre }}{{ $local->direccion ? ' · ' . $local->direccion : '' }}</p>
            </div>
            @include('dashboard.partials.rangos')
        </header>

        <section class="db-kpis">
            @include('dashboard.partials.kpi', ['color' => 'o', 'icono' => 'pedidos', 'titulo' => 'Pedidos', 'valor' => number_format($m->pedidos), 'nota' => $m->entregados . ' entregados · ' . $m->en_curso . ' en curso · ' . $m->cancelados . ' cancelados'])
            @include('dashboard.partials.kpi', ['color' => 'g', 'icono' => 'ventas', 'titulo' => 'Ventas', 'valor' => $sol($m->ventas), 'nota' => 'Ticket promedio ' . $sol($m->ticket)])
            @include('dashboard.partials.kpi', ['color' => 'y', 'icono' => 'reloj', 'titulo' => 'Tiempo en cocina', 'valor' => $dur($m->t_cocina), 'nota' => 'Cocina recibe → listo'])
            @include('dashboard.partials.kpi', ['color' => 'p', 'icono' => 'campana', 'titulo' => 'Entrega promedio', 'valor' => $dur($m->t_total), 'nota' => 'Registro → entrega'])
        </section>

        <section class="db-grid">
            <div class="db-card c8">
                <h2>¿Dónde se va el tiempo?</h2>
                <p class="sub">Reparto del tiempo de un pedido en este local.</p>
                @include('dashboard.partials.tiempos', ['m' => $m])
                @if ($m->t_total !== null && $empresa->t_total !== null)
                    <p class="legend-note" style="margin-top:14px">Entrega total {!! $delta($m->t_total, $empresa->t_total) !!} · Cocina {!! $delta($m->t_cocina, $empresa->t_cocina) !!} · Despacho {!! $delta($m->t_despacho, $empresa->t_despacho) !!}</p>
                @endif
            </div>
            <div class="db-card c4">
                <h2>Tiempo de aviso</h2>
                <p class="sub">Desde que el pedido está listo hasta que despacho avisa al cliente.</p>
                <p style="font-size:34px;font-weight:800;margin:6px 0 4px">{{ $dur($m->t_aviso) }}</p>
                <p class="legend-note">Meta recomendada: menos de 30 s.</p>
            </div>
        </section>

        <section class="db-grid">
            <div class="db-card c7">
                <h2>Pedidos {{ in_array($rango, ['hoy', 'dia']) ? 'por hora' : 'por día' }}</h2>
                <p class="sub">Pasa el cursor sobre una barra para ver las ventas.</p>
                @include('dashboard.partials.columnas', ['serie' => $serie])
            </div>
            <div class="db-card c5">
                <h2>Estado de los pedidos</h2>
                <p class="sub">&nbsp;</p>
                @include('dashboard.partials.dona', ['porEstado' => $porEstado])
            </div>
        </section>

        <section class="db-grid">
            <div class="db-card c6">
                <h2>Productos más vendidos</h2>
                <p class="sub">Unidades en el periodo.</p>
                @if ($top->isEmpty())
                    <p class="empty">Sin ventas en este periodo.</p>
                @else
                    @include('dashboard.partials.barras', ['modo' => 'neutro', 'items' => $top->map(fn($t) => ['label' => $t->producto ?: 'Sin nombre', 'valor' => (int) $t->unidades, 'texto' => $t->unidades . ' u.'])->all()])
                @endif
            </div>
            <div class="db-card c6">
                <h2>Personal del local</h2>
                <p class="sub">Usuarios activos que atienden este local.</p>
                <div class="team">
                    @foreach ($roles as $rol => $nombre)
                        @if (($personal[$rol] ?? 0) > 0)
                            <div><b>{{ $personal[$rol] }}</b><span>{{ $nombre }}</span></div>
                        @endif
                    @endforeach
                    @if ($personal->isEmpty())<p class="empty">Sin personal registrado.</p>@endif
                </div>
                @if ($gestionaPersonal)
                    <a class="btn-db" href="{{ route('trabajadores.index', ['local_id' => $local->id]) }}">Administrar personal</a>
                @endif
            </div>
        </section>

        <section class="db-grid">
            <div class="db-card c12">
                <h2>Historial del personal</h2>
                <p class="sub">Qué hizo cada trabajador en el periodo: pedidos que registró, recibió, dejó listos y entregó.</p>
                @if ($actividad->isEmpty())
                    <p class="empty">Todavía no hay actividad del personal en este periodo.</p>
                @else
                    <div class="tbl-scroll"><table class="tbl">
                        <thead><tr><th>Trabajador</th><th>Rol</th><th class="num">Registró</th><th class="num">Recibió</th><th class="num">Dejó listos</th><th class="num">Entregó</th><th class="num">Prom. en cocina</th><th>Última acción</th></tr></thead>
                        <tbody>
                        @foreach ($actividad as $a)
                            <tr>
                                <td><b>{{ $a->nombre }}</b></td>
                                <td>{{ $roles[strtoupper($a->rol)] ?? $a->rol }}</td>
                                <td class="num">{{ (int) $a->registrados }}</td>
                                <td class="num">{{ (int) $a->recibidos }}</td>
                                <td class="num">{{ (int) $a->listos }}</td>
                                <td class="num">{{ (int) $a->entregados }}</td>
                                <td class="num">{{ $a->t_cocina !== null ? $dur((int) round($a->t_cocina)) : '—' }}</td>
                                <td>{{ \Carbon\Carbon::parse($a->ultima)->format('d/m H:i') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </div>
        </section>

        <section class="db-grid">
            <div class="db-card c12">
                <h2>Bitácora de movimientos</h2>
                <p class="sub">Los 25 últimos cambios de estado y quién los hizo.</p>
                @if ($bitacora->isEmpty())
                    <p class="empty">Sin movimientos en este periodo.</p>
                @else
                    @php $acc = ['REGISTRADO' => 'Registró el pedido', 'PREPARANDO' => 'Recibió el pedido', 'LISTO' => 'Lo dejó listo', 'ENTREGADO' => 'Lo entregó', 'CANCELADO' => 'Lo canceló']; @endphp
                    <div class="tbl-scroll"><table class="tbl">
                        <thead><tr><th>Hora</th><th>Ticket</th><th>Acción</th><th>Trabajador</th></tr></thead>
                        <tbody>
                        @foreach ($bitacora as $b)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($b->fecha_cambio)->format('d/m H:i') }}</td>
                                <td>#{{ $b->codigo_pedido }}</td>
                                <td>{{ $acc[$b->estado_nuevo] ?? $b->estado_nuevo }}</td>
                                <td>{{ $b->nombre ?? 'Sistema' }}@if ($b->rol) <small style="color:#6b7280">({{ $roles[strtoupper($b->rol)] ?? $b->rol }})</small>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </div>
        </section>

        <section class="db-grid">
            <div class="db-card c12">
                <h2>Últimos pedidos</h2>
                <p class="sub">Los 10 más recientes del periodo.</p>
                @if ($ultimos->isEmpty())
                    <p class="empty">Todavía no hay pedidos en este periodo.</p>
                @else
                    <div class="tbl-scroll">
                        <table class="tbl">
                            <thead><tr><th>Ticket</th><th>Hora</th><th>Detalle</th><th>Estado</th><th class="num">Total</th></tr></thead>
                            <tbody>
                            @foreach ($ultimos as $p)
                                <tr>
                                    <td><strong>#{{ $p->codigo_pedido }}</strong></td>
                                    <td>{{ $p->fecha_pedido->format('d/m H:i') }}</td>
                                    <td>{{ $p->detalle_pedidos->map(fn($d) => $d->cantidad . '× ' . $d->detalleProducto)->take(3)->implode(', ') }}</td>
                                    <td><span class="badge b-{{ $p->estado }}">{{ ucfirst(strtolower($p->estado)) }}</span></td>
                                    <td class="num">{{ $sol($p->total) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
    <script>setTimeout(() => { if (!document.hidden) location.reload(); }, 60000);</script>
</x-app-layout>
