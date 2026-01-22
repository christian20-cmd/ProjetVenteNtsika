# Structure Complète des Migrations du Projet

## 📊 **Statistiques**
- **Total des migrations** : 42 fichiers
- **Période** : 2025-01-01 au 2026-01-20
- **Types** : Création de tables + Modifications

---

## 🏗️ **MIGRATIONS DE CRÉATION DE TABLES**

### **1. Tables Fondamentales (2025-01-01)**

| Fichier | Table | Description |
|---------|-------|-------------|
| `000001_create_roles_table.php` | `roles` | Rôles utilisateurs (idRole, libeleRole) |
| `000002_create_media_table.php` | `media` | Médias (images/vidéos) |
| `000003_create_categories_table.php` | `categories` | Catégories de produits |
| `000004_create_utilisateurs_table.php` | `utilisateurs` | Utilisateurs de base |

### **2. Tables Utilisateurs Spécialisés (2025-01-01)**

| Fichier | Table | Description |
|---------|-------|-------------|
| `000005_create_vendeurs_table.php` | `vendeurs` | Vendeurs/Entreprises |
| `000006_create_commercants_table.php` | `commercants` | Commerçants |
| `000007_create_clients_table.php` | `clients` | Clients |
| `000015_create_administrateurs_table.php` | `administrateurs` | Admin système |

### **3. Tables E-commerce (2025-01-01)**

| Fichier | Table | Description |
|---------|-------|-------------|
| `000008_create_stocks_table.php` | `stocks` | Gestion des stocks |
| `000009_create_produits_table.php` | `produits` | Produits du catalogue |
| `000010_create_produit_media_table.php` | `produit_media` | Pivot produits-médias |
| `000011_create_commandes_table.php` | `commandes` | Commandes clients |
| `000012_create_paiements_table.php` | `paiements` | Paiements des commandes |
| `000013_create_commande_prods_table.php` | `commande_prods` | Lignes de commande |
| `000014_create_livraisons_table.php` | `livraisons` | Livraisons des commandes |

### **4. Tables Panier (2025-10-08)**

| Fichier | Table | Description |
|---------|-------|-------------|
| `153028_create_paniers_table.php` | `paniers` | Paniers d'achat |

### **5. Tables Utilitaires (2025-01-01)**

| Fichier | Table | Description |
|---------|-------|-------------|
| `000016_create_analytics_cache_table.php` | `analytics_cache` | Cache analytics |
| `000017_create_vendeur_liens_table.php` | `vendeur_liens` | Liens vendeurs |

### **6. Tables Authentification (2025-10-15)**

| Fichier | Table | Description |
|---------|-------|-------------|
| `073659_create_admin_password_reset_codes_table.php` | `admin_password_reset_codes` | Reset mot de passe admin |

### **7. Tables Vérification (2025-10-21)**

| Fichier | Table | Description |
|---------|-------|-------------|
| `065529_create_email_verifications_table.php` | `email_verifications` | Vérification emails |

### **8. Tables Administration (2025-10-31)**

| Fichier | Table | Description |
|---------|-------|-------------|
| `095247_create_admin_invitations_table.php` | `admin_invitations` | Invitations admin |
| `125839_create_admin_demandes_table.php` | `admin_demandes` | Demandes admin |

### **9. Tables Ressources Humaines (2026-01-20)**

| Fichier | Table | Description |
|---------|-------|-------------|
| `000001_create_employes_table.php` | `employes` | Employés RH |
| `000002_create_absences_table.php` | `absences` | Gestion absences |
| `000003_create_missions_table.php` | `missions` | Missions employés |

---

## 🔧 **MIGRATIONS DE MODIFICATION**

### **Modifications Stocks (2025-10-08)**

| Fichier | Modification | Impact |
|---------|--------------|--------|
| `000019_modify_stocks_table.php` | Modification structure stocks | Mise à jour champs |
| `140945_add_id_produit_to_stocks_table.php` | Ajout `idProduit` | Lien vers produits |
| `081622_add_derniere_alerte_envoyee_to_stocks_table.php` | Ajout `derniere_alerte_envoyee` | Suivi alertes |
| `093848_add_quantite_reellement_disponible_to_stocks_table.php` | Ajout `quantite_reellement_disponible` | Stock réel |

### **Modifications Utilisateurs (2025-10-15)**

| Fichier | Modification | Impact |
|---------|--------------|--------|
| `062113_add_derniere_connexion_to_utilisateurs_table.php` | Ajout `derniere_connexion` | Suivi connexion |

### **Modifications Produits (2025-10-22)**

| Fichier | Modification | Impact |
|---------|--------------|--------|
| `122913_add_date_publication_to_produits_table.php` | Ajout `date_publication` | Publication produits |
| `124640_add_images_to_produits_table.php` | Ajout `images` | Images produits |

### **Modifications Commandes (2025-10-21)**

| Fichier | Modification | Impact |
|---------|--------------|--------|
| `114138_update_statut_enum_in_commande_prods.php` | MAJ enum `statut` | Nouveaux statuts |
| `132201_add_montant_deja_paye_to_commandes_table.php` | Ajout `montant_deja_paye` | Suivi paiements |
| `043514_add_date_livraison_to_commandes_table.php` | Ajout `date_livraison` | Date livraison |

### **Modifications Paiements (2025-10-21)**

| Fichier | Modification | Impact |
|---------|--------------|--------|
| `120343_update_methode_paiement_in_paiements_table.php` | MAJ enum `methode_paiement` | Nouvelles méthodes |
| `084136_update_paiements_table_methods.php` | MAJ méthodes paiement | Corrections |

### **Modifications Relations (2025-10-23)**

| Fichier | Modification | Impact |
|---------|--------------|--------|
| `085939_simple_fix_stocks_produits_relation.php` | Fix relation stocks-produits | Correction FK |
| `052403_fix_produits_idstock_nullable.php` | Rendre `idStock` nullable | Flexibilité |

### **Modifications Clients (2026-01-09)**

| Fichier | Modification | Impact |
|---------|--------------|--------|
| `122029_make_password_client_nullable_in_clients_table.php` | `password_client` nullable | Authentification flexible |

### **Modifications Administration (2025-10-31)**

| Fichier | Modification | Impact |
|---------|--------------|--------|
| `130246_add_approbation_fields_to_admin_invitations_table.php` | Champs approbation | Workflow admin |

---

## 📈 **Chronologie des Évolutions**

### **Phase 1 : Base (Janvier 2025)**
- Structure utilisateur complète
- Système e-commerce fonctionnel
- Gestion des stocks et produits

### **Phase 2 : Fonctionnalités (Octobre 2025)**
- Panier d'achat
- Administration avancée
- Vérification emails
- Analytics et suivi

### **Phase 3 : Corrections (Octobre 2025 - Janvier 2026)**
- Fixes de relations
- Améliorations UX
- Flexibilité authentification

### **Phase 4 : Extension (Janvier 2026)**
- Module Ressources Humaines
- Gestion absences et missions

---

## 🎯 **Architecture des Tables**

### **Structure Type Laravel**
```php
Schema::create('table_name', function (Blueprint $table) {
    $table->id('idTable');           // Primary key personnalisée
    $table->string('champ');         // Champs texte
    $table->timestamps();            // created_at, updated_at
    $table->foreignId('idAutre')     // Clés étrangères
          ->constrained('autre_table')
          ->onDelete('cascade');
});
```

### **Conventions Respectées**
- **Noms de tables** : pluriel en français
- **Primary keys** : `idNomTable` (ex: `idProduit`)
- **Timestamps** : `created_at`, `updated_at`
- **Foreign keys** : contraintes et cascades

---

## 📋 **Résumé par Catégorie**

| Catégorie | Nombre de Tables | Tables Principales |
|-----------|------------------|-------------------|
| **Utilisateurs** | 7 | `utilisateurs`, `clients`, `vendeurs`, `commercants`, `administrateurs`, `employes` |
| **E-commerce** | 8 | `produits`, `commandes`, `paiements`, `paniers`, `stocks`, `livraisons` |
| **Contenu** | 3 | `categories`, `media`, `produit_media` |
| **Administration** | 5 | `roles`, `admin_invitations`, `admin_demandes`, `analytics_cache` |
| **Authentification** | 2 | `email_verifications`, `admin_password_reset_codes` |
| **Ressources Humaines** | 3 | `employes`, `absences`, `missions` |
| **Utilitaires** | 1 | `vendeur_liens` |

**Total : 29 tables principales + 13 migrations de modification**
