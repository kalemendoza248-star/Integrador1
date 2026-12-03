<?php

namespace Tests\Concerns;

use App\Models\Locale;
use App\Models\Restaurante;
use App\Models\Trabajadore;
use App\Models\User;

trait CreaEscenarioBuzzer
{
    protected function crearRestauranteConLocal(string $nombre = 'Demo'): array
    {
        $restaurante = Restaurante::create(['nombre' => "Empresa {$nombre}", 'estado' => 'ACTIVO', 'plan' => 'BASICO']);
        $local = Locale::create(['restaurante_id' => $restaurante->id, 'nombre' => "Local {$nombre}", 'estado' => 'ACTIVO']);

        return [$restaurante, $local];
    }

    protected function crearUsuario(string $rol, ?Restaurante $restaurante = null, ?Locale $local = null): User
    {
        $user = User::query()->findOrFail(User::factory()->create()->id);

        Trabajadore::create([
            'user_id' => $user->id,
            'restaurante_id' => $restaurante?->id,
            'local_id' => $local?->id,
            'rol' => $rol,
            'puesto' => $rol,
            'activo' => true,
        ]);

        return $user;
    }

    protected function itemsDePrueba(): array
    {
        return [['detalleProducto' => 'Hamburguesa', 'cantidad' => 2, 'precio_unitario' => 12.5]];
    }
}
