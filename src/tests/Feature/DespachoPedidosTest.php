<?php

namespace Tests\Feature;

use App\Models\Pedido;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\CreaEscenarioBuzzer;
use Tests\TestCase;

class DespachoPedidosTest extends TestCase
{
    use DatabaseTransactions;
    use CreaEscenarioBuzzer;

    public function test_despacho_muestra_pendientes_por_antiguedad(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $user = $this->crearUsuario('DESPACHO', $restaurante, $local);

        $this->crearPedido($local->id, 'OLD', 'REGISTRADO', now()->subMinutes(20));
        $this->crearPedido($local->id, 'READY', 'LISTO', now()->subMinutes(10));

        $this->actingAs($user)->get('/despacho')
            ->assertOk()
            ->assertSeeInOrder(['#OLD', '#READY'])
            ->assertSee('Notificar al cliente');
    }

    public function test_solo_se_puede_entregar_un_pedido_listo(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $user = $this->crearUsuario('DESPACHO', $restaurante, $local);

        $enCocina = $this->crearPedido($local->id, 'COC', 'PREPARANDO', now());
        $listo = $this->crearPedido($local->id, 'LIS', 'LISTO', now());

        $this->actingAs($user)->patch("/despacho/{$enCocina->id}/estado", ['estado' => 'ENTREGADO'])->assertStatus(422);
        $this->assertDatabaseHas('pedidos', ['id' => $enCocina->id, 'estado' => 'PREPARANDO']);

        // Se puede entregar aunque el cliente no haya activado ninguna notificación.
        $this->patch("/despacho/{$listo->id}/estado", ['estado' => 'ENTREGADO'])->assertRedirect('/despacho');

        $this->assertDatabaseHas('pedidos', ['id' => $listo->id, 'estado' => 'ENTREGADO']);
        $this->assertDatabaseHas('historial_estados', [
            'pedido_id' => $listo->id,
            'estado_anterior' => 'LISTO',
            'estado_nuevo' => 'ENTREGADO',
        ]);
    }

    public function test_notificar_marca_el_aviso_y_se_puede_repetir(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $user = $this->crearUsuario('DESPACHO', $restaurante, $local);
        $pedido = $this->crearPedido($local->id, 'N1', 'LISTO', now());

        $this->actingAs($user)->post("/despacho/{$pedido->id}/notificar")
            ->assertRedirect('/despacho')
            ->assertSessionHas('status');

        $primera = $pedido->fresh()->fecha_notificacion_cliente;
        $this->assertNotNull($primera);
        $this->assertDatabaseHas('notificaciones', ['pedido_id' => $pedido->id, 'tipo' => 'SONIDO', 'estado' => 'ENVIADA']);

        $this->travel(5)->seconds();
        $this->post("/despacho/{$pedido->id}/notificar")->assertRedirect('/despacho');

        $this->assertTrue($pedido->fresh()->fecha_notificacion_cliente->gt($primera), 'Volver a avisar debe cambiar la marca para que el celular suene otra vez.');
        $this->assertSame(2, \App\Models\Notificacione::where('pedido_id', $pedido->id)->where('tipo', 'SONIDO')->count());
    }

    public function test_no_se_notifica_un_pedido_que_no_esta_listo(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $user = $this->crearUsuario('DESPACHO', $restaurante, $local);
        $pedido = $this->crearPedido($local->id, 'N2', 'PREPARANDO', now());

        $this->actingAs($user)->post("/despacho/{$pedido->id}/notificar")->assertStatus(422);
        $this->assertNull($pedido->fresh()->fecha_notificacion_cliente);
    }

    public function test_despacho_de_otro_local_no_puede_notificar(): void
    {
        [$restauranteA, $localA] = $this->crearRestauranteConLocal('A');
        [$restauranteB, $localB] = $this->crearRestauranteConLocal('B');
        $userB = $this->crearUsuario('DESPACHO', $restauranteB, $localB);
        $pedidoA = $this->crearPedido($localA->id, 'A1', 'LISTO', now());

        $this->actingAs($userB)->post("/despacho/{$pedidoA->id}/notificar")->assertForbidden();
    }

    private function crearPedido(int $localId, string $codigo, string $estado, $fecha): Pedido
    {
        return Pedido::create([
            'local_id' => $localId,
            'cliente_id' => null,
            'trabajador_caja_id' => null,
            'codigo_pedido' => $codigo,
            'codigo_qr' => 'TEST-' . $codigo,
            'seguimiento_token' => 'tok-' . $codigo . '-' . str()->random(10),
            'tipo' => 'PRESENCIAL',
            'estado' => $estado,
            'fecha_pedido' => $fecha,
            'total' => 10,
        ]);
    }
}
