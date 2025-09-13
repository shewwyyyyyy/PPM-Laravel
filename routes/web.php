<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Csrf;

use App\Http\Controllers\Users;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\FloorController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\RescueRequestController;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('users')->group(function() {
    Route::get('/', [Users::class, 'index']);
    Route::post('/', [Users::class, 'store']);
    Route::get('stats', [Users::class, 'stats']);
    Route::post('bulk-delete', [Users::class, 'bulkDelete']);
    Route::get('audit', [Users::class, 'auditIndex']);
    Route::get('{user}', [Users::class, 'show']);
    Route::put('{user}', [Users::class, 'update']);
    Route::delete('{user}', [Users::class, 'destroy']);
    Route::post('{user}/profile-picture', [Users::class, 'updateProfilePicture']);
    Route::delete('{user}/profile-picture', [Users::class, 'removeProfilePicture']);
});

// Building, Floor, Room routes
Route::get('buildings', [BuildingController::class, 'index']);
Route::post('buildings', [BuildingController::class, 'store']);
Route::get('buildings/{building}', [BuildingController::class, 'show']);
Route::put('buildings/{building}', [BuildingController::class, 'update']);
Route::delete('buildings/{building}', [BuildingController::class, 'destroy']);
Route::post('buildings/{building}/floors', [BuildingController::class, 'addFloor']);
Route::post('floors/{floor}/rooms', [BuildingController::class, 'addRoom']);

Route::get('floors/{floor}', [FloorController::class, 'show']);
Route::put('floors/{floor}', [FloorController::class, 'update']);
Route::delete('floors/{floor}', [FloorController::class, 'destroy']);

Route::get('rooms/{room}', [RoomController::class, 'show']);
Route::put('rooms/{room}', [RoomController::class, 'update']);
Route::delete('rooms/{room}', [RoomController::class, 'destroy']);

// Rescue Request routes (read vs write separated for CSRF)
Route::get('rescue-requests', [RescueRequestController::class, 'index']);
Route::get('rescue-requests/{rescueRequest}', [RescueRequestController::class, 'show']);
Route::get('rescue-requests/code/{code}', [RescueRequestController::class, 'showByCode']);
Route::get('rescue-requests/rescuer/{rescuerId}', [RescueRequestController::class, 'rescuerFeed']);
Route::get('users/{user}/rescue-history', [RescueRequestController::class, 'userHistory']);

Route::withoutMiddleware([Csrf::class])->group(function () {
    Route::post('rescue-requests', [RescueRequestController::class, 'store']);
    Route::patch('rescue-requests/code/{code}/status', [RescueRequestController::class, 'updateStatus']);
    Route::post('rescue-requests/{rescueRequest}/mark-safe', [RescueRequestController::class, 'markSafe']);
});

// Conversation & Messaging routes
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\AudioController;
use App\Http\Controllers\OpenAIController;

Route::prefix('conversations')->group(function() {
    Route::get('/', [ConversationController::class, 'index']);
    Route::post('/', [ConversationController::class, 'store']);
    Route::get('{conversation}', [ConversationController::class, 'show']);
    Route::post('{conversation}/participants', [ConversationController::class, 'addParticipant']);
    Route::post('{conversation}/read', [ConversationController::class, 'markRead']);

    Route::get('{conversation}/messages', [MessageController::class, 'index']);
    Route::post('{conversation}/messages', [MessageController::class, 'store']);
});

// Audio upload endpoints
Route::post('audio/upload', [AudioController::class, 'upload']);
Route::delete('audio', [AudioController::class, 'destroy']);

// OpenAI processing endpoints
// OpenAI processing endpoints (stateless, exclude CSRF for mobile/Ionic client)
Route::prefix('openai')->withoutMiddleware([Csrf::class])->group(function() {
    Route::post('transcribe', [OpenAIController::class, 'transcribe']);
    Route::post('translate', [OpenAIController::class, 'translate']);
    Route::post('extract', [OpenAIController::class, 'extract']);
    Route::post('extract-full', [OpenAIController::class, 'extractFull']);
});


// Route.get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth'])->name('dashboard');