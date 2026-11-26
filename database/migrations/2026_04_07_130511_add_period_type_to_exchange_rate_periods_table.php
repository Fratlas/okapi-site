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
            $table->enum('period_type', ['month', 'quarter', 'year', 'week'])->default('month')->after('mois');
            $table->string('period_value', 20)->after('period_type');
        });

        // Populate period_value for existing rows
        DB::statement("UPDATE exchange_rate_periods SET period_value = CONCAT(annee, '-', LPAD(mois, 2, '0')) WHERE period_value IS NULL");

        // Drop old unique key and add new one
        Schema::table('exchange_rate_periods', function (Blueprint $table) {
            $table->dropUnique(['annee', 'mois', 'currency']);
            $table->unique(['period_type', 'period_value', 'currency']);
        });

        // Make annee and mois nullable since they might not be used for all period types
        Schema::table('exchange_rate_periods', function (Blueprint $table) {
            $table->integer('annee')->nullable()->change();
            $table->unsignedTinyInteger('mois')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('exchange_rate_periods', function (Blueprint $table) {
            $table->dropUnique(['period_type', 'period_value', 'currency']);
            $table->unique(['annee', 'mois', 'currency']);
        });

        Schema::table('exchange_rate_periods', function (Blueprint $table) {
            $table->dropColumn(['period_type', 'period_value']);
        });

        Schema::table('exchange_rate_periods', function (Blueprint $table) {
            $table->integer('annee')->nullable(false)->change();
            $table->unsignedTinyInteger('mois')->nullable(false)->change();
        });
    }
};
