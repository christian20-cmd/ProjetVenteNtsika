<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Stock;
use Illuminate\Support\Facades\Log;

class DebugStockCommand extends Command
{
    protected $signature = 'stock:debug {id? : ID du stock à tester}';
    protected $description = 'Debug du statut automatique des stocks';

    public function handle()
    {
        $this->info('🧪 DEBUG DU STATUT DE STOCK');
        $this->info('============================');

        if ($this->argument('id')) {
            // Tester un stock existant
            $stock = Stock::find($this->argument('id'));
            if (!$stock) {
                $this->error("❌ Stock #{$this->argument('id')} non trouvé");
                return 1;
            }
            $this->debugStock($stock);
        } else {
            // Créer et tester un nouveau stock
            $this->info('📦 Création d\'un stock de test...');
            $stock = $this->createTestStock();
            $this->debugStock($stock);
            $stock->delete();
        }

        return 0;
    }

    private function createTestStock()
    {
        $stock = new Stock();
        $stock->code_stock = 'DEBUG_' . time();
        $stock->quantite_disponible = 10;
        $stock->stock_entree = 10;
        $stock->quantite_reservee = 0;
        $stock->quantite_reellement_disponible = 10;
        $stock->seuil_alerte = 5;
        $stock->statut_automatique = 'En stock';
        $stock->save();

        $this->info("✅ Stock de test créé avec ID: {$stock->idStock}");
        return $stock;
    }

    private function debugStock($stock)
    {
        $this->table(
            ['Propriété', 'Valeur'],
            [
                ['ID Stock', $stock->idStock],
                ['Code Stock', $stock->code_stock],
                ['Stock Entrée', $stock->stock_entree],
                ['Quantité Réservée', $stock->quantite_reservee],
                ['Quantité Disponible', $stock->quantite_disponible],
                ['Quantité Réellement Disponible', $stock->quantite_reellement_disponible],
                ['Seuil Alerte', $stock->seuil_alerte],
                ['Statut Automatique', $stock->statut_automatique],
            ]
        );

        $this->info("\n🔄 Test 1: Réservation de 6 unités (devrait passer à 'Faible')");
        try {
            $stock->reserverProduits(6);
            $this->info("   📊 Après réservation: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}");
            $this->info("   " . ($stock->statut_automatique === 'Faible' ? '✅ SUCCÈS' : '❌ ÉCHEC') . " Statut attendu: Faible");
        } catch (\Exception $e) {
            $this->error("   ❌ Erreur: " . $e->getMessage());
        }

        $this->info("\n🔄 Test 2: Réservation de 4 unités (devrait passer à 'Rupture')");
        try {
            $stock->reserverProduits(4);
            $this->info("   📊 Après réservation: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}");
            $this->info("   " . ($stock->statut_automatique === 'Rupture' ? '✅ SUCCÈS' : '❌ ÉCHEC') . " Statut attendu: Rupture");
        } catch (\Exception $e) {
            $this->error("   ❌ Erreur: " . $e->getMessage());
        }

        $this->info("\n🔄 Test 3: Ajout de 20 unités (devrait repasser à 'En stock')");
        try {
            $stock->mettreAJourQuantite(20);
            $this->info("   📊 Après ajout: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}");
            $this->info("   " . ($stock->statut_automatique === 'En stock' ? '✅ SUCCÈS' : '❌ ÉCHEC') . " Statut attendu: En stock");
        } catch (\Exception $e) {
            $this->error("   ❌ Erreur: " . $e->getMessage());
        }

        $this->info("\n📊 État final:");
        $this->table(
            ['Propriété', 'Valeur'],
            [
                ['Stock Entrée', $stock->stock_entree],
                ['Quantité Réservée', $stock->quantite_reservee],
                ['Quantité Disponible', $stock->quantite_disponible],
                ['Quantité Réellement Disponible', $stock->quantite_reellement_disponible],
                ['Seuil Alerte', $stock->seuil_alerte],
                ['Statut Automatique', $stock->statut_automatique],
            ]
        );

        $this->info("\n📋 Consultez les logs pour plus de détails:");
        $this->info("   tail -f storage/logs/laravel.log");
    }
}
