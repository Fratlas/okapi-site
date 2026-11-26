<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migration pour les taux de change à dates spécifiques.
     * Permet de définir des taux pour des dates précises, pas seulement par mois.
     */
    public function up(): void
    {
        Schema::create('exchange_rate_dates', function (Blueprint $table) {
            $table->id();
            $table->date('date'); // Date spécifique
            $table->string('currency', 5); // USD, EUR, CDF, etc.
            $table->decimal('rate_to_cdf', 18, 4); // Taux de change vers CDF
            $table->string('source')->nullable(); // Source du taux (API, manuel, etc.)
            $table->text('notes')->nullable(); // Notes additionnelles
            $table->timestamps();

            // Index pour recherches rapides
            $table->unique(['date', 'currency']);
            $table->index('date');
            $table->index('currency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rate_dates');
    }
};
