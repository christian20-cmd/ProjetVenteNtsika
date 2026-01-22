<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Models\Stock;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

echo "🧪 TEST DE DEBUG AVEC LOGS DÉTAILLÉS\n";
echo "=====================================\n\n";

// Activer les logs
Log::info('🚀 DÉBUT DU TEST DE DEBUG');

try {
    // Créer un stock de test avec des valeurs connues
    echo "1. Création d'un stock de test avec 10 unités, seuil 5...\n";
    $stock = new Stock();
    $stock->code_stock = 'DEBUG_' . time();
    $stock->quantite_disponible = 10;
    $stock->stock_entree = 10;
    $stock->quantite_reservee = 0;
    $stock->quantite_reellement_disponible = 10;
    $stock->seuil_alerte = 5;
    $stock->statut_automatique = 'En stock';
    $stock->save();
    
    Log::info('📦 STOCK CRÉÉ', [
        'idStock' => $stock->idStock,
        'stock_entree' => $stock->stock_entree,
        'quantite_reservee' => $stock->quantite_reservee,
        'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
        'seuil_alerte' => $stock->seuil_alerte,
        'statut_automatique' => $stock->statut_automatique
    ]);
    
    echo "   ✅ Stock créé avec ID: {$stock->idStock}\n";
    echo "   📊 État initial: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n\n";

    // Test 1: Réservation qui devrait passer à "Faible"
    echo "2. Test 1 - Réservation de 6 unités (devrait passer à 'Faible')...\n";
    Log::info('🧪 TEST 1 - RÉSERVATION 6 UNITÉS');
    
    try {
        $stock->reserverProduits(6);
        echo "   📊 Après réservation: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n";
        echo "   " . ($stock->statut_automatique === 'Faible' ? '✅ SUCCÈS' : '❌ ÉCHEC') . " Statut attendu: Faible\n";
    } catch (Exception $e) {
        echo "   ❌ Erreur: " . $e->getMessage() . "\n";
        Log::error('❌ ERREUR TEST 1', ['error' => $e->getMessage()]);
    }
    echo "\n";

    // Test 2: Réservation qui devrait passer à "Rupture"
    echo "3. Test 2 - Réservation de 4 unités supplémentaires (devrait passer à 'Rupture')...\n";
    Log::info('🧪 TEST 2 - RÉSERVATION 4 UNITÉS');
    
    try {
        $stock->reserverProduits(4);
        echo "   📊 Après réservation: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n";
        echo "   " . ($stock->statut_automatique === 'Rupture' ? '✅ SUCCÈS' : '❌ ÉCHEC') . " Statut attendu: Rupture\n";
    } catch (Exception $e) {
        echo "   ❌ Erreur: " . $e->getMessage() . "\n";
        Log::error('❌ ERREUR TEST 2', ['error' => $e->getMessage()]);
    }
    echo "\n";

    // Test 3: Ajout de stock qui devrait repasser à "En stock"
    echo "4. Test 3 - Ajout de 20 unités (devrait repasser à 'En stock')...\n";
    Log::info('🧪 TEST 3 - AJOUT 20 UNITÉS');
    
    try {
        $stock->mettreAJourQuantite(20);
        echo "   📊 Après ajout: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n";
        echo "   " . ($stock->statut_automatique === 'En stock' ? '✅ SUCCÈS' : '❌ ÉCHEC') . " Statut attendu: En stock\n";
    } catch (Exception $e) {
        echo "   ❌ Erreur: " . $e->getMessage() . "\n";
        Log::error('❌ ERREUR TEST 3', ['error' => $e->getMessage()]);
    }
    echo "\n";

    // Afficher l'état final complet
    echo "5. État final complet du stock:\n";
    Log::info('📊 ÉTAT FINAL', [
        'idStock' => $stock->idStock,
        'stock_entree' => $stock->stock_entree,
        'quantite_reservee' => $stock->quantite_reservee,
        'quantite_disponible' => $stock->quantite_disponible,
        'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
        'seuil_alerte' => $stock->seuil_alerte,
        'statut_automatique' => $stock->statut_automatique
    ]);
    
    echo "   📦 Stock entrée: {$stock->stock_entree}\n";
    echo "   📦 Quantité réservée: {$stock->quantite_reservee}\n";
    echo "   📦 Quantité disponible: {$stock->quantite_disponible}\n";
    echo "   📦 Quantité réellement disponible: {$stock->quantite_reellement_disponible}\n";
    echo "   📦 Seuil d'alerte: {$stock->seuil_alerte}\n";
    echo "   📦 Statut automatique: {$stock->statut_automatique}\n\n";

    // Nettoyage
    echo "6. Nettoyage...\n";
    $stock->delete();
    echo "   ✅ Stock de test supprimé\n\n";

    echo "🎉 TEST TERMINÉ\n";
    echo "📋 CONSULTEZ LES LOGS pour voir les détails:\n";
    echo "   - storage/logs/laravel.log\n";
    echo "   - Ou utilisez: tail -f storage/logs/laravel.log\n";

} catch (Exception $e) {
    echo "❌ ERREUR GLOBALE: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    Log::error('❌ ERREUR GLOBALE', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
