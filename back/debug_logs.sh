#!/bin/bash

echo "🔍 SURVEILLANCE DES LOGS DE STOCK"
echo "=================================="
echo ""
echo "Ce script va:"
echo "1. Lancer le test de debug"
echo "2. Afficher les logs en temps réel"
echo ""

# Vérifier si on est dans le bon répertoire
if [ ! -f "artisan" ]; then
    echo "❌ Erreur: Ce script doit être lancé depuis le répertoire racine de Laravel"
    exit 1
fi

echo "🧪 Lancement du test de debug..."
php artisan stock:debug

echo ""
echo "📋 Affichage des logs récents (appuyez sur Ctrl+C pour arrêter):"
echo "============================================================="

# Afficher les 50 dernières lignes puis suivre en temps réel
tail -f storage/logs/laravel.log | grep -E "(DEBUG|DÉCISION|APPEL|ÉTAT|DÉBUT|FIN|SUCCÈS|ÉCHEC|ERREUR)" --color=always
