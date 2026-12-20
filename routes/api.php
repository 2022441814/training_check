<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EnrolmentController;
use App\Http\Controllers\Api\V1\ExternalLinkController;
use App\Http\Controllers\Api\V1\ParticipantController;
use App\Http\Controllers\Api\V1\TrainingController;
use App\Http\Controllers\Api\V1\TrainingParticipantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API
|--------------------------------------------------------------------------
|
| Everything is versioned under /api/v1. Authentication is a Sanctum
| bearer token issued by POST /api/v1/auth/login. The API applies the same
| role permissions and record scopes as the HTML screens.
|
*/

Route::prefix('v1')->name('api.')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login');

    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('logout');

        Route::apiResource('trainings', TrainingController::class);

        Route::get('trainings/{training}/participants', [TrainingParticipantController::class, 'index']);
        Route::post('trainings/{training}/participants', [TrainingParticipantController::class, 'store']);
        Route::delete('trainings/{training}/participants/{participant}', [TrainingParticipantController::class, 'destroy']);

        Route::get('trainings/{training}/links', [ExternalLinkController::class, 'index']);
        Route::post('trainings/{training}/links', [ExternalLinkController::class, 'store']);
        Route::delete('trainings/{training}/links/{link}', [ExternalLinkController::class, 'destroy']);

        Route::post('trainings/{training}/enrolment', [EnrolmentController::class, 'store']);
        Route::delete('trainings/{training}/enrolment', [EnrolmentController::class, 'destroy']);

        Route::get('participants', [ParticipantController::class, 'index']);
        Route::post('participants', [ParticipantController::class, 'store']);
    });
});

/*
|--------------------------------------------------------------------------
| Legacy endpoint
|--------------------------------------------------------------------------
|
| Kept so existing scripts that call GET /api/user keep working.
|
*/
Route::get('/user', function (\Illuminate\Http\Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
