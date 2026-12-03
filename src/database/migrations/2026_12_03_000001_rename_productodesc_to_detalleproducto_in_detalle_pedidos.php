<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // El código usa detalle_pedidos.detalleProducto, pero el dump del repo trae productoDesc.
    public function up(): void
    {
        if (Schema::hasColumn('detalle_pedidos', 'productoDesc') && ! Schema::hasColumn('detalle_pedidos', 'detalleProducto')) {
            Schema::table('detalle_pedidos', function ($table) {
                $table->renameColumn('productoDesc', 'detalleProducto');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('detalle_pedidos', 'detalleProducto') && ! Schema::hasColumn('detalle_pedidos', 'productoDesc')) {
            Schema::table('detalle_pedidos', function ($table) {
                $table->renameColumn('detalleProducto', 'productoDesc');
            });
        }
    }
};
