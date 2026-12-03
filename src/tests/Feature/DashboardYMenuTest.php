<?php

namespace Tests\Feature;

use App\Models\HistorialEstado;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\CreaEscenarioBuzzer;
use Tests\TestCase;

class DashboardYMenuTest extends TestCase
{
    use DatabaseTransactions;
    use CreaEscenarioBuzzer;

    public function test_dashboard_calcula_metricas_del_local(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $gerente = $this->crearUsuario('GERENTE', $restaurante, $local);

        $inicio = now()->subMinutes(30);
        $entregado = Pedido::create([
            'local_id' => $local->id, 'codigo_pedido' => 'M1', 'codigo_qr' => 'x-M1', 'seguimiento_token' => 'tok-m1',
            'tipo' => 'PRESENCIAL', 'estado' => 'ENTREGADO', 'fecha_pedido' => $inicio, 'total' => 40,
            'fecha_notificacion_cliente' => $inicio->copy()->addMinutes(12),
        ]);
        HistorialEstado::create(['pedido_id' => $entregado->id, 'estado_anterior' => 'REGISTRADO', 'estado_nuevo' => 'PREPARANDO', 'fecha_cambio' => $inicio->copy()->addMinutes(4)]);
        HistorialEstado::create(['pedido_id' => $entregado->id, 'estado_anterior' => 'PREPARANDO', 'estado_nuevo' => 'LISTO', 'fecha_cambio' => $inicio->copy()->addMinutes(10)]);
        HistorialEstado::create(['pedido_id' => $entregado->id, 'estado_anterior' => 'LISTO', 'estado_nuevo' => 'ENTREGADO', 'fecha_cambio' => $inicio->copy()->addMinutes(15)]);
        Pedido::create(['local_id' => $local->id, 'codigo_pedido' => 'M2', 'codigo_qr' => 'x-M2', 'seguimiento_token' => 'tok-m2',
            'tipo' => 'PRESENCIAL', 'estado' => 'PREPARANDO', 'fecha_pedido' => now(), 'total' => 10]);
        Pedido::create(['local_id' => $local->id, 'codigo_pedido' => 'M3', 'codigo_qr' => 'x-M3', 'seguimiento_token' => 'tok-m3',
            'tipo' => 'PRESENCIAL', 'estado' => 'CANCELADO', 'fecha_pedido' => now(), 'total' => 99]);

        // El gerente entra directo al detalle de SU local.
        $this->actingAs($gerente)->get('/dashboard')->assertRedirect(route('dashboard.local', ['local' => $local->id, 'rango' => 'hoy']));

        $response = $this->actingAs($gerente)->get("/dashboard/local/{$local->id}")->assertOk();

        $response->assertSee('S/ 50.00')   // ventas: 40 + 10, sin el cancelado
            ->assertSee('4 min')           // espera hasta que cocina recibe
            ->assertSee('6 min')           // en cocina
            ->assertSee('15 min');         // ciclo completo
        $this->actingAs($gerente)->get("/dashboard/local/{$local->id}?rango=30")->assertOk();
        $this->actingAs($gerente)->get("/dashboard/local/{$local->id}?rango=cualquiera")->assertOk();
    }

    public function test_dashboard_muestra_el_historial_de_cada_trabajador(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $gerente = $this->crearUsuario('GERENTE', $restaurante, $local);
        $caja = $this->crearUsuario('CAJA', $restaurante, $local);
        $cocina = $this->crearUsuario('COCINA', $restaurante, $local);

        $this->actingAs($caja)->post('/caja', ['tipo' => 'PRESENCIAL', 'items' => $this->itemsDePrueba()])->assertRedirect();
        $pedido = Pedido::where('local_id', $local->id)->firstOrFail();
        $this->actingAs($cocina)->patch("/cocina/{$pedido->id}/estado", ['estado' => 'PREPARANDO']);
        $this->patch("/cocina/{$pedido->id}/estado", ['estado' => 'LISTO']);

        $this->actingAs($gerente)->get("/dashboard/local/{$local->id}")->assertOk()
            ->assertSee('Historial del personal')
            ->assertSee($caja->name)
            ->assertSee($cocina->name)
            ->assertSee('Recibió el pedido')
            ->assertSee('Lo dejó listo');
    }

    public function test_dashboard_permite_ver_otro_dia_sin_mezclar_con_hoy(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $gerente = $this->crearUsuario('GERENTE', $restaurante, $local);
        $ayer = now()->subDay()->setTime(13, 0);

        Pedido::create(['local_id' => $local->id, 'codigo_pedido' => '1', 'codigo_qr' => 'x-A1', 'seguimiento_token' => 'tok-a1',
            'tipo' => 'PRESENCIAL', 'estado' => 'ENTREGADO', 'fecha_pedido' => $ayer, 'total' => 111]);
        Pedido::create(['local_id' => $local->id, 'codigo_pedido' => '1', 'codigo_qr' => 'x-H1', 'seguimiento_token' => 'tok-h1',
            'tipo' => 'PRESENCIAL', 'estado' => 'ENTREGADO', 'fecha_pedido' => now(), 'total' => 222]);

        $url = "/dashboard/local/{$local->id}";
        $this->actingAs($gerente)->get($url)->assertOk()->assertSee('S/ 222.00')->assertDontSee('S/ 111.00');
        $this->actingAs($gerente)->get("{$url}?rango=dia&fecha=" . $ayer->toDateString())->assertOk()
            ->assertSee('S/ 111.00')->assertDontSee('S/ 222.00')->assertSee('(ayer)');
        // fecha futura o inválida: vuelve a "hoy" sin error
        $this->actingAs($gerente)->get("{$url}?rango=dia&fecha=" . now()->addDays(3)->toDateString())->assertOk()->assertSee('S/ 222.00');
        $this->actingAs($gerente)->get("{$url}?rango=dia&fecha=basura")->assertOk();
    }

    public function test_super_admin_va_de_empresa_a_sus_locales_y_a_su_personal(): void
    {
        [$restauranteA, $localA] = $this->crearRestauranteConLocal('A');
        [, $localB] = $this->crearRestauranteConLocal('B');
        $super = $this->crearUsuario('SUPER_ADMIN');
        $cajaA = $this->crearUsuario('CAJA', $restauranteA, $localA);

        $this->actingAs($super)->get('/restaurantes')->assertOk()->assertSee('Ver locales (1)');
        $this->actingAs($super)->get('/locales?restaurante_id=' . $restauranteA->id)->assertOk()
            ->assertSee('Locales de Empresa A')->assertSee('Local A')->assertDontSee('Local B');
        $this->actingAs($super)->get('/trabajadores?local_id=' . $localA->id)->assertOk()
            ->assertSee('Personal de Local A')->assertSee($cajaA->name);
        $this->actingAs($super)->get('/trabajadores/create?local_id=' . $localA->id)->assertOk();
        $this->actingAs($super)->get('/dashboard')->assertOk()->assertDontSee('>Trabajadores<', false);
    }

    public function test_los_locales_nuevos_reciben_codigo_y_el_token_no_se_muestra_abierto(): void
    {
        [$restaurante] = $this->crearRestauranteConLocal();
        $super = $this->crearUsuario('SUPER_ADMIN');

        $this->actingAs($super)->post('/locales', ['restaurante_id' => $restaurante->id, 'nombre' => 'Local Nuevo', 'estado' => 'ACTIVO'])->assertRedirect();
        $local = \App\Models\Locale::where('nombre', 'Local Nuevo')->firstOrFail();

        $this->assertSame('LOC-' . str_pad((string) $local->id, 3, '0', STR_PAD_LEFT), $local->codigo);
        $this->actingAs($super)->get('/locales?restaurante_id=' . $restaurante->id)->assertOk()
            ->assertSee($local->codigo)->assertSee('Token POS (mostrar)');
    }

    public function test_dashboard_sin_pedidos_no_falla(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();

        $admin = $this->crearUsuario('ADMIN', $restaurante, $local);

        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('dashboard.empresa', ['restaurante' => $restaurante->id, 'rango' => 'hoy']));
        $this->actingAs($admin)->get("/dashboard/empresa/{$restaurante->id}")->assertOk();
        $this->actingAs($admin)->get("/dashboard/local/{$local->id}")->assertOk()->assertSee('Aún no hay pedidos');
    }

    public function test_el_gerente_no_ve_pedidos_de_otro_local(): void
    {
        [$restauranteA, $localA] = $this->crearRestauranteConLocal('A');
        [$restauranteB, $localB] = $this->crearRestauranteConLocal('B');
        Pedido::create(['local_id' => $localB->id, 'codigo_pedido' => 'Z1', 'codigo_qr' => 'x-Z1', 'seguimiento_token' => 'tok-z1',
            'tipo' => 'PRESENCIAL', 'estado' => 'ENTREGADO', 'fecha_pedido' => now(), 'total' => 777]);

        $gerente = $this->crearUsuario('GERENTE', $restauranteA, $localA);

        $this->actingAs($gerente)->get("/dashboard/local/{$localA->id}")->assertOk()->assertDontSee('777.00');
        $this->actingAs($gerente)->get("/dashboard/local/{$localB->id}")->assertForbidden();
        $this->actingAs($gerente)->get("/dashboard/empresa/{$restauranteA->id}")->assertForbidden();
    }

    public function test_super_admin_navega_empresas_y_locales_pero_admin_no_ve_otras_empresas(): void
    {
        [$restauranteA, $localA] = $this->crearRestauranteConLocal('A');
        [$restauranteB] = $this->crearRestauranteConLocal('B');

        $super = $this->crearUsuario('SUPER_ADMIN');
        $this->actingAs($super)->get('/dashboard')->assertOk()->assertSee('Empresa A')->assertSee('Empresa B');
        $this->actingAs($super)->get("/dashboard/empresa/{$restauranteA->id}")->assertOk()->assertSee('Local A');
        $this->actingAs($super)->get("/dashboard/local/{$localA->id}")->assertOk();

        $admin = $this->crearUsuario('ADMIN', $restauranteA, $localA);
        $this->actingAs($admin)->get("/dashboard/empresa/{$restauranteB->id}")->assertForbidden();
    }

    public function test_cada_rol_aterriza_en_su_pantalla_y_los_sin_acceso_no_entran(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();

        foreach (['CAJA' => '/caja', 'COCINA' => '/cocina', 'DESPACHO' => '/despacho'] as $rol => $ruta) {
            $user = $this->crearUsuario($rol, $restaurante, $local);
            auth()->guard('web')->logout();
            $this->flushSession();
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(url($ruta));
            $this->get($ruta)->assertOk();
        }

        auth()->guard('web')->logout();
        $this->flushSession();
        $pos = $this->crearUsuario('POS', $restaurante, $local);
        $this->post('/login', ['email' => $pos->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_menu_de_gestion_solo_muestra_dashboard_empresa_y_locales(): void
    {
        $super = $this->crearUsuario('SUPER_ADMIN');

        $this->actingAs($super)->get('/dashboard')->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Empresa contratada')
            ->assertSee('Locales')
            ->assertDontSee('Pedidos Cocina')
            ->assertDontSee('Pedidos Despacho')
            ->assertDontSee('>Clientes<', false)
            ->assertDontSee('>POS<', false);
    }

    public function test_el_cajero_ve_solo_su_pantalla(): void
    {
        [$restaurante, $local] = $this->crearRestauranteConLocal();
        $caja = $this->crearUsuario('CAJA', $restaurante, $local);

        $this->actingAs($caja)->get('/caja')->assertOk()
            ->assertSee('Pedidos Caja')
            ->assertDontSee('Empresa contratada');
    }
}
