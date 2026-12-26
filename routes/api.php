<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserSearchController;
use App\Http\Controllers\ZoomMeetingController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::middleware('auth:sanctum')->group(function () {
    // Recherche d'utilisateurs pour le panneau d'accès
    Route::get('/users/search', [UserSearchController::class, 'index']);
});

// Vérification de session (utilisé par le frontend au réveil d'onglet)
Route::middleware('auth:sanctum')->get('/check-auth', function () {
    return response()->json(['authenticated' => true]);
});


// Protected API routes
Route::middleware(['auth:sanctum'])->group(function () {
    // Search user by email
    Route::post('/users/search-by-email', [UserController::class, 'searchByEmail'])
        ->name('api.users.search-by-email');

    Route::get('/inbox/users', [\App\Http\Controllers\InboxController::class, 'users'])
        ->name('api.inbox.users');

    Route::get('/inbox/conversations/{user}', [\App\Http\Controllers\InboxController::class, 'messages'])
        ->name('api.inbox.messages');

    Route::post('/inbox/conversations/{user}/messages', [\App\Http\Controllers\InboxController::class, 'storeMessage'])
        ->name('api.inbox.store-message');

    // Zoom Meeting Routes
    Route::prefix('projects/{project}')->group(function () {
        Route::get('/zoom/active', [ZoomMeetingController::class, 'active'])->name('api.zoom.active');
        Route::get('/zoom/recent', [ZoomMeetingController::class, 'recent'])->name('api.zoom.recent');
        Route::post('/zoom/meetings', [ZoomMeetingController::class, 'store'])->name('api.zoom.store');
        Route::get('/zoom/meetings/{meeting}', [ZoomMeetingController::class, 'show'])->name('api.zoom.show');
        Route::put('/zoom/meetings/{meeting}/end', [ZoomMeetingController::class, 'end'])->name('api.zoom.end');
    });
});

// Meta WhatsApp Cloud API Webhook (Recruitment Management)
Route::prefix('whatsapp')->group(function () {
    Route::get('/webhook', [\App\Http\Controllers\Api\WhatsAppWebhookController::class, 'verify'])
        ->middleware('throttle:60,1')
        ->name('api.whatsapp.webhook.verify');
    Route::post('/webhook', [\App\Http\Controllers\Api\WhatsAppWebhookController::class, 'handle'])
        ->middleware('throttle:120,1')
        ->name('api.whatsapp.webhook.handle');
});
