<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    Mail::raw('Test SMTP Gmail', function($message) {
        $message->to('test@example.com')->subject('Test Gmail');
    });
    echo "Email envoyé avec succès !";
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
