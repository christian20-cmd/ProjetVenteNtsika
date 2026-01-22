<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    
    'allowed_methods' => ['*'],
    
    'allowed_origins' => [
        'http://localhost:3000',
        'http://localhost:3001',
        'http://localhost:3001', // Ajout pour le frontend actuel
        'http://127.0.0.1:3000',
        'http://127.0.0.1:3001', // Ajout pour le frontend actuel
        'http://localhost:5173', // Vite default
        'http://127.0.0.1:5173', // Vite default
    ],
    
    'allowed_origins_patterns' => [],
    
    'allowed_headers' => ['*'],
    
    'exposed_headers' => [],
    
    'max_age' => 86400,
    
    'supports_credentials' => false,
];