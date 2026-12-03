<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\HistorialEstado;
use App\Models\Pedido;
use App\Models\PushSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PedidoSeguimientoController extends Controller
{
    public function show(string $token)
    {
        $pedido = Pedido::with(['locale:id,nombre,direccion', 'detalle_pedidos'])
            ->where('seguimiento_token', $token)
            ->firstOrFail();

        return view('pedidos.seguimiento', compact('pedido'));
    }

    // Consulta el estado y los tiempos del pedido.
    public function estado(string $token)
    {
        $pedido = Pedido::where('seguimiento_token', $token)
            ->firstOrFail();

        // Hora a la que el pedido entró en cada etapa (para el reloj y la línea de tiempo del cliente).
        $etapas = [];
        foreach (HistorialEstado::where('pedido_id', $pedido->id)->orderBy('fecha_cambio')->get(['estado_nuevo', 'fecha_cambio']) as $h) {
            $etapas[$h->estado_nuevo] ??= ['iso' => $h->fecha_cambio->toISOString(), 'hora' => $h->fecha_cambio->format('H:i')];
        }
        $etapas['REGISTRADO'] ??= ['iso' => $pedido->fecha_pedido?->toISOString(), 'hora' => $pedido->fecha_pedido?->format('H:i')];

        return response()->json([
            'estado' => $pedido->estado,
            'actualizado' => $pedido->updated_at?->toISOString(),
            'ahora' => now()->toISOString(),
            'fecha_pedido' => $pedido->fecha_pedido?->toISOString(),
            'fecha_notificacion_cliente' => $pedido->fecha_notificacion_cliente?->toISOString(),
            'etapas' => $etapas,
            'espera_estimada_seg' => $this->esperaEstimada($pedido),
        ]);
    }

    /**
     * Cuánto suele tardar un pedido en estar listo en este local (últimos 14 días),
     * o el estimado configurado si todavía hay pocos datos.
     */
    private function esperaEstimada(Pedido $pedido): int
    {
        $filas = DB::table('pedidos as p')
            ->join('historial_estados as h', function ($j) {
                $j->on('h.pedido_id', '=', 'p.id')->where('h.estado_nuevo', 'LISTO');
            })
            ->where('p.local_id', $pedido->local_id)
            ->whereNull('p.deleted_at')
            ->where('p.fecha_pedido', '>=', now()->subDays(14))
            ->selectRaw('TIMESTAMPDIFF(SECOND, p.fecha_pedido, h.fecha_cambio) AS seg')
            ->limit(500)->pluck('seg')->filter(fn($s) => $s > 0 && $s < 7200);

        if ($filas->count() >= 5) {
            return (int) round($filas->avg());
        }

        return (int) (($pedido->tiempo_preparacion_estimado ?: 20) * 60);
    }

    public function asociarCliente(Request $request, string $token)
    {
        $pedido = Pedido::where('seguimiento_token', $token)->firstOrFail();

        // Si el pedido ya tiene cliente, no hacemos nada (simplicidad).
        if ($pedido->cliente_id) {
            return redirect()->route('pedidos.seguimiento', $token)
                ->with('status', 'Este pedido ya tiene un cliente asociado.');
        }

        $data = $request->validate([
            'nombre'   => 'nullable|string|max:100',
            'telefono' => 'nullable|string|max:20|unique:clientes,telefono',
            'email'    => 'nullable|email|max:100|unique:clientes,email',
            'preferencias_notificacion'   => 'nullable|array',
            'preferencias_notificacion.*' => 'in:SONIDO,VIBRACION,VISUAL,PUSH',
        ]);

        // La creación es mínima. Si no hay email, lo dejamos null.
        $cliente = Cliente::create([
            'nombre'   => $data['nombre'] ?? null,
            'telefono' => $data['telefono'] ?? null,
            'email'    => $data['email'] ?? null,
            'preferencias_notificacion' => $data['preferencias_notificacion'] ?? [],
        ]);

        $pedido->update(['cliente_id' => $cliente->id]);

        return redirect()->route('pedidos.seguimiento', $token)
            ->with('status', 'Datos asociados correctamente.');
    }
    /**
     * Registra o actualiza la suscripción Web Push del navegador
     * y la vincula al pedido identificado mediante su QR.
     */
    public function registrarSuscripcion(Request $request, string $token)
    {
        $pedido = Pedido::where('seguimiento_token', $token)
            ->firstOrFail();

        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        $endpointHash = hash('sha256', $data['endpoint']);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'pedido_id' => $pedido->id,
                'endpoint' => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'active' => true,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Notificaciones activadas correctamente.',
        ]);
    }
}
