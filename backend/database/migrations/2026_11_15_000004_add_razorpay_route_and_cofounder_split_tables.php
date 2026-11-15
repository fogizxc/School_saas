<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRazorpayRouteAndCofounderSplitTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Add School Owner Settlement Credentials to schools table
        Schema::table('schools', function (Blueprint $table) {
            if (!Schema::hasColumn('schools', 'razorpay_account_id')) {
                $table->string('razorpay_account_id', 100)->nullable()->after('current_session');
            }
            if (!Schema::hasColumn('schools', 'bank_name')) {
                $table->string('bank_name', 100)->nullable()->after('razorpay_account_id');
            }
            if (!Schema::hasColumn('schools', 'bank_account_number')) {
                $table->string('bank_account_number', 50)->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('schools', 'bank_ifsc_code')) {
                $table->string('bank_ifsc_code', 30)->nullable()->after('bank_account_number');
            }
            if (!Schema::hasColumn('schools', 'bank_account_name')) {
                $table->string('bank_account_name', 150)->nullable()->after('bank_ifsc_code');
            }
            if (!Schema::hasColumn('schools', 'payment_payout_enabled')) {
                $table->boolean('payment_payout_enabled')->default(false)->after('bank_account_name');
            }
        });

        // 2. Add Co-Founder split & Route tracking to gateway_orders table
        Schema::table('gateway_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('gateway_orders', 'software_owner_fee')) {
                $table->decimal('software_owner_fee', 10, 2)->default(0)->after('platform_fee');
            }
            if (!Schema::hasColumn('gateway_orders', 'cofounder_fee')) {
                $table->decimal('cofounder_fee', 10, 2)->default(0)->after('software_owner_fee');
            }
            if (!Schema::hasColumn('gateway_orders', 'school_razorpay_account_id')) {
                $table->string('school_razorpay_account_id', 100)->nullable()->after('cofounder_fee');
            }
            if (!Schema::hasColumn('gateway_orders', 'cofounder_razorpay_account_id')) {
                $table->string('cofounder_razorpay_account_id', 100)->nullable()->after('school_razorpay_account_id');
            }
            if (!Schema::hasColumn('gateway_orders', 'gateway_fee_bearer')) {
                $table->string('gateway_fee_bearer', 20)->default('account')->after('cofounder_razorpay_account_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'razorpay_account_id',
                'bank_name',
                'bank_account_number',
                'bank_ifsc_code',
                'bank_account_name',
                'payment_payout_enabled',
            ]);
        });

        Schema::table('gateway_orders', function (Blueprint $table) {
            $table->dropColumn([
                'software_owner_fee',
                'cofounder_fee',
                'school_razorpay_account_id',
                'cofounder_razorpay_account_id',
                'gateway_fee_bearer',
            ]);
        });
    }
}
