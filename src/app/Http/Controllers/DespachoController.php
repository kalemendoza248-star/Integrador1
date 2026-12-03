<?php

namespace App\Http\Controllers;

use App\Models\HistorialEstado;
use App\Models\Notificacione;
use App\Models\Pedido;
use App\Models\PushSubscription;
use App\Support\EstadoAccesoPedido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

class DespachoController extends Controller
{
    public function index()
    {
        $trabajador = Auth::user()?->trabajador;
        abort_unless($trabajador && $trabajador->activo, 403);
        abort_unless(in_array('ENTREGADO', EstadoAccesoPedido::permisosPorPerfil($trabajador->rol, 'despacho'), true), 403);

        $pedidos = Pedido::query()
            ->enAlcanceDe($trabajador)
            ->with(['cliente', 'detalle_pedidos'])
            ->whereDate('fecha_operativa', '>=', today()->subDay())
            ->where(fn($query) => $query
                ->whereIn('estado', ['REGISTRADO', 'PREPARANDO', 'LISTO'])
                ->orWhere(fn($query) => $query
                    ->where('estado', 'ENTREGADO')
                    ->whereHas('historial_estados', fn($query) => $query
                        ->where('estado_nuevo', 'ENTREGADO')
                        ->whereDate('fecha_cambio', today()))))
            ->orderBy('fecha_pedido')
            ->get();

        return view('despacho.index', [
            'pendientes' => $pedidos->whereIn('estado', ['REGISTRADO', 'PREPARANDO', 'LISTO']),
            'entregados' => $pedidos->where('estado', 'ENTREGADO'),
            'trabajador' => $trabajador,
        ]);
    }

    /**
     * Avisa al cliente que su pedido está listo.
     *
     * El aviso principal es el de la página de seguimiento del cliente: al guardar
     * `fecha_notificacion_cliente`, esa página (que consulta el estado cada pocos segundos)
     * hace sonar el celular. Si además hay una suscripción Web Push, se envía como respaldo.
     * Se puede volver a avisar si el cliente no escuchó.
     */
    public function notificarCliente(Request $request, Pedido $pedido)
    {
        $trabajador = $request->user()?->trabajador;

        abort_unless($trabajador && $trabajador->activo, 403);
        abort_unless(
            in_array('ENTREGADO', EstadoAccesoPedido::permisosPorPerfil($trabajador->rol, 'despacho'), true),
            403
        );
        abort_unless(
            Pedido::query()->enAlcanceDe($trabajador)->whereKey($pedido->id)->exists(),
            403
        );

        $yaNotificado = DB::transaction(function () use ($pedido) {
            $pedido = Pedido::query()->lockForUpdate()->findOrFail($pedido->id);

            abort_unless(
                $pedido->estado === 'LISTO',
                422,
                'Solo se puede notificar un pedido que esté listo.'
            );

            $yaNotificado = $pedido->fecha_notificacion_cliente !== null;

            $pedido->update(['fecha_notificacion_cliente' => now()]);

            Notificacione::create([
                'pedido_id' => $pedido->id,
                'cliente_id' => $pedido->cliente_id,
                'tipo' => 'SONIDO',
                'mensaje' => "Aviso sonoro: pedido {$pedido->codigo_pedido} listo para recoger",
                'estado' => 'ENVIADA',
            ]);

            return $yaNotificado;
        });

        $pedido->refresh();
        $push = $this->enviarPush($pedido);

        $mensaje = ($yaNotificado ? 'Se volvió a avisar al cliente.' : 'Cliente notificado.')
            . ' Sonará en su celular si tiene abierta la página de seguimiento.';

        if ($push > 0) {
            $mensaje .= " También se envió una notificación push a {$push} dispositivo(s).";
        }

        return to_route('despacho.index')->with('status', $mensaje);
    }

    public function cambiarEstado(Request $request, Pedido $pedido)
    {
        $data = $request->validate([
            'estado' => ['required', Rule::in(['ENTREGADO'])],
        ]);

        $trabajador = $request->user()?->trabajador;
        abort_unless($trabajador && $trabajador->activo, 403);
        abort_unless(in_array($data['estado'], EstadoAccesoPedido::permisosPorPerfil($trabajador->rol, 'despacho'), true), 403);

        abort_unless(Pedido::query()->enAlcanceDe($trabajador)->whereKey($pedido->id)->exists(), 403);

        DB::transaction(function () use ($pedido, $data, $trabajador) {
            $pedido = Pedido::query()->lockForUpdate()->findOrFail($pedido->id);
            abort_unless(
                $pedido->estado === 'LISTO',
                422,
                'Solo se puede entregar un pedido que esté listo.'
            );

            $estadoAnterior = $pedido->estado;
            $pedido->update(['estado' => $data['estado']]);

            HistorialEstado::create([
                'pedido_id' => $pedido->id,
                'trabajador_id' => $trabajador->id,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $data['estado'],
                'fecha_cambio' => now(),
            ]);

            Notificacione::create([
                'pedido_id' => $pedido->id,
                'cliente_id' => $pedido->cliente_id,
                'tipo' => 'VISUAL',
                'mensaje' => "Pedido {$pedido->codigo_pedido} ahora está {$data['estado']}",
                'estado' => 'ENVIADA',
            ]);
        });

        return to_route('despacho.index')->with('status', 'Pedido marcado como entregado.');
    }

    /**
     * Respaldo opcional: Web Push a los navegadores que activaron notificaciones.
     * Nunca debe romper el flujo: cualquier falla se registra y se devuelve 0.
     */
    private function enviarPush(Pedido $pedido): int
    {
        $vapid = config('services.vapid');

        if (! ($vapid['public_key'] ?? null) || ! ($vapid['private_key'] ?? null) || ! ($vapid['subject'] ?? null)) {
            return 0;
        }

        try {
            $suscripciones = PushSubscription::query()
                ->where('pedido_id', $pedido->id)
                ->where('active', true)
                ->get();

            if ($suscripciones->isEmpty()) {
                return 0;
            }

            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => $vapid['subject'],
                    'publicKey' => $vapid['public_key'],
                    'privateKey' => $vapid['private_key'],
                ],
            ], [], 5);

            $payload = json_encode([
                'title' => '¡Tu pedido está listo!',
                'body' => "El pedido {$pedido->codigo_pedido} está listo para recoger.",
                'url' => route('pedidos.seguimiento', $pedido->seguimiento_token),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            foreach ($suscripciones as $suscripcion) {
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $suscripcion->endpoint,
                        'keys' => [
                            'p256dh' => $suscripcion->public_key,
                            'auth' => $suscripcion->auth_token,
                        ],
                    ]),
                    $payload
                );
            }

            $enviados = 0;

            foreach ($webPush->flush() as $reporte) {
                if ($reporte->isSubscriptionExpired()) {
                    $suscripciones->firstWhere('endpoint', $reporte->getEndpoint())?->update(['active' => false]);
                }

                if ($reporte->isSuccess()) {
                    $enviados++;
                }
            }

            Notificacione::create([
                'pedido_id' => $pedido->id,
                'cliente_id' => $pedido->cliente_id,
                'tipo' => 'PUSH',
                'mensaje' => $enviados > 0
                    ? "Push enviado a {$enviados} dispositivo(s)"
                    : 'No se pudo enviar la notificación push',
                'estado' => $enviados > 0 ? 'ENVIADA' : 'FALLIDA',
            ]);

            return $enviados;
        } catch (Throwable $e) {
            Log::warning('Fallo el envío Web Push del pedido ' . $pedido->id . ': ' . $e->getMessage());

            return 0;
        }
    }
}
