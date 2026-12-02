<?php

use App\Http\Controllers\Api\AktivnostController;
use App\Http\Controllers\Api\ApiIspitController;
use App\Http\Controllers\Api\ApiKandidatController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ObavestenjeController;
use App\Http\Controllers\Api\PredictionController;
use App\Http\Controllers\Api\RasporedController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
});

Route::prefix('v1')->group(function () {
    // Public read-only endpoints with rate limiting
    Route::middleware('throttle:60,1')->group(function () {
        // Public read-only endpoints for subjects
        Route::get('/ispiti', [ApiIspitController::class, 'index']);
        Route::get('/ispiti/{predmet}', [ApiIspitController::class, 'show']);

        Route::prefix('auth')->group(function () {
            Route::post('/login', [AuthController::class, 'login']);
        });

        Route::get('/obavestenja/javna', [ObavestenjeController::class, 'javna']);

        Route::prefix('raspored')->group(function () {
            Route::get('/', [RasporedController::class, 'index']);
            Route::get('/today', [RasporedController::class, 'today']);
            Route::get('/{raspored}', [RasporedController::class, 'show']);
        });

        Route::prefix('aktivnost')->group(function () {
            Route::get('/', [AktivnostController::class, 'index']);
            Route::get('/today', [AktivnostController::class, 'today']);
            Route::get('/{aktivnost}', [AktivnostController::class, 'show']);
        });
    });

    // Candidate data contains personal information and is limited to staff.
    Route::middleware(['auth:sanctum', 'role:admin,secretary,professor', 'throttle:60,1'])->group(function () {
        Route::get('/kandidati', [ApiKandidatController::class, 'index']);
        Route::get('/kandidati/{kandidat}', [ApiKandidatController::class, 'show']);
    });

    // Candidate records can be managed by administrative staff.
    Route::middleware(['auth:sanctum', 'role:admin,secretary', 'throttle:60,1'])->group(function () {
        Route::post('/kandidati', [ApiKandidatController::class, 'store']);
        Route::put('/kandidati/{kandidat}', [ApiKandidatController::class, 'update']);
        Route::patch('/kandidati/{kandidat}', [ApiKandidatController::class, 'update']);
    });

    Route::middleware(['auth:sanctum', 'role:admin', 'throttle:60,1'])->group(function () {
        Route::delete('/kandidati/{kandidat}', [ApiKandidatController::class, 'destroy']);
    });

    // Subject catalog changes are admin-only, matching the web routes.
    Route::middleware(['auth:sanctum', 'role:admin', 'throttle:60,1'])->group(function () {
        Route::post('/ispiti', [ApiIspitController::class, 'store']);
        Route::put('/ispiti/{predmet}', [ApiIspitController::class, 'update']);
        Route::patch('/ispiti/{predmet}', [ApiIspitController::class, 'update']);
        Route::delete('/ispiti/{predmet}', [ApiIspitController::class, 'destroy']);
    });

    // Protected endpoints
    Route::middleware('auth:sanctum', 'throttle:120,1')->group(function () {
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/user', [AuthController::class, 'user']);
            Route::put('/profile', [AuthController::class, 'updateProfile']);
            Route::post('/change-password', [AuthController::class, 'changePassword']);
        });

        Route::get('/obavestenja', [ObavestenjeController::class, 'index']);
        Route::get('/obavestenja/{obavestenje}', [ObavestenjeController::class, 'show']);

        Route::prefix('student')->group(function () {
            Route::get('/profile', [StudentController::class, 'profile']);
            Route::get('/ispiti', [StudentController::class, 'polozeniIspiti']);
            Route::get('/prijave', [StudentController::class, 'prijave']);
            Route::get('/upis', [StudentController::class, 'upis']);
            Route::get('/stats', [StudentController::class, 'stats']);
        });

        Route::prefix('aktivnost')->group(function () {
            Route::get('/moje', [AktivnostController::class, 'myActivities']);
        });

        Route::prefix('prediction')->group(function () {
            Route::get('/student/{id}', [PredictionController::class, 'studentPrediction']);
            Route::middleware('role:admin,secretary,professor')->get('/statistics', [PredictionController::class, 'statistics']);
        });
    });
});
