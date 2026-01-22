<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Models\Stock;
use Illuminate\Support\Facades\DB;

echo "🧪 TEST DE CORRECTION DU STATUT DE STOCK\n";
echo "========================================\n\n";

try {
    // Créer un stock de test
    echo "1. Création d'un stock de test...\n";
    $stock = new Stock();
    $stock->code_stock = 'TEST_' . time();
    $stock->quantite_disponible = 10;
    $stock->stock_entree = 10;
    $stock->quantite_reservee = 0;
    $stock->seuil_alerte = 5;
    $stock->statut_automatique = 'En stock';
    $stock->save();
    
    echo "   ✅ Stock créé avec ID: {$stock->idStock}\n";
    echo "   📊 État initial: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n\n";

    // Test 1: Réservation qui ne dépasse pas le seuil
    echo "2. Test 1 - Réservation de 3 unités (seuil: 5)...\n";
    $stock->reserverProduits(3);
    echo "   📊 Après réservation: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n";
    echo "   " . ($stock->statut_automatique === 'En stock' ? '✅' : '❌') . " Statut attendu: En stock\n\n";

    // Test 2: Réservation qui atteint le seuil d'alerte
    echo "3. Test 2 - Réservation de 3 unités supplémentaires (total: 6)...\n";
    $stock->reserverProduits(3);
    echo "   📊 Après réservation: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n";
    echo "   " . ($stock->statut_automatique === 'Faible' ? '✅' : '❌') . " Statut attendu: Faible\n\n";

    // Test 3: Réservation qui cause la rupture
    echo "4. Test 3 - Réservation de 6 unités supplémentaires (total: 12)...\n";
    $stock->reserverProduits(6);
    echo "   📊 Après réservation: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n";
    echo "   " . ($stock->statut_automatique === 'Rupture' ? '✅' : '❌') . " Statut attendu: Rupture\n\n";

    // Test 4: Livraison partielle
    echo "5. Test 4 - Livraison de 5 unités...\n";
    $stock->deduireStockApresLivraison(5);
    echo "   📊 Après livraison: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n";
    echo "   " . ($stock->statut_automatique === 'Rupture' ? '✅' : '❌') . " Statut attendu: Rupture (toujours en rupture)\n\n";

    // Test 5: Ajout de stock
    echo "6. Test 5 - Ajout de 20 unités...\n";
    $stock->mettreAJourQuantite(20);
    echo "   📊 Après ajout: {$stock->quantite_reellement_disponible} unités, Statut: {$stock->statut_automatique}\n";
    echo "   " . ($stock->statut_automatique === 'En stock' ? '✅' : '❌') . " Statut attendu: En stock\n\n";

    // Nettoyage
    echo "7. Nettoyage...\n";
    $stock->delete();
    echo "   ✅ Stock de test supprimé\n\n";

    echo "🎉 TEST TERMINÉ - Vérifiez les résultats ci-dessus\n";

} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
