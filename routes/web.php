<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\BusquedaController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Ruta para confirmación de email
Route::get('/confirm-email/{token}', [App\Http\Controllers\AuthController::class, 'confirmEmail']);

// Ruta para autenticación de canales de broadcast
Route::post('/broadcasting/auth', [BroadcastController::class, 'authenticate'])
    ->middleware('auth')
    ->name('broadcasting.auth');

// Ruta para página de descarga bonita
Route::get('/download/{token}', [BusquedaController::class, 'showDownloadPage']);
