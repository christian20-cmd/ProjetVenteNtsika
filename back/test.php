<?php
// test.php - à mettre à la racine du projet Laravel

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

// Créer une requête HTTP simulée
$request = \Illuminate\Http\Request::create(
    '/api/stocks',  // L'URL que vous testez
    'POST',         // Méthode HTTP
    [               // Données POST
        'nom_produit' => 'Test Produit',
        'categorie' => 'Test Catégorie',
        'prix_unitaire' => 100,
        'quantite_disponible' => 10,
        'stock_entree' => 10,
        'quantite_reservee' => 0
    ],
    [],             // Cookies
    [],             // Fichiers
    [               // Serveur (headers)
        'CONTENT_TYPE' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer 28|tXiPfF3a8ZAhRAaFi5Yf8H7sUqhV61kRbnZ4ZY6aec55b743',
        'HTTP_ACCEPT' => 'application/json'
    ]
);

// Traiter la requête
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request);

// Afficher les résultats
echo "=== RÉSULTATS DU TEST ===\n\n";
echo "Status Code: " . $response->getStatusCode() . "\n";
echo "Content Type: " . $response->headers->get('Content-Type') . "\n";
echo "Location Header: " . $response->headers->get('Location') . "\n";
echo "\n=== CONTENU DE LA RÉPONSE ===\n";
echo $response->getContent() . "\n";