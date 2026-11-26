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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('nom')->unique();
            $table->boolean('est_personnalisee')->default(false); // true si créée par un utilisateur, false si catégorie système
            $table->integer('usage_count')->default(0); // Nombre de fois utilisée
            $table->timestamps();
            
            $table->index('nom');
        });
        
        // Insérer les catégories par défaut
        $categoriesParDefaut = ['Fournitures', 'Services', 'Transport', 'Hébergement', 'Restauration'];
        foreach ($categoriesParDefaut as $categorie) {
            DB::table('categories')->insert([
                'nom' => $categorie,
                'est_personnalisee' => false,
                'usage_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
