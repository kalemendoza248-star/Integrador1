<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Los locales sin código reciben uno legible (LOC-007). Los que ya tienen código no se tocan. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('locales')
            ->where(fn($q) => $q->whereNull('codigo')->orWhere('codigo', ''))
            ->update(['codigo' => DB::raw("CONCAT('LOC-', LPAD(id, 3, '0'))")]);
    }

    public function down(): void
    {
        // Sin reversa: no se sabe qué códigos estaban vacíos antes.
    }
};
