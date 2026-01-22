<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        // 🔥 CORRECTION: Validation améliorée
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ], [
            'email.required' => 'L\'email est requis',
            'email.email' => 'L\'email doit être valide',
            'password.required' => 'Le mot de passe est requis',
            'password.min' => 'Le mot de passe doit contenir au moins 6 caractères',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Trouver l'utilisateur par email
            $utilisateur = Utilisateur::where('email', $request->email)->first();

            if (!$utilisateur) {
                Log::warning('Tentative de connexion avec email inexistant: ' . $request->email);
                return response()->json([
                    'success' => false,
                    'message' => 'Email ou mot de passe incorrect'
                ], 401);
            }

            // Vérifier le mot de passe
            if (!Hash::check($request->password, $utilisateur->mot_de_passe)) {
                Log::warning('Mot de passe incorrect pour l\'utilisateur: ' . $utilisateur->email);
                return response()->json([
                    'success' => false,
                    'message' => 'Email ou mot de passe incorrect'
                ], 401);
            }

            // 🔥 CORRECTION: Supprimer les anciens tokens avant d'en créer un nouveau
            $utilisateur->tokens()->delete();

            // Créer un nouveau token Sanctum
            $token = $utilisateur->createToken('auth-token', ['*'], now()->addDays(7))->plainTextToken;

            // Mettre à jour la dernière connexion
            $utilisateur->update([
                'derniere_connexion' => now(),
                'ip_connexion' => $request->ip()
            ]);

            // Préparer les données utilisateur
            $userData = [
                'id' => $utilisateur->id,
                'nom' => $utilisateur->nom,
                'prenom' => $utilisateur->prenom,
                'email' => $utilisateur->email,
                'telephone' => $utilisateur->telephone,
                'entreprise' => $utilisateur->entreprise,
                'role' => $utilisateur->role ?? 'vendeur',
                'derniere_connexion' => $utilisateur->derniere_connexion,
                'email_verified_at' => $utilisateur->email_verified_at,
                'created_at' => $utilisateur->created_at,
                'updated_at' => $utilisateur->updated_at,
            ];

            Log::info('Connexion réussie pour l\'utilisateur: ' . $utilisateur->email);

            return response()->json([
                'success' => true,
                'message' => 'Connexion réussie',
                'user' => $userData,
                'token' => $token
            ], 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la connexion: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Erreur serveur lors de la connexion',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            if ($request->user()) {
                // Supprimer tous les tokens de l'utilisateur
                $request->user()->tokens()->delete();

                Log::info('Déconnexion réussie pour l\'utilisateur: ' . $request->user()->email);
            }

            return response()->json([
                'success' => true,
                'message' => 'Déconnexion réussie'
            ], 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la déconnexion: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la déconnexion'
            ], 500);
        }
    }
}
