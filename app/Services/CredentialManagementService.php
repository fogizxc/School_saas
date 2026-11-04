<?php

namespace App\Services;

use App\Models\CredentialAuditLog;
use App\Models\School;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

        // Scope check: If performer is bound to a specific school, target must belong to that school
        if ($performer->school_id && $target->school_id && $performer->school_id !== $target->school_id) {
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

        $query = User::whereIn('user_type', $roles);
        if ($schoolId) {
            $query->where('school_id', $schoolId);
        }

        $totalManaged = (clone $query)->count();

        $roleCounts = (clone $query)
            ->select('user_type', DB::raw('count(*) as count'))
            ->groupBy('user_type')
            ->pluck('count', 'user_type')
            ->toArray();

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
                throw new \InvalidArgumentException("Unauthorized role assignment: {$role}. Only the Software Owner can provision {$role} accounts.");
            }
        } elseif (!in_array($role, $this->getManagedRoles())) {
            throw new \InvalidArgumentException("Unauthorized role assignment: {$role}");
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
                'code'                 => $data['code'] ?? \App\Helpers\Qs::generateUserCode(),
                'username'             => $data['username'] ?? strtolower(explode('@', $data['email'])[0] . '_' . rand(100, 999)),
            ]);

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
            throw new \InvalidArgumentException('You lack authorization to reset credentials for this security principal.');
        }

        $tempPassword = Str::random(10);

        DB::transaction(function () use ($targetUser, $tempPassword, $performer) {
            $targetUser->password = Hash::make($tempPassword);
            $targetUser->must_change_password = true;
            $targetUser->save();

            $this->logAudit(
                performer: $performer,
                action: 'password_reset',
                target: $targetUser,
                schoolId: $targetUser->school_id,
                details: 'Auto-generated password reset by ' . $performer->name . '.'
            );
        });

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
            throw new \InvalidArgumentException('You lack authorization to modify credentials for this security principal.');
        }

        DB::transaction(function () use ($targetUser, $newPassword, $performer) {
            $targetUser->password = Hash::make($newPassword);
            $targetUser->must_change_password = true;
            $targetUser->save();

            $this->logAudit(
                performer: $performer,
                action: 'password_reset',
                target: $targetUser,
                schoolId: $targetUser->school_id,
                details: 'Password reset by ' . $performer->name . '.'
            );
        });
    }

    /**
     * Batch generate credentials with automated emails and secure passwords.
     */
    public function bulkCreateCredentials(
        int $schoolId,
        string $userType,
        int $count,
        string $namePrefix,
        User $performer
    ): array {
        if (!in_array($userType, $this->getManagedRoles())) {
            throw new \InvalidArgumentException("Unauthorized role for batch provisioning: {$userType}");
        }

        $school = School::findOrFail($schoolId);
        $count  = max(1, min(100, $count)); // bounded batch limit

        $created = [];

        DB::transaction(function () use ($school, $schoolId, $userType, $count, $namePrefix, $performer, &$created) {
            for ($i = 1; $i <= $count; $i++) {
                $username = strtolower(Str::slug($namePrefix)) . $i;
                $email    = $username . '@' . Str::slug($school->name) . '.edu';
                $password = Str::random(10);

                // Ensure email uniqueness
                $suffix = 0;
                $baseEmail = $email;
                while (User::where('email', $email)->exists()) {
                    $suffix++;
                    $email = str_replace('@', "{$suffix}@", $baseEmail);
                }

                $user = User::create([
                    'name'                 => $namePrefix . ' ' . $i,
                    'first_name'           => $namePrefix . ' ' . $i,
                    'email'                => $email,
                    'user_type'            => $userType,
                    'school_id'            => $school->id,
                    'password'             => Hash::make($password),
                    'must_change_password' => true,
                    'code'                 => \App\Helpers\Qs::generateUserCode(),
                ]);

                $this->logAudit(
                    performer: $performer,
                    action: 'created',
                    target: $user,
                    schoolId: $school->id,
                    details: "Bulk credential #{$i} of {$count} created."
                );

                $created[] = [
                    'id'       => $user->id,
                    'name'     => $user->name,
                    'email'    => $email,
                    'password' => $password,
                ];
            }
        });

        return [
            'ok'      => true,
            'count'   => count($created),
            'created' => $created,
        ];
    }

    /**
     * Toggle active/suspended state for a managed account.
     */
    public function toggleUserStatus(User $targetUser, User $performer): string
    {
        if (!$this->canManage($performer, $targetUser)) {
            throw new \InvalidArgumentException('You lack authorization to alter status for this principal.');
        }

        $newStatus = 'inactive';
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'status')) {
            $newStatus = ($targetUser->status ?? 'active') === 'inactive' ? 'active' : 'inactive';
            $targetUser->status = $newStatus;
            $targetUser->save();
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
}
