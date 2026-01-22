<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Commande;
use App\Models\CommandeProd;
use App\Models\Panier;
use App\Models\Vendeur;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    // ===== MÉTHODE HELPER POUR RÉCUPÉRER LE VENDEUR/COMMERCANT =====
    private function getVendeur()
    {
        $user = auth()->user();
        
        if (!$user) {
            Log::warning('⚠️ Aucun utilisateur authentifié');
            return null;
        }

        Log::info('🔍 Recherche vendeur/commerçant', [
            'user_id' => $user->idUtilisateur,
            'email' => $user->email
        ]);

        // D'abord essayer de récupérer via la relation commercant
        $commercant = $user->commercant;
        if ($commercant) {
            Log::info('✅ Commerçant trouvé', ['commercant_id' => $commercant->idCommercant]);
            return $commercant;
        }

        // Sinon essayer via la relation vendeur
        $vendeur = $user->vendeur;
        if ($vendeur) {
            Log::info('✅ Vendeur trouvé', ['vendeur_id' => $vendeur->idVendeur]);
            return $vendeur;
        }

        Log::warning('⚠️ Ni vendeur ni commerçant trouvé pour utilisateur', [
            'user_id' => $user->idUtilisateur
        ]);

        return null;
    }

    // Liste tous les clients
    public function index(): JsonResponse
    {
        try {
            $entity = $this->getVendeur(); // Peut être commercant ou vendeur

            if (!$entity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vendeur/Commerçant non trouvé'
                ], 404);
            }

            // ⭐ CORRECTION: TOUJOURS utiliser idCommercant
            $entityId = $entity->idCommercant ?? $entity->idVendeur;

            Log::info('📋 Récupération clients', [
                'entity_type' => get_class($entity),
                'entity_id' => $entityId,
                'using_column' => 'idCommercant'
            ]);

            // Récupérer tous les clients
            $clients = Client::all();

            // Formater les données avec les statistiques
            $clientsFormatted = $clients->map(function($client) use ($entityId) {
                // ⭐ TOUJOURS utiliser idCommercant
                $commandes = CommandeProd::where('idClient', $client->idClient)
                    ->whereHas('produit', function($query) use ($entityId) {
                        $query->where('idCommercant', $entityId);
                    })
                    ->with(['produit', 'commande'])
                    ->get();

                return [
                    'idClient' => $client->idClient,
                    'nom_prenom_client' => $client->nom_prenom_client,
                    'email_client' => $client->email_client,
                    'adresse_client' => $client->adresse_client,
                    'cin_client' => $client->cin_client,
                    'telephone_client' => $client->telephone_client,
                    'commandes_count' => $commandes->count(),
                    'total_commandes' => $commandes->sum('sous_total'),
                    'derniere_commande' => $commandes->sortByDesc('created_at')->first()?->created_at,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $clientsFormatted
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur récupération clients', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des clients',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // Afficher un client spécifique
    public function show($id): JsonResponse
    {
        try {
            $vendeur = $this->getVendeur();

            if (!$vendeur) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vendeur non trouvé'
                ], 404);
            }

            $client = Client::find($id);

            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client non trouvé'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $client
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur récupération client', [
                'client_id' => $id,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération du client',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // Créer un nouveau client
    public function store(Request $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $vendeur = $this->getVendeur();

            if (!$vendeur) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vendeur non trouvé'
                ], 404);
            }

            Log::info('📝 Tentative de création client', $request->all());

            $request->validate([
                'nom_prenom_client' => 'required|string|max:255',
                'email_client' => 'required|string|email|max:255|unique:clients',
                'adresse_client' => 'required|string|max:500',
                'cin_client' => 'required|string|max:20|unique:clients',
                'telephone_client' => 'required|string|max:20',
            ]);

            $clientData = [
                'nom_prenom_client' => $request->nom_prenom_client,
                'email_client' => $request->email_client,
                'adresse_client' => $request->adresse_client,
                'cin_client' => $request->cin_client,
                'telephone_client' => $request->telephone_client,
            ];

            // ⭐ PAS DE MOT DE PASSE pour les clients
            $client = Client::create($clientData);

            DB::commit();

            Log::info('✅ Client créé avec succès', ['client_id' => $client->idClient]);

            return response()->json([
                'success' => true,
                'message' => 'Client créé avec succès',
                'data' => $client
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            Log::error('❌ Erreur validation création client', [
                'errors' => $e->errors(),
                'data' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('❌ Erreur création client', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du client',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // Mettre à jour un client
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $vendeur = $this->getVendeur();

            if (!$vendeur) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vendeur non trouvé'
                ], 404);
            }

            $client = Client::find($id);

            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client non trouvé'
                ], 404);
            }

            $request->validate([
                'nom_prenom_client' => 'string|max:255',
                'email_client' => 'string|email|max:255|unique:clients,email_client,' . $id . ',idClient',
                'adresse_client' => 'string|max:500',
                'cin_client' => 'string|max:20|unique:clients,cin_client,' . $id . ',idClient',
                'telephone_client' => 'string|max:20',
            ]);

            $data = $request->only([
                'nom_prenom_client',
                'email_client',
                'adresse_client',
                'cin_client',
                'telephone_client',
            ]);

            $client->update($data);

            Log::info('✅ Client mis à jour', ['client_id' => $id]);

            return response()->json([
                'success' => true,
                'message' => 'Client mis à jour avec succès',
                'data' => $client
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur mise à jour client', [
                'client_id' => $id,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du client',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // Statistiques des clients
// Statistiques des clients
public function statistiques(): JsonResponse
{
    try {
        $entity = $this->getVendeur();

        if (!$entity) {
            return response()->json([
                'success' => false,
                'message' => 'Vendeur/Commerçant non trouvé'
            ], 404);
        }

        // ⭐ CORRECTION: TOUJOURS utiliser idCommercant
        $entityId = $entity->idCommercant ?? $entity->idVendeur;

        Log::info('📊 Calcul statistiques clients', [
            'entity_type' => get_class($entity),
            'entity_id' => $entityId,
            'using_column' => 'idCommercant'
        ]);

        // Total de clients
        $totalClients = Client::count();

        // ⭐ TOUJOURS chercher par idCommercant
        $clientsAvecCommandes = CommandeProd::whereHas('produit', function($query) use ($entityId) {
            $query->where('idCommercant', $entityId);
        })
        ->distinct()
        ->count('idClient');

        // Taux de conversion
        $tauxConversion = $totalClients > 0 ? ($clientsAvecCommandes / $totalClients) * 100 : 0;

        $stats = [
            'total_clients' => $totalClients,
            'clients_avec_commandes' => $clientsAvecCommandes,
            'clients_avec_paniers' => 0,
            'taux_conversion' => round($tauxConversion, 2),
        ];

        Log::info('✅ Statistiques calculées', $stats);

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);

    } catch (\Exception $e) {
        Log::error('❌ Erreur statistiques clients', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Erreur lors du calcul des statistiques',
            'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
        ], 500);
    }
}

    // Supprimer un client
    public function destroy($id): JsonResponse
    {
        DB::beginTransaction();

        try {
            $vendeur = $this->getVendeur();

            if (!$vendeur) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vendeur non trouvé'
                ], 404);
            }

            $client = Client::find($id);

            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client non trouvé'
                ], 404);
            }

            // Vérifier les dépendances
            $hasCommandes = Commande::where('idClient', $id)->exists();
            $hasCommandesProd = CommandeProd::where('idClient', $id)->exists();

            if ($hasCommandes || $hasCommandesProd) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer ce client car il a des commandes associées'
                ], 422);
            }

            $client->delete();

            DB::commit();

            Log::info('✅ Client supprimé', ['client_id' => $id]);

            return response()->json([
                'success' => true,
                'message' => 'Client supprimé avec succès'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('❌ Erreur suppression client', [
                'client_id' => $id,
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du client',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }

    // Rechercher un client
    public function rechercher(Request $request): JsonResponse
    {
        try {
            $vendeur = $this->getVendeur();

            if (!$vendeur) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vendeur non trouvé'
                ], 404);
            }

            $request->validate([
                'email_client' => 'required_without:cin_client|email',
                'cin_client' => 'required_without:email_client|string'
            ]);

            $client = Client::where(function($query) use ($request) {
                if ($request->has('email_client')) {
                    $query->where('email_client', $request->email_client);
                }
                if ($request->has('cin_client')) {
                    $query->orWhere('cin_client', $request->cin_client);
                }
            })->first();

            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Client non trouvé'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $client
            ]);

        } catch (\Exception $e) {
            Log::error('❌ Erreur recherche client', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la recherche du client',
                'error' => config('app.debug') ? $e->getMessage() : 'Erreur serveur'
            ], 500);
        }
    }
}