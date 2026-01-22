<?php

use Illuminate\Support\Facades\Route;

// Supprimez cette redirection HTML ou modifiez-la :
Route::get('/', function () {
    return response()->json([
        'message' => 'API Vententsika Backend',
        'version' => '1.0',
        'status' => 'online'
    ]);
});

// OU si vous voulez juste une réponse simple :
// Route::get('/', function () {
//     return response('OK', 200);
// });