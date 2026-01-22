<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Produit;
use App\Models\Categorie;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockController extends Controller
{
    // ===== MÉTHODE HELPER POUR RÉCUPÉRER LE COMMERCANT OU VENDEUR =====
    private function getCommercant()
    {
        $user = auth()->user();
        
        if (!$user) {
            Log::warning('⚠️ Aucun utilisateur authentifié');
            return null;
        }

        Log::info('🔍 Recherche commerçant/vendeur', [
            'user_id' => $user->idUtilisateur,
            'email' => $user->email,
            'role' => $user->role
        ]);

        // ⭐ CORRECTION: Récupérer le commercant d'abord
        $commercant = $user->commercant;
        
        if ($commercant) {
            Log::info('✅ Commerçant trouvé', ['commercant_id' => $commercant->idCommercant]);
            return $commercant;
        }

        // ⭐ NOUVEAU: Si pas de commercant, essayer le vendeur
        $vendeur = $user->vendeur;
        
        if ($vendeur) {
            Log::info('✅ Vendeur trouvé', ['vendeur_id' => $vendeur->idVendeur]);
            // Créer un objet commerçant virtuel pour le vendeur
            return (object) ['idCommercant' => $vendeur->idVendeur];
        }

        Log::warning('⚠️ Commerçant/Vendeur non trouvé pour utilisateur', [
            'user_id' => $user->idUtilisateur
        ]);

        return null;
    }

    // ===== MÉTHODE POUR VÉRIFIER L'ACCÈS =====
    private function checkStockAccess($stock)
    {
        $commercant = $this->getCommercant();
        
        if (!$commercant) {
            return false;
        }

        if (!$stock->idProduit) {
            return auth()->user()->idRole === 1;
        }

        return $stock->produit && $stock->produit->idCommercant == $commercant->idCommercant;
    }

    // Liste tous les stocks
    public function index(): JsonResponse
    {
        try {
            $commercant = $this->getCommercant();

            if (!$commercant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Commerçant non trouvé'
                ], 404);
            }

            Log::info('📋 Récupération stocks', [
                'commercant_id' => $commercant->idCommercant
            ]);

            $stocks = Stock::with(['produit.categorie'])
                ->where(function($query) use ($commercant) {
                    $query->whereHas('produit', function($q) use ($commercant) {
                        $q->where('idCommercant', $commercant->idCommercant);
                    })->orWhereNull('idProduit');
                })
                ->get()
                ->map(function ($stock) {
                    $statutPublication = 'sans_produit';
                    if ($stock->produit) {
                        $statutPublication = $stock->produit->statut === 'actif' ? 'actif' : 'inactif';
                    }

                    return [
                        'idStock' => $stock->idStock,
                        'code_stock' => $stock->code_stock,
                        'nom_produit' => $stock->produit ? $stock->produit->nom_produit : 'Stock sans produit',
                        'categorie' => $stock->produit && $stock->produit->categorie
                            ? $stock->produit->categorie->nom_categorie
                            : 'Non catégorisé',
                        'prix_unitaire' => $stock->produit ? $stock->produit->prix_unitaire : 0,
                        'quantite_disponible' => $stock->quantite_disponible,
                        'quantite_reservee' => $stock->quantite_reservee,
                        'stock_entree' => $stock->stock_entree,
                        'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
                        'seuil_alerte' => $stock->seuil_alerte,
                        'statut_automatique' => $stock->statut_automatique,
                        'situation' => $stock->situation,
                        'statut_publication' => $statutPublication,
                        'valeur' => $stock->valeur,
                        'date_derniere_maj' => $stock->date_derniere_maj,
                        'created_at' => $stock->created_at,
                        'updated_at' => $stock->updated_at,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $stocks
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur récupération stocks', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des stocks',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // Créer un nouveau stock
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nom_produit' => 'required|string|max:255',
            'categorie' => 'required|string|max:255',
            'prix_unitaire' => 'required|numeric|min:0',
            'quantite_disponible' => 'required|integer|min:0',
            'stock_entree' => 'nullable|integer|min:0',
            'quantite_reservee' => 'integer|min:0',
        ]);

        try {
            $commercant = $this->getCommercant();
            
            if (!$commercant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Commerçant non trouvé'
                ], 404);
            }

            DB::beginTransaction();

            // 1. CRÉER OU TROUVER LA CATÉGORIE
            $categorie = Categorie::where('nom_categorie', $request->categorie)->first();
            if (!$categorie) {
                $categorie = Categorie::create([
                    'nom_categorie' => $request->categorie,
                    'description' => 'Catégorie créée automatiquement'
                ]);
            }

            // 2. CRÉER LE STOCK D'ABORD
            $stock = Stock::create([
                'quantite_disponible' => $request->quantite_disponible,
                'stock_entree' => $request->stock_entree ?? $request->quantite_disponible,
                'quantite_reservee' => $request->quantite_reservee ?? 0,
                'seuil_alerte' => $request->seuil_alerte ?? 5,
            ]);

            // 3. INITIALISER LE STOCK DE MANIÈRE COHÉRENTE
            $stock->initialiserStock($request->quantite_disponible, $request->seuil_alerte ?? 5);

            // 4. CRÉER LE PRODUIT AVEC idStock (statut inactif par défaut)
            $produit = Produit::create([
                'nom_produit' => $request->nom_produit,
                'description' => $request->description ?? 'Produit créé automatiquement',
                'prix_unitaire' => $request->prix_unitaire,
                'idCategorie' => $categorie->idCategorie,
                'idCommercant' => $commercant->idCommercant, // ⭐ CORRECTION ICI
                'idStock' => $stock->idStock,
                'statut' => 'inactif',
            ]);

            // 5. ASSOCIER LE STOCK AU PRODUIT
            $stock->update(['idProduit' => $produit->idProduit]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Stock et produit créés avec succès',
                'data' => [
                    'idStock' => $stock->idStock,
                    'code_stock' => $stock->code_stock,
                    'nom_produit' => $produit->nom_produit,
                    'categorie' => $categorie->nom_categorie,
                    'prix_unitaire' => $produit->prix_unitaire,
                    'quantite_disponible' => $stock->quantite_disponible,
                    'stock_entree' => $stock->stock_entree,
                    'quantite_reservee' => $stock->quantite_reservee,
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('❌ Erreur création stock', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du stock',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // Statistiques des stocks
    public function statistiques(): JsonResponse
    {
        try {
            $commercant = $this->getCommercant();

            if (!$commercant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Commerçant non trouvé'
                ], 404);
            }

            Log::info('📊 Calcul statistiques stocks', [
                'commercant_id' => $commercant->idCommercant
            ]);

            $stocks = Stock::whereHas('produit', function($q) use ($commercant) {
                $q->where('idCommercant', $commercant->idCommercant);
            })->get();

            $totalStocks = $stocks->count();
            $stocksEnAlerte = $stocks->where('statut_automatique', 'Faible')->count();
            $stocksEnRupture = $stocks->where('statut_automatique', 'Rupture')->count();
            $stocksNormaux = $stocks->where('statut_automatique', 'En stock')->count();

            $valeurTotale = 0;
            foreach ($stocks as $stock) {
                if ($stock->produit) {
                    $prix = $stock->produit->prix_promotion ?? $stock->produit->prix_unitaire;
                    $quantitePourValeur = $stock->quantite_reellement_disponible > 0
                        ? $stock->quantite_reellement_disponible
                        : 0;
                    $valeurTotale += $quantitePourValeur * floatval($prix);
                }
            }

            $stats = [
                'total_stocks' => $totalStocks,
                'stocks_normaux' => max(0, $stocksNormaux),
                'stocks_en_alerte' => $stocksEnAlerte,
                'stocks_en_rupture' => $stocksEnRupture,
                'valeur_totale_stock' => round($valeurTotale, 2),
                'produits_reserves_non_livres' => $stocks->sum('quantite_reservee'),
                'stock_entree_total' => $stocks->sum('stock_entree'),
            ];

            Log::info('✅ Statistiques calculées', $stats);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur statistiques stocks', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du calcul des statistiques',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // Stocks en alerte
    public function stocksAlerte(): JsonResponse
    {
        try {
            $commercant = $this->getCommercant();

            if (!$commercant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Commerçant non trouvé'
                ], 404);
            }

            $stocksAlerte = Stock::with(['produit.categorie'])
                ->where('quantite_disponible', '<=', 5)
                ->where('quantite_disponible', '>', 0)
                ->whereHas('produit', function($q) use ($commercant) {
                    $q->where('idCommercant', $commercant->idCommercant);
                })
                ->get();

            return response()->json([
                'success' => true,
                'data' => $stocksAlerte
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur stocks alerte', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des stocks en alerte',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // Autres méthodes suivent le même pattern...
    // (show, update, destroy, etc. - utilisent $this->getCommercant())


    // Récupérer les stocks non publiés (produits avec statut 'inactif' ou sans produit)
    public function getStocksNonPublies(): JsonResponse
    {
        try {
            $commercant = $this->getCommercant();

            if (!$commercant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vendeur/Commerçant non trouvé'
                ], 404);
            }

            $entityId = $commercant->idCommercant;

            $stocks = Stock::with(['produit.categorie'])
                ->where(function($query) use ($entityId) {
                    $query->whereHas('produit', function($q) use ($entityId) {
                        $q->where('idCommercant', $entityId)
                        ->where('statut', 'inactif');
                    })->orWhereNull('idProduit');
                })
                ->where('quantite_disponible', '>', 0)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($stock) {
                    return [
                        'idStock' => $stock->idStock,
                        'code_stock' => $stock->code_stock,
                        'nom_produit' => $stock->produit ? $stock->produit->nom_produit : 'Stock sans produit',
                        'categorie' => $stock->produit && $stock->produit->categorie
                            ? $stock->produit->categorie->nom_categorie
                            : 'Non catégorisé',
                        'prix_unitaire' => $stock->produit ? $stock->produit->prix_unitaire : 0,
                        'quantite_disponible' => $stock->quantite_disponible,
                        'quantite_reservee' => $stock->quantite_reservee,
                        'stock_entree' => $stock->stock_entree,
                        'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
                        'seuil_alerte' => $stock->seuil_alerte,
                        'statut_automatique' => $stock->statut_automatique,
                        'situation' => $stock->situation,
                        'valeur' => $stock->valeur,
                        'date_derniere_maj' => $stock->date_derniere_maj,
                        'statut_publication' => $stock->produit ? 'inactif' : 'sans_produit',
                        'created_at' => $stock->created_at,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $stocks
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur récupération stocks non publiés', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des stocks non publiés',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // ===== MÉTHODES SIMPLIFIÉES (sans log supplémentaire) =====

    public function updateComplete(Request $request, $id): JsonResponse
    {
        $request->validate([
            'nom_produit' => 'required|string|max:255',
            'categorie' => 'required|string|max:255',
            'prix_unitaire' => 'required|numeric|min:0',
            'quantite' => 'nullable|integer|min:0',
            'operation' => 'nullable|in:ajouter,retirer,definir'
        ]);

        $stock = Stock::with('produit')->find($id);
        if (!$stock) {
            return response()->json(['message' => 'Stock non trouvé'], 404);
        }

        if (!$this->checkStockAccess($stock)) {
            return response()->json(['message' => 'Accès non autorisé à ce stock'], 403);
        }

        if (!$stock->produit) {
            return response()->json(['message' => 'Aucun produit associé à ce stock'], 400);
        }

        try {
            DB::beginTransaction();

            $categorie = Categorie::where('nom_categorie', $request->categorie)->first();
            if (!$categorie) {
                $categorie = Categorie::create([
                    'nom_categorie' => $request->categorie,
                    'description' => 'Catégorie mise à jour automatiquement'
                ]);
            }

            $stock->produit->update([
                'nom_produit' => $request->nom_produit,
                'prix_unitaire' => $request->prix_unitaire,
                'idCategorie' => $categorie->idCategorie,
            ]);

            if ($request->has('quantite') && $request->has('operation')) {
                switch ($request->operation) {
                    case 'ajouter':
                        $stock->mettreAJourQuantite($request->quantite);
                        break;
                    case 'retirer':
                        $stock->mettreAJourQuantite(-$request->quantite);
                        break;
                    case 'definir':
                        $stock->quantite_disponible = $request->quantite;
                        $stock->stock_entree = $request->quantite;
                        $stock->quantite_reellement_disponible = max(0, $stock->stock_entree - $stock->quantite_reservee);
                        $stock->date_derniere_maj = now();
                        $stock->mettreAJourStatutAutomatique();
                        break;
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Produit et stock mis à jour avec succès',
                'stock' => $stock->fresh(['produit.categorie'])
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la mise à jour',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateStockEntree(Request $request, $id): JsonResponse
    {
        $request->validate([
            'stock_entree' => 'required|integer|min:0',
        ]);

        $stock = Stock::find($id);
        if (!$stock) {
            return response()->json(['message' => 'Stock non trouvé'], 404);
        }

        if (!$this->checkStockAccess($stock)) {
            return response()->json(['message' => 'Accès non autorisé à ce stock'], 403);
        }

        $stock->mettreAJourStockEntree($request->stock_entree);

        return response()->json([
            'message' => 'Stock entrée mis à jour avec succès',
            'stock' => $stock->fresh(['produit.categorie'])
        ]);
    }

    public function destroy($id): JsonResponse
    {
        try {
            $stock = Stock::with('produit')->find($id);
            if (!$stock) {
                return response()->json(['message' => 'Stock non trouvé'], 404);
            }

            if (!$this->checkStockAccess($stock)) {
                return response()->json(['message' => 'Accès non autorisé à ce stock'], 403);
            }

            DB::beginTransaction();

            $produitId = $stock->idProduit;
            $produitNom = $stock->produit ? $stock->produit->nom_produit : null;

            if ($stock->produit) {
                $stock->produit->medias()->detach();
                $stock->produit->delete();
            }

            $stock->delete();

            DB::commit();

            return response()->json([
                'message' => $produitId
                    ? "Stock et produit '{$produitNom}' supprimés avec succès."
                    : 'Stock supprimé avec succès.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la suppression du stock',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function livrerProduits(Request $request, $id): JsonResponse
    {
        $request->validate([
            'quantite' => 'required|integer|min:1',
            'idCommande' => 'nullable|exists:commandes,idCommande'
        ]);

        try {
            $stock = Stock::find($id);
            if (!$stock) {
                return response()->json(['message' => 'Stock non trouvé'], 404);
            }

            if (!$this->checkStockAccess($stock)) {
                return response()->json(['message' => 'Accès non autorisé à ce stock'], 403);
            }

            if ($stock->quantite_reservee < $request->quantite) {
                return response()->json([
                    'message' => 'Quantité réservée insuffisante pour cette livraison',
                    'quantite_reservee' => $stock->quantite_reservee,
                    'quantite_demandee' => $request->quantite
                ], 400);
            }

            $stock->quantite_reservee -= $request->quantite;
            $stock->stock_entree -= $request->quantite;
            
            // Recalculer les quantités
            $stock->quantite_reellement_disponible = max(0, $stock->stock_entree - $stock->quantite_reservee);
            $stock->quantite_disponible = max(0, $stock->stock_entree - $stock->quantite_reservee);

            if ($stock->quantite_reservee < 0) {
                $stock->quantite_reservee = 0;
            }

            $stock->date_derniere_maj = now();
            $stock->mettreAJourStatutAutomatique();

            return response()->json([
                'message' => 'Produits livrés avec succès',
                'quantite_livree' => $request->quantite,
                'quantite_disponible' => $stock->quantite_disponible,
                'quantite_reservee' => $stock->quantite_reservee,
                'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
                'stock' => $stock->fresh(['produit.categorie'])
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la livraison',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function reserverProduits(Request $request, $id): JsonResponse
    {
        // 🐛 DEBUG LOG - Appel API
        Log::info('🌐 APPEL API reserverProduits', [
            'idStock' => $id,
            'quantite_demandee' => $request->quantite,
            'idCommande' => $request->idCommande,
            'user_id' => auth()->user()->idUtilisateur ?? 'guest'
        ]);

        $request->validate([
            'quantite' => 'required|integer|min:1',
            'idCommande' => 'nullable|exists:commandes,idCommande'
        ]);

        try {
            $stock = Stock::find($id);
            if (!$stock) {
                Log::error('❌ STOCK NON TROUVÉ', ['idStock' => $id]);
                return response()->json(['message' => 'Stock non trouvé'], 404);
            }

            if (!$this->checkStockAccess($stock)) {
                Log::error('❌ ACCÈS NON AUTORISÉ', ['idStock' => $id, 'user_id' => auth()->user()->idUtilisateur]);
                return response()->json(['message' => 'Accès non autorisé à ce stock'], 403);
            }

            // 🐛 DEBUG LOG - État du stock avant réservation
            Log::info('📊 ÉTAT STOCK AVANT RÉSERVATION', [
                'idStock' => $id,
                'stock_entree' => $stock->stock_entree,
                'quantite_reservee' => $stock->quantite_reservee,
                'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
                'statut_automatique' => $stock->statut_automatique,
                'seuil_alerte' => $stock->seuil_alerte
            ]);

            $stock->reserverProduits($request->quantite);

            // 🐛 DEBUG LOG - État du stock après réservation
            Log::info('📊 ÉTAT STOCK APRÈS RÉSERVATION', [
                'idStock' => $id,
                'stock_entree' => $stock->stock_entree,
                'quantite_reservee' => $stock->quantite_reservee,
                'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
                'statut_automatique' => $stock->statut_automatique
            ]);

            return response()->json([
                'message' => 'Produits réservés avec succès',
                'quantite_reservee' => $stock->quantite_reservee,
                'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
                'quantite_disponible' => $stock->quantite_disponible,
                'statut_automatique' => $stock->statut_automatique,
                'stock' => $stock->fresh(['produit.categorie'])
            ]);

        } catch (\Exception $e) {
            Log::error('❌ ERREUR RÉSERVATION', [
                'idStock' => $id,
                'quantite' => $request->quantite,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'message' => 'Erreur lors de la réservation',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function associerProduit(Request $request, $id): JsonResponse
    {
        $request->validate([
            'idProduit' => 'required|exists:produits,idProduit',
        ]);

        $stock = Stock::find($id);
        if (!$stock) {
            return response()->json(['message' => 'Stock non trouvé'], 404);
        }

        if (!$this->checkStockAccess($stock)) {
            return response()->json(['message' => 'Accès non autorisé à ce stock'], 403);
        }

        $commercant = $this->getCommercant();
        $produit = Produit::find($request->idProduit);
        if (!$produit || $produit->idCommercant != $commercant->idCommercant) {
            return response()->json(['message' => 'Produit non trouvé ou non autorisé'], 403);
        }

        $existingStock = Stock::where('idProduit', $request->idProduit)->first();
        if ($existingStock && $existingStock->idStock != $id) {
            return response()->json([
                'message' => 'Un stock existe déjà pour ce produit',
                'stock_existant' => $existingStock
            ], 409);
        }

        $stock->update(['idProduit' => $request->idProduit]);

        return response()->json([
            'message' => 'Stock associé au produit avec succès',
            'stock' => $stock->fresh(['produit.categorie'])
        ]);
    }

    public function stocksSansProduit(): JsonResponse
    {
        $user = auth()->user();
        if ($user->idRole !== 1) {
            return response()->json(['message' => 'Accès non autorisé'], 403);
        }

        $stocksSansProduit = Stock::whereNull('idProduit')
            ->get()
            ->map(function ($stock) {
                return [
                    'idStock' => $stock->idStock,
                    'code_stock' => $stock->code_stock,
                    'quantite_disponible' => $stock->quantite_disponible,
                    'quantite_reservee' => $stock->quantite_reservee,
                    'stock_entree' => $stock->stock_entree,
                    'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
                    'seuil_alerte' => $stock->seuil_alerte,
                    'statut_automatique' => $stock->statut_automatique,
                    'date_derniere_maj' => $stock->date_derniere_maj,
                    'created_at' => $stock->created_at,
                ];
            });

        return response()->json($stocksSansProduit);
    }

    public function stocksRupture(): JsonResponse
    {
        $commercant = $this->getCommercant();

        if (!$commercant) {
            return response()->json([
                'success' => false,
                'message' => 'Vendeur/Commerçant non trouvé'
            ], 404);
        }

        $entityId = $commercant->idCommercant;

        $stocksRupture = Stock::with(['produit.categorie', 'produit.commercant.vendeur'])
            ->where('quantite_disponible', '<=', 0)
            ->whereHas('produit', function($q) use ($entityId) {
                $q->where('idCommercant', $entityId);
            })
            ->get()
            ->map(function ($stock) {
                return [
                    'idStock' => $stock->idStock,
                    'code_stock' => $stock->code_stock,
                    'nom_produit' => $stock->produit ? $stock->produit->nom_produit : 'N/A',
                    'categorie' => $stock->produit && $stock->produit->categorie
                        ? $stock->produit->categorie->nom_categorie
                        : 'N/A',
                    'prix_unitaire' => $stock->produit ? $stock->produit->prix_unitaire : 0,
                    'quantite_disponible' => $stock->quantite_disponible,
                    'stock_entree' => $stock->stock_entree,
                    'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
                    'statut_automatique' => $stock->statut_automatique,
                    'vendeur' => $stock->produit && $stock->produit->commercant && $stock->produit->commercant->vendeur
                        ? $stock->produit->commercant->vendeur->nom_entreprise
                        : 'N/A',
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $stocksRupture
        ]);
    }

    public function testerAlerte($id): JsonResponse
    {
        try {
            $stock = Stock::find($id);
            if (!$stock) {
                return response()->json(['message' => 'Stock non trouvé'], 404);
            }

            if (!$this->checkStockAccess($stock)) {
                return response()->json(['message' => 'Accès non autorisé à ce stock'], 403);
            }

            if (!$stock->produit) {
                return response()->json([
                    'message' => 'Ce stock n\'a pas de produit associé. Impossible d\'envoyer l\'alerte.',
                    'stock_id' => $stock->idStock,
                    'idProduit' => $stock->idProduit
                ], 400);
            }

            $stock->envoyerAlerteSeuil();

            return response()->json([
                'message' => 'Alerte envoyée avec succès',
                'stock' => [
                    'idStock' => $stock->idStock,
                    'nom_produit' => $stock->produit->nom_produit,
                    'quantite_disponible' => $stock->quantite_disponible,
                    'stock_entree' => $stock->stock_entree,
                    'derniere_alerte_envoyee' => $stock->derniere_alerte_envoyee
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de l\'envoi de l\'alerte',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }

    // Afficher un stock spécifique
    public function show($id): JsonResponse
    {
        try {
            $stock = Stock::with(['produit.categorie', 'produit.medias'])->find($id);
            if (!$stock) {
                return response()->json(['message' => 'Stock non trouvé'], 404);
            }

            if (!$this->checkStockAccess($stock)) {
                return response()->json(['message' => 'Accès non autorisé à ce stock'], 403);
            }

            return response()->json([
                'success' => true,
                'data' => $stock
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du stock',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function publierStock(Request $request, $idStock): JsonResponse
    {
        try {
            $stock = Stock::with(['produit'])->find($idStock);
            if (!$stock) {
                return response()->json(['message' => 'Stock non trouvé'], 404);
            }

            $commercant = $this->getCommercant();
            if (!$commercant) {
                return response()->json(['message' => 'Commerçant non trouvé'], 404);
            }

            $commercantId = $commercant->idCommercant;

            if ($stock->quantite_disponible <= 0) {
                return response()->json([
                    'message' => 'Impossible de publier un stock avec une quantité disponible nulle ou négative'
                ], 400);
            }

            DB::beginTransaction();

            if ($stock->produit) {
                $stock->produit->update([
                    'statut' => 'actif',
                    'date_publication' => now(),
                    'nom_produit' => $request->nom_produit,
                    'description' => $request->description,
                    'prix_unitaire' => $request->prix_unitaire,
                    'prix_promotion' => $request->prix_promotion,
                    'idCategorie' => $request->idCategorie,
                    'image_principale' => $request->image_principale,
                    'images_supplementaires' => $request->images_supplementaires ? json_encode($request->images_supplementaires) : null,
                ]);
                $message = 'Produit publié avec succès';
                $produit = $stock->produit;
            } else {
                $request->validate([
                    'nom_produit' => 'required|string|max:255',
                    'description' => 'nullable|string',
                    'prix_unitaire' => 'required|numeric|min:0',
                    'idCategorie' => 'required|exists:categories,idCategorie',
                    'prix_promotion' => 'nullable|numeric|min:0',
                    'image_principale' => 'nullable|string',
                    'images_supplementaires' => 'nullable|array',
                ]);

                $produit = Produit::create([
                    'nom_produit' => $request->nom_produit,
                    'description' => $request->description,
                    'prix_unitaire' => $request->prix_unitaire,
                    'prix_promotion' => $request->prix_promotion,
                    'idCategorie' => $request->idCategorie,
                    'idCommercant' => $commercantId,
                    'idStock' => $stock->idStock,
                    'image_principale' => $request->image_principale,
                    'images_supplementaires' => $request->images_supplementaires ? json_encode($request->images_supplementaires) : null,
                    'statut' => 'actif',
                    'date_publication' => now(),
                ]);

                $stock->update(['idProduit' => $produit->idProduit]);
                $message = 'Produit créé et publié avec succès';
            }

            DB::commit();

            return response()->json([
                'message' => $message,
                'produit' => $produit->load(['categorie', 'stock']),
                'stock' => $stock->fresh()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Erreur lors de la publication du stock',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getInfosPourPublication($idStock): JsonResponse
    {
        try {
            $stock = Stock::with(['produit.categorie'])->find($idStock);
            if (!$stock) {
                return response()->json(['message' => 'Stock non trouvé'], 404);
            }

            $commercant = $this->getCommercant();
            if (!$commercant) {
                return response()->json(['message' => 'Commerçant non trouvé'], 404);
            }

            $data = [
                'stock' => [
                    'idStock' => $stock->idStock,
                    'code_stock' => $stock->code_stock,
                    'quantite_disponible' => $stock->quantite_disponible,
                    'quantite_reservee' => $stock->quantite_reservee,
                    'stock_entree' => $stock->stock_entree,
                    'quantite_reellement_disponible' => $stock->quantite_reellement_disponible,
                    'seuil_alerte' => $stock->seuil_alerte,
                    'statut_automatique' => $stock->statut_automatique,
                    'situation' => $stock->situation,
                    'valeur' => $stock->valeur,
                    'date_derniere_maj' => $stock->date_derniere_maj,
                ]
            ];

            if ($stock->produit) {
                $data['produit'] = [
                    'idProduit' => $stock->produit->idProduit,
                    'nom_produit' => $stock->produit->nom_produit,
                    'description' => $stock->produit->description,
                    'prix_unitaire' => $stock->produit->prix_unitaire,
                    'prix_promotion' => $stock->produit->prix_promotion,
                    'idCategorie' => $stock->produit->idCategorie,
                    'categorie_nom' => $stock->produit->categorie->nom_categorie,
                    'image_principale' => $stock->produit->image_principale,
                    'images_supplementaires' => $stock->produit->images_supplementaires,
                    'statut' => $stock->produit->statut,
                ];
            } else {
                $data['produit'] = [
                    'nom_produit' => 'Produit basé sur stock ' . $stock->code_stock,
                    'description' => '',
                    'prix_unitaire' => 0,
                    'prix_promotion' => null,
                    'idCategorie' => null,
                    'image_principale' => null,
                    'images_supplementaires' => null,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des informations',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}