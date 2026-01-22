# Organisation du Projet Laravel

Le projet suit l'architecture standard de Laravel avec une organisation en dossiers clairs :

## 📁 Structure Générale du Projet

```
Projet/
├── back/                    # Backend Laravel
│   ├── app/                # Logique de l'application
│   ├── bootstrap/          # Démarrage de l'application
│   ├── config/             # Fichiers de configuration
│   ├── database/           # Base de données
│   ├── public/             # Fichiers publics
│   ├── resources/          # Vues et assets
│   ├── routes/             # Routes de l'application
│   ├── storage/            # Fichiers stockés
│   └── tests/              # Tests unitaires
├── front/                  # Frontend React
└── Vente-Ntsika/           # Documentation
```

## 🎯 Dossier `app/` - Cœur de l'Application

### `app/Http/` - Gestion des Requêtes HTTP
```
app/Http/
├── Controllers/            # Contrôleurs MVC
│   ├── AnalyticsController.php
│   ├── ClientController.php
│   ├── CommandeController.php
│   ├── LivraisonController.php
│   ├── PanierController.php
│   ├── ProduitController.php
│   ├── StockController.php
│   └── VendeurLienController.php
├── Middleware/             # Middleware HTTP
│   ├── Authenticate.php
│   ├── CheckCommercantStatus.php
│   ├── CheckVendeurStatus.php
│   └── Cors.php
└── Kernel.php              # Gestion des middleware
```

### `app/Models/` - Modèles de Données
```
app/Models/
├── Administrateur.php     # Admin système
├── Analytics.php          # Analytics et statistiques
├── Categorie.php          # Catégories de produits
├── Client.php             # Clients
├── Commande.php           # Commandes
├── CommandeProd.php       # Lignes de commande
├── Commercant.php         # Commerçants/Vendeurs
├── Livraison.php          # Livraisons
├── Media.php              # Médias (images/vidéos)
├── Panier.php             # Paniers d'achat
├── Paiement.php           # Paiements
├── Produit.php            # Produits
├── Role.php               # Rôles utilisateurs
├── Stock.php              # Gestion des stocks
├── Utilisateur.php        # Utilisateurs de base
├── Vendeur.php            # Vendeurs
└── VendeurLien.php        # Liens vendeurs
```

### `app/Services/` - Services Métier
```
app/Services/
└── GestionStockService.php  # Logique de gestion des stocks
```

### `app/Providers/` - Fournisseurs de Services
```
app/Providers/
├── AppServiceProvider.php
├── AuthServiceProvider.php
├── BroadcastServiceProvider.php
└── RouteServiceProvider.php
```

## ⚙️ Dossier `config/` - Configuration

```
config/
├── app.php              # Configuration application
├── auth.php             # Authentification
├── broadcasting.php     # WebSockets
├── cache.php            # Cache
├── cors.php             # CORS (Cross-Origin)
├── database.php         # Base de données
├── filesystems.php      # Système de fichiers
├── mail.php             # Email
├── queue.php            # Files d'attente
├── sanctum.php          # Authentification API
├── services.php         # Services externes
└── session.php          # Sessions
```

## 🗄️ Dossier `database/` - Base de Données

### `database/migrations/` - Migrations
```
database/migrations/
├── 2025_01_01_000001_create_roles_table.php
├── 2025_01_01_000002_create_media_table.php
├── 2025_01_01_000003_create_categories_table.php
├── 2025_01_01_000004_create_utilisateurs_table.php
├── 2025_01_01_000005_create_vendeurs_table.php
├── 2025_01_01_000006_create_commercants_table.php
├── 2025_01_01_000007_create_clients_table.php
├── 2025_01_01_000008_create_stocks_table.php
├── 2025_01_01_000009_create_produits_table.php
├── 2025_01_01_000010_create_produit_media_table.php
├── 2025_01_01_000011_create_commandes_table.php
├── 2025_01_01_000012_create_paiements_table.php
├── 2025_01_01_000013_create_commande_prods_table.php
├── 2025_01_01_000014_create_livraisons_table.php
├── 2025_01_01_000015_create_password_reset_codes_table.php
├── 2025_01_01_000016_create_analytics_cache_table.php
├── 2025_01_01_000017_create_vendeur_liens_table.php
├── 2025_01_01_000019_modify_stocks_table.php
├── 2025_10_08_140945_add_id_produit_to_stocks_table.php
├── 2025_10_08_153028_create_paniers_table.php
├── 2025_10_15_055618_create_administrateurs_table.php
├── 2025_10_15_062113_add_derniere_connexion_to_utilisateurs_table.php
├── 2025_10_15_073659_create_admin_password_reset_codes_table.php
├── 2025_10_21_065529_create_email_verifications_table.php
├── 2025_10_21_114138_update_statut_enum_in_commande_prods.php
├── 2025_10_21_120343_update_methode_paiement_in_paiements_table.php
├── 2025_10_21_132201_add_montant_deja_paye_to_commandes_table.php
├── 2025_10_22_081622_add_derniere_alerte_envoyee_to_stocks_table.php
├── 2025_10_22_122913_add_date_publication_to_produits_table.php
├── 2025_10_22_124640_add_images_to_produits_table.php
├── 2025_10_23_085939_simple_fix_stocks_produits_relation.php
├── 2025_10_27_052403_fix_produits_idstock_nullable.php
├── 2025_10_28_084136_update_paiements_table_methods.php
├── 2025_10_29_043514_add_date_livraison_to_commandes_table.php
├── 2025_10_31_095247_create_admin_invitations_table.php
├── 2025_10_31_125839_create_admin_demandes_table.php
├── 2025_10_31_130246_add_approbation_fields_to_admin_invitations_table.php
├── 2026_01_09_093848_add_quantite_reellement_disponible_to_stocks_table.php
├── 2026_01_09_122029_make_password_client_nullable_in_clients_table.php
├── 2026_01_20_000001_create_employes_table.php
├── 2026_01_20_000002_create_absences_table.php
├── 2026_01_20_000003_create_missions_table.php
└── ... (autres migrations)
```

### `database/seeders/` - Données de Test
```
database/seeders/
├── CategorieSeeder.php
├── DatabaseSeeder.php
└── RoleSeeder.php
```

## 🛣️ Dossier `routes/` - Routes de l'Application

```
routes/
├── api.php              # Routes API (REST)
├── channels.php         # Broadcasting channels
├── console.php          # Commandes Artisan
└── web.php              # Routes web (si nécessaire)
```

### Exemple de Routes API
```php
// routes/api.php
Route::middleware('auth:sanctum')->group(function () {
    // Routes produits
    Route::apiResource('produits', ProduitController::class);
    
    // Routes commandes
    Route::apiResource('commandes', CommandeController::class);
    
    // Routes spécifiques
    Route::post('commandes/{id}/annuler', [CommandeController::class, 'annuler']);
    Route::post('commandes/{id}/valider', [CommandeController::class, 'valider']);
});
```

## 📦 Dossier `storage/` - Stockage

```
storage/
├── app/                  # Fichiers application
├── framework/            # Cache, sessions, logs
│   ├── cache/
│   ├── sessions/
│   └── views/
└── logs/                 # Logs d'erreur
```

## 🌐 Dossier `public/` - Fichiers Publics

```
public/
├── index.php             # Point d'entrée
├── .htaccess             # Configuration Apache
└── storage/              # Liens vers fichiers uploadés
    ├── images/
    ├── media/
    └── produits/
```

## 🧪 Dossier `tests/` - Tests

```
tests/
├── Feature/              # Tests fonctionnels
├── Unit/                 # Tests unitaires
├── CreatesApplication.php
└── TestCase.php
```

## 🔄 Flux de Requête Standard

1. **Requête HTTP** → `public/index.php`
2. **Kernel HTTP** → `app/Http/Kernel.php`
3. **Middleware** → `app/Http/Middleware/`
4. **Route** → `routes/api.php`
5. **Contrôleur** → `app/Http/Controllers/`
6. **Modèle** → `app/Models/`
7. **Base de Données** → MySQL
8. **Réponse** → JSON

## 🎨 Conventions Laravel Respectées

### ✅ Conventions de Nommage
- **Contrôleurs** : `NomController.php`
- **Modèles** : `Nom.php` (singulier)
- **Tables** : `noms` (pluriel)
- **Migrations** : `YYYY_MM_DD_HHMMSS_create_table.php`
- **Routes** : RESTful standards

### ✅ Patterns Architecture
- **MVC** : Séparation claire Modèle-Vue-Contrôleur
- **Repository** : Via Eloquent ORM
- **Service** : `app/Services/` pour logique métier
- **Middleware** : Pour authentification et CORS

### ✅ Bonnes Pratiques
- **Namespaces** : `App\Http\Controllers`
- **Dependency Injection** : Via constructeur
- **Validation** : Request classes
- **Error Handling** : Try/Catch avec rollback
- **Logging** : `Log::error()`

## 📊 Statistiques de l'Organisation

| Dossier | Fichiers | Rôle |
|---------|----------|------|
| `app/Http/Controllers/` | 13+ | Logique API |
| `app/Models/` | 20+ | Données |
| `database/migrations/` | 40+ | Structure BDD |
| `config/` | 15+ | Configuration |
| `routes/` | 4 | Routage |

Cette organisation facilite la maintenance, l'évolution et la collaboration en équipe !
