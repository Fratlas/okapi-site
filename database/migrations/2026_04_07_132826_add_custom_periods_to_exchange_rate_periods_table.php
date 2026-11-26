<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('exchange_rate_periods', function (Blueprint $table) {
            $table->date('date_debut')->nullable()->after('period_value');
            $table->date('date_fin')->nullable()->after('date_debut');
            $table->string('nom_periode')->nullable()->after('date_fin'); // Pour nommer la période custom
        });

        // Modifier l'enum pour inclure 'custom'
        DB::statement("ALTER TABLE exchange_rate_periods MODIFY period_type ENUM('month', 'quarter', 'year', 'week', 'custom') DEFAULT 'month'");
    }

    public function down(): void
    {
        Schema::table('exchange_rate_periods', function (Blueprint $table) {
            $table->dropColumn(['date_debut', 'date_fin', 'nom_periode']);
        });

        DB::statement("ALTER TABLE exchange_rate_periods MODIFY period_type ENUM('month', 'quarter', 'year', 'week') DEFAULT 'month'");
    }
};
