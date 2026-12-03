@php
    $estados = [
        'REGISTRADO' => ['emoji' => '🧾', 'label' => 'Pedido recibido',   'title' => 'Recibimos tu pedido',         'desc' => 'Ya está en la fila de cocina. Te avisamos cuando avance.'],
        'PREPARANDO' => ['emoji' => '👩‍🍳', 'label' => 'En preparación',   'title' => 'Estamos preparando tu pedido', 'desc' => 'Cocina ya está trabajando en tu orden.'],
        'LISTO'      => ['emoji' => '🔔', 'label' => 'Listo para recoger', 'title' => '¡Tu pedido está listo!',      'desc' => 'Acércate al mostrador de entrega y muestra tu número.'],
        'ENTREGADO'  => ['emoji' => '🎉', 'label' => 'Entregado',          'title' => '¡Que lo disfrutes!',          'desc' => 'Tu pedido ya fue entregado. Gracias por tu visita.'],
        'CANCELADO'  => ['emoji' => '✖️', 'label' => 'Cancelado',          'title' => 'Pedido cancelado',            'desc' => 'Consulta con el personal del local si necesitas ayuda.'],
    ];
    // "Listo en cocina" todavía NO es aviso: el cliente solo se entera cuando despacho pulsa "Notificar al cliente".
    $estados['ESPERA'] = ['emoji' => '📦', 'label' => 'En despacho', 'title' => 'Ya casi: preparando tu entrega', 'desc' => 'Despacho te avisará con un sonido en este celular. Mantén esta página abierta.'];
    $estadoVista = ($pedido->estado === 'LISTO' && ! $pedido->fecha_notificacion_cliente) ? 'ESPERA' : $pedido->estado;
    $pasos = ['REGISTRADO', 'PREPARANDO', 'LISTO', 'ENTREGADO'];
    $actual = $estados[$estadoVista] ?? $estados['REGISTRADO'];
    $indice = array_search($estadoVista === 'ESPERA' ? 'PREPARANDO' : $estadoVista, $pasos, true);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#b45309">
    <title>Pedido #{{ $pedido->codigo_pedido }}</title>
    <style>
        :root{--bg:#fff7ed;--ink:#1f2937;--mute:#6b7280;--card:#fff;--brand:#b45309;--line:#f1e4d3}
        *{box-sizing:border-box}
        html,body{margin:0}
        body{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--ink);min-height:100vh;padding-bottom:env(safe-area-inset-bottom)}
        .cl-top{display:flex;align-items:center;gap:10px;padding:14px 18px;background:#fff;border-bottom:1px solid var(--line)}
        .cl-logo{width:36px;height:36px;border-radius:11px;background:#ffedd5;display:grid;place-items:center;font-size:19px}
        .cl-brand{font-weight:800;font-size:18px}.cl-brand b{color:var(--brand)}
        .cl-local{margin-left:auto;font-size:12px;color:var(--mute);text-align:right;max-width:46%}
        main{max-width:520px;margin:0 auto;padding:16px 16px 40px;display:grid;gap:14px}
        .card{background:var(--card);border-radius:20px;padding:18px;border:1px solid var(--line);box-shadow:0 2px 10px rgba(180,83,9,.05)}
        .card h2{margin:0 0 10px;font-size:15px;font-weight:800;letter-spacing:.01em}
        /* hero */
        .hero{text-align:center;color:#fff;border:0;padding:26px 18px 22px;transition:background .5s;background:linear-gradient(160deg,#f59e0b,#d97706)}
        .hero[data-estado=PREPARANDO],.hero[data-estado=ESPERA]{background:linear-gradient(160deg,#3b82f6,#1d4ed8)}
        .hero[data-estado=LISTO]{background:linear-gradient(160deg,#10b981,#047857)}
        .hero[data-estado=ENTREGADO]{background:linear-gradient(160deg,#8b5cf6,#6d28d9)}
        .hero[data-estado=CANCELADO]{background:linear-gradient(160deg,#9ca3af,#4b5563)}
        .hero .tk{font-size:13px;opacity:.9;letter-spacing:.12em;text-transform:uppercase;font-weight:700}
        .hero .num{font-size:64px;font-weight:900;line-height:1;margin:2px 0 6px;letter-spacing:-.02em}
        .hero .emo{font-size:54px;display:block;margin:10px 0 2px;animation:bob 2.4s ease-in-out infinite}
        .hero[data-estado=LISTO] .emo{animation:ringb .9s ease-in-out infinite}
        .hero h1{margin:6px 0 4px;font-size:22px;font-weight:800}
        .hero p{margin:0;font-size:15px;opacity:.95}
        @keyframes bob{50%{transform:translateY(-6px)}}
        @keyframes ringb{0%,100%{transform:rotate(0)}15%{transform:rotate(-16deg)}30%{transform:rotate(14deg)}45%{transform:rotate(-10deg)}60%{transform:rotate(8deg)}}
        /* reloj */
        .clock{text-align:center}
        .clock .lbl{font-size:12px;font-weight:800;color:var(--mute);text-transform:uppercase;letter-spacing:.08em}
        .clock .t{font-size:54px;font-weight:900;font-variant-numeric:tabular-nums;line-height:1.1;margin:4px 0}
        .bar{height:12px;background:#f3f4f6;border-radius:999px;overflow:hidden;margin:10px 0 6px}
        .bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#fbbf24,#f59e0b);border-radius:999px;transition:width 1s linear}
        .bar i.late{background:linear-gradient(90deg,#fb923c,#ef4444)}
        .bar i.done{background:linear-gradient(90deg,#34d399,#10b981)}
        .clock .hint{font-size:13px;color:var(--mute);min-height:18px}
        /* pasos */
        .steps{list-style:none;margin:0;padding:0}
        .step{display:grid;grid-template-columns:42px 1fr auto;gap:12px;align-items:center;padding:9px 0;position:relative;opacity:.45;transition:opacity .4s}
        .step:not(:last-child)::after{content:"";position:absolute;left:20px;top:46px;bottom:-9px;width:2px;background:#e5e7eb}
        .step .dot{width:42px;height:42px;border-radius:50%;background:#f3f4f6;display:grid;place-items:center;font-size:20px;position:relative;z-index:1}
        .step b{display:block;font-size:15px}
        .step small{color:var(--mute);font-size:12px}
        .step .h{font-size:13px;font-weight:800;color:var(--mute);font-variant-numeric:tabular-nums}
        .step.done{opacity:1}.step.done .dot{background:#d1fae5;color:#047857;font-weight:900}
        .step.done:not(:last-child)::after{background:#34d399}
        .step.now{opacity:1}.step.now .dot{background:#fef3c7;box-shadow:0 0 0 0 rgba(245,158,11,.5);animation:pulse 1.6s infinite}
        @keyframes pulse{70%{box-shadow:0 0 0 12px rgba(245,158,11,0)}100%{box-shadow:0 0 0 0 rgba(245,158,11,0)}}
        .step .live{color:#b45309;font-weight:800;font-variant-numeric:tabular-nums}
        /* detalle */
        .item{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-top:1px dashed var(--line);font-size:15px}
        .item:first-of-type{border-top:0}
        .tot{font-weight:900;font-size:17px}
        /* sonido */
        .snd p{margin:0 0 12px;font-size:14px;color:var(--mute)}
        .btn{width:100%;border:0;border-radius:14px;padding:15px;font-size:16px;font-weight:800;cursor:pointer;background:var(--brand);color:#fff}
        .btn:disabled{background:#10b981;cursor:default}
        .btn.ghost{background:#fff;color:var(--brand);border:2px solid var(--brand);margin-top:10px;padding:11px;font-size:14px}
        .btn:active{transform:scale(.98)}
        #sound-status{margin-top:10px;font-size:13px;color:#047857;min-height:16px;font-weight:600}
        details{margin-top:12px;font-size:13px;color:var(--mute)}details summary{cursor:pointer}
        details .btn{margin-top:8px;font-size:14px;padding:11px}
        .ft{text-align:center;color:#9ca3af;font-size:12px;margin-top:4px}
        .live-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#10b981;margin-right:6px;animation:pulse2 1.4s infinite}
        @keyframes pulse2{50%{opacity:.3}}
        /* alerta */
        #ring-overlay{position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;padding:24px;background:rgba(15,23,42,.9)}
        #ring-overlay[hidden]{display:none}
        .ring-box{width:min(420px,100%);text-align:center;background:#fff;border-radius:24px;padding:30px 22px}
        .ring-box .e{font-size:76px;display:block;animation:ringb .9s ease-in-out infinite}
        .ring-box h2{font-size:27px;font-weight:900;margin:8px 0 6px}
        .ring-box .big{font-size:56px;font-weight:900;color:#047857;margin:0 0 6px}
        .ring-box p{margin:0 0 20px;font-size:16px;color:#374151}
        @media (prefers-reduced-motion:reduce){*{animation:none!important}}
    </style>
</head>
<body>
<header class="cl-top">
    <span class="cl-logo">🔔</span>
    <span class="cl-brand">Buzzer<b>Digital</b></span>
    <span class="cl-local">{{ $pedido->locale->nombre }}</span>
</header>

<main>
    {{-- Estado principal --}}
    <section class="card hero" id="tracking-state" data-estado="{{ $estadoVista }}">
        <span class="tk">Tu pedido</span>
        <div class="num" id="tracking-ticket">#{{ $pedido->codigo_pedido }}</div>
        <span class="emo" id="tracking-icon" aria-hidden="true">{{ $actual['emoji'] }}</span>
        <h1 id="tracking-title">{{ $actual['title'] }}</h1>
        <p id="tracking-description">{{ $actual['desc'] }}</p>
    </section>

    {{-- Reloj en vivo --}}
    <section class="card clock" id="tracking-timer-card"
             data-fecha-pedido="{{ $pedido->fecha_pedido?->toISOString() }}">
        <div class="lbl" id="clock-label">Llevas esperando</div>
        <div class="t" id="tracking-timer" aria-live="off">00:00</div>
        <div class="bar" aria-hidden="true"><i id="clock-bar"></i></div>
        <div class="hint" id="tracking-timer-message">Calculando tiempo…</div>
    </section>

    {{-- Seguimiento --}}
    <section class="card" id="tracking-timeline" @if ($indice === false) hidden @endif>
        <h2><span class="live-dot"></span>Seguimiento en vivo</h2>
        <ol class="steps" id="tracking-steps">
            @foreach ($pasos as $i => $paso)
                <li class="step {{ $indice !== false && $i < $indice ? 'done' : '' }} {{ $i === $indice ? 'now' : '' }}" data-step="{{ $paso }}">
                    <span class="dot">{{ $indice !== false && $i < $indice ? '✓' : $estados[$paso]['emoji'] }}</span>
                    <div>
                        <b>{{ $estados[$paso]['label'] }}</b>
                        <small class="sub"></small>
                    </div>
                    <span class="h">{{ $paso === 'REGISTRADO' ? $pedido->fecha_pedido->format('H:i') : '' }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Detalle --}}
    <section class="card">
        <h2>Detalle del pedido</h2>
        @foreach ($pedido->detalle_pedidos as $d)
            <div class="item"><span>{{ $d->cantidad }}× {{ $d->detalleProducto }}</span><span>S/ {{ number_format($d->subtotal, 2) }}</span></div>
        @endforeach
        <div class="item tot"><span>Total</span><span>S/ {{ number_format($pedido->total, 2) }}</span></div>
    </section>

    {{-- Aviso sonoro --}}
    <section class="card snd" id="sound-card">
        <h2>🔔 Te avisamos con sonido</h2>
        <p>Toca una vez el botón y deja esta página abierta. Cuando tu pedido esté listo sonará una melodía y vibrará tu celular. No necesitas ingresar ningún dato.</p>
        <button type="button" id="enable-sound" class="btn">Activar aviso sonoro</button>
        <button type="button" id="test-sound" class="btn ghost" hidden>Probar sonido</button>
        <p id="sound-status" role="status" aria-live="polite"></p>

        <details>
            <summary>Avisarme también con una notificación del navegador (opcional)</summary>
            <p>Útil si bloqueas la pantalla. Requiere que el sitio use HTTPS.</p>
            <button type="button" id="enable-push" class="btn">Activar notificaciones</button>
            <p id="push-status" role="status" aria-live="polite"></p>
        </details>
    </section>

    <p class="ft">Esta página se actualiza sola · {{ $pedido->locale->direccion }}</p>
</main>

{{-- Pantalla completa cuando el despacho avisa --}}
<div id="ring-overlay" hidden role="alertdialog" aria-live="assertive" aria-label="Tu pedido está listo">
    <div class="ring-box">
        <span class="e" aria-hidden="true">🔔</span>
        <h2>¡Tu pedido está listo!</h2>
        <div class="big">#{{ $pedido->codigo_pedido }}</div>
        <p>Acércate al mostrador de entrega y muestra este número.</p>
        <button type="button" id="ring-stop" class="btn">Entendido</button>
    </div>
</div>

<script>
(() => {
    const TOKEN = @json($pedido->seguimiento_token);
    const endpoint = @json(route('pedidos.seguimiento.estado', $pedido->seguimiento_token));
    const subscriptionEndpoint = @json(route('pedidos.suscripcion', $pedido->seguimiento_token));
    const vapidPublicKey = @json(config('services.vapid.public_key'));
    const csrfToken = @json(csrf_token());
    const ESTADOS = @json($estados);
    const PASOS = @json($pasos);
    const storageKey = 'buzzer-aviso-' + TOKEN;

    const $ = (id) => document.getElementById(id);
    const stateCard = $('tracking-state');
    const timeline = $('tracking-timeline');

    let estado = stateCard.dataset.estado;
    let etapas = {};
    let fechaPedido = $('tracking-timer-card').dataset.fechaPedido;
    let esperaEstimada = 20 * 60;
    let offset = 0; // reloj del servidor - reloj del celular
    const ahora = () => Date.now() + offset;

    /* ---------------- reloj y progreso ---------------- */
    const pad = (n) => String(n).padStart(2, '0');
    const fmt = (s) => {
        s = Math.max(0, Math.floor(s));
        const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), r = s % 60;
        return h > 0 ? `${h}:${pad(m)}:${pad(r)}` : `${pad(m)}:${pad(r)}`;
    };
    const minTxt = (s) => { const m = Math.max(1, Math.round(s / 60)); return m + ' min'; };

    function tick() {
        if (!fechaPedido) return;
        const ini = new Date(fechaPedido).getTime();
        const finalizado = estado === 'ENTREGADO' || estado === 'CANCELADO';
        const finIso = estado === 'ENTREGADO' ? etapas.ENTREGADO?.iso : (estado === 'CANCELADO' ? etapas.CANCELADO?.iso : null);
        const fin = finalizado && finIso ? new Date(finIso).getTime() : ahora();
        const seg = (fin - ini) / 1000;
        const bar = $('clock-bar');

        $('tracking-timer').textContent = fmt(seg);

        if (estado === 'ENTREGADO') {
            $('clock-label').textContent = 'Tu pedido tardó';
            $('tracking-timer-message').textContent = '¡Gracias por tu paciencia!';
            bar.style.width = '100%'; bar.className = 'done';
        } else if (estado === 'CANCELADO') {
            $('clock-label').textContent = 'Pedido cancelado a los';
            $('tracking-timer-message').textContent = '';
            bar.style.width = '0%';
        } else if (estado === 'LISTO') {
            $('clock-label').textContent = 'Listo hace';
            const listo = etapas.LISTO?.iso ? (ahora() - new Date(etapas.LISTO.iso).getTime()) / 1000 : 0;
            $('tracking-timer').textContent = fmt(listo);
            $('tracking-timer-message').textContent = 'Tu pedido te espera en el mostrador de entrega.';
            bar.style.width = '100%'; bar.className = 'done';
        } else if (estado === 'ESPERA') {
            $('clock-label').textContent = 'Llevas esperando';
            bar.style.width = '100%'; bar.className = '';
            $('tracking-timer-message').textContent = 'Tu pedido ya está preparado. Despacho te avisará con un sonido.';
        } else {
            $('clock-label').textContent = 'Llevas esperando';
            const pct = Math.min(100, seg / esperaEstimada * 100);
            bar.style.width = pct + '%';
            bar.className = seg > esperaEstimada * 1.1 ? 'late' : '';
            $('tracking-timer-message').textContent = seg > esperaEstimada * 1.1
                ? 'Está tardando un poco más de lo habitual. ¡Ya casi!'
                : 'Suele tardar unos ' + minTxt(esperaEstimada) + '. Te avisamos al instante.';
        }

        // tiempo en la etapa actual
        document.querySelectorAll('#tracking-steps .step').forEach((li) => {
            const sub = li.querySelector('.sub');
            if (li.classList.contains('now') && estado !== 'ENTREGADO') {
                const desde = etapas[li.dataset.step]?.iso;
                if (desde) sub.innerHTML = 'En esta etapa: <span class="live">' + fmt((ahora() - new Date(desde).getTime()) / 1000) + '</span>';
            }
        });
    }

    /* ---------------- pantalla según estado ---------------- */
    function pintar() {
        const e = ESTADOS[estado];
        if (!e) return;
        stateCard.dataset.estado = estado;
        $('tracking-icon').textContent = e.emoji;
        $('tracking-title').textContent = e.title;
        $('tracking-description').textContent = e.desc;
        timeline.hidden = estado === 'CANCELADO';
        $('sound-card').hidden = estado === 'ENTREGADO' || estado === 'CANCELADO';

        const idx = PASOS.indexOf(estado === 'ESPERA' ? 'PREPARANDO' : estado);
        document.querySelectorAll('#tracking-steps .step').forEach((li, i) => {
            li.classList.remove('done', 'now');
            const dot = li.querySelector('.dot');
            const paso = li.dataset.step;
            const hora = (paso === 'LISTO' && estado === 'ESPERA') ? '' : etapas[paso]?.hora; // sin hora hasta que despacho avise
            li.querySelector('.h').textContent = hora || '';
            li.querySelector('.sub').textContent = '';
            if (idx !== -1 && (i < idx || estado === 'ENTREGADO' && i === idx)) {
                li.classList.add('done'); dot.textContent = '✓';
            } else {
                dot.textContent = ESTADOS[paso].emoji;
            }
            if (i === idx && estado !== 'ENTREGADO') li.classList.add('now');
        });
        tick();
    }

    /* ---------------- sonido ---------------- */
    const enableBtn = $('enable-sound'), testBtn = $('test-sound'), statusEl = $('sound-status');
    const overlay = $('ring-overlay'), stopBtn = $('ring-stop');
    const originalTitle = document.title;
    let ctx = null, unlocked = false, ringing = false, ringTimer = null, titleTimer = null, wakeLock = null;
    let lastRung = (() => { try { return localStorage.getItem(storageKey); } catch (e) { return null; } })();
    const save = (v) => { try { localStorage.setItem(storageKey, v); } catch (e) {} };

    async function unlock() {
        const AC = window.AudioContext || window.webkitAudioContext;
        if (!AC) { statusEl.textContent = 'Tu navegador no permite sonido. Verás el aviso en pantalla.'; return false; }
        if (!ctx) ctx = new AC();
        try { await ctx.resume(); } catch (e) {}
        unlocked = ctx.state === 'running';
        if (unlocked) {
            enableBtn.textContent = '✓ Aviso sonoro activado';
            enableBtn.disabled = true;
            testBtn.hidden = false;
            statusEl.textContent = 'Listo. Mantén esta página abierta: sonará cuando tu pedido esté listo.';
        }
        return unlocked;
    }
    function tone(freq, start, dur) {
        const o = ctx.createOscillator(), g = ctx.createGain();
        o.type = 'triangle'; o.frequency.setValueAtTime(freq, start);
        g.gain.setValueAtTime(0.0001, start);
        g.gain.exponentialRampToValueAtTime(0.5, start + 0.03);
        g.gain.exponentialRampToValueAtTime(0.0001, start + dur);
        o.connect(g); g.connect(ctx.destination); o.start(start); o.stop(start + dur + 0.05);
    }
    function melody() {
        if (!ctx || ctx.state !== 'running') return;
        const t0 = ctx.currentTime + 0.05;
        [659.25, 783.99, 1046.5, 783.99, 659.25, 1046.5].forEach((f, i) => tone(f, t0 + i * 0.28, 0.42));
    }
    const vibrate = () => { try { navigator.vibrate && navigator.vibrate([300, 120, 300, 120, 600]); } catch (e) {} };

    function startRing() {
        if (ringing) return;
        ringing = true; overlay.hidden = false;
        titleTimer = setInterval(() => { document.title = document.title === originalTitle ? '🔔 ¡Tu pedido está listo!' : originalTitle; }, 900);
        const pulse = () => { if (ctx && ctx.state === 'suspended') ctx.resume().catch(() => {}); melody(); vibrate(); };
        pulse(); ringTimer = setInterval(pulse, 2200);
        setTimeout(() => clearInterval(ringTimer), 90000);
    }
    function stopRing() {
        ringing = false; clearInterval(ringTimer); clearInterval(titleTimer);
        document.title = originalTitle; overlay.hidden = true;
        try { navigator.vibrate && navigator.vibrate(0); } catch (e) {}
    }
    async function acquireWakeLock() {
        try {
            if ('wakeLock' in navigator && !wakeLock) {
                wakeLock = await navigator.wakeLock.request('screen');
                wakeLock.addEventListener('release', () => { wakeLock = null; });
            }
        } catch (e) {}
    }

    enableBtn.addEventListener('click', async () => {
        if (await unlock()) { melody(); acquireWakeLock(); }
        else statusEl.textContent = 'No se pudo activar el sonido. Revisa que el volumen no esté en silencio y vuelve a tocar.';
    });
    testBtn.addEventListener('click', () => { melody(); vibrate(); });
    stopBtn.addEventListener('click', stopRing);
    ['pointerdown', 'touchstart', 'keydown'].forEach((n) => document.addEventListener(n, () => {
        if (!unlocked) unlock().then(() => { if (unlocked) { acquireWakeLock(); if (ringing) melody(); } });
    }, { passive: true }));

    /* ---------------- consulta al servidor ---------------- */
    async function consultar() {
        try {
            const r = await fetch(endpoint, { cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const d = await r.json();

            if (d.ahora) offset = new Date(d.ahora).getTime() - Date.now();
            if (d.fecha_pedido) fechaPedido = d.fecha_pedido;
            if (d.espera_estimada_seg) esperaEstimada = d.espera_estimada_seg;
            etapas = d.etapas || {};

            const cambio = d.estado !== estado;
            estado = (d.estado === 'LISTO' && !d.fecha_notificacion_cliente) ? 'ESPERA' : d.estado;
            pintar();
            if (cambio) { /* animación ya incluida en el CSS */ }

            // Suena una vez por cada aviso del despacho (si vuelven a avisar, suena de nuevo).
            if (d.estado === 'LISTO' && d.fecha_notificacion_cliente && d.fecha_notificacion_cliente !== lastRung) {
                lastRung = d.fecha_notificacion_cliente; save(lastRung); startRing();
            }
            if (d.estado === 'ENTREGADO' || d.estado === 'CANCELADO') stopRing();
        } catch (e) { /* sin conexión: reintenta */ }
    }
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') { if (unlocked) acquireWakeLock(); consultar(); }
    });

    /* ---------------- push opcional ---------------- */
    const pushBtn = $('enable-push'), pushStatus = $('push-status');
    function b64(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const raw = window.atob((base64String + padding).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
    }
    pushBtn.addEventListener('click', async () => {
        pushBtn.disabled = true; pushStatus.textContent = 'Activando notificaciones...';
        try {
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) throw new Error('Tu navegador no admite notificaciones push.');
            if (!vapidPublicKey) throw new Error('Las notificaciones del navegador no están configuradas en este servidor.');
            if ((await Notification.requestPermission()) !== 'granted') throw new Error('No concediste permiso para recibir notificaciones.');
            const reg = await navigator.serviceWorker.register('/sw.js');
            let sub = await reg.pushManager.getSubscription();
            if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(vapidPublicKey) });
            const resp = await fetch(subscriptionEndpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify(sub.toJSON()),
            });
            const res = await resp.json();
            if (!resp.ok) throw new Error(res.message || 'No se pudo guardar la suscripción.');
            pushStatus.textContent = '¡Notificaciones activadas!';
        } catch (e) { pushStatus.textContent = e.message; }
        finally { pushBtn.disabled = false; }
    });

    pintar();
    consultar();
    setInterval(consultar, 3000);
    setInterval(tick, 1000);
})();
</script>
</body>
</html>
