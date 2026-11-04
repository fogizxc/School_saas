<?php

use Illuminate\Http\Request;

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

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| V1 REST API Endpoints (Decoupled Backend Architecture)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {
    // Public / calculation routes
    Route::get('subscriptions/catalog', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'catalog']);
    Route::post('subscriptions/calculate', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'calculate']);

    // Authenticated endpoints
    Route::middleware(['auth:web,api'])->group(function () {
        // Subscriptions & Revenue
        Route::get('subscriptions/revenue', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'revenue']);
        Route::post('subscriptions/renew', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'renew']);
        Route::post('subscriptions/invoices', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'storeInvoice']);

        // Credential Lifecycle & Identity Directory
        Route::get('credentials/census', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'census']);
        Route::post('credentials', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'store']);
        Route::post('credentials/bulk', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'bulk']);
        Route::post('credentials/batch', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'bulk']);
        Route::post('credentials/{user}/force-reset', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'forceReset']);
        Route::post('credentials/{user}/reset-password', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'resetPassword']);
        Route::post('credentials/{user}/toggle-status', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'toggleStatus']);

        // Institutional Governance & Multi-Tenant Management
        Route::get('schools/{school}/telemetry', [App\Http\Controllers\Api\V1\SchoolGovernanceApiController::class, 'telemetry']);
        Route::post('schools/{school}/result-gate', [App\Http\Controllers\Api\V1\SchoolGovernanceApiController::class, 'toggleResultGate']);
        Route::post('schools/{school}/suspend', [App\Http\Controllers\Api\V1\SchoolGovernanceApiController::class, 'suspend']);
        Route::post('schools/{school}/activate', [App\Http\Controllers\Api\V1\SchoolGovernanceApiController::class, 'activate']);
    });
});
