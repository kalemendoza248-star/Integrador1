<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El número de ticket empieza en 1 cada día en cada local.
     * Para ello la unicidad pasa a ser (local, día, código) y se guarda el día operativo del pedido.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('pedidos', 'fecha_operativa')) {
            Schema::table('pedidos', function ($table) {
                $table->date('fecha_operativa')->nullable()->after('fecha_pedido');
            });
        }

        DB::statement('UPDATE pedidos SET fecha_operativa = DATE(fecha_pedido) WHERE fecha_operativa IS NULL');

        Schema::table('pedidos', function ($table) {
            if (! Schema::hasIndex('pedidos', 'uk_pedidos_local_dia_codigo')) {
                $table->unique(['local_id', 'fecha_operativa', 'codigo_pedido'], 'uk_pedidos_local_dia_codigo');
            }
        });

        Schema::table('pedidos', function ($table) {
            if (Schema::hasIndex('pedidos', 'uk_pedidos_local_codigo')) {
                $table->dropUnique('uk_pedidos_local_codigo');
            }
            if (Schema::hasIndex('pedidos', 'uk_pedidos_codigo')) {
                $table->dropUnique('uk_pedidos_codigo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function ($table) {
            if (! Schema::hasIndex('pedidos', 'uk_pedidos_local_codigo')) {
                $table->index(['local_id', 'codigo_pedido'], 'uk_pedidos_local_codigo');
            }
            if (Schema::hasIndex('pedidos', 'uk_pedidos_local_dia_codigo')) {
                $table->dropUnique('uk_pedidos_local_dia_codigo');
            }
            if (Schema::hasColumn('pedidos', 'fecha_operativa')) {
                $table->dropColumn('fecha_operativa');
            }
        });
    }
};
