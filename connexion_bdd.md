# Configuration de Connexion à la Base de Données

## Fichiers de Configuration

### 1. Fichier Principal : `.env`
Le fichier `.env` contient les variables d'environnement pour la connexion :

```env
# Configuration Base de Données
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vententsika_db
DB_USERNAME=root
DB_PASSWORD=

# Configuration Application
APP_NAME=Laravel
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
```

### 2. Fichier de Configuration Laravel : `config/database.php`
Le fichier `config/database.php` utilise les variables du `.env` :

```php
'mysql' => [
    'driver' => 'mysql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'forge'),
    'username' => env('DB_USERNAME', 'forge'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'strict' => true,
    'engine' => null,
],
```

## Paramètres de Connexion Actuels

| Paramètre | Valeur | Description |
|-----------|---------|-------------|
| **Driver** | mysql | SGBD utilisé |
| **Hôte** | 127.0.0.1 | Serveur local |
| **Port** | 3306 | Port MySQL par défaut |
| **Base** | vententsika_db | Nom de votre BDD |
| **Utilisateur** | root | Utilisateur MySQL |
| **Mot de passe** | (vide) | Pas de mot de passe |
| **Charset** | utf8mb4 | Support Unicode complet |
| **Collation** | utf8mb4_unicode_ci | Tri Unicode |

## Connexion via Code

### Modèle Eloquent (Laravel)
Les modèles utilisent Eloquent pour se connecter automatiquement :

```php
// Exemple : Modèle Utilisateur
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Utilisateur extends Authenticatable
{
    protected $table = 'utilisateurs';
    protected $primaryKey = 'idUtilisateur';
    
    // Connexion automatique via Eloquent
}
```

### Connexion Manuelle (si nécessaire)
```php
use Illuminate\Support\Facades\DB;

// Connexion directe
$users = DB::table('utilisateurs')->get();

// Connexion avec PDO
$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=vententsika_db',
    'root',
    '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
```

## Sécurité

### 🔒 Mesures de Sécurité
- **Fichier .env ignoré par Git** (.gitignore)
- **Mots de passe non exposés** dans le code
- **Variables d'environnement** pour la configuration
- **Connexions sécurisées** via Laravel Sanctum

### ⚠️ Recommandations
1. **Utiliser un mot de passe** pour MySQL en production
2. **Créer un utilisateur dédié** pour l'application
3. **Utiliser SSL** pour les connexions distantes
4. **Limiter les privilèges** de l'utilisateur BDD

## Test de Connexion

### Commande Artisan
```bash
php artisan tinker
>>> DB::connection()->getPdo();
>>> // Affiche les infos de connexion si réussie
```

### Script de Test
```php
<?php
require_once 'vendor/autoload.php';

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;dbname=vententsika_db',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "✅ Connexion réussie à la base de données";
} catch (PDOException $e) {
    echo "❌ Erreur de connexion: " . $e->getMessage();
}
```

## Résumé

Votre connexion utilise la **configuration standard Laravel** avec :
- Serveur MySQL local (127.0.0.1:3306)
- Base de données `vententsika_db`
- Authentification via Eloquent ORM
- Gestion sécurisée des identifiants via `.env`
