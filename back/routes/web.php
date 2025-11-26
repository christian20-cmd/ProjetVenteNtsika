<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'message' => 'API Vententsika Backend',
        'version' => '1.0',
        'status' => 'online'
    ]);
});
