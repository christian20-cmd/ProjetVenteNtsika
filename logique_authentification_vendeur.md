# Logique d'Authentification Vendeur

## 🔐 **Architecture de l'Authentification Vendeur**

L'authentification des vendeurs dans notre plateforme repose sur une architecture sécurisée et flexible utilisant Laravel Sanctum pour la gestion des tokens API.

---

## 📋 **Flux d'Authentification Complet**

### **1. Modèle de Données - Utilisateur**
```php
// app/Models/Utilisateur.php
class Utilisateur extends Authenticatable
{
    use HasApiTokens, Notifiable;
    
    protected $table = 'utilisateurs';
    protected $primaryKey = 'idUtilisateur';
    
    protected $fillable = [
        'prenomUtilisateur',
        'nomUtilisateur', 
        'email',
        'tel',
        'mot_de_passe',
        'idRole',
    ];
    
    // Relation avec le vendeur
    public function vendeur()
    {
        return $this->hasOne(Vendeur::class, 'idUtilisateur');
    }
    
    // Méthode d'authentification Laravel
    public function getAuthPassword()
    {
        return $this->mot_de_passe;
    }
}
```

### **2. Modèle Spécialisé - Vendeur**
```php
// app/Models/Vendeur.php
class Vendeur extends Model
{
    protected $table = 'vendeurs';
    protected $primaryKey = 'idVendeur';
    
    protected $fillable = [
        'idUtilisateur',
        'nom_entreprise',
        'adresse_entreprise',
        'description',
        'logo_image',
        'statut_validation',
        'commission_pourcentage',
    ];
    
    // Relation avec l'utilisateur de base
    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur');
    }
    
    // Gestion des liens de profil
    public function genererLien()
    {
        // Désactiver les anciens liens
        $this->liens()->update(['is_active' => false]);
        
        // Créer nouveau lien valide 24h
        return $this->liens()->create([
            'token' => VendeurLien::generateToken(),
            'expires_at' => now()->addHours(24),
            'is_active' => true
        ]);
    }
}
```

---

## 🔑 **Processus de Login Vendeur**

### **Étape 1 : Validation des Données**
```php
// app/Http/Controllers/Auth/LoginController.php
public function login(Request $request)
{
    // Validation stricte des entrées
    $validator = Validator::make($request->all(), [
        'email' => 'required|email',
        'password' => 'required|string|min:6',
    ], [
        'email.required' => 'L\'email est requis',
        'email.email' => 'L\'email doit être valide',
        'password.required' => 'Le mot de passe est requis',
        'password.min' => 'Le mot de passe doit contenir au moins 6 caractères',
    ]);
}
```

### **Étape 2 : Vérification de l'Utilisateur**
```php
// Recherche de l'utilisateur par email
$utilisateur = Utilisateur::where('email', $request->email)->first();

if (!$utilisateur) {
    Log::warning('Tentative de connexion avec email inexistant: ' . $request->email);
    return response()->json([
        'success' => false,
        'message' => 'Email ou mot de passe incorrect'
    ], 401);
}
```

### **Étape 3 : Vérification du Mot de Passe**
```php
// Vérification sécurisée du mot de passe
if (!Hash::check($request->password, $utilisateur->mot_de_passe)) {
    Log::warning('Mot de passe incorrect pour l\'utilisateur: ' . $utilisateur->email);
    return response()->json([
        'success' => false,
        'message' => 'Email ou mot de passe incorrect'
    ], 401);
}
```

### **Étape 4 : Gestion des Tokens Sanctum**
```php
// Suppression des anciens tokens (sécurité)
$utilisateur->tokens()->delete();

// Création nouveau token valide 7 jours
$token = $utilisateur->createToken('auth-token', ['*'], now()->addDays(7))->plainTextToken;

// Mise à jour des infos de connexion
$utilisateur->update([
    'derniere_connexion' => now(),
    'ip_connexion' => $request->ip()
]);
```

---

## 🛡️ **Sécurité Implémentée**

### **1. Validation Stricte**
- **Email** : Format valide et obligatoire
- **Mot de passe** : Minimum 6 caractères
- **Messages d'erreur** : Clairs et sécurisés

### **2. Protection contre les Attaques**
```php
// Hashage sécurisé des mots de passe
if (!Hash::check($request->password, $utilisateur->mot_de_passe)) {
    // Log des tentatives infructueuses
    Log::warning('Mot de passe incorrect pour l\'utilisateur: ' . $utilisateur->email);
}
```

### **3. Gestion des Tokens**
- **Unicité** : Un seul token actif par utilisateur
- **Expiration** : 7 jours par défaut
- **Révocation** : Suppression automatique des anciens tokens

### **4. Logging de Sécurité**
```php
// Traçabilité des connexions
Log::info('Connexion réussie pour l\'utilisateur: ' . $utilisateur->email);
Log::warning('Tentative de connexion avec email inexistant: ' . $request->email);
```

---

## 📊 **Structure des Données Retournées**

### **Réponse de Connexion Réussie**
```php
return response()->json([
    'success' => true,
    'message' => 'Connexion réussie',
    'user' => [
        'id' => $utilisateur->id,
        'nom' => $utilisateur->nom,
        'prenom' => $utilisateur->prenom,
        'email' => $utilisateur->email,
        'telephone' => $utilisateur->telephone,
        'entreprise' => $utilisateur->entreprise,
        'role' => $utilisateur->role ?? 'vendeur',
        'derniere_connexion' => $utilisateur->derniere_connexion,
        'email_verified_at' => $utilisateur->email_verified_at,
    ],
    'token' => $token
], 200);
```

---

## 🔄 **Processus de Déconnexion**

### **Révocation des Tokens**
```php
public function logout(Request $request)
{
    try {
        if ($request->user()) {
            // Suppression de tous les tokens utilisateur
            $request->user()->tokens()->delete();
            
            Log::info('Déconnexion réussie pour l\'utilisateur: ' . $request->user()->email);
        }
        
        return response()->json([
            'success' => true,
            'message' => 'Déconnexion réussie'
        ], 200);
    }
}
```

---

## 🎯 **Points Clés de l'Architecture**

### **1. Séparation des Responsabilités**
- **Modèle `Utilisateur`** : Authentification de base
- **Modèle `Vendeur`** : Données spécifiques vendeur
- **Contrôleur `LoginController`** : Logique d'authentification

### **2. Sécurité Multicouche**
- **Validation des entrées**
- **Hashage des mots de passe**
- **Tokens Sanctum**
- **Logging des activités**

### **3. Flexibilité**
- **Rôles extensibles** : Admin, Vendeur, Client
- **Tokens configurables** : Durée et permissions
- **Liens de profil** : Partage sécurisé

### **4. Traçabilité**
- **Dernière connexion** : Date et IP
- **Logs de sécurité** : Tentatives et succès
- **Historique des tokens** : Création et révocation

---

## 📝 **Conclusion**

```
L'authentification vendeur combine sécurité robuste et expérience utilisateur optimale,
grâce à l'utilisation de Laravel Sanctum pour la gestion des tokens API,
d'une validation stricte des données et d'un logging complet des activités de connexion.
```
