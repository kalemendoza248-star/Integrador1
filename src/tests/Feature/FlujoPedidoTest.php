<?php

namespace Tests\Feature;

use App\Models\Notificacione;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\CreaEscenarioBuzzer;
use Tests\TestCase;

/** Recorre el negocio completo: ticket en caja → cocina → listo → despacho avisa → cliente → entrega. */
class FlujoPedidoTest extends TestCase
{
    use DatabaseTransactions;
    use CreaEscenarioBuzzer;

    public function test_flujo_completo_de_un_pedido(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $caja = $this->crearUsuario('CAJA', $restaurante, $local);
        $cocina = $this->crearUsuario('COCINA', $restaurante, $local);
        $despacho = $this->crearUsuario('DESPACHO', $restaurante, $local);

        // 1. El cajero registra el pedido: el ticket es automático y empieza en 1.
        $this->actingAs($caja)->post('/caja', ['tipo' => 'PRESENCIAL', 'items' => $this->itemsDePrueba()])
            ->assertRedirect();
        $pedido = Pedido::where('local_id', $local->id)->where('codigo_pedido', '1')->firstOrFail();
        $this->assertSame('REGISTRADO', $pedido->estado);
        $this->assertNotEmpty($pedido->seguimiento_token);
        $this->assertEquals(25.0, (float) $pedido->total);

        // 2. Cocina inicia la preparación y la termina.
        $this->actingAs($cocina)->patch("/cocina/{$pedido->id}/estado", ['estado' => 'PREPARANDO'])->assertRedirect();
        $this->patch("/cocina/{$pedido->id}/estado", ['estado' => 'LISTO'])->assertRedirect();
        $this->assertSame('LISTO', $pedido->fresh()->estado);

        // 3. El cliente (sin ingresar datos) ve su pedido y todavía no hay aviso.
        // Cocina marcó "Listo": el cliente NO recibe aviso todavía (solo cuando despacho notifica).
        $this->get("/mi-pedido/{$pedido->seguimiento_token}")->assertOk()
            ->assertSee('data-estado="ESPERA"', false)
            ->assertSee('Despacho te avisará con un sonido')
            ->assertSee('Activar aviso sonoro')
            ->assertDontSee('name="telefono"', false);
        $this->getJson("/mi-pedido/{$pedido->seguimiento_token}/estado")
            ->assertOk()->assertJson(['estado' => 'LISTO', 'fecha_notificacion_cliente' => null]);

        // 4. Despacho notifica: el JSON que consulta el celular ahora trae la marca que dispara el sonido.
        $this->actingAs($despacho)->post("/despacho/{$pedido->id}/notificar")->assertRedirect('/despacho');
        $this->get("/mi-pedido/{$pedido->seguimiento_token}")->assertOk()->assertSee('data-estado="LISTO"', false);
        $json = $this->getJson("/mi-pedido/{$pedido->seguimiento_token}/estado")->assertOk()->json();
        $this->assertSame('LISTO', $json['estado']);
        $this->assertNotNull($json['fecha_notificacion_cliente']);
        $this->assertSame(1, Notificacione::where('pedido_id', $pedido->id)->where('tipo', 'SONIDO')->count());

        // 5. Despacho entrega.
        $this->patch("/despacho/{$pedido->id}/estado", ['estado' => 'ENTREGADO'])->assertRedirect('/despacho');
        $this->assertSame('ENTREGADO', $pedido->fresh()->estado);
        $this->getJson("/mi-pedido/{$pedido->seguimiento_token}/estado")->assertJson(['estado' => 'ENTREGADO']);
    }

    public function test_ticket_automatico_sube_por_local_y_reinicia_cada_dia(): void
    {
        [$restauranteA, $localA] = $this->crearRestauranteConLocal('A');
        [$restauranteB, $localB] = $this->crearRestauranteConLocal('B');
        $cajaA = $this->crearUsuario('CAJA', $restauranteA, $localA);
        $cajaB = $this->crearUsuario('CAJA', $restauranteB, $localB);
        $payload = ['tipo' => 'PRESENCIAL', 'items' => $this->itemsDePrueba()];

        \Carbon\Carbon::setTestNow(now()->setTime(12, 0));
        $this->actingAs($cajaA)->post('/caja', $payload)->assertRedirect();
        $this->actingAs($cajaA)->post('/caja', $payload)->assertRedirect();
        $this->actingAs($cajaB)->post('/caja', $payload)->assertRedirect();   // otro local: empieza en 1

        $this->assertSame(['1', '2'], Pedido::where('local_id', $localA->id)->orderBy('id')->pluck('codigo_pedido')->all());
        $this->assertSame(['1'], Pedido::where('local_id', $localB->id)->pluck('codigo_pedido')->all());

        // Al día siguiente vuelve a empezar en 1 (el ticket 1 de ayer no choca con el de hoy).
        \Carbon\Carbon::setTestNow(now()->addDay());
        $this->actingAs($cajaA)->post('/caja', $payload)->assertRedirect();
        $this->assertSame(2, Pedido::where('local_id', $localA->id)->where('codigo_pedido', '1')->count());
        $this->assertSame(1, Pedido::where('local_id', $localA->id)->whereDate('fecha_operativa', now()->toDateString())->count());

        \Carbon\Carbon::setTestNow();
    }

    public function test_caja_acepta_items_con_productoDesc_de_la_api_pos(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $caja = $this->crearUsuario('CAJA', $restaurante, $local);

        $this->actingAs($caja)->post('/caja', [
            'tipo' => 'PARA_LLEVAR',
            'items' => [['productoDesc' => 'Pollo', 'cantidad' => 1, 'precio_unitario' => 20]],
        ])->assertRedirect();

        $this->assertDatabaseHas('detalle_pedidos', ['detalleProducto' => 'Pollo']);
    }
}
