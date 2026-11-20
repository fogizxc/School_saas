<?php

Auth::routes(['register' => false]);
Route::get('/logout', 'Auth\LoginController@logout')->name('logout.get');

Route::get('/privacy-policy', 'HomeController@privacy_policy')->name('privacy_policy');
Route::get('/terms-of-use', 'HomeController@terms_of_use')->name('terms_of_use');
Route::get('/certificates/verify/{code}', 'Principal\PrincipalController@viewCertificate')->name('principal.certificates.verify');

/* Production SRE Health Checks & Metrics Exporter */
Route::get('/health', [App\Http\Controllers\HealthController::class, 'status'])->name('health.status');
Route::get('/health/live', [App\Http\Controllers\HealthController::class, 'live'])->name('health.live');
Route::get('/health/ready', [App\Http\Controllers\HealthController::class, 'ready'])->name('health.ready');
Route::get('/health/metrics', [App\Http\Controllers\HealthController::class, 'metrics'])->name('health.metrics');
Route::get('/manifest.json', function () {
    return response()->json(json_decode(file_get_contents(public_path('manifest.json')), true));
});
Route::get('/sw.js', function () {
    return response(file_get_contents(public_path('sw.js')), 200, ['Content-Type' => 'application/javascript']);
});


Route::group(['middleware' => 'auth'], function () {

    /* Two-Factor Authentication (Staff MFA) */
    Route::get('/mfa/enroll', 'Auth\TwoFactorAuthController@showEnroll')->name('mfa.enroll');
    Route::post('/mfa/enroll', 'Auth\TwoFactorAuthController@confirmEnroll')->name('mfa.enroll.post');
    Route::get('/mfa/verify', 'Auth\TwoFactorAuthController@showVerify')->name('mfa.verify');
    Route::post('/mfa/verify', 'Auth\TwoFactorAuthController@verify')->name('mfa.verify.post');
    Route::get('/mfa/recovery', 'Auth\TwoFactorAuthController@showRecovery')->name('mfa.recovery');
    Route::post('/mfa/recovery', 'Auth\TwoFactorAuthController@verifyRecovery')->name('mfa.recovery.post');

    Route::get('/', 'HomeController@dashboard')->name('home');
    Route::get('/home', 'HomeController@dashboard');
    Route::get('/dashboard', 'HomeController@dashboard')->name('dashboard');
    Route::get('/omni-search', 'HomeController@omniSearch')->name('omni_search');
    Route::get('/certificates/pdf/{code}', 'Principal\PrincipalController@pdfCertificate')->name('principal.certificates.pdf');

    Route::group(['prefix' => 'my_account'], function() {
        Route::get('/', 'MyAccountController@edit_profile')->name('my_account');
        Route::put('/', 'MyAccountController@update_profile')->name('my_account.update');
        Route::put('/change_password', 'MyAccountController@change_pass')->name('my_account.change_pass');
    });

    /*************** Support Team *****************/
    Route::group(['namespace' => 'SupportTeam',], function(){

        /*************** Students *****************/
        Route::group(['prefix' => 'students'], function(){
            /* Student Onboarding & 39-Field Bulk Import */
            Route::get('import', 'StudentImportController@index')->name('students.import.index');
            Route::get('import/template/{format?}', 'StudentImportController@downloadTemplate')->name('students.import.template');
            Route::post('import/preview', 'StudentImportController@preview')->name('students.import.preview');
            Route::post('import/commit', 'StudentImportController@commit')->name('students.import.commit');
            Route::post('import/cancel', 'StudentImportController@cancel')->name('students.import.cancel');

            Route::get('reset_pass/{st_id}', 'StudentRecordController@reset_pass')->name('st.reset_pass');
            Route::get('graduated', 'StudentRecordController@graduated')->name('students.graduated');
            Route::put('not_graduated/{id}', 'StudentRecordController@not_graduated')->name('st.not_graduated');
            Route::get('list/{class_id}', 'StudentRecordController@listByClass')->name('students.list')->middleware('teamSAT');

            /* Promotions */
            Route::post('promote_selector', 'PromotionController@selector')->name('students.promote_selector');
            Route::get('promotion/manage', 'PromotionController@manage')->name('students.promotion_manage');
            Route::delete('promotion/reset/{pid}', 'PromotionController@reset')->name('students.promotion_reset');
            Route::delete('promotion/reset_all', 'PromotionController@reset_all')->name('students.promotion_reset_all');
            Route::get('promotion/{fc?}/{fs?}/{tc?}/{ts?}', 'PromotionController@promotion')->name('students.promotion');
            Route::post('promote/{fc}/{fs}/{tc}/{ts}', 'PromotionController@promote')->name('students.promote');

        });

        /*************** Users *****************/
        Route::group(['prefix' => 'users'], function(){
            Route::get('reset_pass/{id}', 'UserController@reset_pass')->name('users.reset_pass');
        });

        /*************** TimeTables *****************/
        Route::group(['prefix' => 'timetables'], function(){
            Route::get('/', 'TimeTableController@index')->name('tt.index');

            Route::group(['middleware' => 'teamSA'], function() {
                Route::post('/', 'TimeTableController@store')->name('tt.store');
                Route::put('/{tt}', 'TimeTableController@update')->name('tt.update');
                Route::delete('/{tt}', 'TimeTableController@delete')->name('tt.delete');
            });

            /*************** TimeTable Records *****************/
            Route::group(['prefix' => 'records'], function(){

                Route::group(['middleware' => 'teamSA'], function(){
                    Route::get('manage/{ttr}', 'TimeTableController@manage')->name('ttr.manage');
                    Route::post('/', 'TimeTableController@store_record')->name('ttr.store');
                    Route::get('edit/{ttr}', 'TimeTableController@edit_record')->name('ttr.edit');
                    Route::put('/{ttr}', 'TimeTableController@update_record')->name('ttr.update');
                    Route::delete('/{ttr}', 'TimeTableController@delete_record')->name('ttr.destroy');
                });

                Route::get('show/{ttr}', 'TimeTableController@show_record')->name('ttr.show');
                Route::get('print/{ttr}', 'TimeTableController@print_record')->name('ttr.print');

            });

            /*************** Time Slots *****************/
            Route::group(['prefix' => 'time_slots', 'middleware' => 'teamSA'], function(){
                Route::post('/', 'TimeTableController@store_time_slot')->name('ts.store');
                Route::post('/use/{ttr}', 'TimeTableController@use_time_slot')->name('ts.use');
                Route::get('edit/{ts}', 'TimeTableController@edit_time_slot')->name('ts.edit');
                Route::delete('/{ts}', 'TimeTableController@delete_time_slot')->name('ts.destroy');
                Route::put('/{ts}', 'TimeTableController@update_time_slot')->name('ts.update');
            });

        });

        /*************** Payments *****************/
        Route::group(['prefix' => 'payments'], function(){

            Route::get('manage/{class_id?}', 'PaymentController@manage')->name('payments.manage');
            Route::get('invoice/{id}/{year?}', 'PaymentController@invoice')->name('payments.invoice');
            Route::get('receipts/{id}', 'PaymentController@receipts')->name('payments.receipts');
            Route::get('pdf_receipts/{id}', 'PaymentController@pdf_receipts')->name('payments.pdf_receipts');
            Route::post('select_year', 'PaymentController@select_year')->name('payments.select_year');
            Route::post('select_class', 'PaymentController@select_class')->name('payments.select_class');
            Route::delete('reset_record/{id}', 'PaymentController@reset_record')->name('payments.reset_record');
            Route::post('pay_now/{id}', 'PaymentController@pay_now')->name('payments.pay_now');
        });

        /*************** Pins *****************/
        Route::group(['prefix' => 'pins'], function(){
            Route::get('create', 'PinController@create')->name('pins.create');
            Route::get('/', 'PinController@index')->name('pins.index');
            Route::post('/', 'PinController@store')->name('pins.store');
            Route::get('enter/{id}', 'PinController@enter_pin')->name('pins.enter');
            Route::post('verify/{id}', 'PinController@verify')->name('pins.verify')->middleware('throttle:10,1');
            Route::delete('/', 'PinController@destroy')->name('pins.destroy');
        });

        /*************** Marks *****************/
        Route::group(['prefix' => 'marks'], function(){

           // FOR teamSA
            Route::group(['middleware' => 'teamSA'], function(){
                Route::get('batch_fix', 'MarkController@batch_fix')->name('marks.batch_fix');
                Route::put('batch_update', 'MarkController@batch_update')->name('marks.batch_update');
                Route::get('tabulation/{exam?}/{class?}/{sec_id?}', 'MarkController@tabulation')->name('marks.tabulation');
                Route::post('tabulation', 'MarkController@tabulation_select')->name('marks.tabulation_select');
                Route::get('tabulation/print/{exam}/{class}/{sec_id}', 'MarkController@print_tabulation')->name('marks.print_tabulation');
            });

            // FOR teamSAT
            Route::group(['middleware' => 'teamSAT'], function(){
                Route::get('/', 'MarkController@index')->name('marks.index');
                Route::get('manage/{exam}/{class}/{section}/{subject}', 'MarkController@manage')->name('marks.manage');
                Route::put('update/{exam}/{class}/{section}/{subject}', 'MarkController@update')->name('marks.update');
                Route::put('comment_update/{exr_id}', 'MarkController@comment_update')->name('marks.comment_update');
                Route::put('skills_update/{skill}/{exr_id}', 'MarkController@skills_update')->name('marks.skills_update');
                Route::post('selector', 'MarkController@selector')->name('marks.selector');
                Route::get('bulk/{class?}/{section?}', 'MarkController@bulk')->name('marks.bulk');
                Route::post('bulk', 'MarkController@bulk_select')->name('marks.bulk_select');
            });

            Route::get('select_year/{id}', 'MarkController@year_selector')->name('marks.year_selector');
            Route::post('select_year/{id}', 'MarkController@year_selected')->name('marks.year_select');
            Route::get('show/{id}/{year}', 'MarkController@show')->name('marks.show');
            Route::get('print/{id}/{exam_id}/{year}', 'MarkController@print_view')->name('marks.print');

        });

        Route::resource('students', 'StudentRecordController');
        Route::resource('users', 'UserController');
        Route::resource('classes', 'MyClassController');
        Route::resource('sections', 'SectionController');
        Route::resource('subjects', 'SubjectController');
        Route::resource('grades', 'GradeController');
        Route::resource('exams', 'ExamController');
        Route::resource('dorms', 'DormController');
        Route::resource('payments', 'PaymentController');

    });

    /************************ AJAX ****************************/
    Route::group(['prefix' => 'ajax'], function() {
        Route::get('get_lga/{state_id}', 'AjaxController@get_lga')->name('get_lga');
        Route::get('get_class_sections/{class_id}', 'AjaxController@get_class_sections')->name('get_class_sections');
        Route::get('get_class_subjects/{class_id}', 'AjaxController@get_class_subjects')->name('get_class_subjects');
    });

    /************************ SCHOOL ADMIN SUBSCRIPTION & SETTINGS ****************************/
    Route::group(['namespace' => 'School', 'prefix' => 'school'], function() {
        Route::get('/subscription', 'SubscriptionController@index')->name('school.subscription');
        Route::post('/subscription/update', 'SubscriptionController@updatePlan')->name('school.subscription.update');

        Route::get('/settings', 'SchoolSettingController@index')->name('school.settings');
        Route::put('/settings', 'SchoolSettingController@update')->name('school.settings.update');
        Route::post('/settings/logo/remove', 'SchoolSettingController@removeLogo')->name('school.settings.logo.remove');
        Route::post('/settings/asset/{asset}/remove', 'SchoolSettingController@removeAsset')->name('school.settings.asset.remove');

        // Student & Staff ID Card Studio
        Route::get('/id-cards', 'SchoolSettingController@idCards')->name('school.id_cards');
        Route::get('/id-cards/student/{id}', 'SchoolSettingController@printStudentIdCard')->name('school.id_cards.student');
        Route::get('/id-cards/bulk', 'SchoolSettingController@printBulkIdCards')->name('school.id_cards.bulk');
    });

    /*************** Accountant Desk & Financial Workflows ***************/
    Route::group(['namespace' => 'Accountant', 'prefix' => 'accountant', 'middleware' => 'teamAccount'], function() {
        Route::get('/dashboard', 'AccountantController@dashboard')->name('accountant.dashboard');
        Route::get('/verifications', 'AccountantController@verifications')->name('accountant.verifications');
        Route::get('/payments-verifications', 'AccountantController@verifications')->name('payments.verifications');
        Route::post('/verify/{id}', 'AccountantController@verify')->name('accountant.verify');
        Route::post('/reject/{id}', 'AccountantController@reject')->name('accountant.reject');
        Route::post('/reversal/{id}', 'AccountantController@reversal')->name('accountant.reversal');
        Route::post('/concession/{pr_id}', 'AccountantController@concession')->name('accountant.concession');
        Route::get('/audit_trail', 'AccountantController@auditTrail')->name('accountant.audit_trail');
        Route::post('/collect-payment', 'AccountantController@collectPayment')->name('accountant.collect_payment');
        Route::get('/search-students', 'AccountantController@searchStudents')->name('accountant.search_students');
        Route::get('/daily-report', 'AccountantController@dailyReport')->name('accountant.daily_report');
        Route::post('/send-bulk-reminders', 'AccountantController@sendBulkReminders')->name('accountant.send_bulk_reminders');
        Route::post('/send-single-reminder/{pr_id}', 'AccountantController@sendSingleReminder')->name('accountant.send_single_reminder');
        Route::post('/verify-all-pending', 'AccountantController@verifyAllPending')->name('accountant.verify_all_pending');
        Route::post('/toggle-exam-clearance/{pr_id}', 'AccountantController@toggleExamClearance')->name('accountant.toggle_exam_clearance');
        Route::post('/collect-fine/{id}', 'AccountantController@collectDisciplinaryFine')->name('accountant.collect_fine');
        Route::get('/defaulters', 'AccountantController@feeDefaulters')->name('accountant.defaulters');
        Route::post('/fees/sibling-concession', 'AccountantController@applySiblingConcession')->name('accountant.sibling_concession');
        Route::get('/fee-rollover', 'AccountantController@feeRolloverDesk')->name('accountant.fee_rollover');
        Route::post('/fee-rollover/execute', 'AccountantController@executeFeeRollover')->name('accountant.fee_rollover.execute');

        // Bursar Independent Term-Wise Payment Publishing & Contact Verification
        Route::get('/fee-publishing', 'AccountantController@feePublishing')->name('accountant.fee_publishing');
        Route::post('/fee-instalments/{id}/publish', 'AccountantController@publishInstalment')->name('accountant.fee_instalments.publish');
        Route::get('/fee-instalments/{id}/exceptions', 'AccountantController@instalmentExceptions')->name('accountant.fee_instalments.exceptions');

        // Bursar Monthly Platform Commission Settlement (GAP 5)
        Route::get('/platform-commission', 'AccountantController@platformCommission')->name('accountant.platform_commission');
        Route::post('/platform-commission/{invoiceId}/initiate', 'AccountantController@initiateCommissionSettlement')->name('accountant.platform_commission.initiate');
        Route::post('/platform-commission/reconcile', 'AccountantController@reconcileCommissionSettlement')->name('accountant.platform_commission.reconcile');
    });

    /*************** Receipt Vouchers (Accountant, Parent & Student Authorized) ***************/
    Route::get('/accountant/receipt-voucher/{id}', 'Accountant\AccountantController@receiptVoucher')->name('accountant.receipt_voucher');
    Route::get('/receipt-voucher/{id}', 'Accountant\AccountantController@receiptVoucher')->name('receipt.voucher');

    /*************** Offline Payment Submissions (Parent & Student) ***************/
    Route::post('/payments/submit_offline', 'Parent\ParentDashboardController@submitOfflinePayment')->name('payments.submit_offline')->middleware('throttle:20,1');

    /*************** Online Gateway Checkout & Callbacks ***************/
    Route::group(['namespace' => 'Payment'], function() {
        Route::get('/payments/checkout/{pr_id}', 'GatewayController@checkout')->name('gateway.checkout');
        Route::post('/payments/callback', 'GatewayController@callback')->name('gateway.callback');
        Route::post('/payments/webhook/{gateway}', 'GatewayController@webhook')->name('gateway.webhook');
    });

    /*************** WhatsApp Notification Queue & Delivery ***************/
    Route::group(['namespace' => 'School', 'prefix' => 'notifications'], function() {
        Route::get('/', 'NotificationController@index')->name('notifications.index');
        Route::post('/retry/{id}', 'NotificationController@retry')->name('notifications.retry');
    });

    /*************** School Noticeboard & Calendar ***************/
    Route::group(['prefix' => 'notices'], function() {
        Route::get('/', 'NoticeController@index')->name('notices.index');
        Route::post('/', 'NoticeController@store')->name('notices.store');
        Route::put('/{id}', 'NoticeController@update')->name('notices.update');
        Route::delete('/{id}', 'NoticeController@destroy')->name('notices.destroy');
    });

    /*************** Librarian & Media Desk ***************/
    Route::group(['namespace' => 'Librarian', 'prefix' => 'librarian', 'as' => 'librarian.'], function() {
        Route::get('/dashboard', 'LibraryController@dashboard')->name('dashboard');
        Route::get('/books', 'LibraryController@books')->name('books');
        Route::post('/books', 'LibraryController@storeBook')->name('books.store');
        Route::post('/books/{id}/update', 'LibraryController@updateBook')->name('books.update');
        Route::delete('/books/{id}', 'LibraryController@destroyBook')->name('books.destroy');
        Route::get('/circulation', 'LibraryController@circulation')->name('circulation');
        Route::post('/circulation/issue', 'LibraryController@issueBook')->name('circulation.issue');
        Route::post('/circulation/{id}/return', 'LibraryController@returnBook')->name('circulation.return');
        Route::post('/reservations/{id}/approve', 'LibraryController@approveReservation')->name('reservations.approve');
    });

});

/************************ SCHOOL OWNER ****************************/
Route::group(['namespace' => 'SchoolOwner', 'middleware' => 'school_owner', 'prefix' => 'owner', 'as' => 'owner.'], function(){
    Route::get('/dashboard', 'SchoolOwnerDashboardController@index')->name('dashboard');
    Route::get('/directives', 'SchoolOwnerDashboardController@directives')->name('directives');
    Route::post('/directives', 'SchoolOwnerDashboardController@storeDirective')->name('directives.store');
    Route::post('/directives/{id}/toggle', 'SchoolOwnerDashboardController@toggleDirective')->name('directives.toggle');
    Route::delete('/directives/{id}', 'SchoolOwnerDashboardController@destroyDirective')->name('directives.destroy');

    Route::get('/finances', 'SchoolOwnerDashboardController@finances')->name('finances');
    Route::post('/concessions/{id}/authorize', 'SchoolOwnerDashboardController@authorizeConcession')->name('concessions.authorize');
    Route::post('/concessions/{id}/revoke', 'SchoolOwnerDashboardController@revokeConcession')->name('concessions.revoke');
    Route::post('/concessions/batch-authorize', 'SchoolOwnerDashboardController@batchAuthorizeConcessions')->name('concessions.batch_authorize');
    Route::post('/concessions/grant-scholarship', 'SchoolOwnerDashboardController@grantScholarship')->name('concessions.grant_scholarship');
    Route::post('/defaulters/{id}/waive-penalty', 'SchoolOwnerDashboardController@waivePenalty')->name('defaulters.waive_penalty');
    Route::post('/defaulters/batch-notice', 'SchoolOwnerDashboardController@batchBoardNotice')->name('defaulters.batch_notice');
    Route::get('/audit-ledger', 'SchoolOwnerDashboardController@auditLedger')->name('audit_ledger');

    Route::get('/faculty', 'SchoolOwnerDashboardController@faculty')->name('faculty');
    Route::post('/faculty/commendation', 'SchoolOwnerDashboardController@sendCommendation')->name('faculty.commendation');
    Route::get('/academics', 'SchoolOwnerDashboardController@academics')->name('academics');
    Route::get('/campus', 'SchoolOwnerDashboardController@campus')->name('campus');
    Route::get('/export-board-dossier', 'SchoolOwnerDashboardController@exportBoardDossier')->name('export_dossier');
    Route::post('/broadcast-emergency', 'SchoolOwnerDashboardController@broadcastEmergency')->name('broadcast_emergency');

    // Strategic Executive Controls & Cross-Wiring
    Route::post('/send-memo', 'SchoolOwnerDashboardController@sendMemo')->name('send_memo');
    Route::post('/grant-grace-period/{id}', 'SchoolOwnerDashboardController@grantGracePeriod')->name('grant_grace_period');
    Route::post('/dispatch-board-notice/{id}', 'SchoolOwnerDashboardController@dispatchBoardNotice')->name('dispatch_board_notice');
    Route::post('/toggle-result-gate', 'SchoolOwnerDashboardController@toggleResultGate')->name('toggle_result_gate');

    // SaaS Subscription & License Renewal (Controlled Exclusively by School Owner)
    Route::get('/subscription', 'SchoolOwnerDashboardController@subscription')->name('subscription');
    Route::post('/subscription/renew', 'SchoolOwnerDashboardController@renewSubscription')->name('subscription.renew');

    // 1% Offline Fee Commission Platform Billing
    Route::get('/offline-commission', 'SchoolOwnerDashboardController@offlineCommissionLedger')->name('offline_commission');
    Route::post('/offline-commission/{id}/settle', 'SchoolOwnerDashboardController@settleOfflineCommissionInvoice')->name('offline_commission.settle');

    // Financial Reversal Review & Authorization (GAP 7, GAP 16)
    Route::post('/receipt-reversals/{id}/authorize', 'SchoolOwnerDashboardController@authorizeReversal')->name('reversals.authorize');
    Route::post('/receipt-reversals/{id}/reject', 'SchoolOwnerDashboardController@rejectReversal')->name('reversals.reject');

    // Institutional Identity & Branding (Managed Exclusively by School Owner)
    Route::get('/settings', '\App\Http\Controllers\School\SchoolSettingController@index')->name('settings');
    Route::put('/settings', '\App\Http\Controllers\School\SchoolSettingController@update')->name('settings.update');
    Route::post('/settings/logo/remove', '\App\Http\Controllers\School\SchoolSettingController@removeLogo')->name('settings.logo.remove');
    Route::post('/settings/asset/{asset}/remove', '\App\Http\Controllers\School\SchoolSettingController@removeAsset')->name('settings.asset.remove');

    // School Direct Settlement Credentials (Entered Exclusively by School Owner)
    Route::get('/payment-settings', 'SchoolOwnerDashboardController@paymentSettings')->name('payment_settings');
    Route::post('/payment-settings', 'SchoolOwnerDashboardController@updatePaymentSettings')->name('payment_settings.update');

    // Meta WhatsApp Cloud API BYOK & Automated Dunning Policies (Configured Exclusively by School Owner)
    Route::get('/whatsapp-settings', 'SchoolOwnerDashboardController@whatsappSettings')->name('whatsapp_settings');
    Route::post('/whatsapp-settings', 'SchoolOwnerDashboardController@updateWhatsappSettings')->name('whatsapp_settings.update');
    Route::post('/whatsapp-test', 'SchoolOwnerDashboardController@testWhatsappPing')->name('whatsapp_test');

    // Enterprise School Fee Management & Class Fee Structure Builder
    Route::get('/fee-structures', 'SchoolOwnerDashboardController@feeStructures')->name('fee_structures');
    Route::get('/fee-structures/{class_id}', 'SchoolOwnerDashboardController@manageClassFee')->name('fee_structures.manage');
    Route::post('/fee-structures/draft', 'SchoolOwnerDashboardController@saveDraftFeeStructure')->name('fee_structures.draft');
    Route::post('/fee-structures/publish', 'SchoolOwnerDashboardController@publishFeeStructure')->name('fee_structures.publish');
    Route::post('/fee-structures/clone', 'SchoolOwnerDashboardController@cloneFeeStructure')->name('fee_structures.clone');
    Route::post('/fee-components', 'SchoolOwnerDashboardController@storeFeeComponent')->name('fee_components.store');

    // ID Cards Studio
    Route::get('/id-cards', '\App\Http\Controllers\School\SchoolSettingController@idCards')->name('id_cards');
    Route::get('/id-cards/student/{id}', '\App\Http\Controllers\School\SchoolSettingController@printStudentIdCard')->name('id_cards.student');
    Route::get('/id-cards/bulk', '\App\Http\Controllers\School\SchoolSettingController@printBulkIdCards')->name('id_cards.bulk');
});

/************************ SUPER ADMIN ****************************/
Route::group(['namespace' => 'SuperAdmin','middleware' => 'super_admin', 'prefix' => 'super_admin'], function(){

    Route::get('/settings', 'SettingController@index')->name('settings');
    Route::put('/settings', 'SettingController@update')->name('settings.update');

    /*************** Multi-School Tenancy Management ***************/
    Route::group(['prefix' => 'schools'], function() {
        Route::get('/', 'SchoolController@index')->name('super_admin.schools.index');
        Route::get('/create', 'SchoolController@create')->name('super_admin.schools.create');
        Route::post('/', 'SchoolController@store')->name('super_admin.schools.store');
        Route::get('/{school}/edit', 'SchoolController@edit')->name('super_admin.schools.edit');
        Route::put('/{school}', 'SchoolController@update')->name('super_admin.schools.update');
        Route::get('/switch/{id}', 'SchoolController@switchSchool')->name('super_admin.schools.switch');
        Route::get('/exit-switch', 'SchoolController@exitSchoolSwitch')->name('super_admin.schools.exit_switch');
    });

});

/************************ PARENT ****************************/
Route::group(['namespace' => 'MyParent','middleware' => 'my_parent',], function(){

    Route::get('/my_children', 'MyController@children')->name('my_children');

});

Route::group(['namespace' => 'Parent', 'middleware' => 'my_parent', 'prefix' => 'parent', 'as' => 'parent.'], function(){
    Route::get('/dashboard', 'ParentDashboardController@index')->name('dashboard');
    Route::get('/attendance', 'ParentDashboardController@attendance')->name('attendance');
    Route::post('/attendance/excuse', 'ParentDashboardController@submitAttendanceExcuse')->name('attendance.excuse');
    Route::get('/grades', 'ParentDashboardController@grades')->name('grades');
    Route::get('/grades/marksheet/pdf', 'ParentDashboardController@marksheetPdf')->name('grades.pdf');
    Route::get('/grades/marksheet/print', 'ParentDashboardController@marksheetPrint')->name('grades.print');
    Route::get('/reports', 'ParentDashboardController@reports')->name('reports');
    Route::get('/fees', 'ParentDashboardController@fees')->name('fees');
    Route::get('/homework', 'ParentDashboardController@homework')->name('homework');
    Route::post('/homework/{id}/complete', 'ParentDashboardController@completeHomework')->name('homework.complete');
    Route::get('/calendar', 'ParentDashboardController@calendar')->name('calendar');
    Route::get('/calendar/export-ics', 'ParentDashboardController@exportCalendarIcs')->name('calendar.export_ics');
    Route::get('/support', 'ParentDashboardController@support')->name('support');
    Route::post('/support/ticket', 'ParentDashboardController@submitTicket')->name('support.ticket');
    Route::get('/report-card/{child_id?}', 'ParentDashboardController@reportCard')->name('report_card');
    Route::get('/pickup-pass/{child_id?}', 'ParentDashboardController@pickupPass')->name('pickup_pass');
    Route::get('/promotion-certificate/{child_id?}', 'ParentDashboardController@promotionCertificate')->name('promotion_certificate');
    Route::get('/transition-kit/{child_id?}', 'ParentDashboardController@transitionKit')->name('transition_kit');
});

/************************ STUDENT ****************************/
Route::group(['namespace' => 'Student', 'middleware' => 'student', 'prefix' => 'student', 'as' => 'student.'], function(){
    Route::get('/dashboard', 'StudentDashboardController@index')->name('dashboard');
    Route::get('/classes', 'StudentDashboardController@classes')->name('classes');
    Route::get('/assignments', 'StudentDashboardController@assignments')->name('assignments');
    Route::post('/assignments/{id}/submit', 'StudentDashboardController@submitAssignment')->name('assignments.submit');
    Route::get('/grades', 'StudentDashboardController@grades')->name('grades');
    Route::get('/grades/marksheet/pdf', 'StudentDashboardController@marksheetPdf')->name('grades.pdf');
    Route::get('/grades/marksheet/print', 'StudentDashboardController@marksheetPrint')->name('grades.print');
    Route::get('/reports', 'StudentDashboardController@reports')->name('reports');
    Route::get('/attendance', 'StudentDashboardController@attendance')->name('attendance');
    Route::post('/attendance/leave', 'StudentDashboardController@submitLeaveRequest')->name('attendance.leave');
    Route::get('/schedule', 'StudentDashboardController@schedule')->name('schedule');
    Route::get('/fees', 'StudentDashboardController@fees')->name('fees');
    Route::post('/fees/submit_offline', 'StudentDashboardController@submitOfflinePayment')->name('fees.submit_offline');
    Route::get('/activities', 'StudentDashboardController@activities')->name('activities');
    Route::post('/activities/toggle_club/{id}', 'StudentDashboardController@toggleClub')->name('activities.toggle_club');
    Route::get('/library', 'StudentDashboardController@library')->name('library');
    Route::post('/library/renew/{id}', 'StudentDashboardController@renewBook')->name('library.renew');
    Route::post('/library/reserve/{id}', 'StudentDashboardController@reserveBook')->name('library.reserve');
    Route::get('/support', 'StudentDashboardController@support')->name('support');
    Route::post('/support/ticket', 'StudentDashboardController@submitTicket')->name('support.ticket');
    Route::get('/report-card', 'StudentDashboardController@reportCard')->name('report_card');
    Route::get('/promotion-certificate', 'StudentDashboardController@promotionCertificate')->name('promotion_certificate');
    Route::get('/transition-kit', 'StudentDashboardController@transitionKit')->name('transition_kit');
});

/************************ TEACHER ****************************/
Route::group(['namespace' => 'Teacher', 'middleware' => 'teacher', 'prefix' => 'teacher', 'as' => 'teacher.'], function(){
    Route::get('/dashboard', 'TeacherDashboardController@index')->name('dashboard');
    Route::get('/classes', 'TeacherDashboardController@classes')->name('classes');
    Route::post('/classes/attendance/mark', 'TeacherDashboardController@markClassAttendance')->name('classes.mark_attendance');
    Route::get('/classes/bulk-marksheets/pdf', 'TeacherDashboardController@bulkMarksheetsPdf')->name('classes.bulk_marksheets_pdf');
    Route::get('/classes/bulk-marksheets/print', 'TeacherDashboardController@bulkMarksheetsPrint')->name('classes.bulk_marksheets_print');
    Route::get('/students', 'TeacherDashboardController@students')->name('students');
    Route::get('/attendance', 'TeacherDashboardController@attendance')->name('attendance');
    Route::post('/attendance/mark', 'TeacherDashboardController@markAttendance')->name('attendance.mark');
    Route::post('/attendance/excuse/{id}', 'TeacherDashboardController@handleExcuse')->name('attendance.excuse_action');
    Route::get('/gradebook', 'TeacherDashboardController@gradebook')->name('gradebook');
    Route::post('/gradebook/save', 'TeacherDashboardController@saveGradebook')->name('gradebook.save');
    Route::get('/assignments', 'TeacherDashboardController@assignments')->name('assignments');
    Route::post('/assignments/create', 'TeacherDashboardController@createAssignment')->name('assignments.create');
    Route::post('/assignments/{id}/grade', 'TeacherDashboardController@gradeSubmission')->name('assignments.grade');
    Route::get('/planner', 'TeacherDashboardController@planner')->name('planner');
    Route::post('/planner/add', 'TeacherDashboardController@addLessonPlan')->name('planner.add');
    Route::post('/planner/progress', 'TeacherDashboardController@updateSyllabusProgress')->name('planner.progress');
    Route::get('/noticeboard', 'TeacherDashboardController@noticeboard')->name('noticeboard');
    Route::get('/thoughts', 'TeacherDashboardController@thoughts')->name('thoughts');
    Route::post('/thoughts', 'TeacherDashboardController@storeThought')->name('thoughts.store');
    Route::post('/thoughts/{id}/activate', 'TeacherDashboardController@activateThought')->name('thoughts.activate');
    Route::delete('/thoughts/{id}', 'TeacherDashboardController@deleteThought')->name('thoughts.delete');
    Route::get('/toggle-role-view', 'TeacherDashboardController@toggleRoleView')->name('toggle_role_view');
    Route::post('/leave-request', 'TeacherDashboardController@submitStaffLeaveRequest')->name('leave_request');
});

/************************ PRINCIPAL ****************************/
Route::group(['namespace' => 'Principal', 'middleware' => 'principal', 'prefix' => 'principal', 'as' => 'principal.'], function(){
    Route::get('/dashboard', 'PrincipalController@dashboard')->name('dashboard');
    Route::get('/communications', 'PrincipalController@communications')->name('communications');
    Route::post('/announcements', 'PrincipalController@storeAnnouncement')->name('announcements.store');
    Route::post('/announcements/emergency', 'PrincipalController@emergencyBroadcast')->name('announcements.emergency');
    Route::post('/announcements/{id}/toggle', 'PrincipalController@toggleAnnouncement')->name('announcements.toggle');
    Route::post('/inquiries/{id}/reply', 'PrincipalController@replyInquiry')->name('inquiries.reply');
    
    // Faculty Attendance & Slot Substitution Cover
    Route::get('/faculty', 'PrincipalController@faculty')->name('faculty');
    Route::post('/faculty/attendance', 'PrincipalController@markTeacherAttendance')->name('faculty.attendance');
    Route::get('/faculty/free-teachers', 'PrincipalController@getFreeTeachersForSlot')->name('faculty.free_teachers');
    Route::post('/faculty/substitutes/assign', 'PrincipalController@assignSubstitute')->name('faculty.substitutes.assign');

    // Scholar Dossier & Outlier Intelligence Radar
    Route::get('/performance', 'PrincipalController@performance')->name('performance');
    Route::get('/performance/search', 'PrincipalController@searchStudentDossier')->name('performance.search');
    Route::post('/performance/intervention', 'PrincipalController@triggerAcademicIntervention')->name('performance.intervention');

    // Student Discipline & Sanction Fines
    Route::get('/discipline', 'PrincipalController@discipline')->name('discipline');
    Route::post('/discipline/store', 'PrincipalController@storeDiscipline')->name('discipline.store');
    Route::post('/discipline/{id}/waive', 'PrincipalController@waiveDisciplineFine')->name('discipline.waive');

    // Academic Oversight, Result Gates & Curriculum
    Route::get('/academics', 'PrincipalController@academics')->name('academics');
    Route::post('/academics/toggle-release', 'PrincipalController@toggleResultRelease')->name('academics.toggle_release');
    Route::post('/academics/award-honor', 'PrincipalController@awardHonor')->name('academics.award_honor');
    Route::post('/academics/syllabus/inspect', 'PrincipalController@inspectSyllabus')->name('academics.syllabus.inspect');
    Route::get('/academics/promotions', 'PrincipalController@promotionsHub')->name('academics.promotions');
    Route::post('/academics/promotions/execute', 'PrincipalController@executeAnnualPromotion')->name('academics.promotions.execute');
    Route::post('/academics/promotions/grace', 'PrincipalController@grantGracePromotion')->name('academics.promotions.grace');
    Route::post('/academics/promotions/compartment', 'PrincipalController@markCompartment')->name('academics.promotions.compartment');
    Route::post('/academics/promotions/pipeline', 'PrincipalController@updateClassPipeline')->name('academics.promotions.pipeline');
    Route::get('/academics/moderation-radar', 'PrincipalController@moderationRadar')->name('academics.moderation_radar');
    Route::post('/academics/moderation-radar/scale', 'PrincipalController@applyModerationScaling')->name('academics.moderation_radar.scale');
    Route::post('/academics/sections/balance', 'PrincipalController@balanceSections')->name('academics.sections.balance');
    Route::post('/academics/promotions/re-exam', 'PrincipalController@evaluateCompartmentReExam')->name('academics.promotions.re_exam');

    // Multi-Year Transcript Studio & Digital Annual Promotion Certificates
    Route::get('/transcripts/student/{id}', 'PrincipalController@viewCumulativeTranscript')->name('transcripts.student');
    Route::get('/certificates/promotion/{code}', 'PrincipalController@viewPromotionCertificate')->name('certificates.promotion');

    // Student Transfer & Character Certificates Sign-Off
    Route::get('/certificates', 'PrincipalController@certificates')->name('certificates');
    Route::get('/certificates/pdf/{code}', 'PrincipalController@pdfCertificate')->name('certificates.pdf_download');
    Route::post('/certificates/generate', 'PrincipalController@generateCertificate')->name('certificates.generate');

    // Approvals Desk
    Route::get('/approvals', 'PrincipalController@approvals')->name('approvals');
    Route::post('/approvals/leave/{id}', 'PrincipalController@handleStaffLeave')->name('approvals.leave');
    Route::post('/approvals/concession/{id}', 'PrincipalController@handleConcession')->name('approvals.concession');

    // Terminal Report Card Studio & Gate Security
    Route::get('/report-cards', 'PrincipalController@reportCards')->name('report_cards');
    Route::get('/report-cards/bulk-pdf', 'PrincipalController@bulkReportCardsPdf')->name('report_cards.bulk_pdf');
    Route::get('/report-cards/view/{id}', 'PrincipalController@viewReportCard')->name('report_cards.view');
    Route::post('/gate/verify-pickup', 'PrincipalController@verifyPickupPass')->name('gate.verify_pickup');
});

// Digital Annual Promotion Certificate Public Verification
Route::get('/verify/promotion/{code}', 'Principal\PrincipalController@verifyPromotionPublic')->name('promotions.verify_public');


/************************ SOFTWARE OWNER (SaaS Platform Owner) ****************************/
Route::group(['namespace' => 'SoftwareOwner', 'middleware' => ['auth', 'software_owner'], 'prefix' => 'software-owner', 'as' => 'software_owner.'], function () {
    Route::get('/dashboard',                                    'SoftwareOwnerController@dashboard')              ->name('dashboard');
    Route::get('/organizations',                                'SoftwareOwnerController@organizations')          ->name('organizations');
    Route::get('/subscriptions',                                'SoftwareOwnerController@subscriptions')          ->name('subscriptions');
    Route::post('/subscriptions/invoice',                       'SoftwareOwnerController@createInvoice')          ->name('subscriptions.invoice');
    Route::post('/subscriptions/{invoice}/paid',                'SoftwareOwnerController@markInvoicePaid')        ->name('subscriptions.paid');
    Route::post('/subscriptions/{invoice}/overdue',             'SoftwareOwnerController@markInvoiceOverdue')     ->name('subscriptions.overdue');
    Route::get('/account-managers',                             'SoftwareOwnerController@accountManagers')        ->name('account_managers');
    Route::post('/account-managers/create',                     'SoftwareOwnerController@createAccountManager')   ->name('account_managers.create');
    Route::post('/account-managers/{user}/reset-password',      'SoftwareOwnerController@resetAccountManagerPassword')->name('account_managers.reset_password');
    Route::post('/account-managers/{user}/toggle',              'SoftwareOwnerController@toggleAccountManagerStatus')->name('account_managers.toggle');
    Route::post('/school-owners/create',                        'SoftwareOwnerController@createSchoolOwner')      ->name('school_owners.create');
    Route::post('/school-owners/{user}/reset-password',         'SoftwareOwnerController@resetSchoolOwnerPassword')->name('school_owners.reset_password');
    Route::post('/school-owners/{user}/toggle',                 'SoftwareOwnerController@toggleSchoolOwnerStatus')->name('school_owners.toggle');
    Route::get('/revenue',                                      'SoftwareOwnerController@revenue')                ->name('revenue');
    Route::get('/audit-log',                                    'SoftwareOwnerController@auditLog')               ->name('audit_log');
    Route::post('/schools/{school}/suspend',                    'SoftwareOwnerController@suspendSchool')          ->name('schools.suspend');
    Route::post('/schools/{school}/activate',                   'SoftwareOwnerController@activateSchool')         ->name('schools.activate');
    Route::get('/settings',                                     '\App\Http\Controllers\SuperAdmin\SettingController@index')->name('settings');
    Route::put('/settings',                                     '\App\Http\Controllers\SuperAdmin\SettingController@update')->name('settings.update');
    Route::get('/payment-gateway',                              'SoftwareOwnerController@paymentGatewaySettings')->name('payment_gateway');
    Route::post('/payment-gateway',                             'SoftwareOwnerController@updatePaymentGatewaySettings')->name('payment_gateway.update');

    // 1% Offline Fee Commission Platform Reconciliation
    Route::get('/offline-commissions',                          'SoftwareOwnerController@offlineCommissions')     ->name('offline_commissions');
    Route::post('/offline-commissions/generate/{school}',       'SoftwareOwnerController@generateSchoolOfflineInvoice')->name('offline_commissions.generate');
    Route::post('/offline-commissions/{invoice}/reconcile',     'SoftwareOwnerController@reconcileOfflineInvoice')->name('offline_commissions.reconcile');
});

/************************ ACCOUNT MANAGER ****************************/
Route::group(['namespace' => 'AccountManager', 'middleware' => ['auth', 'account_manager'], 'prefix' => 'account-manager', 'as' => 'account_manager.'], function () {
    Route::get('/dashboard',                                    'AccountManagerController@dashboard')             ->name('dashboard');
    Route::get('/credentials',                                  'AccountManagerController@credentials')           ->name('credentials');
    Route::post('/credentials/create',                          'AccountManagerController@createCredential')      ->name('credentials.create');
    Route::put('/credentials/{user}/update',                    'AccountManagerController@updateCredential')      ->name('credentials.update');
    Route::post('/credentials/{user}/reset-password',           'AccountManagerController@resetPassword')         ->name('credentials.reset_password');
    Route::post('/credentials/{user}/force-reset',              'AccountManagerController@forceResetPassword')    ->name('credentials.force_reset');
    Route::post('/credentials/bulk-create',                     'AccountManagerController@bulkCreate')            ->name('credentials.bulk_create');
    Route::get('/audit-log',                                    'AccountManagerController@auditLog')              ->name('audit_log');
    Route::get('/nursery-intake',                                'AccountManagerController@nurseryIntakeDesk')      ->name('nursery_intake');
    Route::post('/nursery-intake/admit',                         'AccountManagerController@admitNurseryStudent')    ->name('nursery_intake.admit');
});
