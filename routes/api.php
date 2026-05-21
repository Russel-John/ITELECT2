<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InventoryTransactionController;
use App\Http\Controllers\Api\ItemController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth.account')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/accounts', [AccountController::class, 'index'])
        ->middleware('account.role:admin,staff,viewer');
    Route::post('/accounts', [AccountController::class, 'store'])
        ->middleware('account.role:admin');
    Route::get('/accounts/{account}', [AccountController::class, 'show'])
        ->middleware('account.role:admin,staff,viewer');
    Route::put('/accounts/{account}', [AccountController::class, 'update'])
        ->middleware('account.role:admin,staff');
    Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])
        ->middleware('account.role:admin');

    Route::get('/items', [ItemController::class, 'index'])
        ->middleware('account.role:admin,staff,viewer');
    Route::post('/items', [ItemController::class, 'store'])
        ->middleware('account.role:admin,staff');
    Route::get('/items/{item}', [ItemController::class, 'show'])
        ->middleware('account.role:admin,staff,viewer');
    Route::put('/items/{item}', [ItemController::class, 'update'])
        ->middleware('account.role:admin,staff');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])
        ->middleware('account.role:admin');

    Route::get('/transactions', [InventoryTransactionController::class, 'index'])
        ->middleware('account.role:admin,staff,viewer');
    Route::post('/transactions/stock-in', [InventoryTransactionController::class, 'stockIn'])
        ->middleware('account.role:admin,staff');
    Route::post('/transactions/stock-out', [InventoryTransactionController::class, 'stockOut'])
        ->middleware('account.role:admin,staff');
});
