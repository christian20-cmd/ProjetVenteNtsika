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
        Schema::table('stocks', function (Blueprint $table) {
            // Ajoute la colonne après quantite_disponible (pas quantite_actuelle)
            if (!Schema::hasColumn('stocks', 'quantite_reellement_disponible')) {
                $table->integer('quantite_reellement_disponible')
                      ->nullable()
                      ->default(0)
                      ->after('quantite_disponible');
            }
        });

        // Attendre que la colonne soit créée
        sleep(1);
        
        // Copier les données de quantite_disponible vers quantite_reellement_disponible
        // quantite_reellement_disponible = quantite_disponible - quantite_reservee
        DB::statement('UPDATE stocks SET quantite_reellement_disponible = GREATEST(0, quantite_disponible - COALESCE(quantite_reservee, 0)) WHERE quantite_reellement_disponible IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn('quantite_reellement_disponible');
        });
    }
};