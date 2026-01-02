<?php

use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

// Redirect home to chat
Route::get('/', function () {
    return redirect('/chat');
});

// Chat routes
Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
Route::post('/chat/send', [ChatController::class, 'send'])->name('chat.send');
