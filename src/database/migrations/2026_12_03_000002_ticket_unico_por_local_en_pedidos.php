<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El número de ticket lo digita el cajero y se repite entre locales
     * (el ticket "15" existe en cada local). La unicidad debe ser por local.
     */
    public function up(): void
    {
        Schema::table('pedidos', function ($table) {
            if (Schema::hasIndex('pedidos', 'uk_pedidos_codigo')) {
                $table->dropUnique('uk_pedidos_codigo');
            }
            if (! Schema::hasIndex('pedidos', 'uk_pedidos_local_codigo')) {
                $table->unique(['local_id', 'codigo_pedido'], 'uk_pedidos_local_codigo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function ($table) {
            if (Schema::hasIndex('pedidos', 'uk_pedidos_local_codigo')) {
                $table->dropUnique('uk_pedidos_local_codigo');
            }
            if (! Schema::hasIndex('pedidos', 'uk_pedidos_codigo')) {
                $table->unique('codigo_pedido', 'uk_pedidos_codigo');
            }
        });
    }
};
