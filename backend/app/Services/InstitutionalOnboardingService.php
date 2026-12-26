<?php

namespace App\Services;

use App\Helpers\Qs;
use App\Mail\SchoolOnboardingCredentialsMail;
use App\Models\CredentialAuditLog;
use App\Models\Lga;
use App\Models\School;
use App\Models\Setting;
use App\Models\State;
use App\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class InstitutionalOnboardingService
{
    /**
     * Provision a new educational institution with dual sovereign credentials
     * (School Owner & Account Manager) in one atomic transaction, drafting
     * and attempting dispatch of the official credentials email.
     *
     * @param array $data
     * @param User $performer
     * @return array
     * @throws ValidationException
     */
    public function provisionInstitution(array $data, User $performer): array
    {
        // 0. Normalize literal 'null' strings from form serialization
        foreach ($data as $key => $val) {
            if (is_string($val) && (strtolower(trim($val)) === 'null' || trim($val) === '')) {
                $data[$key] = null;
            }
        }

        // 1. Strict Validation
        $validator = Validator::make($data, [
            // School Details
            'school_name'             => 'required|string|max:255',
            'school_code'             => 'nullable|string|max:50|unique:schools,code',
            'affiliation_board'       => 'nullable|string|max:100',
            'affiliation_code'        => 'nullable|string|max:100',
            'school_type'             => 'nullable|string|max:100',
            'school_email'            => 'required|email|max:255',
            'school_phone'            => 'required|string|max:50',
            'whatsapp_phone'          => 'nullable|string|max:50',
            'address'                 => 'required|string|max:500',
            'state_id'                => 'required|exists:states,id',
            'lga_id'                  => 'nullable|exists:lgas,id',
            'city'                    => 'required|string|max:100',
            'postal_code'             => 'required|string|max:10',
            'established_year'        => 'nullable|integer|min:1800|max:2099',
            'current_session'         => 'required|string|max:30',
            'subscription_plan'       => 'required|in:starter,growth,standard,premium,enterprise,mega,ultimate',
            'subscription_months'     => 'required|integer|min:1|max:60',
            'logo'                    => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',

            // School Owner Details
            'school_owner_name'       => 'required|string|max:150',
            'school_owner_email'      => 'required|email|max:255|unique:users,email',
            'school_owner_phone'      => 'required|string|max:30',
            'school_owner_username'   => 'nullable|string|max:60|unique:users,username',
            'school_owner_password'   => 'nullable|string|min:8',

            // Account Manager Details
            'account_manager_name'     => 'required|string|max:150',
            'account_manager_email'    => 'required|email|max:255|unique:users,email|different:school_owner_email',
            'account_manager_phone'    => 'required|string|max:30',
            'account_manager_username' => 'nullable|string|max:60|unique:users,username',
            'account_manager_password' => 'nullable|string|min:8',
        ], [
            'account_manager_email.different' => 'Account Manager email must be different from School Owner email.',
            'state_id.required'               => 'Please select an Indian State or Union Territory.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // 2. Resolve Indian State & District
        $state = State::find($data['state_id']);
        $stateName = $state ? $state->name : null;
        $lga = !empty($data['lga_id']) ? Lga::find($data['lga_id']) : null;
        $districtName = $lga ? $lga->name : $data['city'];

        // 3. Auto-generate passwords if not provided
        $soPlainPassword = !empty($data['school_owner_password'])
            ? trim($data['school_owner_password'])
            : 'Lumora#' . strtoupper(Str::random(4)) . rand(10, 99);

        $amPlainPassword = !empty($data['account_manager_password'])
            ? trim($data['account_manager_password'])
            : 'Bursar#' . strtoupper(Str::random(4)) . rand(10, 99);

        // 4. Auto-generate usernames if not provided
        $soUsername = !empty($data['school_owner_username'])
            ? strtolower(trim($data['school_owner_username']))
            : $this->generateUniqueUsername($data['school_owner_email'], 'so');

        $amUsername = !empty($data['account_manager_username'])
            ? strtolower(trim($data['account_manager_username']))
            : $this->generateUniqueUsername($data['account_manager_email'], 'am', [$soUsername]);

        // 5. Atomic Provisioning
        $provisionResult = DB::transaction(function () use (
            $data, $performer, $stateName, $districtName,
            $soPlainPassword, $amPlainPassword, $soUsername, $amUsername
        ) {
            // A. Create Unique Slug
            $baseSlug = Str::slug($data['school_name']);
            $slug = $baseSlug;
            $counter = 1;
            while (School::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter++;
            }

            // B. School Code
            $schoolCode = !empty($data['school_code'])
                ? strtoupper(trim($data['school_code']))
                : 'LUM-' . strtoupper(Str::random(4));

            // C. Create School
            $schoolPayload = [
                'name'                    => trim($data['school_name']),
                'slug'                    => $slug,
                'code'                    => $schoolCode,
                'email'                   => strtolower(trim($data['school_email'])),
                'phone'                   => trim($data['school_phone']),
                'whatsapp_sender_phone'   => !empty($data['whatsapp_phone']) ? trim($data['whatsapp_phone']) : trim($data['school_phone']),
                'address'                 => trim($data['address']),
                'city'                    => trim($data['city']),
                'state'                   => $stateName,
                'postal_code'             => trim($data['postal_code']),
                'affiliation_code'        => !empty($data['affiliation_code']) ? trim($data['affiliation_code']) : null,
                'status'                  => 'active',
                'subscription_plan'       => $data['subscription_plan'],
                'subscription_status'     => 'active',
                'subscription_expires_at' => now()->addMonths((int) $data['subscription_months']),
                'current_session'         => trim($data['current_session']),
                'settings'                => [
                    'affiliation_board' => $data['affiliation_board'] ?? 'CBSE',
                    'established_year'  => $data['established_year'] ?? date('Y'),
                    'school_type'       => $data['school_type'] ?? 'Co-Educational',
                    'district_name'     => $districtName,
                ],
            ];

            if (Schema::hasColumn('schools', 'timezone')) {
                $schoolPayload['timezone'] = 'Asia/Kolkata';
            }

            $school = School::create($schoolPayload);

            // Handle School Logo upload if provided
            if (isset($data['logo']) && $data['logo'] instanceof UploadedFile) {
                $logo = $data['logo'];
                $f = Qs::getFileMetaData($logo);
                $filename = 'school_' . $school->id . '_logo_' . time() . '.' . $f['ext'];
                $path = $logo->storeAs('schools/' . $school->id, $filename, 'public');
                $logoUrl = '/storage/' . $path;

                $school->update(['logo' => $logoUrl]);

                Setting::updateOrCreate(
                    ['type' => 'logo', 'school_id' => $school->id],
                    ['description' => $logoUrl]
                );
            }

            User::unguard();
            try {
                $schoolOwner = $this->createInstitutionalUser(
                    trim($data['school_owner_name']),
                    strtolower(trim($data['school_owner_email'])),
                    $soUsername,
                    $soPlainPassword,
                    'school_owner',
                    trim($data['school_owner_phone']),
                    $school->id,
                    $data['state_id'] ?? null,
                    $data['lga_id'] ?? null
                );

                $accountManager = $this->createInstitutionalUser(
                    trim($data['account_manager_name']),
                    strtolower(trim($data['account_manager_email'])),
                    $amUsername,
                    $amPlainPassword,
                    'account_manager',
                    trim($data['account_manager_phone']),
                    $school->id,
                    $data['state_id'] ?? null,
                    $data['lga_id'] ?? null
                );
            } finally {
                User::reguard();
            }

            $this->logProvisionedUser($performer, $schoolOwner, $school->id, "Sovereign School Owner provisioned during unified onboarding of '{$school->name}'.");
            $this->logProvisionedUser($performer, $accountManager, $school->id, "Operational Account Manager provisioned during unified onboarding of '{$school->name}'.");

            return [
                'school'          => $school,
                'school_owner'    => $schoolOwner,
                'account_manager' => $accountManager,
            ];
        });

        $school         = $provisionResult['school'];
        $schoolOwner    = $provisionResult['school_owner'];
        $accountManager = $provisionResult['account_manager'];

        // 6. Build Login URL & Email Drafts
        $loginUrl = url('/login');
        $rawDraftText = $this->compileRawEmailDraft(
            $school,
            $schoolOwner,
            $soPlainPassword,
            $accountManager,
            $amPlainPassword,
            $loginUrl
        );

        // 7. Dispatch Automated Email (Non-blocking on network failure)
        $emailDispatched = false;
        $emailDispatchError = null;

        try {
            Mail::to($schoolOwner->email)->send(new SchoolOnboardingCredentialsMail(
                $school,
                $schoolOwner,
                $soPlainPassword,
                $accountManager,
                $amPlainPassword,
                $loginUrl,
                $rawDraftText
            ));
            $emailDispatched = true;
        } catch (Throwable $e) {
            Log::warning('Automated onboarding email dispatch paused: ' . $e->getMessage());
            $emailDispatchError = $e->getMessage();
        }

        return [
            'success'                      => true,
            'school'                       => $school,
            'school_owner'                 => $schoolOwner,
            'schoolOwner'                  => $schoolOwner,
            'school_owner_password'        => $soPlainPassword,
            'schoolOwnerPassword'          => $soPlainPassword,
            'account_manager'              => $accountManager,
            'accountManager'               => $accountManager,
            'account_manager_password'     => $amPlainPassword,
            'accountManagerPassword'       => $amPlainPassword,
            'login_url'                    => $loginUrl,
            'loginUrl'                     => $loginUrl,
            'email_draft_text'             => $rawDraftText,
            'emailDraftText'               => $rawDraftText,
            'email_dispatched'             => $emailDispatched,
            'emailDispatched'              => $emailDispatched,
            'email_error'                  => $emailDispatchError,
            'emailError'                   => $emailDispatchError,
        ];
    }

    /**
     * Generate an unambiguous, unique username from an email address.
     */
    protected function generateUniqueUsername(string $email, string $prefix, array $reserved = []): string
    {
        $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email)[0]));
        if (empty($base)) {
            $base = $prefix . '_' . rand(100, 999);
        }

        $username = $base;
        $counter = 1;
        while (in_array($username, $reserved, true) || User::where('username', $username)->exists()) {
            $username = $base . '_' . $counter++;
        }

        return $username;
    }

    private function createInstitutionalUser(
        string $name,
        string $email,
        string $username,
        string $plainPassword,
        string $userType,
        string $phone,
        int $schoolId,
        $stateId,
        $lgaId
    ): User {
        return User::create([
            'name'                 => $name,
            'first_name'           => $name,
            'email'                => $email,
            'username'             => $username,
            'password'             => Hash::make($plainPassword),
            'user_type'            => $userType,
            'phone'                => $phone,
            'school_id'            => $schoolId,
            'state_id'             => $stateId,
            'lga_id'               => $lgaId,
            'code'                 => Qs::generateUserCode(),
            'must_change_password' => false,
        ]);
    }

    private function logProvisionedUser(User $performer, User $target, int $schoolId, string $details): void
    {
        CredentialAuditLog::create([
            'performed_by'      => $performer->id,
            'action'            => 'created',
            'target_user_id'    => $target->id,
            'target_user_type'  => $target->user_type,
            'target_user_name'  => $target->name,
            'target_user_email' => $target->email,
            'school_id'         => $schoolId,
            'details'           => $details,
            'ip_address'        => request()->ip() ?? '127.0.0.1',
        ]);
    }

    /**
     * Compile authoritative plain-text email draft ready for 1-click clipboard copy
     * or mailto client generation.
     */
    public function compileRawEmailDraft(
        School $school,
        User $schoolOwner,
        string $soPassword,
        User $accountManager,
        string $amPassword,
        string $loginUrl
    ): string {
        $board = $school->settings['affiliation_board'] ?? 'CBSE';
        $location = trim(($school->city ?? '') . ', ' . ($school->state ?? 'India') . ' - ' . ($school->postal_code ?? ''));

        return <<<TEXT
Dear {$schoolOwner->name},

Congratulations! Your educational institution, "{$school->name}", has been successfully onboarded onto the Lumora Cluster Multi-Tenant Educational SaaS Platform.

Below are your authoritative sovereign institutional credentials. Please store them securely.

======================================================================
INSTITUTION PROFILE
======================================================================
Institution Name     : {$school->name}
Institutional Code   : {$school->code}
Affiliation Board    : {$board}
Affiliation / Reg No : {$school->affiliation_code}
Campus Location      : {$location}
Academic Session     : {$school->current_session}
Subscription Plan    : {$school->subscription_plan} License (Active)
Portal Login URL     : {$loginUrl}

======================================================================
1. SCHOOL OWNER (PROPRIETOR / CHANCELLOR) CREDENTIALS
======================================================================
Role                 : School Owner (Campus Executive Authority)
Portal Access URL    : {$loginUrl}
Login Email          : {$schoolOwner->email}
Username             : {$schoolOwner->username}
Password             : {$soPassword}
Authority Scope      : Full institutional oversight, subscription renewals, fee schedules, Razorpay Route settlements, and executive reports.

======================================================================
2. ACCOUNT MANAGER (BURSAR / OPERATIONS HEAD) CREDENTIALS
======================================================================
Role                 : Account Manager / Bursar (Campus Operations)
Portal Access URL    : {$loginUrl}
Login Email          : {$accountManager->email}
Username             : {$accountManager->username}
Password             : {$amPassword}
Authority Scope      : Student manual admissions, bulk 39-col CSV import, fee collection, receipt issuance, and faculty credentials generation.

======================================================================
GETTING STARTED CHECKLIST
======================================================================
1. Log in to your portal using the credentials above at: {$loginUrl}
2. Review your campus settings (upload crest/logo and institutional seal).
3. The Account Manager can begin enrolling students individually or via the Centralized Bulk CSV Import tool.
4. Set up fee components and payment schedules in the Bursar panel.

If you require any assistance, please reply directly to this email or contact your SaaS Platform Partner.

Warm regards,
Lumora SaaS Governance & Platform Operations
https://portal.lumoracluster.com
TEXT;
    }
}
