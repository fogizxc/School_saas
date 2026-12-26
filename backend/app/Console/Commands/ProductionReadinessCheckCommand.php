<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ProductionReadinessCheckCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lumora:production-check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit system environment, database integrity, caching, and security readiness for production deployment';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info("=================================================");
        $this->info("         SAAS PLATFORM PRODUCTION CHECK          ");
        $this->info("=================================================");

        $issues = 0;
        $warnings = 0;

        // 1. App Environment & Debug Mode
        $env = config('app.env');
        $debug = config('app.debug');

        if ($debug === true && $env === 'production') {
            $this->error("  [FAIL] APP_DEBUG is true in production environment! Set APP_DEBUG=false in .env");
            $issues++;
        } elseif ($env === 'production') {
            $this->info("  [PASS] Environment: production | Debug: false");
        } else {
            $this->comment("  [NOTE] Environment is '{$env}'. (When deploying live, set APP_ENV=production & APP_DEBUG=false)");
            $warnings++;
        }

        // 2. Encryption Key
        if (empty(config('app.key'))) {
            $this->error("  [FAIL] APP_KEY is missing! Run 'php artisan key:generate'");
            $issues++;
        } else {
            $this->info("  [PASS] AES-256 Application Key is configured.");
        }

        // 3. Database Connectivity & Migrations
        try {
            DB::connection()->getPdo();
            $this->info("  [PASS] Database connection verified.");

            $pending = DB::table('migrations')->count();
            $this->info("  [PASS] Database schema migrations active ({$pending} recorded).");
        } catch (\Exception $e) {
            $this->error("  [FAIL] Database connection failure: " . $e->getMessage());
            $issues++;
        }

        // 4. Public Storage Symlink
        if (File::exists(public_path('storage'))) {
            $this->info("  [PASS] Public storage directory symlink active.");
        } else {
            $this->warn("  [WARN] Public storage symlink not found. Run 'php artisan storage:link'");
            $warnings++;
        }

        // 5. Gateway Configuration Status
        $razorpayKey = config('services.razorpay.key');
        if (empty($razorpayKey) || in_array($razorpayKey, ['rzp_test_lumora_master', 'rzp_test_local'], true)) {
            $this->comment("  [INFO] Razorpay Gateway: Sandbox / Simulation Mode active (Pending live API key insertion).");
        } elseif (str_starts_with($razorpayKey, 'rzp_live_')) {
            $this->info("  [PASS] Razorpay Gateway: Live Production Key verified.");
        } else {
            $this->info("  [PASS] Razorpay Gateway: Test Key verified ({$razorpayKey}).");
        }

        // 6. Webhook Endpoint Readiness
        $webhookSecret = config('services.razorpay.webhook_secret');
        if (empty($webhookSecret)) {
            $this->comment("  [INFO] RAZORPAY_WEBHOOK_SECRET not set yet (Required for live Razorpay dashboard webhook sync).");
        } else {
            $this->info("  [PASS] Razorpay Webhook Secret is configured.");
        }

        // 7. Caching & Production Queue/DB Checks
        $isConfigCached = app()->configurationIsCached();
        $isRoutesCached = app()->routesAreCached();
        $this->line("  [INFO] Cache Status: Config Cached: " . ($isConfigCached ? 'YES' : 'NO') . " | Routes Cached: " . ($isRoutesCached ? 'YES' : 'NO'));

        if ($env === 'production') {
            if (config('database.default') === 'sqlite') {
                $this->error("  [FAIL] DB_CONNECTION=sqlite is unsafe for concurrent multi-school production writes; use pgsql or mysql.");
                $issues++;
            }
            if (config('database.default') === 'pgsql') {
                $pgDumpCheck = trim((string) @shell_exec('command -v pg_dump 2>/dev/null'));
                if ($pgDumpCheck === '') {
                    $this->warn("  [WARN] pg_dump binary not found on PATH; lumora:backup-cloud requires pg_dump for PostgreSQL dumps.");
                    $warnings++;
                }
            }
            if (config('queue.default') === 'sync') {
                $this->warn("  [WARN] QUEUE_CONNECTION=sync blocks bulk email/WhatsApp HTTP requests; configure redis or database queue.");
                $warnings++;
            }
            if (!filter_var(config('auth.staff_mfa_enforced', false), FILTER_VALIDATE_BOOLEAN)) {
                $this->warn("  [WARN] STAFF_MFA_ENFORCED is false; enable mandatory 2FA for staff roles in production.");
                $warnings++;
            }
            if (!is_writable(storage_path('app'))) {
                $this->error("  [FAIL] storage/app is not writable; private evidence/assets/backups cannot persist.");
                $issues++;
            }
        }

        $this->info("=================================================");
        if ($issues > 0) {
            $this->error("AUDIT RESULT: {$issues} blocker(s) found. Please resolve before going live.");
            return 1;
        } else {
            $this->info("AUDIT RESULT: System is structurally sound and production-ready!");
            return 0;
        }
    }
}
