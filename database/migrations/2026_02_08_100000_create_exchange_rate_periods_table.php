<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rate_periods', function (Blueprint $table) {
            $table->id();
            $table->integer('annee');
            $table->unsignedTinyInteger('mois'); // 1-12
            $table->string('currency', 3);
            $table->decimal('rate_to_cdf', 18, 4);
            $table->timestamps();

            $table->unique(['annee', 'mois', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rate_periods');
    }
};
