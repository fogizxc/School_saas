<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Inspired Academy Decoupled Backend Architecture
|--------------------------------------------------------------------------
| Single source of truth for Web SPAs, mobile (Android/iOS) clients,
| background synchronizations, and external integrations.
*/

Route::prefix('v1')->group(function () {

    // ─────────────────────────────────────────────────────────────────────────
    // 1. PUBLIC ENDPOINTS & AUTHENTICATION
    // ─────────────────────────────────────────────────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('login', [App\Http\Controllers\Api\V1\AuthApiController::class, 'login'])->middleware('throttle:30,1');
        Route::post('mfa/verify', [App\Http\Controllers\Api\V1\AuthApiController::class, 'mfaVerify'])->middleware('throttle:15,1');
        Route::post('mfa/recovery', [App\Http\Controllers\Api\V1\AuthApiController::class, 'mfaRecovery'])->middleware('throttle:10,1');
    });

    // Public Subscription Catalog & Estimator
    Route::get('subscriptions/catalog', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'catalog']);
    Route::post('subscriptions/calculate', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'calculate']);

    // Mobile APK Client Sync & Status (with root alias for frontend SDK / OpenAPI)
    Route::get('mobile/status', [App\Http\Controllers\Api\V1\MobileSyncApiController::class, 'status']);
    Route::get('mobile/sync', [App\Http\Controllers\Api\V1\MobileSyncApiController::class, 'sync']);
    Route::get('sync', [App\Http\Controllers\Api\V1\MobileSyncApiController::class, 'sync']);

    // Payment Webhook (HMAC verified)
    Route::post('payments/webhook/{gateway}', [App\Http\Controllers\Api\V1\PaymentApiController::class, 'webhook']);

    // Meta WhatsApp Cloud API Webhook (Verification & Delivery Callbacks - GAP 20)
    Route::match(['get', 'post'], 'webhooks/meta-whatsapp', [App\Http\Controllers\Webhook\MetaWhatsAppWebhookController::class, 'handle']);

    // Production Health Checks
    Route::get('health/live', [App\Http\Controllers\HealthController::class, 'live']);
    Route::get('health/ready', [App\Http\Controllers\HealthController::class, 'ready']);
    Route::get('health/metrics', [App\Http\Controllers\HealthController::class, 'metrics']);

    // ─────────────────────────────────────────────────────────────────────────
    // 2. AUTHENTICATED API ENDPOINTS (Bearer Token: auth:api)
    // ─────────────────────────────────────────────────────────────────────────
    Route::middleware(['auth:api,web'])->group(function () {

        // User Account, Profile & MFA
        Route::prefix('auth')->group(function () {
            Route::post('logout', [App\Http\Controllers\Api\V1\AuthApiController::class, 'logout']);
            Route::post('logout-all', [App\Http\Controllers\Api\V1\AuthApiController::class, 'logoutAll']);
            Route::get('me', [App\Http\Controllers\Api\V1\AuthApiController::class, 'me']);
            Route::put('profile', [App\Http\Controllers\Api\V1\AuthApiController::class, 'updateProfile']);
            Route::put('change-password', [App\Http\Controllers\Api\V1\AuthApiController::class, 'changePassword']);
            Route::post('mfa/enroll', [App\Http\Controllers\Api\V1\AuthApiController::class, 'mfaEnroll']);
            Route::post('mfa/confirm', [App\Http\Controllers\Api\V1\AuthApiController::class, 'mfaConfirm']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 1: SOFTWARE OWNER (SUPER ADMIN / SAAS OWNER)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['software_owner'])->prefix('platform')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'dashboard']);
            Route::get('revenue', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'revenue']);
            Route::get('payment-settings', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'paymentSettings']);
            Route::post('payment-settings', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'updatePaymentSettings']);
            Route::get('organizations', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'organizations']);
            Route::get('audit-log', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'auditLog']);
            Route::get('audit-logs', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'auditLog']);
            Route::get('offline-commissions', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'offlineCommissions']);
            Route::post('offline-commissions/generate/{school_id}', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'generateSchoolOfflineInvoice']);
            Route::post('offline-commissions/{invoice_id}/reconcile', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'reconcileOfflineInvoice']);
        });

        // Software Owner direct route alias (matching frontend SDK api.js & OPENAPI.yaml)
        Route::middleware(['software_owner'])->prefix('software-owner')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'dashboard']);
            Route::get('revenue', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'revenue']);
            Route::get('payment-settings', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'paymentSettings']);
            Route::post('payment-settings', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'updatePaymentSettings']);
            Route::get('organizations', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'organizations']);
            Route::get('audit-log', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'auditLog']);
            Route::get('audit-logs', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'auditLog']);
            Route::get('offline-commissions', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'offlineCommissions']);
            Route::post('offline-commissions/generate/{school_id}', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'generateSchoolOfflineInvoice']);
            Route::post('offline-commissions/{invoice_id}/reconcile', [App\Http\Controllers\Api\V1\SoftwareOwnerApiController::class, 'reconcileOfflineInvoice']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 2: ACCOUNT MANAGER (INSTITUTIONAL PARTNERSHIP & ONBOARDING)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['account_manager'])->prefix('account-manager')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\AccountManagerApiController::class, 'dashboard']);
            Route::get('nursery-intake', [App\Http\Controllers\Api\V1\AccountManagerApiController::class, 'nurseryIntake']);
            Route::post('nursery-intake', [App\Http\Controllers\Api\V1\AccountManagerApiController::class, 'storeNurseryIntake']);
            Route::get('intake', [App\Http\Controllers\Api\V1\AccountManagerApiController::class, 'nurseryIntake']);
            Route::post('intake', [App\Http\Controllers\Api\V1\AccountManagerApiController::class, 'storeNurseryIntake']);
            Route::get('audit-log', [App\Http\Controllers\Api\V1\AccountManagerApiController::class, 'auditLog']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 3: SCHOOL OWNER (INSTITUTION CHANCELLOR / PROPRIETOR)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['school_owner'])->prefix('school-owner')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'dashboard']);
            Route::get('payment-settings', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'paymentSettings']);
            Route::post('payment-settings', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'updatePaymentSettings']);
            Route::get('whatsapp-settings', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'whatsappSettings']);
            Route::post('whatsapp-settings', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'updateWhatsappSettings']);
            Route::post('whatsapp-test', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'testWhatsappPing']);
            Route::get('subscription', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'subscription']);
            Route::get('audit-ledger', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'auditLedger']);

            // Classes & Sections (Strictly School Owner Authority)
            Route::post('classes', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'storeClass']);
            Route::post('sections', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'storeSection']);

            // Fee Components Catalog & Custom Components
            Route::get('fee-components', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'getFeeComponents']);
            Route::post('fee-components', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'storeFeeComponent']);
            Route::put('fee-components/{id}', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'updateFeeComponent']);
            Route::delete('fee-components/{id}', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'deleteFeeComponent']);

            // Class Fee Structure Builder & Dynamic Instalment Engine
            Route::get('fee-structures', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'getFeeStructures']);
            Route::get('fee-structures/{class_id}', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'getFeeStructure']);
            Route::post('fee-structures/preview', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'previewFeeCalculation']);
            Route::post('fee-structures/draft', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'saveDraftFeeStructure']);
            Route::post('fee-structures/publish', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'publishFeeStructure']);
            Route::post('fee-structures/clone', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'cloneFeeStructure']);

            // 1% Offline Fee Commission Platform Ledger
            Route::get('offline-commission', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'offlineCommissionLedger']);
            Route::post('offline-commission/{id}/settle', [App\Http\Controllers\Api\V1\SchoolOwnerApiController::class, 'settleOfflineCommissionInvoice']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 4: PRINCIPAL (ACADEMIC LEADERSHIP)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['principal'])->prefix('principal')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\PrincipalApiController::class, 'dashboard']);
            Route::get('faculty', [App\Http\Controllers\Api\V1\PrincipalApiController::class, 'faculty']);
            Route::post('faculty/attendance', [App\Http\Controllers\Api\V1\PrincipalApiController::class, 'markTeacherAttendance']);
            Route::get('moderation-radar', [App\Http\Controllers\Api\V1\PrincipalApiController::class, 'moderationRadar']);
            Route::post('moderation-scaling', [App\Http\Controllers\Api\V1\PrincipalApiController::class, 'applyModerationScaling']);
            Route::get('promotions', [App\Http\Controllers\Api\V1\PrincipalApiController::class, 'promotionsHub']);
            Route::post('promotions/execute', [App\Http\Controllers\Api\V1\PrincipalApiController::class, 'executeAnnualPromotion']);
            Route::get('report-cards', [App\Http\Controllers\Api\V1\PrincipalApiController::class, 'reportCards']);
            Route::post('emergency-broadcast', [App\Http\Controllers\Api\V1\PrincipalApiController::class, 'emergencyBroadcast']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 5: TEACHER (FACULTY & GRADING)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['teacher'])->prefix('teacher')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\TeacherApiController::class, 'dashboard']);
            Route::get('classes', [App\Http\Controllers\Api\V1\TeacherApiController::class, 'classes']);
            Route::get('students', [App\Http\Controllers\Api\V1\TeacherApiController::class, 'students']);
            Route::get('gradebook', [App\Http\Controllers\Api\V1\TeacherApiController::class, 'gradebook']);
            Route::post('gradebook', [App\Http\Controllers\Api\V1\TeacherApiController::class, 'saveGradebook']);
            Route::post('attendance', [App\Http\Controllers\Api\V1\TeacherApiController::class, 'markAttendance']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 6: ACCOUNTANT (BURSARY & FEES)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['teamAccount'])->prefix('accountant')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\AccountantApiController::class, 'dashboard']);
            Route::get('payments', [App\Http\Controllers\Api\V1\AccountantApiController::class, 'payments']);
            Route::post('record-payment', [App\Http\Controllers\Api\V1\AccountantApiController::class, 'recordPayment']);
            Route::get('defaulters', [App\Http\Controllers\Api\V1\AccountantApiController::class, 'defaulters']);
            Route::post('rollover', [App\Http\Controllers\Api\V1\AccountantApiController::class, 'executeRollover']);

            // Bursar Fee Publishing & Term Activation
            Route::get('fee-structures', [App\Http\Controllers\Api\V1\AccountantApiController::class, 'getPublishedFeeStructures']);
            Route::get('fee-structures/{id}/instalments', [App\Http\Controllers\Api\V1\AccountantApiController::class, 'getInstalments']);
            Route::post('fee-instalments/{id}/publish', [App\Http\Controllers\Api\V1\AccountantApiController::class, 'publishInstalment']);
            Route::get('fee-instalments/{id}/exceptions', [App\Http\Controllers\Api\V1\AccountantApiController::class, 'getInstalmentExceptions']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 7: LIBRARIAN (LIBRARY & MEDIA DESK)
        // ─────────────────────────────────────────────────────────────────────
        Route::prefix('librarian')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\LibrarianApiController::class, 'dashboard']);
            Route::get('books', [App\Http\Controllers\Api\V1\LibrarianApiController::class, 'books']);
            Route::post('books', [App\Http\Controllers\Api\V1\LibrarianApiController::class, 'storeBook']);
            Route::put('books/{id}', [App\Http\Controllers\Api\V1\LibrarianApiController::class, 'updateBook']);
            Route::delete('books/{id}', [App\Http\Controllers\Api\V1\LibrarianApiController::class, 'destroyBook']);
            Route::get('circulation', [App\Http\Controllers\Api\V1\LibrarianApiController::class, 'circulation']);
            Route::post('issue', [App\Http\Controllers\Api\V1\LibrarianApiController::class, 'issueBook']);
            Route::post('return/{id}', [App\Http\Controllers\Api\V1\LibrarianApiController::class, 'returnBook']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 8: STUDENT (ACADEMICS & PORTFOLIO)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['student'])->prefix('student')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\StudentApiController::class, 'dashboard']);
            Route::get('grades', [App\Http\Controllers\Api\V1\StudentApiController::class, 'grades']);
            Route::get('report-card', [App\Http\Controllers\Api\V1\StudentApiController::class, 'grades']);
            Route::get('timetable', [App\Http\Controllers\Api\V1\StudentApiController::class, 'timetable']);
            Route::get('fees', [App\Http\Controllers\Api\V1\StudentApiController::class, 'fees']);
            Route::get('assignments', [App\Http\Controllers\Api\V1\StudentApiController::class, 'assignments']);
            Route::post('assignments/submit', [App\Http\Controllers\Api\V1\StudentApiController::class, 'submitAssignment']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 9: PARENT (GUARDIAN PORTAL)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['my_parent'])->prefix('parent')->group(function () {
            Route::get('dashboard', [App\Http\Controllers\Api\V1\ParentApiController::class, 'dashboard']);
            Route::get('children', [App\Http\Controllers\Api\V1\ParentApiController::class, 'children']);
            Route::get('children/{child_id}/grades', [App\Http\Controllers\Api\V1\ParentApiController::class, 'childGrades']);
            Route::get('children/{child_id}/fees', [App\Http\Controllers\Api\V1\ParentApiController::class, 'childFees']);
            Route::get('children/{child_id}/fee-instalments', [App\Http\Controllers\Api\V1\ParentApiController::class, 'childFeeInstalments']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // ACADEMIC & INSTITUTIONAL MASTER DATA
        // ─────────────────────────────────────────────────────────────────────
        Route::prefix('academic')->group(function () {
            Route::get('classes', [App\Http\Controllers\Api\V1\AcademicApiController::class, 'classes']);
            Route::post('classes', [App\Http\Controllers\Api\V1\AcademicApiController::class, 'storeClass'])->middleware('school_owner');
            Route::get('sections', [App\Http\Controllers\Api\V1\AcademicApiController::class, 'sections']);
            Route::get('subjects', [App\Http\Controllers\Api\V1\AcademicApiController::class, 'subjects']);
            Route::post('subjects', [App\Http\Controllers\Api\V1\AcademicApiController::class, 'storeSubject'])->middleware('teamSA');
            Route::get('exams', [App\Http\Controllers\Api\V1\AcademicApiController::class, 'exams']);
            Route::get('grades', [App\Http\Controllers\Api\V1\AcademicApiController::class, 'grades']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PAYMENTS, CHECKOUT & RECEIPTS
        // ─────────────────────────────────────────────────────────────────────
        Route::prefix('payments')->group(function () {
            Route::post('create-order', [App\Http\Controllers\Api\V1\PaymentApiController::class, 'createOrder']);
            Route::post('verify', [App\Http\Controllers\Api\V1\PaymentApiController::class, 'verifyPayment']);
            Route::get('receipt/{pr_id}', [App\Http\Controllers\Api\V1\PaymentApiController::class, 'downloadReceipt']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // CREDENTIAL MANAGEMENT & INSTITUTIONAL GOVERNANCE
        // ─────────────────────────────────────────────────────────────────────
        Route::get('subscriptions/revenue', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'revenue'])->middleware('software_owner');
        Route::post('subscriptions/renew', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'renew']);
        Route::post('subscriptions/invoices', [App\Http\Controllers\Api\V1\SubscriptionApiController::class, 'storeInvoice'])->middleware('software_owner');

        Route::get('credentials/census', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'census']);
        Route::post('credentials', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'store']);
        Route::post('credentials/bulk', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'bulk']);
        Route::post('credentials/batch', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'bulk']);
        Route::post('credentials/{user}/force-reset', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'forceReset']);
        Route::post('credentials/{user}/reset-password', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'resetPassword']);
        Route::post('credentials/{user}/toggle-status', [App\Http\Controllers\Api\V1\CredentialApiController::class, 'toggleStatus']);

        Route::get('schools/{school}/telemetry', [App\Http\Controllers\Api\V1\SchoolGovernanceApiController::class, 'telemetry']);
        Route::post('schools/{school}/result-gate', [App\Http\Controllers\Api\V1\SchoolGovernanceApiController::class, 'toggleResultGate']);
        Route::post('schools/{school}/suspend', [App\Http\Controllers\Api\V1\SchoolGovernanceApiController::class, 'suspend']);
        Route::post('schools/{school}/activate', [App\Http\Controllers\Api\V1\SchoolGovernanceApiController::class, 'activate']);
    });
});
