<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->string('categorie_personnalisee')->nullable()->after('categorie');
            $table->enum('mode_paiement', ['caisse', 'banque'])->nullable()->after('devise');
            $table->string('banque')->nullable()->after('mode_paiement');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->dropColumn(['categorie_personnalisee', 'mode_paiement', 'banque']);
        });
    }
};
