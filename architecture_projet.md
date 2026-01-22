# Architecture du Projet

## Présentation Générale

Notre projet adopte une architecture moderne basée sur le pattern **Client-Serveur avec séparation Frontend/Backend**, combinant le framework **Laravel** pour la gestion des données et **React** pour l'interface utilisateur.

## Architecture Technique

### Backend : Architecture MVC avec Laravel
Le backend implémente le pattern **Model-View-Controller (MVC)** classique :

- **Modèles (Models)** : Gèrent la logique métier et les interactions avec la base de données MySQL
- **Contrôleurs (Controllers)** : Traitent les requêtes HTTP et coordonnent les opérations
- **Vues (Views)** : Templates Blade pour les réponses JSON de l'API RESTful

Cette architecture garantit une séparation claire des responsabilités et facilite la maintenance du code.

### Frontend : Architecture SPA avec React
L'interface utilisateur est développée comme une **Single Page Application (SPA)** :

- **Composants React** : Structure modulaire et réutilisable de l'interface
- **Routing client** : Gestion de la navigation côté client avec React Router
- **Appels API** : Communication asynchrone avec le backend via Axios

## Pattern Architectural : API RESTful + SPA

Notre projet suit le pattern architectural **API RESTful + SPA** :

1. **Backend Laravel** expose une API RESTful sécurisée avec authentification JWT
2. **Frontend React** consomme cette API et gère l'état de l'application
3. **Communication** : Échanges de données au format JSON via protocole HTTP

## Avantages de cette Architecture

### Séparation des Concerns
- **Développement parallèle** : Équipes frontend et backend peuvent travailler indépendamment
- **Maintenance simplifiée** : Modifications possibles sans impacter l'autre partie
- **Testabilité** : Tests unitaires et d'intégration facilités

### Scalabilité et Performance
- **Charge répartie** : Traitement logique côté serveur, rendu côté client
- **Expérience utilisateur** : Navigation fluide sans rechargement des pages
- **Optimisation** : Mise en cache possible côté client et serveur

### Évolutivité
- **Multiplateforme** : L'API peut servir d'autres clients (mobile, desktop)
- **Microservices** : Architecture préparée pour une évolution vers des microservices
- **Intégration** : Facile intégration avec des services tiers

## Flux de Données

1. **Utilisateur** → Interface React (Frontend)
2. **React** → Appel API RESTful (HTTP/JSON)
3. **Laravel** → Traitement métier (Controllers/Models)
4. **MySQL** → Persistance des données
5. **Réponse** → JSON → React → Mise à jour de l'interface

## Technologies Clés

### Backend Stack
- **Laravel 10** : Framework PHP avec architecture MVC
- **MySQL** : Base de données relationnelle
- **Eloquent ORM** : Mapping objet-relationnel
- **Sanctum** : Authentification API sécurisée

### Frontend Stack
- **React 19** : Bibliothèque JavaScript pour les interfaces utilisateur
- **Vite** : Outil de build rapide et moderne
- **Ant Design** : Bibliothèque de composants UI
- **Axios** : Client HTTP pour les appels API

Cette architecture moderne garantit robustesse, performance et maintenabilité pour notre application e-commerce.
