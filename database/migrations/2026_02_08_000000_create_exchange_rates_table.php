<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->string('currency', 5)->unique(); // USD, EUR, etc.
            $table->decimal('rate_to_cdf', 15, 4);   // 1 unité = X CDF (ex: 1 USD = 2778 CDF)
            $table->timestamps();
        });

        // Valeurs par défaut : CDF = 1 (base), USD et EUR
        DB::table('exchange_rates')->insert([
            ['currency' => 'CDF', 'rate_to_cdf' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['currency' => 'USD', 'rate_to_cdf' => 2778, 'created_at' => now(), 'updated_at' => now()],
            ['currency' => 'EUR', 'rate_to_cdf' => 3000, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
