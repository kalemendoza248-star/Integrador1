<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // La tabla ya se crea con pedido_id nullable; se conserva el archivo para que
    // el historial de migraciones coincida con las bases que ya lo ejecutaron.
    public function up(): void
    {
        if (! Schema::hasTable('push_subscriptions')) {
            return;
        }
    }

    public function down(): void
    {
        //
    }
};
