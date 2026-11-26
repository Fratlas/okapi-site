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
        Schema::create('factures', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->date('date_depense');
            $table->decimal('montant', 10, 2);
            $table->string('categorie');
            $table->text('description');
            $table->string('piece_jointe')->nullable();
            $table->foreignId('emetteur_id')->constrained('users')->onDelete('cascade');
            $table->enum('statut', ['brouillon', 'soumise', 'validée', 'rejetée'])->default('brouillon');
            $table->dateTime('date_validation')->nullable();
            $table->foreignId('validateur_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('commentaire_validation')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('factures');
    }
};
