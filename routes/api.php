<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KepegawaianController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('api.token')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('device-token', [AuthController::class, 'deviceToken']);

        Route::get('dashboard', DashboardController::class);
        Route::get('projects', [ProjectController::class, 'index']);
        Route::get('projects/{project}/board', [ProjectController::class, 'board']);
        Route::get('projects/{project}/ticket-form', [ProjectController::class, 'ticketForm']);
        Route::post('projects/{project}/tickets', [TicketController::class, 'store']);

        Route::get('tickets/{ticket}', [TicketController::class, 'show']);
        Route::patch('tickets/{ticket}', [TicketController::class, 'update']);
        Route::post('tickets/{ticket}/comments', [TicketController::class, 'comment']);

        Route::get('kepegawaian/saya', [KepegawaianController::class, 'mine']);
        Route::get('kepegawaian/grafik', [KepegawaianController::class, 'chart']);
        Route::get('kepegawaian', [KepegawaianController::class, 'index']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read']);
    });
});
