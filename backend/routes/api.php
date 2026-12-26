<?php

use App\Http\Controllers\Api\V1\AcademicApiController;
use App\Http\Controllers\Api\V1\AccountantApiController;
use App\Http\Controllers\Api\V1\AccountManagerApiController;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CredentialApiController;
use App\Http\Controllers\Api\V1\LibrarianApiController;
use App\Http\Controllers\Api\V1\MobileSyncApiController;
use App\Http\Controllers\Api\V1\ParentApiController;
use App\Http\Controllers\Api\V1\PaymentApiController;
use App\Http\Controllers\Api\V1\PrincipalApiController;
use App\Http\Controllers\Api\V1\PtmApiController;
use App\Http\Controllers\Api\V1\SchoolGovernanceApiController;
use App\Http\Controllers\Api\V1\SchoolOwnerApiController;
use App\Http\Controllers\Api\V1\SoftwareOwnerApiController;
use App\Http\Controllers\Api\V1\StudentApiController;
use App\Http\Controllers\Api\V1\SubscriptionApiController;
use App\Http\Controllers\Api\V1\TeacherApiController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Webhook\MetaWhatsAppWebhookController;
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
        Route::post('login', [AuthApiController::class, 'login'])->middleware('throttle:30,1');
        Route::post('mfa/verify', [AuthApiController::class, 'mfaVerify'])->middleware('throttle:15,1');
        Route::post('mfa/recovery', [AuthApiController::class, 'mfaRecovery'])->middleware('throttle:10,1');
    });

    // Public Subscription Catalog & Estimator
    Route::get('subscriptions/catalog', [SubscriptionApiController::class, 'catalog']);
    Route::post('subscriptions/calculate', [SubscriptionApiController::class, 'calculate']);

    // Mobile APK Client Sync & Status (public health / status endpoint only)
    Route::get('mobile/status', [MobileSyncApiController::class, 'status']);

    // Payment Webhook (HMAC verified)
    Route::post('payments/webhook/{gateway}', [PaymentApiController::class, 'webhook'])->middleware(['throttle:webhooks', 'idempotent']);

    // Meta WhatsApp Cloud API Webhook (Verification & Delivery Callbacks - GAP 20)
    Route::match(['get', 'post'], 'webhooks/meta-whatsapp', [MetaWhatsAppWebhookController::class, 'handle'])->middleware('throttle:webhooks');

    // Production Health Checks
    Route::get('health/live', [HealthController::class, 'live']);
    Route::get('health/ready', [HealthController::class, 'ready']);
    Route::get('health/metrics', [HealthController::class, 'metrics']);

    // ─────────────────────────────────────────────────────────────────────────
    // 2. AUTHENTICATED API ENDPOINTS (Bearer Token: auth:api)
    // ─────────────────────────────────────────────────────────────────────────
    Route::middleware(['auth:api,web', 'api_gates'])->group(function () {

        // Real-Time WebSocket Config, Delta Sync, Bearer Channel Auth & Native Push Token Registration
        Route::get('mobile/sync', [MobileSyncApiController::class, 'sync'])->middleware('school_sub_active');
        Route::get('sync', [MobileSyncApiController::class, 'sync'])->middleware('school_sub_active');
        Route::get('realtime/config', [MobileSyncApiController::class, 'realtimeConfig']);
        Route::post('broadcasting/auth', [MobileSyncApiController::class, 'broadcastAuth']);
        Route::post('devices/push-token', [MobileSyncApiController::class, 'registerPushToken']);

        // User Account, Profile & MFA
        Route::prefix('auth')->group(function () {
            Route::post('logout', [AuthApiController::class, 'logout']);
            Route::post('logout-all', [AuthApiController::class, 'logoutAll']);
            Route::get('me', [AuthApiController::class, 'me']);
            Route::put('profile', [AuthApiController::class, 'updateProfile']);
            Route::put('change-password', [AuthApiController::class, 'changePassword']);
            Route::post('mfa/enroll', [AuthApiController::class, 'mfaEnroll']);
            Route::post('mfa/confirm', [AuthApiController::class, 'mfaConfirm']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 1: SOFTWARE OWNER (SUPER ADMIN / SAAS OWNER) + SDK ALIAS
        // ─────────────────────────────────────────────────────────────────────
        foreach (['platform', 'software-owner'] as $prefix) {
            Route::middleware(['software_owner'])->prefix($prefix)->group(function () {
                Route::get('dashboard', [SoftwareOwnerApiController::class, 'dashboard']);
                Route::get('revenue', [SoftwareOwnerApiController::class, 'revenue']);
                Route::get('payment-settings', [SoftwareOwnerApiController::class, 'paymentSettings']);
                Route::post('payment-settings', [SoftwareOwnerApiController::class, 'updatePaymentSettings']);
                Route::get('organizations', [SoftwareOwnerApiController::class, 'organizations']);
                Route::post('onboard', [SoftwareOwnerApiController::class, 'onboard']);
                Route::get('audit-log', [SoftwareOwnerApiController::class, 'auditLog']);
                Route::get('audit-logs', [SoftwareOwnerApiController::class, 'auditLog']);
                Route::get('offline-commissions', [SoftwareOwnerApiController::class, 'offlineCommissions']);
                Route::post('offline-commissions/generate/{school_id}', [SoftwareOwnerApiController::class, 'generateSchoolOfflineInvoice']);
                Route::post('offline-commissions/{invoice_id}/reconcile', [SoftwareOwnerApiController::class, 'reconcileOfflineInvoice']);
            });
        }

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 2: ACCOUNT MANAGER (INSTITUTIONAL PARTNERSHIP & ONBOARDING)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['account_manager'])->prefix('account-manager')->group(function () {
            Route::get('dashboard', [AccountManagerApiController::class, 'dashboard']);
            Route::get('nursery-intake', [AccountManagerApiController::class, 'nurseryIntake']);
            Route::post('nursery-intake', [AccountManagerApiController::class, 'storeNurseryIntake']);
            Route::get('intake', [AccountManagerApiController::class, 'nurseryIntake']);
            Route::post('intake', [AccountManagerApiController::class, 'storeNurseryIntake']);
            Route::get('students', [AccountManagerApiController::class, 'students']);
            Route::post('students', [AccountManagerApiController::class, 'storeStudent']);
            Route::get('audit-log', [AccountManagerApiController::class, 'auditLog']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 3: SCHOOL OWNER (INSTITUTION CHANCELLOR / PROPRIETOR)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['school_owner', 'school_sub_active'])->prefix('school-owner')->group(function () {
            Route::get('dashboard', [SchoolOwnerApiController::class, 'dashboard']);
            Route::get('payment-settings', [SchoolOwnerApiController::class, 'paymentSettings']);
            Route::post('payment-settings', [SchoolOwnerApiController::class, 'updatePaymentSettings']);
            Route::get('whatsapp-settings', [SchoolOwnerApiController::class, 'whatsappSettings']);
            Route::post('whatsapp-settings', [SchoolOwnerApiController::class, 'updateWhatsappSettings']);
            Route::post('whatsapp-test', [SchoolOwnerApiController::class, 'testWhatsappPing']);
            Route::get('subscription', [SchoolOwnerApiController::class, 'subscription']);
            Route::get('audit-ledger', [SchoolOwnerApiController::class, 'auditLedger']);

            // Classes & Sections (Strictly School Owner Authority)
            Route::post('classes', [SchoolOwnerApiController::class, 'storeClass']);
            Route::post('sections', [SchoolOwnerApiController::class, 'storeSection']);

            // Fee Components Catalog & Custom Components
            Route::get('fee-components', [SchoolOwnerApiController::class, 'getFeeComponents']);
            Route::post('fee-components', [SchoolOwnerApiController::class, 'storeFeeComponent']);
            Route::put('fee-components/{id}', [SchoolOwnerApiController::class, 'updateFeeComponent']);
            Route::delete('fee-components/{id}', [SchoolOwnerApiController::class, 'deleteFeeComponent']);

            // Class Fee Structure Builder & Dynamic Instalment Engine
            Route::get('fee-structures', [SchoolOwnerApiController::class, 'getFeeStructures']);
            Route::get('fee-structures/{class_id}', [SchoolOwnerApiController::class, 'getFeeStructure']);
            Route::post('fee-structures/preview', [SchoolOwnerApiController::class, 'previewFeeCalculation']);
            Route::post('fee-structures/draft', [SchoolOwnerApiController::class, 'saveDraftFeeStructure']);
            Route::post('fee-structures/publish', [SchoolOwnerApiController::class, 'publishFeeStructure']);
            Route::post('fee-structures/clone', [SchoolOwnerApiController::class, 'cloneFeeStructure']);

            // 1% Offline Fee Commission Platform Ledger
            Route::get('offline-commission', [SchoolOwnerApiController::class, 'offlineCommissionLedger']);
            Route::post('offline-commission/{id}/settle', [SchoolOwnerApiController::class, 'settleOfflineCommissionInvoice']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 4: PRINCIPAL (ACADEMIC LEADERSHIP)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['principal', 'school_sub_active'])->prefix('principal')->group(function () {
            Route::get('dashboard', [PrincipalApiController::class, 'dashboard']);
            Route::get('faculty', [PrincipalApiController::class, 'faculty']);
            Route::post('faculty/attendance', [PrincipalApiController::class, 'markTeacherAttendance']);
            Route::get('moderation-radar', [PrincipalApiController::class, 'moderationRadar']);
            Route::post('moderation-scaling', [PrincipalApiController::class, 'applyModerationScaling']);
            Route::get('promotions', [PrincipalApiController::class, 'promotionsHub']);
            Route::post('promotions/execute', [PrincipalApiController::class, 'executeAnnualPromotion']);
            Route::get('report-cards', [PrincipalApiController::class, 'reportCards']);
            Route::post('emergency-broadcast', [PrincipalApiController::class, 'emergencyBroadcast']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 5: TEACHER (FACULTY & GRADING)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['teacher', 'school_sub_active'])->prefix('teacher')->group(function () {
            Route::get('dashboard', [TeacherApiController::class, 'dashboard']);
            Route::get('classes', [TeacherApiController::class, 'classes']);
            Route::get('students', [TeacherApiController::class, 'students']);
            Route::get('gradebook', [TeacherApiController::class, 'gradebook']);
            Route::post('gradebook', [TeacherApiController::class, 'saveGradebook']);
            Route::post('attendance', [TeacherApiController::class, 'markAttendance']);
            Route::get('assignments', [TeacherApiController::class, 'assignments']);
            Route::post('assignments', [TeacherApiController::class, 'storeAssignment']);
            Route::get('timetable', [TeacherApiController::class, 'timetable']);
            Route::get('excuses', [TeacherApiController::class, 'excuses']);
            Route::post('excuses/{id}', [TeacherApiController::class, 'reviewExcuse']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 6: ACCOUNTANT (BURSARY & FEES)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['teamAccount', 'school_sub_active'])->prefix('accountant')->group(function () {
            Route::get('dashboard', [AccountantApiController::class, 'dashboard']);
            Route::get('payments', [AccountantApiController::class, 'payments']);
            Route::get('student-records', [AccountantApiController::class, 'studentRecords']);
            Route::post('record-payment', [AccountantApiController::class, 'recordPayment']);
            Route::get('verifications', [AccountantApiController::class, 'verifications']);
            Route::post('receipts/{id}/verify', [AccountantApiController::class, 'verifyReceipt']);
            Route::post('receipts/{id}/reject', [AccountantApiController::class, 'rejectReceipt']);
            Route::get('defaulters', [AccountantApiController::class, 'defaulters']);
            Route::post('rollover', [AccountantApiController::class, 'executeRollover']);

            // Bursar Fee Publishing & Term Activation
            Route::get('fee-structures', [AccountantApiController::class, 'getPublishedFeeStructures']);
            Route::get('fee-structures/{id}/instalments', [AccountantApiController::class, 'getInstalments']);
            Route::post('fee-instalments/{id}/publish', [AccountantApiController::class, 'publishInstalment']);
            Route::get('fee-instalments/{id}/exceptions', [AccountantApiController::class, 'getInstalmentExceptions']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 7: LIBRARIAN (LIBRARY & MEDIA DESK)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['school_sub_active'])->prefix('librarian')->group(function () {
            Route::get('dashboard', [LibrarianApiController::class, 'dashboard']);
            Route::get('books', [LibrarianApiController::class, 'books']);
            Route::post('books', [LibrarianApiController::class, 'storeBook']);
            Route::put('books/{id}', [LibrarianApiController::class, 'updateBook']);
            Route::delete('books/{id}', [LibrarianApiController::class, 'destroyBook']);
            Route::get('circulation', [LibrarianApiController::class, 'circulation']);
            Route::post('issue', [LibrarianApiController::class, 'issueBook']);
            Route::post('return/{id}', [LibrarianApiController::class, 'returnBook']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 8: STUDENT (ACADEMICS & PORTFOLIO)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['student', 'school_sub_active'])->prefix('student')->group(function () {
            Route::get('dashboard', [StudentApiController::class, 'dashboard']);
            Route::get('grades', [StudentApiController::class, 'grades']);
            Route::get('report-card', [StudentApiController::class, 'grades']);
            Route::get('timetable', [StudentApiController::class, 'timetable']);
            Route::get('fees', [StudentApiController::class, 'fees']);
            Route::get('assignments', [StudentApiController::class, 'assignments']);
            Route::post('assignments/submit', [StudentApiController::class, 'submitAssignment']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PORTAL 9: PARENT (GUARDIAN PORTAL)
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['my_parent', 'school_sub_active'])->prefix('parent')->group(function () {
            Route::get('dashboard', [ParentApiController::class, 'dashboard']);
            Route::get('children', [ParentApiController::class, 'children']);
            Route::get('children/{child_id}/grades', [ParentApiController::class, 'childGrades']);
            Route::get('children/{child_id}/fees', [ParentApiController::class, 'childFees']);
            Route::get('children/{child_id}/fee-instalments', [ParentApiController::class, 'childFeeInstalments']);
            Route::get('children/{child_id}/pickup-pass', [ParentApiController::class, 'pickupPass']);
            Route::get('children/{child_id}/timetable', [ParentApiController::class, 'childTimetable']);
            Route::get('excuses', [ParentApiController::class, 'excuses']);
            Route::post('excuses', [ParentApiController::class, 'submitExcuse']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // ACADEMIC & INSTITUTIONAL MASTER DATA
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['school_sub_active'])->prefix('academic')->group(function () {
            Route::get('classes', [AcademicApiController::class, 'classes']);
            Route::post('classes', [AcademicApiController::class, 'storeClass'])->middleware('school_owner');
            Route::get('class-types', [AcademicApiController::class, 'classTypes']);
            Route::get('states', [AcademicApiController::class, 'states']);
            Route::get('sections', [AcademicApiController::class, 'sections']);
            Route::get('subjects', [AcademicApiController::class, 'subjects']);
            Route::post('subjects', [AcademicApiController::class, 'storeSubject'])->middleware('teamSA');
            Route::get('exams', [AcademicApiController::class, 'exams']);
            Route::get('grades', [AcademicApiController::class, 'grades']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PAYMENTS, CHECKOUT & RECEIPTS
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['school_sub_active', 'throttle:payments'])->prefix('payments')->group(function () {
            Route::post('create-order', [PaymentApiController::class, 'createOrder'])->middleware('idempotent');
            Route::post('verify', [PaymentApiController::class, 'verifyPayment'])->middleware('idempotent');
            Route::post('offline', [PaymentApiController::class, 'submitOfflinePayment'])->middleware('idempotent');
            Route::get('receipt/{pr_id}', [PaymentApiController::class, 'downloadReceipt']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // PARENT-TEACHER MESSAGING & CONSULTATION SLOTS
        // ─────────────────────────────────────────────────────────────────────
        Route::middleware(['school_sub_active'])->prefix('ptm')->group(function () {
            Route::get('teachers', [PtmApiController::class, 'teachers']);
            Route::get('messages', [PtmApiController::class, 'messages']);
            Route::post('messages', [PtmApiController::class, 'sendMessage']);
            Route::post('messages/{id}/reply', [PtmApiController::class, 'replyMessage']);
            Route::get('slots', [PtmApiController::class, 'slots']);
            Route::post('slots/book', [PtmApiController::class, 'bookSlot']);
        });

        // ─────────────────────────────────────────────────────────────────────
        // CREDENTIAL MANAGEMENT & INSTITUTIONAL GOVERNANCE
        // ─────────────────────────────────────────────────────────────────────
        Route::get('subscriptions/revenue', [SubscriptionApiController::class, 'revenue'])->middleware('software_owner');
        Route::post('subscriptions/renew', [SubscriptionApiController::class, 'renew']);
        Route::post('subscriptions/invoices', [SubscriptionApiController::class, 'storeInvoice'])->middleware('software_owner');

        Route::get('credentials/census', [CredentialApiController::class, 'census']);
        Route::post('credentials', [CredentialApiController::class, 'store']);
        Route::post('credentials/bulk', [CredentialApiController::class, 'bulk']);
        Route::post('credentials/batch', [CredentialApiController::class, 'bulk']);
        Route::post('credentials/{user}/force-reset', [CredentialApiController::class, 'forceReset']);
        Route::post('credentials/{user}/reset-password', [CredentialApiController::class, 'resetPassword']);
        Route::post('credentials/{user}/toggle-status', [CredentialApiController::class, 'toggleStatus']);

        Route::get('schools/{school}/telemetry', [SchoolGovernanceApiController::class, 'telemetry']);
        Route::post('schools/{school}/result-gate', [SchoolGovernanceApiController::class, 'toggleResultGate']);
        Route::post('schools/{school}/suspend', [SchoolGovernanceApiController::class, 'suspend']);
        Route::post('schools/{school}/activate', [SchoolGovernanceApiController::class, 'activate']);
    });
});
