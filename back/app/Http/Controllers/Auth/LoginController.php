<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        try {
            // Trouver l'utilisateur par email
            $utilisateur = Utilisateur::where('email', $request->email)->first();

            // Vérifier le mot de passe
            if (!$utilisateur || !Hash::check($request->password, $utilisateur->mot_de_passe)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email ou mot de passe incorrect'
                ], 401);
            }

            // Authentifier l'utilisateur
            Auth::login($utilisateur);

            // Mettre à jour la dernière connexion
            $utilisateur->update([
                'derniere_connexion' => now(),
                'ip_connexion' => request()->ip()
            ]);

            // Créer le token Sanctum
            $token = $utilisateur->createToken('auth-token')->plainTextToken;

            // Préparer la réponse avec des données nettoyées
            $userData = [
                'id' => $utilisateur->id,
                'nom' => $utilisateur->nom,
                'prenom' => $utilisateur->prenom,
                'email' => $utilisateur->email,
                'telephone' => $utilisateur->telephone,
                'entreprise' => $utilisateur->entreprise,
                'role' => $utilisateur->role,
                'derniere_connexion' => $utilisateur->derniere_connexion,
                'email_verified_at' => $utilisateur->email_verified_at,
                'created_at' => $utilisateur->created_at,
                'updated_at' => $utilisateur->updated_at,
            ];

            return response()->json([
                'success' => true,
                'message' => 'Connexion réussie',
                'user' => $userData,
                'token' => $token
            ], 200);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la connexion: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur serveur lors de la connexion'
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            if ($request->user()) {
                $request->user()->tokens()->delete();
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
