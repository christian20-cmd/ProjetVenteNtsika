# Modèle Logique des Données Complet

## Table des matières
1. [Tables de gestion des utilisateurs](#tables-de-gestion-des-utilisateurs)
2. [Tables de gestion des produits](#tables-de-gestion-des-produits)
3. [Tables de gestion des commandes](#tables-de-gestion-des-commandes)
4. [Tables de gestion des paiements et livraisons](#tables-de-gestion-des-paiements-et-livraisons)
5. [Tables système](#tables-système)

---

## Tables de gestion des utilisateurs

### roles
**ROLES** (idRole, libeleRole, created_at, updated_at)
- **idRole** (Clé primaire) - BIGINT UNSIGNED
- libeleRole - VARCHAR(255)
- created_at, updated_at - TIMESTAMP

### utilisateurs
**UTILISATEURS** (idUtilisateur, email, mot_de_passe, nomUtilisateur, prenomUtilisateur, tel, date_inscription, Statut, idRole, created_at, updated_at)
- **idUtilisateur** (Clé primaire) - BIGINT UNSIGNED
- email - VARCHAR(255) (UNIQUE)
- mot_de_passe - VARCHAR(255)
- nomUtilisateur - VARCHAR(255)
- prenomUtilisateur - VARCHAR(255)
- tel - VARCHAR(255) (NULLABLE)
- date_inscription - TIMESTAMP (CURRENT_TIMESTAMP)
- Statut - ENUM('actif', 'inactif') (DEFAULT 'actif')
- **#idRole** (Clé étrangère vers roles.idRole) - BIGINT UNSIGNED
- created_at, updated_at - TIMESTAMP

### administrateurs
**ADMINISTRATEURS** (idAdministrateur, idUtilisateur, niveau_acces, permissions, est_actif, derniere_connexion, ip_connexion, created_at, updated_at)
- **idAdministrateur** (Clé primaire) - BIGINT UNSIGNED
- **#idUtilisateur** (Clé étrangère vers utilisateurs.idUtilisateur) - BIGINT UNSIGNED
- niveau_acces - ENUM('super_admin', 'admin', 'moderateur') (DEFAULT 'admin')
- permissions - TEXT (NULLABLE)
- est_actif - BOOLEAN (DEFAULT TRUE)
- derniere_connexion - TIMESTAMP (NULLABLE)
- ip_connexion - VARCHAR(255) (NULLABLE)
- created_at, updated_at - TIMESTAMP

### clients
**CLIENTS** (idClient, nom_prenom_client, email_client, adresse_client, cin_client, telephone_client, password_client, remember_token, created_at, updated_at)
- **idClient** (Clé primaire) - BIGINT UNSIGNED
- nom_prenom_client - VARCHAR(255)
- email_client - VARCHAR(255) (UNIQUE)
- adresse_client - VARCHAR(255)
- cin_client - VARCHAR(255) (UNIQUE)
- telephone_client - VARCHAR(255) (NULLABLE)
- password_client - VARCHAR(255)
- remember_token - VARCHAR(100)
- created_at, updated_at - TIMESTAMP

### vendeurs
**VENDEURS** (idVendeur, nom_entreprise, adresse_entreprise, description, logo_image, statut_validation, commission_pourcentage, idUtilisateur, created_at, updated_at)
- **idVendeur** (Clé primaire) - BIGINT UNSIGNED
- nom_entreprise - VARCHAR(255)
- adresse_entreprise - TEXT
- description - TEXT (NULLABLE)
- logo_image - VARCHAR(255) (NULLABLE)
- statut_validation - ENUM('en_attente', 'valide', 'refuse') (DEFAULT 'en_attente')
- commission_pourcentage - DECIMAL(5,2) (DEFAULT 0)
- **#idUtilisateur** (Clé étrangère vers utilisateurs.idUtilisateur) - BIGINT UNSIGNED
- created_at, updated_at - TIMESTAMP

### commercants
**COMMERCANTS** (idCommercant, nom_entreprise, description, adresse, email, telephone, statut_validation, idUtilisateur, created_at, updated_at)
- **idCommercant** (Clé primaire) - BIGINT UNSIGNED
- nom_entreprise - VARCHAR(255)
- description - TEXT (NULLABLE)
- adresse - TEXT
- email - VARCHAR(255)
- telephone - VARCHAR(255)
- statut_validation - ENUM('en_attente', 'valide', 'refuse') (DEFAULT 'en_attente')
- **#idUtilisateur** (Clé étrangère vers utilisateurs.idUtilisateur) - BIGINT UNSIGNED
- created_at, updated_at - TIMESTAMP

---

## Tables de gestion des produits

### categories
**CATEGORIES** (idCategorie, nom_categorie, description, created_at, updated_at)
- **idCategorie** (Clé primaire) - BIGINT UNSIGNED
- nom_categorie - VARCHAR(255)
- description - TEXT (NULLABLE)
- created_at, updated_at - TIMESTAMP

### media
**MEDIA** (idMedia, chemin_fichier, type_media, created_at, updated_at)
- **idMedia** (Clé primaire) - BIGINT UNSIGNED
- chemin_fichier - VARCHAR(255)
- type_media - ENUM('image', 'video')
- created_at, updated_at - TIMESTAMP

### stocks
**STOCKS** (idStock, code_stock, quantite_disponible, stock_entree, quantite_reservee, seuil_alerte, statut_automatique, date_derniere_maj, quantite_reellement_disponible, derniere_alerte_envoyee, created_at, updated_at)
- **idStock** (Clé primaire) - BIGINT UNSIGNED
- code_stock - VARCHAR(255) (UNIQUE, NULLABLE)
- quantite_disponible - INT (DEFAULT 0)
- stock_entree - INT (DEFAULT 0)
- quantite_reservee - INT (DEFAULT 0)
- seuil_alerte - INT (DEFAULT 0)
- statut_automatique - ENUM('En stock', 'Faible', 'Rupture') (DEFAULT 'En stock')
- date_derniere_maj - TIMESTAMP (NULLABLE)
- quantite_reellement_disponible - INT (DEFAULT 0)
- derniere_alerte_envoyee - TIMESTAMP (NULLABLE)
- created_at, updated_at - TIMESTAMP

### produits
**PRODUITS** (idProduit, nom_produit, description, prix_unitaire, prix_promotion, poids, dimensions, statut, date_creation, date_modification, date_publication, images, idMedia, idCommercant, idCategorie, idStock, created_at, updated_at)
- **idProduit** (Clé primaire) - BIGINT UNSIGNED
- nom_produit - VARCHAR(255)
- description - TEXT (NULLABLE)
- prix_unitaire - DECIMAL(10,2)
- prix_promotion - DECIMAL(10,2) (NULLABLE)
- poids - DECIMAL(10,2) (NULLABLE)
- dimensions - VARCHAR(255) (NULLABLE)
- statut - ENUM('actif', 'inactif', 'rupture') (DEFAULT 'actif')
- date_creation - TIMESTAMP (CURRENT_TIMESTAMP)
- date_modification - TIMESTAMP (CURRENT_TIMESTAMP)
- date_publication - TIMESTAMP (NULLABLE)
- images - TEXT (NULLABLE)
- **#idMedia** (Clé étrangère vers media.idMedia) - BIGINT UNSIGNED (NULLABLE)
- **#idCommercant** (Clé étrangère vers commercants.idCommercant) - BIGINT UNSIGNED
- **#idCategorie** (Clé étrangère vers categories.idCategorie) - BIGINT UNSIGNED
- **#idStock** (Clé étrangère vers stocks.idStock) - BIGINT UNSIGNED
- created_at, updated_at - TIMESTAMP

### produit_media
**PRODUIT_MEDIA** (idProduitMedia, idProduit, idMedia, ordre, is_principal, created_at, updated_at)
- **idProduitMedia** (Clé primaire) - BIGINT UNSIGNED
- **#idProduit** (Clé étrangère vers produits.idProduit) - BIGINT UNSIGNED
- **#idMedia** (Clé étrangère vers media.idMedia) - BIGINT UNSIGNED
- ordre - INT (DEFAULT 0)
- is_principal - BOOLEAN (DEFAULT FALSE)
- created_at, updated_at - TIMESTAMP

---

## Tables de gestion des commandes

### paniers
**PANIERS** (idPanier, idClient, idProduit, idCommercant, quantite, prix_unitaire, sous_total, created_at, updated_at)
- **idPanier** (Clé primaire) - BIGINT UNSIGNED
- **#idClient** (Clé étrangère vers clients.idClient) - BIGINT UNSIGNED
- **#idProduit** (Clé étrangère vers produits.idProduit) - BIGINT UNSIGNED
- **#idCommercant** (Clé étrangère vers commercants.idCommercant) - BIGINT UNSIGNED
- quantite - INT (DEFAULT 1)
- prix_unitaire - DECIMAL(10,2)
- sous_total - DECIMAL(10,2)
- created_at, updated_at - TIMESTAMP

### commandes
**COMMANDES** (idCommande, numero_commande, idClient, idCommercant, frais_livraison, total_commande, montant_reste_payer, montant_deja_paye, adresse_livraison, statut, notes, date_validation, date_livraison, created_at, updated_at)
- **idCommande** (Clé primaire) - BIGINT UNSIGNED
- numero_commande - VARCHAR(255) (UNIQUE)
- **#idClient** (Clé étrangère vers clients.idClient) - BIGINT UNSIGNED
- **#idCommercant** (Clé étrangère vers commercants.idCommercant) - BIGINT UNSIGNED
- frais_livraison - DECIMAL(10,2) (DEFAULT 0)
- total_commande - DECIMAL(10,2) (DEFAULT 0)
- montant_reste_payer - DECIMAL(10,2) (DEFAULT 0)
- montant_deja_paye - DECIMAL(10,2) (DEFAULT 0)
- adresse_livraison - VARCHAR(255)
- statut - ENUM('attente_validation', 'validee', 'en_preparation', 'expediee', 'livree', 'annulee') (DEFAULT 'attente_validation')
- notes - TEXT (NULLABLE)
- date_validation - TIMESTAMP (NULLABLE)
- date_livraison - DATE (NULLABLE)
- created_at, updated_at - TIMESTAMP

### commande_prods
**COMMANDE_PRODS** (idCommandeProd, idCommande, idClient, idCommercant, idProduit, quantite, prix_unitaire, sous_total, adresse_livraison, date_livraison, statut, notes, created_at, updated_at)
- **idCommandeProd** (Clé primaire) - BIGINT UNSIGNED
- **#idCommande** (Clé étrangère vers commandes.idCommande) - BIGINT UNSIGNED (NULLABLE)
- **#idClient** (Clé étrangère vers clients.idClient) - BIGINT UNSIGNED (NULLABLE)
- **#idCommercant** (Clé étrangère vers commercants.idCommercant) - BIGINT UNSIGNED
- **#idProduit** (Clé étrangère vers produits.idProduit) - BIGINT UNSIGNED
- quantite - INT
- prix_unitaire - DECIMAL(10,2)
- sous_total - DECIMAL(10,2)
- adresse_livraison - VARCHAR(255)
- date_livraison - DATE
- statut - ENUM('panier', 'attente_validation', 'validee', 'modification') (DEFAULT 'panier')
- notes - TEXT (NULLABLE)
- created_at, updated_at - TIMESTAMP

---

## Tables de gestion des paiements et livraisons

### paiements
**PAIEMENTS** (idPaiement, montant, methode_paiement, statut, date_paiement, preuve_paiement, idCommande, created_at, updated_at)
- **idPaiement** (Clé primaire) - BIGINT UNSIGNED
- montant - DECIMAL(10,2)
- methode_paiement - ENUM('virement', 'mobile_money', 'carte')
- statut - ENUM('en_attente', 'valide', 'refuse', 'rembourse') (DEFAULT 'en_attente')
- date_paiement - TIMESTAMP (CURRENT_TIMESTAMP)
- preuve_paiement - VARCHAR(255) (NULLABLE)
- **#idCommande** (Clé étrangère vers commandes.idCommande) - BIGINT UNSIGNED
- created_at, updated_at - TIMESTAMP

### livraisons
**LIVRAISONS** (idLivraison, idCommande, nom_client, telephone_client, adresse_livraison, numero_suivi, date_expedition, date_livraison_prevue, date_livraison_reelle, status_livraison, notes_livraison, created_at, updated_at)
- **idLivraison** (Clé primaire) - BIGINT UNSIGNED
- **#idCommande** (Clé étrangère vers commandes.idCommande) - BIGINT UNSIGNED
- nom_client - VARCHAR(255)
- telephone_client - VARCHAR(255)
- adresse_livraison - VARCHAR(255)
- numero_suivi - VARCHAR(255) (UNIQUE, NULLABLE)
- date_expedition - TIMESTAMP (NULLABLE)
- date_livraison_prevue - TIMESTAMP (NULLABLE)
- date_livraison_reelle - TIMESTAMP (NULLABLE)
- status_livraison - ENUM('en_attente', 'en_preparation', 'expedie', 'en_transit', 'livre', 'retourne', 'annule') (DEFAULT 'en_attente')
- notes_livraison - TEXT (NULLABLE)
- created_at, updated_at - TIMESTAMP

---

## Tables système

### password_reset_codes
**Table : password_reset_codes**
- **id** (Clé primaire) - BIGINT UNSIGNED
- email - VARCHAR(255)
- code - VARCHAR(255)
- expires_at - TIMESTAMP
- created_at, updated_at - TIMESTAMP

### admin_password_reset_codes
**Table : admin_password_reset_codes**
- **id** (Clé primaire) - BIGINT UNSIGNED
- email - VARCHAR(255)
- code - VARCHAR(255)
- expires_at - TIMESTAMP
- created_at, updated_at - TIMESTAMP

### email_verifications
**Table : email_verifications**
- **id** (Clé primaire) - BIGINT UNSIGNED
- email - VARCHAR(255)
- token - VARCHAR(255)
- expires_at - TIMESTAMP
- created_at, updated_at - TIMESTAMP

### admin_demandes
**Table : admin_demandes**
- **id** (Clé primaire) - BIGINT UNSIGNED
- nom - VARCHAR(255)
- email - VARCHAR(255)
- telephone - VARCHAR(255)
- entreprise - VARCHAR(255) (NULLABLE)
- motif_demande - TEXT
- statut - ENUM('en_attente', 'approuve', 'refuse') (DEFAULT 'en_attente')
- notes_admin - TEXT (NULLABLE)
- created_at, updated_at - TIMESTAMP

### admin_invitations
**Table : admin_invitations**
- **id** (Clé primaire) - BIGINT UNSIGNED
- email - VARCHAR(255)
- token - VARCHAR(255)
- niveau_acces - ENUM('super_admin', 'admin', 'moderateur')
- statut - ENUM('en_attente', 'acceptee', 'expiree', 'refusee') (DEFAULT 'en_attente')
- date_acceptation - TIMESTAMP (NULLABLE)
- date_expiration - TIMESTAMP
- approbation_super_admin - ENUM('en_attente', 'approuve', 'refuse') (DEFAULT 'en_attente')
- notes_approbation - TEXT (NULLABLE)
- created_at, updated_at - TIMESTAMP

### vendeur_liens
**Table : vendeur_liens**
- **id** (Clé primaire) - BIGINT UNSIGNED
- **#idVendeur** (Clé étrangère vers vendeurs.idVendeur) - BIGINT UNSIGNED
- plateforme - VARCHAR(255)
- url_lien - VARCHAR(255)
- statut - ENUM('actif', 'inactif') (DEFAULT 'actif')
- created_at, updated_at - TIMESTAMP

### analytics_cache
**Table : analytics_cache**
- **id** (Clé primaire) - BIGINT UNSIGNED
- cache_key - VARCHAR(255) (UNIQUE)
- cache_value - LONGTEXT
- expires_at - TIMESTAMP
- created_at, updated_at - TIMESTAMP

---

## Relations principales

### Hiérarchie des utilisateurs
- **utilisateurs** → **roles** (N:1)
- **utilisateurs** → **administrateurs** (1:N)
- **utilisateurs** → **vendeurs** (1:N)
- **utilisateurs** → **commercants** (1:N)

### Gestion des produits
- **commercants** → **produits** (1:N)
- **categories** → **produits** (1:N)
- **stocks** → **produits** (1:N)
- **media** → **produits** (1:N via produit_media)

### Gestion des commandes
- **clients** → **paniers** (1:N)
- **clients** → **commandes** (1:N)
- **commercants** → **commandes** (1:N)
- **commandes** → **commande_prods** (1:N)
- **produits** → **commande_prods** (1:N)

### Paiements et livraisons
- **commandes** → **paiements** (1:N)
- **commandes** → **livraisons** (1:1)

## Contraintes d'intégrité
- **CASCADE DELETE** : La suppression d'un utilisateur supprime ses données associées (administrateur, vendeur, commercant)
- **SET NULL** : La suppression d'un client met à NULL les références dans commande_prods
- **RESTRICT** : La suppression d'une catégorie est restreinte si des produits y sont associés
