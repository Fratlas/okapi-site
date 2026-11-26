<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->integer('annee');
            $table->string('code_kfw');
            $table->decimal('montant', 15, 2);
            $table->string('devise', 3)->default('EUR');
            $table->timestamps();

            $table->unique(['annee', 'code_kfw']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};

