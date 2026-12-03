<x-app-layout>
    @include('partials.kx-styles')

    <section class="kx" data-refresh="20">
        <header class="kx-head">
            <div>
                <small>{{ $trabajador->local?->nombre ?? $trabajador->restaurante?->nombre }}</small>
                <h1>Cocina</h1>
            </div>
            <div class="kx-pills" aria-label="Resumen de pedidos">
                <span class="kx-pill"><b>{{ $nuevos->count() }}</b>Nuevos</span>
                <span class="kx-pill"><b>{{ $preparando->count() }}</b>En preparación</span>
                <span class="kx-pill"><b>{{ $listos->count() }}</b>Listos</span>
            </div>
        </header>

        @if (session('status'))
            <output class="kx-flash">{{ session('status') }}</output>
        @endif

        <div class="kx-board">
            {{-- NUEVOS --}}
            <section class="kx-col" aria-label="Pedidos nuevos">
                <h2>Nuevos <span>{{ $nuevos->count() }}</span></h2>
                @forelse ($nuevos as $pedido)
                    <article class="kx-card is-new" data-desde="{{ $pedido->fecha_pedido->toIso8601String() }}">
                        <div class="kx-top">
                            <span class="kx-ticket">#{{ $pedido->codigo_pedido }}</span>
                            <span class="kx-timer" data-timer>--:--</span>
                        </div>
                        <p class="kx-meta">{{ $pedido->tipo === 'PARA_LLEVAR' ? 'Para llevar' : 'Presencial' }} · {{ $pedido->fecha_pedido->format('H:i') }}</p>
                        <ul>
                            @foreach ($pedido->detalle_pedidos as $detalle)
                                <li><b>{{ $detalle->cantidad }}×</b> {{ $detalle->detalleProducto }}
                                    @if ($detalle->instrucciones_especiales)<small>{{ $detalle->instrucciones_especiales }}</small>@endif
                                </li>
                            @endforeach
                        </ul>
                        @if ($pedido->notas)<p class="kx-note">{{ $pedido->notas }}</p>@endif
                        <form method="POST" action="{{ route('cocina.estado', $pedido) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="estado" value="PREPARANDO">
                            <button type="submit" class="kx-btn recibir">Recibir pedido</button>
                        </form>
                    </article>
                @empty
                    <p class="kx-empty">No hay pedidos nuevos.</p>
                @endforelse
            </section>

            {{-- EN PREPARACION --}}
            <section class="kx-col" aria-label="Pedidos en preparación">
                <h2>En preparación <span>{{ $preparando->count() }}</span></h2>
                @forelse ($preparando as $pedido)
                    <article class="kx-card is-prep" data-desde="{{ ($pedido->fecha_preparacion ?? $pedido->fecha_pedido)->toIso8601String() }}" data-limite="{{ (int) ($pedido->tiempo_preparacion_estimado ?: 20) }}">
                        <div class="kx-top">
                            <span class="kx-ticket">#{{ $pedido->codigo_pedido }}</span>
                            <span class="kx-timer" data-timer>--:--</span>
                        </div>
                        <p class="kx-meta">{{ $pedido->tipo === 'PARA_LLEVAR' ? 'Para llevar' : 'Presencial' }} · tiempo en cocina</p>
                        <ul>
                            @foreach ($pedido->detalle_pedidos as $detalle)
                                <li><b>{{ $detalle->cantidad }}×</b> {{ $detalle->detalleProducto }}
                                    @if ($detalle->instrucciones_especiales)<small>{{ $detalle->instrucciones_especiales }}</small>@endif
                                </li>
                            @endforeach
                        </ul>
                        @if ($pedido->notas)<p class="kx-note">{{ $pedido->notas }}</p>@endif
                        <form method="POST" action="{{ route('cocina.estado', $pedido) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="estado" value="LISTO">
                            <button type="submit" class="kx-btn listo">Listo</button>
                        </form>
                    </article>
                @empty
                    <p class="kx-empty">Nada en preparación.</p>
                @endforelse
            </section>

            {{-- LISTOS --}}
            <section class="kx-col" aria-label="Pedidos listos">
                <h2>Listos <span>{{ $listos->count() }}</span></h2>
                @forelse ($listos as $pedido)
                    <article class="kx-card is-ready">
                        <div class="kx-top">
                            <span class="kx-ticket">#{{ $pedido->codigo_pedido }}</span>
                            <span class="kx-ready-msg">Esperando a despacho</span>
                        </div>
                        <ul>
                            @foreach ($pedido->detalle_pedidos as $detalle)
                                <li><b>{{ $detalle->cantidad }}×</b> {{ $detalle->detalleProducto }}</li>
                            @endforeach
                        </ul>
                    </article>
                @empty
                    <p class="kx-empty">No hay pedidos listos.</p>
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
                    const limite = Number(card.dataset.limite || 0) * 60;
                    card.classList.toggle('is-late', limite > 0 && seg > limite);
                });
            }
            tick(); setInterval(tick, 1000);
            // Refresca la lista sola para que lleguen los pedidos nuevos.
            setInterval(() => { if (!document.hidden) location.reload(); }, 20000);
        })();
    </script>
</x-app-layout>
