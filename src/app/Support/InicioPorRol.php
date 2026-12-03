<?php

namespace App\Support;

use App\Models\Trabajadore;

/** Pantalla de inicio de cada perfil después de iniciar sesión. */
class InicioPorRol
{
    /** Nombre de la ruta, o null si el perfil no usa la aplicación web (por ejemplo POS). */
    public static function ruta(?Trabajadore $trabajador): ?string
    {
        return match (strtoupper((string) $trabajador?->rol)) {
            'CAJA' => 'caja.index',
            'COCINA' => 'cocina.index',
            'DESPACHO' => 'despacho.index',
            'SUPER_ADMIN', 'ADMIN', 'GERENTE' => 'dashboard',
            default => null,
        };
    }
}
