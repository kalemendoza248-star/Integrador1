{{-- items: [['label','valor' (num|null),'texto','url'?]]; modo: 'menor' (menos es mejor), 'mayor' (más es mejor), 'neutro' --}}
@php
    $modo = $modo ?? 'neutro';
    $valores = collect($items)->pluck('valor')->filter(fn($v) => $v !== null && $v > 0);
    $max = max(1, (float) ($valores->max() ?? 1));
    $min = $valores->min();
    $hayComparacion = $valores->count() >= 2 && $modo !== 'neutro';
@endphp
<div class="hb">
    @foreach ($items as $it)
        @php
            $v = $it['valor'];
            $pct = $v ? max(2, round($v / $max * 100)) : 0;
            $clase = 'neu';
            if ($hayComparacion && $v) {
                $mejor = $modo === 'menor' ? $v == $min : $v == $max;
                $peor = $modo === 'menor' ? $v == $max : $v == $min;
                $clase = $mejor ? 'best' : ($peor ? 'worst' : 'mid');
            }
            $tag = !empty($it['url']) ? 'a' : 'div';
        @endphp
        <{{ $tag }} @if(!empty($it['url'])) href="{{ $it['url'] }}" @else class="row" @endif>
            <span class="lab" title="{{ $it['label'] }}">{{ $it['label'] }}</span>
            <span class="track"><span class="fill {{ $clase }}" style="width:{{ $pct }}%;display:block"></span></span>
            <span class="val {{ $v ? '' : 'nodata' }}">{{ $it['texto'] }}</span>
        </{{ $tag }}>
    @endforeach
</div>
@if ($hayComparacion)
    <p class="legend-note">Verde = mejor · Rojo = más lento o más bajo{{ $modo === 'menor' ? ' (menos tiempo es mejor)' : '' }}.</p>
@endif
