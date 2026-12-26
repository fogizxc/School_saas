<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Models\ApiDeviceToken;
use App\Models\CredentialAuditLog;
use App\Models\MyClass;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CredentialManagementService
{
    /**
     * Operational campus roles governed by the school Account Manager.
     * Software Owners, Account Managers, and School Owners are protected and governed exclusively at the highest SaaS tier.
     */
    public function getManagedRoles(): array
    {
        return ['principal', 'teacher', 'accountant', 'librarian', 'student', 'parent'];
    }

    public function getAllCampusRoles(): array
    {
        return ['school_owner', 'admin', 'principal', 'teacher', 'accountant', 'librarian', 'student', 'parent'];
    }

    /**
     * Check if a performer has authorization to manage credentials for a target user.
     */
    public function canManage(User $performer, User $target): bool
    {
        // Only administrative cadres can manage credentials
        $adminRoles = ['software_owner', 'super_admin', 'account_manager', 'school_owner', 'admin'];
        if (!in_array($performer->user_type, $adminRoles)) {
            return false;
        }

        // Software Owner / Super Admin has sovereignty over all users
        if (in_array($performer->user_type, ['software_owner', 'super_admin'])) {
            if (in_array($target->user_type, ['software_owner', 'super_admin'])) {
                return $performer->id === 1; // Only root SA can touch peers
            }
            return true;
        }

        // Account Manager Security Boundary:
        // Account Manager STRICTLY CANNOT touch Software Owner, peer Account Managers, OR School Owners!
        if (in_array($target->user_type, ['software_owner', 'super_admin', 'account_manager', 'school_owner', 'admin'])) {
            return false;
        }

        // Scope check: If performer is bound to a specific school, target must strictly belong to that same school
        if ($performer->school_id && (int) $target->school_id !== (int) $performer->school_id) {
            return false;
        }

        return true;
    }

    /**
     * Retrieve role census and total counts for a school or platform-wide.
     */
    public function getCadreCensus(?int $schoolId = null): array
    {
        $roles = $this->getAllCampusRoles();

        $roleCounts = User::whereIn('user_type', $roles)
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->select('user_type', DB::raw('count(*) as count'))
            ->groupBy('user_type')
            ->pluck('count', 'user_type')
            ->toArray();

        $totalManaged = (int) array_sum($roleCounts);

        $breakdown = [];
        foreach ($roles as $role) {
            $breakdown[$role] = $roleCounts[$role] ?? 0;
        }

        return [
            'total_managed' => $totalManaged,
            'breakdown'     => $breakdown,
            'students'      => $breakdown['student'] ?? 0,
            'teachers'      => $breakdown['teacher'] ?? 0,
            'parents'       => $breakdown['parent'] ?? 0,
            'proprietors'   => $breakdown['school_owner'] ?? 0,
            'principals'    => $breakdown['principal'] ?? 0,
            'administrators'=> ($breakdown['admin'] ?? 0) + ($breakdown['accountant'] ?? 0) + ($breakdown['librarian'] ?? 0),
            'librarians'    => $breakdown['librarian'] ?? 0,
        ];
    }

    /**
     * Create a single managed user credential and log the audit entry.
     */
    public function createCredential(array $data, User $performer, ?int $schoolId = null): User
    {
        $role = $data['user_type'] ?? 'student';

        // Security check: Only Software Owner can create account_manager, school_owner, or admin
        if (in_array($role, ['account_manager', 'school_owner', 'admin'])) {
            if (!in_array($performer->user_type, ['software_owner', 'super_admin'])) {
                throw new InvalidArgumentException("Unauthorized role assignment: {$role}. Only the Software Owner can provision {$role} accounts.");
            }
        } elseif (!in_array($role, $this->getManagedRoles())) {
            throw new InvalidArgumentException("Unauthorized role assignment: {$role}");
        }

        $assignedSchoolId = $schoolId ?: ($data['school_id'] ?? $performer->school_id);
        $plainPassword    = $data['password'] ?? Str::random(10);

        return DB::transaction(function () use ($data, $role, $assignedSchoolId, $plainPassword, $performer) {
            $user = User::create([
                'name'                 => $data['name'],
                'first_name'           => $data['first_name'] ?? $data['name'],
                'email'                => $data['email'],
                'user_type'            => $role,
                'phone'                => $data['phone'] ?? null,
                'school_id'            => $assignedSchoolId,
                'password'             => Hash::make($plainPassword),
                'must_change_password' => true,
                'code'                 => $data['code'] ?? Qs::generateUserCode(),
                'username'             => $data['username'] ?? strtolower(explode('@', $data['email'])[0] . '_' . rand(100, 999)),
            ]);
            $user->setInitialTempPassword($plainPassword);
            $user->save();

            $school = $assignedSchoolId ? School::find($assignedSchoolId) : null;
            $schoolName = $school ? $school->name : 'Platform';

            $this->logAudit(
                performer: $performer,
                action: 'created',
                target: $user,
                schoolId: $assignedSchoolId,
                details: "Credential created for {$schoolName} by {$performer->name}."
            );

            return $user;
        });
    }

    /**
     * Perform an emergency force-reset on a user account with a secure temporary password.
     */
    public function forceResetPassword(User $targetUser, User $performer): array
    {
        if (!$this->canManage($performer, $targetUser)) {
            throw new InvalidArgumentException('You lack authorization to reset credentials for this security principal.');
        }

        $tempPassword = Str::random(10);
        $this->applyPasswordReset(
            $targetUser,
            $tempPassword,
            $tempPassword,
            $performer,
            'Auto-generated password reset by ' . $performer->name . '.'
        );

        return [
            'ok'            => true,
            'temp_password' => $tempPassword,
            'user_name'     => $targetUser->name,
            'user_email'    => $targetUser->email,
            'user_id'       => $targetUser->id,
            'msg'           => "Password securely rotated for {$targetUser->name}",
        ];
    }

    /**
     * Manually set a designated password on a user account.
     */
    public function manualResetPassword(User $targetUser, string $newPassword, User $performer): void
    {
        if (!$this->canManage($performer, $targetUser)) {
            throw new InvalidArgumentException('You lack authorization to modify credentials for this security principal.');
        }

        $this->applyPasswordReset(
            $targetUser,
            $newPassword,
            null,
            $performer,
            'Password reset by ' . $performer->name . '.'
        );
    }

    /**
     * Batch generate credentials with automated emails, admission numbers, and class enrollments.
     * Strictly restricted to students as per institutional policy.
     */
    public function bulkCreateCredentials(
        int $schoolId,
        string $userType,
        int $count,
        string $namePrefix,
        User $performer,
        ?int $classId = null,
        ?int $sectionId = null
    ): array {
        if ($userType !== 'student') {
            throw new InvalidArgumentException('Bulk creation is strictly restricted to students. Staff and administrative roles must be provisioned individually.');
        }

        $school = School::findOrFail($schoolId);
        $count  = max(1, min(100, $count));

        if ($school->hasReachedStudentCapacity($count)) {
            $plan = ucfirst($school->subscription_plan ?: 'starter');
            $cap = $school->getStudentCapacity();
            $current = $school->getActiveStudentCount();
            throw new InvalidArgumentException(
                "SUBSCRIPTION CAPACITY EXCEEDED: {$plan} tier allows up to {$cap} active scholars (currently {$current}). Cannot provision {$count} more."
            );
        }

        [$targetClass, $targetSection] = $this->resolveBulkClassAndSection($school, $classId, $sectionId);
        $currentSession = Qs::getCurrentSession() ?: '2026-2027';
        $admSeq = StudentRecord::withoutGlobalScopes()->count() + 1;
        $created = [];

        DB::transaction(function () use ($school, $count, $namePrefix, $performer, $targetClass, $targetSection, $currentSession, &$admSeq, &$created) {
            for ($i = 1; $i <= $count; $i++) {
                $email    = strtolower(Str::slug($namePrefix)) . $i . '.' . random_int(100, 999) . '@' . Str::slug($school->name) . '.edu';
                $password = Str::random(10);

                $suffix = 0;
                $baseEmail = $email;
                while (User::withoutGlobalScopes()->where('email', $email)->orWhere('username', $email)->exists()) {
                    $suffix++;
                    $email = str_replace('@', "{$suffix}@", $baseEmail);
                }

                $user = User::create([
                    'name'                 => $namePrefix . ' ' . $i,
                    'first_name'           => $namePrefix . ' ' . $i,
                    'username'             => $email,
                    'email'                => $email,
                    'user_type'            => 'student',
                    'school_id'            => $school->id,
                    'password'             => Hash::make($password),
                    'must_change_password' => true,
                    'code'                 => Qs::generateUserCode(),
                ]);
                $user->setInitialTempPassword($password);
                $user->save();

                do {
                    $admNo = 'LUM-' . date('Y') . '-' . str_pad((string) ($admSeq++), 4, '0', STR_PAD_LEFT);
                } while (StudentRecord::withoutGlobalScopes()->where('adm_no', $admNo)->exists());

                if ($targetClass) {
                    StudentRecord::create([
                        'user_id' => $user->id,
                        'school_id' => $school->id,
                        'my_class_id' => $targetClass->id,
                        'section_id' => $targetSection ? $targetSection->id : null,
                        'adm_no' => $admNo,
                        'roll_number' => $i,
                        'session' => $currentSession,
                        'year_admitted' => date('Y'),
                        'admission_date' => now()->toDateString(),
                        'student_status' => 'active',
                        'grad' => 0,
                    ]);
                }

                $this->logAudit(
                    performer: $performer,
                    action: 'created',
                    target: $user,
                    schoolId: $school->id,
                    details: "Bulk student credential #{$i} of {$count} created in class " . ($targetClass->name ?? 'Standard Class') . " (Adm: {$admNo})."
                );

                $created[] = [
                    'id'           => $user->id,
                    'name'         => $user->name,
                    'email'        => $email,
                    'password'     => $password,
                    'class_name'   => $targetClass ? $targetClass->name : 'N/A',
                    'class_id'     => $targetClass ? $targetClass->id : null,
                    'section_name' => $targetSection ? $targetSection->name : 'A',
                    'adm_no'       => $admNo,
                ];
            }
        });

        return [
            'ok'         => true,
            'count'      => count($created),
            'class_name' => $targetClass ? $targetClass->name : 'N/A',
            'created'    => $created,
        ];
    }

    /**
     * Toggle active/suspended state for a managed account.
     */
    public function toggleUserStatus(User $targetUser, User $performer): string
    {
        if (!$this->canManage($performer, $targetUser)) {
            throw new InvalidArgumentException('You lack authorization to alter status for this principal.');
        }

        $newStatus = 'inactive';
        if (Schema::hasColumn('users', 'status')) {
            $newStatus = ($targetUser->status ?? 'active') === 'inactive' ? 'active' : 'inactive';
            $targetUser->status = $newStatus;
            if ($newStatus === 'inactive') {
                $this->revokeUserAuthTokens($targetUser);
            } else {
                $targetUser->save();
            }
        }

        $action = $newStatus === 'inactive' ? 'deactivated' : 'reactivated';

        $this->logAudit(
            performer: $performer,
            action: $action,
            target: $targetUser,
            schoolId: $targetUser->school_id,
            details: "Status toggled to {$newStatus} by {$performer->name}."
        );

        return $newStatus;
    }

    /**
     * Write an immutable entry into the CredentialAuditLog.
     */
    public function logAudit(
        User $performer,
        string $action,
        ?User $target = null,
        ?int $schoolId = null,
        string|array|null $details = null
    ): CredentialAuditLog {
        $detailStr = is_array($details) ? json_encode($details) : (is_string($details) ? $details : null);

        return CredentialAuditLog::log([
            'performed_by'       => $performer->id,
            'action'             => $action,
            'target_user_id'     => $target?->id,
            'target_user_name'   => $target?->name,
            'target_user_type'   => $target?->user_type,
            'target_user_email'  => $target?->email,
            'school_id'          => $schoolId ?: $target?->school_id ?: $performer->school_id,
            'details'            => $detailStr,
        ]);
    }

    private function applyPasswordReset(
        User $targetUser,
        string $newPassword,
        ?string $tempPassword,
        User $performer,
        string $auditDetails
    ): void {
        DB::transaction(function () use ($targetUser, $newPassword, $tempPassword, $performer, $auditDetails) {
            $targetUser->password = Hash::make($newPassword);
            $targetUser->setInitialTempPassword($tempPassword);
            $targetUser->must_change_password = true;
            $this->revokeUserAuthTokens($targetUser);

            $this->logAudit(
                performer: $performer,
                action: 'password_reset',
                target: $targetUser,
                schoolId: $targetUser->school_id,
                details: $auditDetails
            );
        });
    }

    private function revokeUserAuthTokens(User $user): void
    {
        $user->api_token = null;
        $user->remember_token = null;
        $user->save();
        ApiDeviceToken::where('user_id', $user->id)->delete();
    }

    private function resolveBulkClassAndSection(School $school, ?int $classId, ?int $sectionId): array
    {
        $targetClass = $classId
            ? MyClass::withoutGlobalScopes()->where('school_id', $school->id)->where('id', $classId)->first()
            : null;
        $targetClass ??= MyClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderBy('pipeline_order')
            ->orderBy('id')
            ->first();

        if (!$targetClass) {
            return [null, null];
        }

        $targetSection = $sectionId
            ? Section::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('my_class_id', $targetClass->id)
                ->where('id', $sectionId)
                ->first()
            : null;
        $targetSection ??= Section::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('my_class_id', $targetClass->id)
            ->first()
            ?: Section::withoutGlobalScopes()->firstOrCreate([
                'name' => 'A',
                'my_class_id' => $targetClass->id,
                'school_id' => $school->id,
            ]);

        return [$targetClass, $targetSection];
    }
}
