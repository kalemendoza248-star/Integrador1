@php
    $params = request()->route()->parameters();
    $hoy = today();
    $dia = ($rango === 'dia' && !empty($fecha)) ? \Carbon\Carbon::parse($fecha) : null;
    $meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $dias = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
    $fmt = fn($d) => $dias[$d->dayOfWeek] . ' ' . $d->day . ' de ' . $meses[$d->month - 1];
    $texto = $dia ? ucfirst($fmt($dia)) . ($dia->isSameDay($hoy->copy()->subDay()) ? ' (ayer)' : '')
        : ($rango === 'hoy' ? 'Hoy · ' . $fmt($hoy)
        : 'Del ' . $fmt(\App\Support\MetricasDashboard::desde($rango)) . ' al ' . $fmt($hoy));
@endphp
<div class="db-periodo">
    <nav class="db-pills" aria-label="Periodo">
        @foreach ($rangos as $clave => $info)
            <a href="{{ route(Route::currentRouteName(), array_merge($params, ['rango' => $clave])) }}"
               class="{{ $rango === (string) $clave ? 'on' : '' }}">{{ $info['etiqueta'] }}</a>
        @endforeach
        <a href="{{ route(Route::currentRouteName(), array_merge($params, ['rango' => 'dia', 'fecha' => $hoy->copy()->subDay()->toDateString()])) }}"
           class="{{ $dia && $dia->isSameDay($hoy->copy()->subDay()) ? 'on' : '' }}">Ayer</a>
    </nav>
    <form method="GET" action="{{ route(Route::currentRouteName(), $params) }}" class="db-fecha">
        <input type="hidden" name="rango" value="dia">
        <label for="db-fecha-in">Otro día</label>
        <input id="db-fecha-in" type="date" name="fecha" max="{{ $hoy->toDateString() }}" value="{{ $dia?->toDateString() }}" required>
        <button type="submit">Ver</button>
    </form>
    <div class="db-periodo-texto">{{ $texto }}</div>
</div>
