<x-app-layout>
    @include('dashboard.partials.estilos')
    @php
        $dur = fn($s) => \App\Support\MetricasDashboard::duracion($s);
        $conPedidos = $filas->filter(fn($f) => $f->m->pedidos > 0);
        $sol = fn($v) => 'S/ ' . number_format($v, 2);
    @endphp

    <div class="db" data-refresh="60">
        <header class="db-head">
            <div>
                <h1>Empresas</h1>
                <p>Panel del servicio: todas las empresas contratadas. Toca una empresa para ver sus locales.</p>
            </div>
            @include('dashboard.partials.rangos')
        </header>

        <section class="db-kpis">
            @include('dashboard.partials.kpi', ['color' => 'b', 'icono' => 'local', 'titulo' => 'Empresas', 'valor' => $filas->count(), 'nota' => $nLocales . ' locales en total'])
            @include('dashboard.partials.kpi', ['color' => 'o', 'icono' => 'pedidos', 'titulo' => 'Pedidos', 'valor' => number_format($total->pedidos), 'nota' => $total->en_curso . ' en curso · ' . $total->cancelados . ' cancelados'])
            @include('dashboard.partials.kpi', ['color' => 'g', 'icono' => 'ventas', 'titulo' => 'Ventas', 'valor' => $sol($total->ventas), 'nota' => 'Ticket promedio ' . $sol($total->ticket)])
            @include('dashboard.partials.kpi', ['color' => 'p', 'icono' => 'reloj', 'titulo' => 'Entrega promedio', 'valor' => $dur($total->t_total), 'nota' => 'Desde que se registra hasta que se entrega'])
        </section>

        <section class="db-grid">
            <div class="db-card c7">
                <h2>¿Dónde se va el tiempo?</h2>
                <p class="sub">Promedio de todas las empresas del servicio.</p>
                @include('dashboard.partials.tiempos', ['m' => $total])
            </div>
            <div class="db-card c5">
                <h2>Pedidos {{ in_array($rango, ['hoy', 'dia']) ? 'por hora' : 'por día' }}</h2>
                <p class="sub">Todo el servicio.</p>
                @include('dashboard.partials.columnas', ['serie' => $serie])
            </div>
        </section>

        <section class="db-grid">
            <div class="db-card c6">
                <h2>Empresas con más pedidos</h2>
                <p class="sub">Toca una barra para ver sus locales.</p>
                @include('dashboard.partials.barras', [
                    'modo' => 'neutro',
                    'items' => $filas->take(8)->map(fn($f) => ['label' => $f->empresa->nombre, 'valor' => $f->m->pedidos, 'texto' => $f->m->pedidos . ' pedidos', 'url' => route('dashboard.empresa', ['restaurante' => $f->empresa->id, 'rango' => $rango, 'fecha' => $fecha ?? null])])->all(),
                ])
            </div>
            <div class="db-card c6">
                <h2>Rapidez de entrega por empresa</h2>
                <p class="sub">Tiempo promedio desde el registro hasta la entrega.</p>
                @include('dashboard.partials.barras', [
                    'modo' => 'menor',
                    'items' => $conPedidos->sortBy(fn($f) => $f->m->t_total ?? PHP_INT_MAX)->take(8)->map(fn($f) => ['label' => $f->empresa->nombre, 'valor' => $f->m->t_total, 'texto' => $dur($f->m->t_total), 'url' => route('dashboard.empresa', ['restaurante' => $f->empresa->id, 'rango' => $rango, 'fecha' => $fecha ?? null])])->values()->all(),
                ])
            </div>
        </section>

        <h2 style="font-size:20px;font-weight:800;margin:26px 0 12px">Todas las empresas</h2>
        <div class="emp-grid">
            @foreach ($filas as $f)
                <a class="emp" href="{{ route('dashboard.empresa', ['restaurante' => $f->empresa->id, 'rango' => $rango, 'fecha' => $fecha ?? null]) }}">
                    <h3>{{ $f->empresa->nombre }}<span class="plan {{ $f->empresa->plan }}">{{ $f->empresa->plan }}</span></h3>
                    <p class="meta">{{ $f->locales }} {{ $f->locales === 1 ? 'local' : 'locales' }}{{ $f->empresa->estado === 'INACTIVO' ? ' · Inactiva' : '' }}</p>
                    <div class="nums">
                        <div><b>{{ $f->m->pedidos }}</b><span>Pedidos</span></div>
                        <div><b>S/ {{ number_format($f->m->ventas, 0) }}</b><span>Ventas</span></div>
                        <div><b>{{ $dur($f->m->t_total) }}</b><span>Entrega</span></div>
                    </div>
                    <span class="go">Ver locales →</span>
                </a>
            @endforeach
        </div>
    </div>
    <script>setTimeout(() => { if (!document.hidden) location.reload(); }, 60000);</script>
</x-app-layout>
