<?php

use App\Http\Controllers\Api\BalneabilidadeController;
use App\Http\Controllers\Api\CardBalneabilidadeController;
use App\Http\Controllers\Api\CleanupController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Webhook\PagHiperWebhookController;
use App\Http\Controllers\Api\PagBankWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->get('/user', UserController::class);

Route::post('/webhook/paghiper', [PagHiperWebhookController::class, 'handle'])->name('webhook.paghiper');
Route::post('/webhook/pagbank', [PagBankWebhookController::class, 'handle'])->name('webhook.pagbank');
Route::middleware('api.token')->get('/balneabilidade/{cidade}', BalneabilidadeController::class);
Route::middleware('api.token')->post('/card/generate', [CardBalneabilidadeController::class, 'generate']);

//Limpa Pasta Cards e Boletins após postagem nas Redes Sociais
Route::middleware('api.token')->post('/cleanup', [CleanupController::class, 'clean']);

//Limpa apenas o card de uma notícia após postagem nas Redes Sociais
Route::middleware('api.token')->post('/cards/clean', [CleanupController::class, 'cleanPostCard'])->name('cards.clean');
