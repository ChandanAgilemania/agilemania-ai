<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CareerRiskScannerController;
use App\Http\Controllers\Api\CreditController;
use App\Http\Controllers\Api\EvaluationController;
use App\Http\Controllers\Api\NarrativeBuilderController;
use App\Http\Controllers\Api\OnboardingController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\SocialAuthController;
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

// API Version 1
Route::prefix('v1')->group(function () {
    // Public routes (no authentication required)
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    // OAuth routes (public)
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback');

    // Focus areas (public — needed before registration/login)
    Route::get('/focus-areas', [OnboardingController::class, 'focusAreas'])->name('focus-areas');

    // Protected routes (authentication required)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [AuthController::class, 'user'])->name('user');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/logout-all', [AuthController::class, 'logoutAll'])->name('logout.all');

        // Onboarding routes
        Route::post('/onboarding/submit', [OnboardingController::class, 'submit'])->name('onboarding.submit');
        Route::post('/onboarding/parse', [OnboardingController::class, 'parse'])->name('onboarding.parse');
        Route::post('/onboarding/confirm', [OnboardingController::class, 'confirm'])->name('onboarding.confirm');
        Route::get('/profile', [OnboardingController::class, 'profile'])->name('profile');

        // Profile management routes
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/photo', [ProfileController::class, 'uploadPhoto'])->name('profile.photo');
        Route::post('/profile/reparse', [ProfileController::class, 'reparse'])->name('profile.reparse');

        // LinkedIn URL update (for Google OAuth users)
        Route::post('/user/linkedin-url', [AuthController::class, 'updateLinkedinUrl'])->name('user.linkedin-url');

        // Evaluation routes
        Route::post('/evaluate', [EvaluationController::class, 'evaluate'])->name('evaluate');
        Route::get('/evaluation/status', [EvaluationController::class, 'status'])->name('evaluation.status');
        Route::get('/evaluation/learning-goals', [EvaluationController::class, 'learningGoals'])
            ->name('evaluation.learning-goals');
        Route::get('/evaluation/{evaluationId}/results', [EvaluationController::class, 'results'])
            ->name('evaluation.results');
        Route::get('/evaluation/{evaluationId}/report/{reportType}', [EvaluationController::class, 'viewReport'])
            ->name('evaluation.report.view');
        Route::post('/report/download', [EvaluationController::class, 'download'])
            ->middleware('credits:1')
            ->name('report.download');

        // CV Generation routes
        Route::post('/evaluation/{evaluationId}/generate-cv', [EvaluationController::class, 'generateCv'])
            ->name('evaluation.generate-cv');
        Route::get('/evaluation/{evaluationId}/generated-cv/status', [EvaluationController::class, 'generatedCvStatus'])
            ->name('evaluation.generated-cv.status');
        Route::get('/evaluation/{evaluationId}/generated-cv', [EvaluationController::class, 'viewGeneratedCv'])
            ->name('evaluation.generated-cv.view');

        // Credit routes
        Route::get('/credits', [CreditController::class, 'index'])->name('credits.index');
        Route::post('/credits/deduct', [CreditController::class, 'deduct'])
            ->middleware('credits:1')
            ->name('credits.deduct');

        // Payment routes
        Route::post('/payment/create-order', [PaymentController::class, 'createOrder'])
            ->name('payment.create-order');
        Route::post('/payment/verify', [PaymentController::class, 'verifyPayment'])
            ->name('payment.verify');

        // Career Narrative Builder routes
        Route::prefix('career-narrative')->group(function () {
            Route::post('/generate', [NarrativeBuilderController::class, 'generate'])->name('narrative.generate');
            Route::get('/status', [NarrativeBuilderController::class, 'status'])->name('narrative.status');
            Route::get('/{id}', [NarrativeBuilderController::class, 'view'])->name('narrative.view');
        });

        // Career Risk Scanner routes
        Route::prefix('career-risk-scanner')->group(function () {
            Route::get('/questions', [CareerRiskScannerController::class, 'questions'])->name('crs.questions');
            Route::post('/submit', [CareerRiskScannerController::class, 'submit'])->name('crs.submit');
            Route::get('/status', [CareerRiskScannerController::class, 'status'])->name('crs.status');
            Route::get('/result/{scanId}', [CareerRiskScannerController::class, 'result'])->name('crs.result');
        });

        // Admin routes
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            Route::get('/users', [AdminController::class, 'index'])->name('admin.users.index');
            Route::get('/users/{user}', [AdminController::class, 'show'])->name('admin.users.show');
            Route::put('/users/{user}/role', [AdminController::class, 'updateRole'])->name('admin.users.role');
            Route::put('/users/{user}/credits', [AdminController::class, 'updateCredits'])->name('admin.users.credits');
            Route::get('/stats', [AdminController::class, 'stats'])->name('admin.stats');
        });
    });
});
