<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Ajouter EUR aux devises possibles.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE factures MODIFY COLUMN devise ENUM('USD', 'CDF', 'EUR') DEFAULT 'USD'");
        } elseif ($driver === 'sqlite') {
            // SQLite n'utilise pas d'enum, la colonne est du texte
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE factures MODIFY COLUMN devise ENUM('USD', 'CDF') DEFAULT 'USD'");
        }
    }
};
