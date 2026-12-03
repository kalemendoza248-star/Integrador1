<x-app-layout>
    @include('partials.kx-styles')

    @php
        $enCocina = $pendientes->whereIn('estado', ['REGISTRADO', 'PREPARANDO']);
        $listos = $pendientes->where('estado', 'LISTO');
    @endphp

    <section class="kx">
        <header class="kx-head">
            <div>
                <small>{{ $trabajador->local?->nombre ?? $trabajador->restaurante?->nombre }}</small>
                <h1>Despacho</h1>
            </div>
            <div class="kx-pills" aria-label="Resumen de pedidos">
                <span class="kx-pill"><b>{{ $enCocina->count() }}</b>En cocina</span>
                <span class="kx-pill"><b>{{ $listos->count() }}</b>Para entregar</span>
                <span class="kx-pill"><b>{{ $entregados->count() }}</b>Entregados hoy</span>
            </div>
        </header>

        @if (session('status'))
            <output class="kx-flash">{{ session('status') }}</output>
        @endif

        <div class="kx-board">
            {{-- EN COCINA --}}
            <section class="kx-col" aria-label="Pedidos en cocina">
                <h2>En cocina <span>{{ $enCocina->count() }}</span></h2>
                @forelse ($enCocina as $pedido)
                    <article class="kx-card {{ $pedido->estado === 'PREPARANDO' ? 'is-prep' : 'is-new' }}" data-desde="{{ $pedido->fecha_pedido->toIso8601String() }}">
                        <div class="kx-top">
                            <span class="kx-ticket">#{{ $pedido->codigo_pedido }}</span>
                            <span class="kx-timer" data-timer>--:--</span>
                        </div>
                        <p class="kx-meta">{{ $pedido->estado === 'PREPARANDO' ? 'Cocina lo está preparando' : 'Esperando que cocina lo reciba' }} · {{ $pedido->tipo === 'PARA_LLEVAR' ? 'Para llevar' : 'Presencial' }}</p>
                        <ul>
                            @foreach ($pedido->detalle_pedidos as $detalle)
                                <li><b>{{ $detalle->cantidad }}×</b> {{ $detalle->detalleProducto }}</li>
                            @endforeach
                        </ul>
                    </article>
                @empty
                    <p class="kx-empty">Cocina no tiene pedidos pendientes.</p>
                @endforelse
            </section>

            {{-- PARA ENTREGAR --}}
            <section class="kx-col" aria-label="Pedidos para entregar">
                <h2>Para entregar <span>{{ $listos->count() }}</span></h2>
                @forelse ($listos as $pedido)
                    <article class="kx-card is-ready" data-desde="{{ $pedido->fecha_pedido->toIso8601String() }}">
                        <div class="kx-top">
                            <span class="kx-ticket">#{{ $pedido->codigo_pedido }}</span>
                            <span class="kx-timer" data-timer>--:--</span>
                        </div>
                        <p class="kx-meta">{{ $pedido->tipo === 'PARA_LLEVAR' ? 'Para llevar' : 'Presencial' }} · {{ $pedido->cliente?->nombre ?? 'Cliente express' }}</p>
                        <ul>
                            @foreach ($pedido->detalle_pedidos as $detalle)
                                <li><b>{{ $detalle->cantidad }}×</b> {{ $detalle->detalleProducto }}</li>
                            @endforeach
                        </ul>
                        @if ($pedido->fecha_notificacion_cliente)
                            <p class="kx-info">Cliente avisado a las {{ $pedido->fecha_notificacion_cliente->format('H:i') }}. Esperando que recoja.</p>
                        @endif
                        <form method="POST" action="{{ route('despacho.notificar', $pedido) }}">
                            @csrf
                            <button type="submit" class="kx-btn avisar {{ $pedido->fecha_notificacion_cliente ? 'hecho' : '' }}">
                                {{ $pedido->fecha_notificacion_cliente ? 'Volver a avisar al cliente' : 'Notificar al cliente' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('despacho.estado', $pedido) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="estado" value="ENTREGADO">
                            <button type="submit" class="kx-btn entregar">Entregado</button>
                        </form>
                    </article>
                @empty
                    <p class="kx-empty">No hay pedidos listos para entregar.</p>
                @endforelse
            </section>

            {{-- ENTREGADOS --}}
            <section class="kx-col" aria-label="Pedidos entregados hoy">
                <h2>Entregados hoy <span>{{ $entregados->count() }}</span></h2>
                @forelse ($entregados as $pedido)
                    <article class="kx-card is-ready">
                        <div class="kx-top">
                            <span class="kx-ticket">#{{ $pedido->codigo_pedido }}</span>
                            <span class="kx-ready-msg">Entregado</span>
                        </div>
                        <ul>
                            @foreach ($pedido->detalle_pedidos as $detalle)
                                <li><b>{{ $detalle->cantidad }}×</b> {{ $detalle->detalleProducto }}</li>
                            @endforeach
                        </ul>
                    </article>
                @empty
                    <p class="kx-empty">Aún no se entregaron pedidos hoy.</p>
                @endforelse
            </section>
        </div>
    </section>

    <script>
        (function () {
            const fmt = s => String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
            function tick() {
                document.querySelectorAll('.kx-card[data-desde]').forEach(card => {
                    const seg = Math.max(0, Math.floor((Date.now() - new Date(card.dataset.desde).getTime()) / 1000));
                    const t = card.querySelector('[data-timer]');
                    if (t) t.textContent = fmt(seg);
                });
            }
            tick(); setInterval(tick, 1000);
            setInterval(() => { if (!document.hidden) location.reload(); }, 20000);
        })();
    </script>
</x-app-layout>
