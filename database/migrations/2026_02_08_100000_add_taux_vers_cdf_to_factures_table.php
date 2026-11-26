<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Taux de change à l'émission du bon (1 unité devise = X CDF).
     * Conservé pour toutes les conversions ultérieures.
     */
    public function up(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->decimal('taux_vers_cdf', 15, 4)->nullable()->after('devise');
        });
    }

    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->dropColumn('taux_vers_cdf');
        });
    }
};
