@php
    $colores = ['REGISTRADO' => '#9ca3af', 'PREPARANDO' => '#3b82f6', 'LISTO' => '#10b981', 'ENTREGADO' => '#8b5cf6', 'CANCELADO' => '#ef4444'];
    $nombres = ['REGISTRADO' => 'Registrados', 'PREPARANDO' => 'En preparación', 'LISTO' => 'Listos', 'ENTREGADO' => 'Entregados', 'CANCELADO' => 'Cancelados'];
    $tot = array_sum($porEstado);
    $acum = 0; $tramos = [];
    foreach ($porEstado as $e => $n) {
        if ($n > 0 && $tot > 0) { $ini = $acum; $acum += $n / $tot * 100; $tramos[] = "{$colores[$e]} {$ini}% {$acum}%"; }
    }
    $fondo = $tramos ? 'conic-gradient(' . implode(',', $tramos) . ')' : '#e5e7eb';
@endphp
<div class="donut-wrap">
    <div class="donut" data-total="{{ $tot }}" style="background:{{ $fondo }}" role="img" aria-label="Pedidos por estado"></div>
    <div class="donut-leg">
        @foreach ($porEstado as $e => $n)
            <span><i style="background:{{ $colores[$e] }}"></i>{{ $nombres[$e] }}: <b>{{ $n }}</b></span>
        @endforeach
    </div>
</div>
