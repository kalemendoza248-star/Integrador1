<?php

namespace Tests\Feature;

use App\Models\HistorialEstado;
use App\Models\Locale;
use App\Models\Pedido;
use App\Models\Restaurante;
use App\Models\Trabajadore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CajaDetalleModalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_caja_form_uses_backend_generated_qr_url_instead_of_qrserver(): void
    {
        $trabajador = new class {
            public $local;
            public $puesto = 'Caja';
            public $rol = 'CAJA';

            public function __construct()
            {
                $this->local = (object) ['nombre' => 'Local Test'];
            }
        };

        $html = view('caja.form', [
            'pedidos' => collect(),
            'metricas' => [
                'total' => 0,
                'ventas' => 0.0,
                'en_proceso' => 0,
                'estados' => [
                    'REGISTRADO' => 0,
                    'PREPARANDO' => 0,
                    'LISTO' => 0,
                    'ENTREGADO' => 0,
                    'CANCELADO' => 0,
                ],
            ],
            'trabajador' => $trabajador,
            'siguienteTicket' => 1,
            'estado' => null,
        ])->render();

        $this->assertStringContainsString('this.qrData.qr_url', $html);
        $this->assertStringNotContainsString('api.qrserver.com', $html);
    }

    public function test_caja_detail_endpoint_returns_order_data_and_qr(): void
    {
        $user = User::factory()->create();
        $restaurante = Restaurante::create([
            'nombre' => 'Restaurante Test',
            'estado' => 'ACTIVO',
            'plan' => 'BASICO',
        ]);
        $local = Locale::create([
            'restaurante_id' => $restaurante->id,
            'nombre' => 'Local Test',
            'estado' => 'ACTIVO',
        ]);
        $trabajador = Trabajadore::create([
            'user_id' => $user->id,
            'restaurante_id' => $restaurante->id,
            'local_id' => $local->id,
            'rol' => 'CAJA',
            'puesto' => 'Caja',
            'activo' => true,
        ]);
        $pedido = Pedido::create([
            'local_id' => $local->id,
            'cliente_id' => null,
            'trabajador_caja_id' => $trabajador->id,
            'codigo_pedido' => 'PO-TEST-001',
            'codigo_qr' => '10-PO-TEST-001',
            'tipo' => 'PRESENCIAL',
            'estado' => 'REGISTRADO',
            'fecha_pedido' => now(),
            'total' => 25.00,
        ]);
        HistorialEstado::create([
            'pedido_id' => $pedido->id,
            'trabajador_id' => $trabajador->id,
            'estado_nuevo' => 'REGISTRADO',
            'fecha_cambio' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/caja/' . $pedido->id . '/detalle');

        $response->assertOk();
        $response->assertJsonPath('codigo_qr', '10-PO-TEST-001');
        $response->assertJsonPath('estado', 'REGISTRADO');
    }

    public function test_qr_tracking_url_uses_request_host_instead_of_localhost(): void
    {
        config(['app.url' => 'http://localhost']);

        $user = User::factory()->create();
        $restaurante = Restaurante::create([
            'nombre' => 'Restaurante Test',
            'estado' => 'ACTIVO',
            'plan' => 'BASICO',
        ]);
        $local = Locale::create([
            'restaurante_id' => $restaurante->id,
            'nombre' => 'Local Test',
            'estado' => 'ACTIVO',
        ]);
        $trabajador = Trabajadore::create([
            'user_id' => $user->id,
            'restaurante_id' => $restaurante->id,
            'local_id' => $local->id,
            'rol' => 'CAJA',
            'puesto' => 'Caja',
            'activo' => true,
        ]);

        $response = $this
            ->withHeader('Accept', 'application/json')
            ->actingAs($user)
            ->post('http://192.168.1.18:8282/caja', [
                'tipo' => 'PRESENCIAL',
                'items' => [
                    ['productoDesc' => 'Pollo', 'cantidad' => 1, 'precio_unitario' => 25],
                ],
            ]);

        $response->assertOk();
        $seguimientoUrl = $response->json('seguimiento_url');
        $this->assertStringContainsString('192.168.1.18:8282', $seguimientoUrl);
        $this->assertStringNotContainsString('localhost', $seguimientoUrl);
    }
}
