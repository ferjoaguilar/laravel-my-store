<?php

use App\Http\Controllers\ProductController;
use App\Http\Controllers\User;
use App\Http\Controllers\ImageController;
use Illuminate\Support\Facades\Route;


/* Route::get('/public', function(Request $request) {
    return response()->json(['message' => 'hola']);
})->middleware('api.key'); */

Route::middleware('api.key')->group(function(){

    // Agregar prefijo
    Route::prefix('v1/user')->group(function(){
        // Nuevo usuario
        Route::post('/signin', [User::class, 'register']);

        // Login de usuario
        Route::post('/login', [User::class, 'login']);

        // Obtener usuario por ID
        Route::get('/{id}', [User::class, 'getUserById'])->middleware('jwt.auth');

        // Refresh token
        Route::post('/refresh', [User::class, 'refreshToken']);

        // Validar access token
        Route::post('/validate-access-token', [User::class, 'validateAccessToken']);

    });

    Route::prefix('v1/products')->middleware('jwt.auth')->group(function (){
        Route::post('/', [ProductController::class, 'store'])->middleware('manager');
        Route::get('/', [ProductController::class, 'index']);
        Route::post('/upload-image', [ImageController::class, 'upload']);
        
    });

});