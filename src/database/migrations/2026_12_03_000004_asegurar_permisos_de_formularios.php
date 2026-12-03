<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Garantiza que cada perfil tenga acceso a las pantallas que le corresponden
     * (si en la base faltaba alguna fila, el usuario recibía "403 Forbidden").
     * Solo agrega lo que falta; no quita nada.
     */
    private const ACCESOS = [
        'SUPER_ADMIN' => ['Dashboard', 'Empresa Contrata', 'Locales', 'Trabajadores'],
        'ADMIN' => ['Dashboard', 'Locales', 'Trabajadores'],
        'GERENTE' => ['Dashboard', 'Trabajadores'],
        'CAJA' => ['Pedidos Caja'],
        'COCINA' => ['Pedidos Cocina'],
        'DESPACHO' => ['Pedidos Despacho'],
    ];

    private const CONTROLADORES = [
        'Dashboard' => 'DashboardController',
        'Empresa Contrata' => 'RestaurantController',
        'Locales' => 'LocalesController',
        'Trabajadores' => 'TrabajadoresController',
        'Pedidos Caja' => 'CajaController',
        'Pedidos Cocina' => 'CocinaController',
        'Pedidos Despacho' => 'DespachoController',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('formularios') || ! Schema::hasTable('perfilAccesos') || ! Schema::hasTable('perfilesFormularios')) {
            return;
        }

        foreach (self::ACCESOS as $perfil => $formularios) {
            $perfilId = DB::table('perfilAccesos')->where('perfil', $perfil)->value('id')
                ?? DB::table('perfilAccesos')->insertGetId(['perfil' => $perfil]);

            foreach ($formularios as $nombre) {
                $formId = DB::table('formularios')->where('formulario', $nombre)->value('id')
                    ?? DB::table('formularios')->insertGetId(['formulario' => $nombre, 'controller' => self::CONTROLADORES[$nombre] ?? null]);

                DB::table('perfilesFormularios')->insertOrIgnore([
                    'perfilAcceso_id' => $perfilId,
                    'formulario_id' => $formId,
                ]);
            }
        }
    }

    public function down(): void
    {
        // No se quitan permisos: la migración solo completa filas que faltaban.
    }
};
