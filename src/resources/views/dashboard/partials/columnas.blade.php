@php $max = max(1, collect($serie)->max('pedidos')); @endphp
<div class="cols" role="img" aria-label="Pedidos por {{ in_array($rango, ['hoy', 'dia']) ? 'hora' : 'día' }}">
    @foreach ($serie as $p)
        <div class="col" title="{{ $p['etiqueta'] }}: {{ $p['pedidos'] }} pedidos · S/ {{ number_format($p['ventas'], 2) }}">
            @if ($p['pedidos'] > 0)<span class="n">{{ $p['pedidos'] }}</span>@endif
            <div class="bar {{ $p['pedidos'] ? '' : 'cero' }}" style="height:{{ $p['pedidos'] ? max(4, $p['pedidos'] / $max * 100) : 2 }}%"></div>
            <span class="x">{{ $p['etiqueta'] }}</span>
        </div>
    @endforeach
</div>
