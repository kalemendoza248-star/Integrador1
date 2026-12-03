<x-app-layout>
    @include('dashboard.partials.estilos')
    @php
        $dur = fn($s) => \App\Support\MetricasDashboard::duracion($s);
        $sol = fn($v) => 'S/ ' . number_format($v, 2);
        $url = fn($f) => route('dashboard.local', ['local' => $f->local->id, 'rango' => $rango, 'fecha' => $fecha ?? null]);
        $conPedidos = $filas->filter(fn($f) => $f->m->pedidos > 0);
        $mejor = fn($campo) => $conPedidos->filter(fn($f) => $f->m->$campo !== null)->count() >= 2 ? $conPedidos->filter(fn($f) => $f->m->$campo !== null)->min(fn($f) => $f->m->$campo) : null;
        $peor = fn($campo) => $conPedidos->filter(fn($f) => $f->m->$campo !== null)->count() >= 2 ? $conPedidos->filter(fn($f) => $f->m->$campo !== null)->max(fn($f) => $f->m->$campo) : null;
        $mejorTotal = $mejor('t_total'); $peorTotal = $peor('t_total');
    @endphp

    <div class="db">
        <header class="db-head">
            <div>
                @if ($puedeVolver)
                    <div class="db-crumbs"><a href="{{ route('dashboard', ['rango' => $rango, 'fecha' => $fecha ?? null]) }}">Empresas</a> › <span>{{ $restaurante->nombre }}</span></div>
                @endif
                <h1>{{ $restaurante->nombre }}<span class="plan {{ $restaurante->plan }}">{{ $restaurante->plan }}</span></h1>
                <p>{{ $filas->count() }} {{ $filas->count() === 1 ? 'local' : 'locales' }}. Compara su rendimiento y toca un local para ver el detalle.</p>
            </div>
            @include('dashboard.partials.rangos')
        </header>

        <section class="db-kpis">
            @include('dashboard.partials.kpi', ['color' => 'o', 'icono' => 'pedidos', 'titulo' => 'Pedidos', 'valor' => number_format($total->pedidos), 'nota' => $total->entregados . ' entregados · ' . $total->en_curso . ' en curso'])
            @include('dashboard.partials.kpi', ['color' => 'g', 'icono' => 'ventas', 'titulo' => 'Ventas', 'valor' => $sol($total->ventas), 'nota' => 'Ticket promedio ' . $sol($total->ticket)])
            @include('dashboard.partials.kpi', ['color' => 'y', 'icono' => 'reloj', 'titulo' => 'Tiempo en cocina', 'valor' => $dur($total->t_cocina), 'nota' => 'Desde que cocina recibe hasta que está listo'])
            @include('dashboard.partials.kpi', ['color' => 'p', 'icono' => 'campana', 'titulo' => 'Entrega promedio', 'valor' => $dur($total->t_total), 'nota' => 'Registro → entrega al cliente'])
        </section>

        <section class="db-grid">
            <div class="db-card c12">
                <h2>¿Dónde se va el tiempo?</h2>
                <p class="sub">Promedio de la empresa: espera → cocina → despacho.</p>
                @include('dashboard.partials.tiempos', ['m' => $total])
            </div>
        </section>

        <section class="db-grid">
            <div class="db-card c6">
                <h2>Rapidez de entrega por local</h2>
                <p class="sub">Tiempo promedio de registro a entrega.</p>
                @include('dashboard.partials.barras', ['modo' => 'menor', 'items' => $filas->map(fn($f) => ['label' => $f->local->nombre, 'valor' => $f->m->t_total, 'texto' => $dur($f->m->t_total), 'url' => $url($f)])->all()])
            </div>
            <div class="db-card c6">
                <h2>Tiempo en cocina por local</h2>
                <p class="sub">Desde que cocina recibe el pedido hasta que lo marca listo.</p>
                @include('dashboard.partials.barras', ['modo' => 'menor', 'items' => $filas->map(fn($f) => ['label' => $f->local->nombre, 'valor' => $f->m->t_cocina, 'texto' => $dur($f->m->t_cocina), 'url' => $url($f)])->all()])
            </div>
            <div class="db-card c6">
                <h2>Pedidos por local</h2>
                <p class="sub">Volumen del periodo.</p>
                @include('dashboard.partials.barras', ['modo' => 'neutro', 'items' => $filas->map(fn($f) => ['label' => $f->local->nombre, 'valor' => $f->m->pedidos, 'texto' => (string) $f->m->pedidos, 'url' => $url($f)])->all()])
            </div>
            <div class="db-card c6">
                <h2>Ventas por local</h2>
                <p class="sub">Sin contar pedidos cancelados.</p>
                @include('dashboard.partials.barras', ['modo' => 'neutro', 'items' => $filas->map(fn($f) => ['label' => $f->local->nombre, 'valor' => $f->m->ventas, 'texto' => $sol($f->m->ventas), 'url' => $url($f)])->all()])
            </div>
        </section>

        <section class="db-grid">
            <div class="db-card c12">
                <h2>Comparación detallada</h2>
                <p class="sub">Los tiempos en verde son los mejores de la empresa y en rojo los más lentos.</p>
                <div class="tbl-scroll">
                    <table class="tbl">
                        <thead><tr>
                            <th>Local</th><th class="num">Pedidos</th><th class="num">Entregados</th><th class="num">Ventas</th>
                            <th class="num">Espera</th><th class="num">Cocina</th><th class="num">Despacho</th><th class="num">Total</th><th></th>
                        </tr></thead>
                        <tbody>
                        @foreach ($filas as $f)
                            @php
                                $clase = fn($campo) => ($f->m->$campo !== null && $mejor($campo) !== null)
                                    ? ($f->m->$campo == $mejor($campo) ? 'best-cell' : ($f->m->$campo == $peor($campo) ? 'worst-cell' : '')) : '';
                            @endphp
                            <tr>
                                <td><strong>{{ $f->local->nombre }}</strong>@if($f->local->estado === 'INACTIVO') <small>(inactivo)</small>@endif</td>
                                <td class="num">{{ $f->m->pedidos }}</td>
                                <td class="num">{{ $f->m->entregados }}</td>
                                <td class="num">{{ $sol($f->m->ventas) }}</td>
                                <td class="num {{ $clase('t_espera') }}">{{ $dur($f->m->t_espera) }}</td>
                                <td class="num {{ $clase('t_cocina') }}">{{ $dur($f->m->t_cocina) }}</td>
                                <td class="num {{ $clase('t_despacho') }}">{{ $dur($f->m->t_despacho) }}</td>
                                <td class="num {{ $clase('t_total') }}">{{ $dur($f->m->t_total) }}</td>
                                <td class="num"><a class="go" href="{{ $url($f) }}">Ver detalle →</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="db-grid">
            <div class="db-card c7">
                <h2>Pedidos {{ in_array($rango, ['hoy', 'dia']) ? 'por hora' : 'por día' }}</h2>
                <p class="sub">Toda la empresa.</p>
                @include('dashboard.partials.columnas', ['serie' => $serie])
            </div>
            <div class="db-card c5">
                <h2>Estado de los pedidos</h2>
                <p class="sub">&nbsp;</p>
                @include('dashboard.partials.dona', ['porEstado' => $porEstado])
            </div>
            <div class="db-card c12">
                <h2>Productos más vendidos</h2>
                <p class="sub">Unidades vendidas en el periodo.</p>
                @if ($top->isEmpty())
                    <p class="empty">Sin ventas en este periodo.</p>
                @else
                    @include('dashboard.partials.barras', ['modo' => 'neutro', 'items' => $top->map(fn($t) => ['label' => $t->producto ?: 'Sin nombre', 'valor' => (int) $t->unidades, 'texto' => $t->unidades . ' u.'])->all()])
                @endif
            </div>
        </section>
    </div>
    <script>setTimeout(() => { if (!document.hidden) location.reload(); }, 60000);</script>
</x-app-layout>
