<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


/* Route::get('/public', function(Request $request) {
    return response()->json(['message' => 'hola']);
})->middleware('api.key'); */

Route::middleware('api.key')->group(function(){

    // Agregar prefijo
    Route::prefix('v1/user')->group(function(){
        // Nuevo usuario
        Route::post('/signin', function(){
            return response()->json(['message' => 'Create new user']);
        });

        // Login de usuario
        Route::post('/login', function(){
            return response()->json(['message' => 'Create new user']);
        });
    });

});