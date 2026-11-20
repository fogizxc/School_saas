<?php

namespace App\Services;

use App\Helpers\Qs;
use App\User;
use Illuminate\Support\Facades\Auth;

/**
 * AuthorizationPolicyService
 * 
 * Canonical centralized authority for role mapping, permission checking,
 * and role hierarchy across the Lumora Multi-School SaaS platform.
 * 
 * Addresses GAP 1 (Role/responsibility contradictions) and GAP 18 (Standardize role aliases).
 */
class AuthorizationPolicyService
{
    // Canonical System Roles
    public const ROLE_SOFTWARE_OWNER  = 'software_owner';
    public const ROLE_SUPER_ADMIN     = 'super_admin';      // Legacy alias for software_owner
    public const ROLE_ACCOUNT_MANAGER = 'account_manager';
    public const ROLE_SCHOOL_OWNER    = 'school_owner';
    public const ROLE_ADMIN           = 'admin';             // Legacy alias for school_owner
    public const ROLE_PRINCIPAL       = 'principal';
    public const ROLE_ACCOUNTANT      = 'accountant';        // Bursar
    public const ROLE_TEACHER         = 'teacher';
    public const ROLE_LIBRARIAN       = 'librarian';
    public const ROLE_STUDENT         = 'student';
    public const ROLE_PARENT          = 'parent';

    /**
     * Role Aliases Mapping (normalized -> canonical)
     */
    public const ROLE_ALIASES = [
        self::ROLE_SUPER_ADMIN => self::ROLE_SOFTWARE_OWNER,
        self::ROLE_ADMIN       => self::ROLE_SCHOOL_OWNER,
    ];

    /**
     * Normalize a role name to its canonical identifier.
     */
    public static function normalizeRole(?string $role): ?string
    {
        if (!$role) {
            return null;
        }
        $lower = strtolower(trim($role));
        return self::ROLE_ALIASES[$lower] ?? $lower;
    }

    /**
     * Check if user is Software Owner (SaaS Platform Owner).
     */
    public static function isSoftwareOwner(?User $user = null): bool
    {
        $u = $user ?: Auth::user();
        if (!$u) {
            return false;
        }
        return in_array($u->user_type, [self::ROLE_SOFTWARE_OWNER, self::ROLE_SUPER_ADMIN])
            && !Qs::isSchoolOwnerActiveView();
    }

    /**
     * Check if user is School Owner (Sole Institutional Authority for Fee Structure & Classes).
     */
    public static function isSchoolOwner(?User $user = null): bool
    {
        $u = $user ?: Auth::user();
        if (!$u) {
            return false;
        }
        if (in_array($u->user_type, [self::ROLE_SCHOOL_OWNER, self::ROLE_ADMIN])) {
            return true;
        }
        // Software Owner viewing school in owner emulation mode
        if (in_array($u->user_type, [self::ROLE_SOFTWARE_OWNER, self::ROLE_SUPER_ADMIN]) && Qs::isSchoolOwnerActiveView()) {
            return true;
        }
        return false;
    }

    /**
     * Check if user is Bursar / Accountant.
     */
    public static function isBursar(?User $user = null): bool
    {
        $u = $user ?: Auth::user();
        return $u && $u->user_type === self::ROLE_ACCOUNTANT;
    }

    /**
     * Check if user is Principal.
     */
    public static function isPrincipal(?User $user = null): bool
    {
        $u = $user ?: Auth::user();
        return $u && $u->user_type === self::ROLE_PRINCIPAL;
    }

    /**
     * Check if user is Account Manager (Platform Support).
     */
    public static function isAccountManager(?User $user = null): bool
    {
        $u = $user ?: Auth::user();
        return $u && $u->user_type === self::ROLE_ACCOUNT_MANAGER;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Granular Capability Policies
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Authority to create, update, or delete school classes and sections.
     * STRICT REQUIREMENT: Only the School Owner holds this authority.
     * Software Owner MUST NOT create or manage classes.
     */
    public static function canManageClasses(?User $user = null): bool
    {
        return self::isSchoolOwner($user);
    }

    /**
     * Authority to build or publish class-wise fee structures.
     * STRICT REQUIREMENT: Only the School Owner holds this authority.
     */
    public static function canManageFeeStructure(?User $user = null): bool
    {
        return self::isSchoolOwner($user);
    }

    /**
     * Authority to publish individual term instalments for payment collection.
     * STRICT REQUIREMENT: Held independently by the Bursar (Accountant).
     */
    public static function canPublishFeeInstalments(?User $user = null): bool
    {
        return self::isBursar($user) || self::isSchoolOwner($user);
    }

    /**
     * Authority to collect payments, verify receipts, and issue physical slips.
     * STRICT REQUIREMENT: Held by Bursar (Accountant).
     */
    public static function canCollectPayments(?User $user = null): bool
    {
        return self::isBursar($user);
    }

    /**
     * Authority to initiate payment of the monthly 1% platform commission invoice.
     * STRICT REQUIREMENT: Bursar initiates payment via payment gateway.
     * School Owner has view/audit capability.
     */
    public static function canSettlePlatformCommission(?User $user = null): bool
    {
        return self::isBursar($user);
    }

    /**
     * Authority to view platform commission ledger and invoice status.
     */
    public static function canViewPlatformCommissionLedger(?User $user = null): bool
    {
        return self::isSchoolOwner($user) || self::isBursar($user) || self::isSoftwareOwner($user);
    }

    /**
     * Authority to configure platform-wide commission rates and co-founder split.
     * STRICT REQUIREMENT: Exclusively held by Software Owner.
     */
    public static function canConfigurePlatformCommission(?User $user = null): bool
    {
        return self::isSoftwareOwner($user);
    }
}
