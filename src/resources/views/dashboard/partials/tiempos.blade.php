{{-- Reparte el tiempo de un pedido en: espera -> cocina -> despacho --}}
@php
    $e = (int) ($m->t_espera ?? 0); $c = (int) ($m->t_cocina ?? 0); $d = (int) ($m->t_despacho ?? 0);
    $suma = max(1, $e + $c + $d);
    $dur = fn($s) => \App\Support\MetricasDashboard::duracion($s);
@endphp
@if ($e + $c + $d === 0)
    <p class="empty">Aún no hay pedidos entregados en este periodo para medir tiempos.</p>
@else
    <div class="stack" role="img" aria-label="Reparto del tiempo del pedido">
        <span class="s1" style="width:{{ $e / $suma * 100 }}%">{{ $e / $suma > .12 ? $dur($e) : '' }}</span>
        <span class="s2" style="width:{{ $c / $suma * 100 }}%">{{ $c / $suma > .12 ? $dur($c) : '' }}</span>
        <span class="s3" style="width:{{ $d / $suma * 100 }}%">{{ $d / $suma > .12 ? $dur($d) : '' }}</span>
    </div>
    <div class="stack-legend">
        <span><i class="s1"></i>Espera para que cocina reciba: <b>{{ $dur($m->t_espera) }}</b></span>
        <span><i class="s2"></i>En cocina: <b>{{ $dur($m->t_cocina) }}</b></span>
        <span><i class="s3"></i>Listo → entregado (despacho): <b>{{ $dur($m->t_despacho) }}</b></span>
    </div>
@endif
