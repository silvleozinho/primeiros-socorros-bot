<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/chatbot', [ChatController::class, 'index']);
Route::post('/chatbot/send', [ChatController::class, 'sendMessage']);
Route::post('/chatbot/clear', [ChatController::class, 'clearHistory']);
Route::get('/chatbot/history', [ChatController::class, 'getHistory']);

