<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\CredentialAuditLog;
use App\Models\School;
use App\Models\SubscriptionInvoice;
use App\Models\TermResultRelease;
use App\Scopes\SchoolScope;
use App\User;
use Illuminate\Support\Facades\DB;

class SchoolGovernanceService
{
    /**
     * Compute comprehensive institutional governance metrics for a school.
     */
    public function getGovernanceTelemetry(School $school): array
    {
        $currentPlan  = $school->subscription_plan ?: 'growth';
        $caps         = SubscriptionInvoice::planCapacities();
        $capacity     = $caps[$currentPlan] ?? 999;
        $numericCap   = is_numeric($capacity) ? (int) $capacity : 10000;

        $enrolledStudents = $school->student_records()->count();
        $utilizationRate  = $numericCap > 0 ? round(($enrolledStudents / $numericCap) * 100, 1) : 0;

        $daysLeft = $school->daysLeftInSubscription();
        $isExpired = $school->isSubscriptionExpired();
        $isActive = $school->isSubscriptionActive();

        // Calculate Operating Health Score (0 - 100 composite index)
        $score = 85;
        if ($isExpired) {
            $score -= 30;
        } elseif ($daysLeft <= 14) {
            $score -= 10;
        }

        if ($utilizationRate > 95) {
            $score -= 5;
        }

        // Operating runway estimate (months of reserve)
        $runway = max(1, round($daysLeft / 30, 1));

        // Result Gate Status from active academic session
        $session = Qs::getCurrentSession() ?: '2026-2027';
        $gate = TermResultRelease::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $school->id)
            ->where('session', $session)
            ->latest()
            ->first();

        $gateReleased = $gate ? (bool) $gate->is_released : false;

        return [
            'school_id'               => $school->id,
            'school_name'             => $school->name,
            'current_plan'            => $currentPlan,
            'capacity'                => $capacity,
            'numeric_capacity'        => $numericCap,
            'enrolled_students'       => $enrolledStudents,
            'utilization_rate'        => $utilizationRate,
            'days_left'               => $daysLeft,
            'is_expired'              => $isExpired,
            'is_active'               => $isActive,
            'governance_health_score' => max(0, min(100, $score)),
            'operating_runway_months' => $runway,
            'result_gate_released'    => $gateReleased,
        ];
    }

    /**
     * Set Result Gate release or lock state.
     */
    public function toggleResultGate(School $school, bool $release, User $performer): bool
    {
        $session = Qs::getCurrentSession() ?: '2026-2027';

        $gate = TermResultRelease::withoutGlobalScope(SchoolScope::class)
            ->where('session', $session)
            ->where('school_id', $school->id)
            ->first() ?? new TermResultRelease();
        $gate->school_id   = $school->id;
        $gate->session     = $session;
        $gate->term        = 1;
        $gate->exam_name   = 'Term Examination Session';
        $gate->is_released = $release;
        $gate->released_by = $performer->id;
        $gate->released_at = now();
        $gate->re_moderation_notes = $release ? 'Released by School Owner' : 'Restricted by School Owner';
        $gate->save();

        $action = $release ? 'result_gate_published' : 'result_gate_locked';
        $desc   = $release ? "Executive decree: Examination results published to parent/student portals." : "Executive lock: Examination results restricted pending fee clearance.";

        $this->logAudit($school, $performer, $action, 'academic', $desc);

        return true;
    }

    /**
     * Suspend a school's platform license.
     */
    public function suspendSchool(School $school, User $performer, ?string $reason = null): bool
    {
        return $this->transitionLicenseState(
            $school,
            'suspended',
            'canceled',
            $performer,
            'school_suspended',
            'security',
            "Suspended institutional license for {$school->name}." . ($reason ? " Reason: {$reason}" : '')
        );
    }

    /**
     * Activate / reinstate a school's platform license.
     */
    public function activateSchool(School $school, User $performer): bool
    {
        return $this->transitionLicenseState(
            $school,
            'active',
            'active',
            $performer,
            'school_activated',
            'administrative',
            "Activated institutional platform access for {$school->name}."
        );
    }

    private function transitionLicenseState(
        School $school,
        string $status,
        string $subscriptionStatus,
        User $performer,
        string $action,
        string $category,
        string $description
    ): bool {
        return DB::transaction(function () use ($school, $status, $subscriptionStatus, $performer, $action, $category, $description) {
            $school->update([
                'status'              => $status,
                'subscription_status' => $subscriptionStatus,
            ]);

            $this->logAudit($school, $performer, $action, $category, $description);

            return true;
        });
    }

    /**
     * Write to Credential Audit Log.
     */
    public function logAudit(
        School $school,
        User $performer,
        string $action,
        string $category,
        string $description
    ): void {
        CredentialAuditLog::log([
            'performed_by'      => $performer->id,
            'school_id'         => $school->id,
            'action'            => $action,
            'target_user_type'  => $performer->user_type,
            'target_user_name'  => $performer->name,
            'target_user_email' => $performer->email,
            'details'           => "[{$category}] {$description}",
        ]);
    }
}
