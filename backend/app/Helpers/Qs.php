<?php

namespace App\Helpers;

use App\Models\HomeroomThought;
use App\Models\PrincipalAnnouncement;
use App\Models\PrincipalHonor;
use App\Models\School;
use App\Models\Section;
use App\Models\Setting;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Services\TenantContext;
use App\User;
use Carbon\Carbon;
use Exception;
use Hashids\Hashids;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Throwable;

class Qs
{
    public static function likeOperator(): string
    {
        return DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
    }

    public static function displayError($errors)
    {
        foreach ($errors as $err) {
            $data[] = $err;
        }
        return '
                <div class="alert alert-danger alert-styled-left alert-dismissible">
									<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
									<span class="font-weight-semibold">Oops!</span> '.
        implode(' ', $data).'
							    </div>
                ';
    }

    public static function getAppCode()
    {
        return self::getSetting('system_title') ?: 'LCA';
    }

    public static function getDefaultUserImage()
    {
        return asset('global_assets/images/user.png');
    }

    public static function getPanelOptions()
    {
        return '    <div class="header-elements">
                    <div class="list-icons">
                        <a class="list-icons-item" data-action="collapse"></a>
                        <a class="list-icons-item" data-action="remove"></a>
                    </div>
                </div>';
    }

    public static function displaySuccess($msg)
    {
        return '
 <div class="alert alert-success alert-bordered">
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span><span class="sr-only">Close</span></button> '.
        $msg.'  </div>
                ';
    }

    public static function getTeamSA()
    {
        return ['school_owner', 'principal', 'admin'];
    }

    public static function getTeamAccount()
    {
        return ['school_owner', 'principal', 'admin', 'accountant'];
    }

    public static function getTeamSAT()
    {
        return ['school_owner', 'principal', 'admin', 'teacher'];
    }

    public static function getTeamAcademic()
    {
        return ['school_owner', 'principal', 'admin', 'teacher', 'student'];
    }

    public static function getTeamAdministrative()
    {
        return ['school_owner', 'principal', 'admin', 'accountant'];
    }

    public static function hash($id)
    {
        return self::hashids()->encode($id);
    }

    public static function getUserRecord($remove = [])
    {
        $data = ['name', 'email', 'phone', 'phone2', 'dob', 'gender', 'address', 'bg_id', 'nal_id', 'state_id', 'lga_id'];

        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function getStaffRecord($remove = [])
    {
        $data = ['emp_date'];

        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function getStudentData($remove = [])
    {
        $data = ['my_class_id', 'section_id', 'my_parent_id', 'dorm_id', 'dorm_room_no', 'year_admitted', 'house', 'age'];

        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function decodeHash($str, $toString = true)
    {
        $decoded = self::hashids()->decode($str);
        return $toString ? implode(',', $decoded) : $decoded;
    }

    private static function hashids(): Hashids
    {
        return new Hashids(date('dMY') . 'LUMORA', 14);
    }

    public static function getActiveUser()
    {
        if (request() && request()->user()) {
            return request()->user();
        }
        return Auth::user() ?: Auth::guard('api')->user();
    }

    public static function isSchoolOwnerActiveView(): bool
    {
        if (request() && (request()->header('X-Active-Role') === 'school_owner' || request()->input('active_role') === 'school_owner')) {
            return true;
        }
        return (request() && request()->hasSession()) ? (session()->get('active_role_view') === 'school_owner') : false;
    }

    private static function userInTeam(array $roles): bool
    {
        $u = self::getActiveUser();

        return $u && (
            in_array($u->user_type, $roles)
            || self::userIsSchoolOwner()
            || (self::userIsSuperAdmin() && self::isSchoolOwnerActiveView())
        );
    }

    public static function userIsTeamAccount()
    {
        return self::userInTeam(self::getTeamAccount());
    }

    public static function userIsTeamSA()
    {
        return self::userInTeam(self::getTeamSA());
    }

    public static function userIsTeamSAT()
    {
        return self::userInTeam(self::getTeamSAT());
    }

    public static function userIsAcademic()
    {
        return self::userInTeam(self::getTeamAcademic());
    }

    public static function userIsAdministrative()
    {
        return self::userInTeam(self::getTeamAdministrative());
    }

    public static function userIsAdmin()
    {
        $u = self::getActiveUser();
        return $u && in_array($u->user_type, ['admin', 'school_owner']);
    }

    public static function getUserType()
    {
        $u = self::getActiveUser();
        return $u ? $u->user_type : null;
    }

    public static function userIsSuperAdmin()
    {
        $u = self::getActiveUser();
        return $u && in_array($u->user_type, ['super_admin', 'software_owner']);
    }

    public static function userIsSoftwareOwner()
    {
        $u = self::getActiveUser();
        return $u && in_array($u->user_type, ['software_owner', 'super_admin']) && !self::isSchoolOwnerActiveView();
    }

    public static function userIsAccountManager()
    {
        $u = self::getActiveUser();
        return $u && $u->user_type === 'account_manager';
    }

    public static function userIsSchoolOwner()
    {
        $u = self::getActiveUser();
        return $u && (
            in_array($u->user_type, ['school_owner', 'admin'], true)
            || (in_array($u->user_type, ['super_admin', 'software_owner'], true) && self::isSchoolOwnerActiveView())
        );
    }

    public static function userIsAccountant()
    {
        $u = self::getActiveUser();
        return $u && $u->user_type == 'accountant';
    }

    public static function userIsPrincipal()
    {
        $u = self::getActiveUser();
        return $u && $u->user_type === 'principal';
    }

    public static function userIsStudent()
    {
        $u = self::getActiveUser();
        return $u && $u->user_type == 'student';
    }

    public static function userIsTeacher()
    {
        $u = self::getActiveUser();
        return $u && $u->user_type == 'teacher';
    }

    public static function userIsParent()
    {
        $u = self::getActiveUser();
        return $u && $u->user_type == 'parent';
    }

    public static function userIsLibrarian()
    {
        $u = self::getActiveUser();
        return $u && $u->user_type == 'librarian';
    }

    public static function userIsStaff()
    {
        $u = self::getActiveUser();
        return $u && in_array($u->user_type, self::getStaff());
    }

    public static function getStaff($remove=[])
    {
        $data =  ['software_owner', 'super_admin', 'school_owner', 'admin', 'principal', 'teacher', 'accountant', 'librarian'];
        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function getAllUserTypes($remove=[])
    {
        $data = ['software_owner', 'account_manager', 'school_owner', 'principal', 'teacher', 'accountant', 'librarian', 'student', 'parent', 'super_admin', 'admin'];
        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function portalTheme(): string
    {
        if (!Auth::check()) {
            return 'staff-portal-theme';
        }

        return match (Auth::user()->user_type) {
            'super_admin', 'software_owner' => 'software-owner-portal-theme',
            'account_manager' => 'account-manager-portal-theme',
            'school_owner', 'admin' => 'school-owner-portal-theme',
            'teacher', 'librarian' => 'teacher-portal-theme',
            'student' => 'student-portal-theme',
            'accountant' => 'accountant-portal-theme',
            'principal' => 'principal-portal-theme',
            'parent' => 'parent-portal-theme',
            default => 'staff-portal-theme',
        };
    }

    // Check if User is Head of Super Admins (Untouchable)
    public static function headSA(int $user_id)
    {
        return $user_id === 1;
    }

    public static function userIsPTA()
    {
        return in_array(Auth::user()->user_type, self::getPTA());
    }

    public static function userIsMyChild($student_id, $parent_id)
    {
        $data = ['user_id' => $student_id, 'my_parent_id' => $parent_id];
        return StudentRecord::withoutGlobalScopes()->where($data)->exists();
    }

    public static function getSRByUserID($user_id)
    {
        return StudentRecord::where('user_id', $user_id)->first();
    }

    public static function getPTA()
    {
        return ['super_admin', 'admin', 'teacher', 'parent'];
    }

    public static function getPublicUploadPath()
    {
        return 'uploads/';
    }

    public static function getUserUploadPath()
    {
        return 'uploads/' . date('Y') . '/' . date('m') . '/' . date('d') . '/';
    }

    public static function getUploadPath($user_type)
    {
        return 'uploads/' . $user_type . '/';
    }

    public static function getFileMetaData($file)
    {
        $dataFile['ext'] = $file->getClientOriginalExtension();
        $dataFile['type'] = $file->getClientMimeType();
        $dataFile['size'] = self::formatBytes($file->getSize());
        return $dataFile;
    }

    public static function generateUserCode()
    {
        return substr(uniqid(mt_rand()), -7, 7);
    }

    public static function formatBytes($size, $precision = 2)
    {
        $base = log($size, 1024);
        $suffixes = array('B', 'KB', 'MB', 'GB', 'TB');

        return round(pow(1024, $base - floor($base)), $precision) .' '. $suffixes[floor($base)];
    }

    protected static ?array $settingsCache = null;

    public static function clearSettingsCache(): void
    {
        self::$settingsCache = null;
    }

    public static function getSetting($type)
    {
        $schoolId = TenantContext::getSchoolId();
        $scopeKey = $schoolId !== null ? ('s_' . $schoolId) : 'global';

        if (!is_array(self::$settingsCache)) {
            self::$settingsCache = [];
        }

        if (!isset(self::$settingsCache[$scopeKey])) {
            try {
                $query = Setting::withoutGlobalScopes();
                $rows = $schoolId !== null ? $query->where('school_id', $schoolId)->get() : $query->whereNull('school_id')->get();
                self::$settingsCache[$scopeKey] = $rows->keyBy('type');
            } catch (Throwable) {
                self::$settingsCache[$scopeKey] = collect();
            }
        }

        $setting = self::$settingsCache[$scopeKey]->get($type);
        if ($setting && $setting->description !== null && $setting->description !== '') {
            return $setting->description;
        }

        $school = TenantContext::getSchool();
        $tenantFieldMap = [
            'system_name' => 'name',
            'system_email' => 'email',
            'phone' => 'phone',
            'address' => 'address',
            'logo' => 'logo',
            'motto' => 'motto',
            'affiliation_code' => 'affiliation_code',
            'website' => 'website',
            'theme_color' => 'theme_color',
            'watermark_opacity' => 'watermark_opacity',
            'watermark_text' => 'watermark_text',
            'principal_signature' => 'principal_signature',
            'bursar_signature' => 'bursar_signature',
            'seal_stamp' => 'seal_stamp',
        ];

        if ($school) {
            if ($type === 'system_title') {
                return $school->code ?: 'LUM';
            }
            if ($type === 'current_session' && !empty($school->current_session)) {
                return $school->current_session;
            }
            if (isset($tenantFieldMap[$type])) {
                return $school->{$tenantFieldMap[$type]};
            }
        }

        if (in_array($type, ['current_session', 'term_begins', 'term_ends', 'system_name', 'system_title', 'system_email', 'phone', 'address'], true)) {
            $globalDefault = Setting::withoutGlobalScopes()
                ->whereNull('school_id')
                ->where('type', $type)
                ->value('description');
            if ($globalDefault !== null && $globalDefault !== '') {
                return $globalDefault;
            }
        }

        return $setting ? $setting->description : null;
    }

    public static function getCurrentSession()
    {
        return self::getSetting('current_session') ?: '2025-2026';
    }

    public static function getNextSession()
    {
        $oy = self::getCurrentSession() ?: '2025-2026';
        if (str_contains($oy, '-')) {
            $parts = explode('-', $oy);
            $y1 = intval($parts[0]);
            $y2 = isset($parts[1]) ? intval($parts[1]) : ($y1 + 1);
            return ($y1 + 1) . '-' . ($y2 + 1);
        } elseif (str_contains($oy, '/')) {
            $parts = explode('/', $oy);
            $y1 = intval($parts[0]);
            $y2 = isset($parts[1]) ? intval($parts[1]) : ($y1 + 1);
            return ($y1 + 1) . '/' . ($y2 + 1);
        }
        $y = intval($oy) ?: 2026;
        return ($y + 1) . '-' . ($y + 2);
    }

    public static function getSystemName()
    {
        return self::getSetting('system_name');
    }

    /**
     * Build a tenant-safe key-value settings array for print templates & tabulation sheets.
     */
    public static function getSettingsMap(?int $schoolId = null): array
    {
        $resolvedSchoolId = $schoolId ?: TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        $map = [
            'system_name'     => config('app.name', 'CampusHub'),
            'system_title'    => 'CHB',
            'current_session' => date('Y') . '-' . (date('Y') + 1),
            'address'         => '',
            'phone'           => '',
            'system_email'    => '',
            'term_begins'     => date('Y-m-d'),
            'term_ends'       => date('Y-m-d'),
        ];

        try {
            $globals = Setting::withoutGlobalScopes()->whereNull('school_id')->pluck('description', 'type')->toArray();
            foreach ($globals as $k => $v) {
                if ($v !== null && $v !== '') {
                    $map[$k] = $v;
                }
            }
            if ($resolvedSchoolId) {
                $schoolRows = Setting::withoutGlobalScopes()->where('school_id', $resolvedSchoolId)->pluck('description', 'type')->toArray();
                foreach ($schoolRows as $k => $v) {
                    if ($v !== null && $v !== '') {
                        $map[$k] = $v;
                    }
                }
                $school = School::find($resolvedSchoolId);
                if ($school) {
                    $map['system_name']     = $school->name ?: $map['system_name'];
                    $map['system_title']    = $school->code ?: $map['system_title'];
                    $map['current_session'] = $school->current_session ?: $map['current_session'];
                    $map['phone']           = $school->phone ?: $map['phone'];
                    $map['system_email']    = $school->email ?: $map['system_email'];
                    $map['address']         = $school->address ?: $map['address'];
                    $map['logo']            = $school->logo ?: ($map['logo'] ?? null);
                }
            }
        } catch (Throwable $e) {
            Log::debug('getSettingsMap fallback used: ' . $e->getMessage());
        }

        return $map;
    }

    /**
     * Fetch the latest active urgent Head of School directive strictly scoped to active school.
     */
    public static function getActiveUrgentAnnouncement(): ?PrincipalAnnouncement
    {
        $schoolId = TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
        if (!$schoolId) {
            return null;
        }

        try {
            $query = PrincipalAnnouncement::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->where('is_active', true)
                ->where('priority', 'urgent');

            if (Auth::check() && !self::userIsPrincipal() && !self::userIsSchoolOwner() && !self::userIsSuperAdmin()) {
                $audiences = match (true) {
                    self::userIsStudent() => ['all', 'students'],
                    self::userIsParent() => ['all', 'parents'],
                    self::userIsTeacher() => ['all', 'staff', 'teachers'],
                    self::userIsAccountant() => ['all', 'staff', 'accountant', 'bursar'],
                    default => ['all', 'staff'],
                };
                $query->whereIn('audience', $audiences);
            }

            return $query->latest('id')->first();
        } catch (Throwable) {
            return null;
        }
    }

    private static function resolveSchoolLogoValue($school = null): ?string
    {
        $school = self::resolveSchoolInstance($school);
        $logo = $school ? $school->logo : null;
        if (!$logo && $school) {
            $logo = Setting::where('school_id', $school->id)->where('type', 'logo')->value('description');
        }

        return $logo ?: Setting::where('type', 'logo')->value('description');
    }

    /**
     * Resolve the public Web URL for the active school's crest/logo.
     * Gracefully falls back to default institution badge.
     */
    public static function getSchoolLogoUrl($school = null)
    {
        $logo = self::resolveSchoolLogoValue($school);

        if (!empty($logo)) {
            $trimmedLogo = ltrim((string) $logo, '/');

            if (preg_match('#^https?://[^/]+/(storage/.+)$#i', (string) $logo, $matches)) {
                $trimmedLogo = ltrim($matches[1], '/');
            } elseif (str_starts_with((string) $logo, 'http://') || str_starts_with((string) $logo, 'https://')) {
                return (string) $logo;
            }

            if (str_starts_with($trimmedLogo, 'storage/')) {
                $storageRel = substr($trimmedLogo, strlen('storage/'));
                if (Storage::disk('public')->exists($storageRel)
                    || file_exists(storage_path('app/public/' . $storageRel))
                    || file_exists(public_path($trimmedLogo))) {
                    return '/' . $trimmedLogo;
                }
                return asset('assets/images/lumora-badge-square-light.png');
            }

            if (str_starts_with($trimmedLogo, 'schools/')) {
                if (Storage::disk('public')->exists($trimmedLogo)
                    || file_exists(storage_path('app/public/' . $trimmedLogo))
                    || file_exists(public_path('storage/' . $trimmedLogo))) {
                    return '/storage/' . $trimmedLogo;
                }
                return asset('assets/images/lumora-badge-square-light.png');
            }

            if (file_exists(public_path($trimmedLogo))) {
                return '/' . $trimmedLogo;
            }
        }

        return asset('assets/images/lumora-badge-square-light.png');
    }

    /**
     * Resolve the local disk absolute file path for PDF generation and file operations.
     */
    public static function getSchoolLogoPath($school = null)
    {
        $logo = self::resolveSchoolLogoValue($school);

        if (!empty($logo)) {
            if (preg_match('#/storage/(.+)$#', $logo, $matches)) {
                if ($resolved = self::resolvePublicStorageFile($matches[1], public_path('storage/' . $matches[1]))) {
                    return $resolved;
                }
            }
            if (str_starts_with($logo, 'storage/')) {
                if ($resolved = self::resolvePublicStorageFile(substr($logo, 8), public_path($logo))) {
                    return $resolved;
                }
            }
            if (str_starts_with($logo, 'schools/')) {
                if ($resolved = self::resolvePublicStorageFile($logo)) {
                    return $resolved;
                }
            }
            if (file_exists(public_path($logo))) {
                return public_path($logo);
            }
        }

        return public_path('assets/images/lumora-badge-512.png');
    }

    private static function resolvePublicStorageFile(string $relativePath, ?string $publicFallback = null): ?string
    {
        if (Storage::disk('public')->exists($relativePath)) {
            return Storage::disk('public')->path($relativePath);
        }
        $candidate = storage_path('app/public/' . $relativePath);
        if (file_exists($candidate)) {
            return $candidate;
        }

        return ($publicFallback && file_exists($publicFallback)) ? $publicFallback : null;
    }

    private static function encodeFileAsBase64DataUri(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'png');
        $mime = match ($ext) {
            'svg' => 'image/svg+xml',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }

    /**
     * Resolve base64 data URI for DomPDF and inline print watermarks.
     */
    public static function getSchoolLogoBase64($school = null)
    {
        $path = self::getSchoolLogoPath($school);
        return file_exists($path) ? self::encodeFileAsBase64DataUri($path) : asset('assets/images/lumora-badge-512.png');
    }

    /**
     * Resolve arbitrary stored image URL or relative path to a base64 data URI for DomPDF.
     */
    public static function imageToBase64(?string $imagePath): ?string
    {
        if (empty($imagePath)) {
            return null;
        }
        $trimmed = trim($imagePath);
        if (str_starts_with($trimmed, 'data:image/')) {
            return $trimmed;
        }
        $diskPath = self::resolveDiskPathFromUrl($trimmed);
        return ($diskPath && file_exists($diskPath)) ? self::encodeFileAsBase64DataUri($diskPath) : null;
    }

    /**
     * Resolve the active school's motto.
     */
    public static function getSchoolMotto($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        return $school && !empty($school->motto) ? $school->motto : 'Knowledge, Integrity & Excellence';
    }

    /**
     * Resolve the active school's board affiliation / accreditation code.
     */
    public static function getSchoolAffiliation($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        return $school && !empty($school->affiliation_code) ? $school->affiliation_code : 'Council Board Accredited';
    }

    /**
     * Resolve the active school's official website.
     */
    public static function getSchoolWebsite($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        return $school && !empty($school->website) ? $school->website : config('app.url');
    }

    /**
     * Resolve the active school's primary theme color.
     */
    public static function getSchoolThemeColor($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        return $school && !empty($school->theme_color) ? $school->theme_color : '#10223D';
    }

    /**
     * Resolve the active school's browser favicon URL.
     */
    public static function getSchoolFaviconUrl($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        if ($school && !empty($school->favicon)) {
            return str_starts_with($school->favicon, 'http') ? $school->favicon : asset($school->favicon);
        }
        return asset('favicon.png');
    }

    /**
     * Resolve watermark opacity float (e.g. 0.06).
     */
    public static function getSchoolWatermarkOpacity($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        $percent = $school && $school->watermark_opacity !== null ? (int)$school->watermark_opacity : 6;
        $clamped = max(2, min(30, $percent));
        return number_format($clamped / 100, 3, '.', '');
    }

    /**
     * Resolve watermark security text.
     */
    public static function getSchoolWatermarkText($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        return $school && !empty($school->watermark_text) ? $school->watermark_text : ($school ? $school->name : 'OFFICIAL ACADEMIC RECORD');
    }

    public static function sanitizeCsvValue($value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    public static function getSchoolPrincipalSignatureUrl($school = null)
    {
        return self::getSchoolAssetUrl($school, 'principal_signature');
    }

    public static function getSchoolPrincipalSignatureBase64($school = null)
    {
        return self::getSchoolAssetBase64($school, 'principal_signature');
    }

    public static function getSchoolBursarSignatureUrl($school = null)
    {
        return self::getSchoolAssetUrl($school, 'bursar_signature');
    }

    public static function getSchoolBursarSignatureBase64($school = null)
    {
        return self::getSchoolAssetBase64($school, 'bursar_signature');
    }

    public static function getSchoolSealStampUrl($school = null)
    {
        return self::getSchoolAssetUrl($school, 'seal_stamp');
    }

    public static function getSchoolSealStampBase64($school = null)
    {
        return self::getSchoolAssetBase64($school, 'seal_stamp');
    }

    private static function getSchoolAssetUrl($school, string $field): ?string
    {
        $school = self::resolveSchoolInstance($school);

        return ($school && !empty($school->{$field}))
            ? self::resolvePrivateAssetUrl($school, $field, $school->{$field})
            : null;
    }

    private static function getSchoolAssetBase64($school, string $field): ?string
    {
        $school = self::resolveSchoolInstance($school);
        if (!$school || empty($school->{$field})) {
            return null;
        }
        $path = self::resolveDiskPathFromUrl($school->{$field});

        return ($path && file_exists($path)) ? self::encodeFileAsBase64DataUri($path) : null;
    }

    protected static function resolvePrivateAssetUrl(School $school, string $assetType, string $storedPath): string
    {
        if ((str_contains($storedPath, '/private/') || str_starts_with($storedPath, 'private/')) && Route::has('school.private_asset')) {
            return URL::temporarySignedRoute(
                'school.private_asset',
                now()->addHours(12),
                ['school' => $school->id, 'asset' => $assetType, 'file' => basename($storedPath)]
            );
        }

        return str_starts_with($storedPath, 'http') ? $storedPath : asset($storedPath);
    }

    /**
     * Helper to resolve School instance.
     */
    protected static function resolveSchoolInstance($school = null)
    {
        if (!$school) {
            $school = TenantContext::getSchool();
        }
        if (!$school && Auth::check() && Auth::user()->school_id) {
            $school = School::find(Auth::user()->school_id);
        }
        return $school;
    }

    /**
     * Helper to resolve local disk path from URL.
     */
    protected static function resolveDiskPathFromUrl($url)
    {
        if (empty($url)) {
            return null;
        }
        $cleanUrl = str_replace("\0", '', (string) $url);
        if (str_contains($cleanUrl, '..')) {
            return null;
        }

        if (Storage::disk('local')->exists($cleanUrl)) {
            return Storage::disk('local')->path($cleanUrl);
        }
        if (preg_match('#/storage/(.+)$#', $cleanUrl, $matches)) {
            $rel = ltrim($matches[1], '/');
            if (str_contains($rel, '..')) {
                return null;
            }
            if ($resolved = self::resolvePublicStorageFile($rel, public_path('storage/' . $rel))) {
                return $resolved;
            }
        }
        if (str_starts_with($cleanUrl, 'storage/')) {
            if ($resolved = self::resolvePublicStorageFile(substr($cleanUrl, 8), public_path($cleanUrl))) {
                return $resolved;
            }
        }
        if (str_starts_with($cleanUrl, 'schools/')) {
            if (Storage::disk('local')->exists($cleanUrl)) {
                return Storage::disk('local')->path($cleanUrl);
            }
            if ($resolved = self::resolvePublicStorageFile($cleanUrl)) {
                return $resolved;
            }
        }
        $pubDirect = public_path($cleanUrl);
        $pubReal = realpath($pubDirect);
        $pubRoot = realpath(public_path());
        if ($pubReal && $pubRoot && str_starts_with($pubReal, $pubRoot) && file_exists($pubReal)) {
            return $pubReal;
        }
        return null;
    }

    public static function findMyChildren($parent_id)
    {
        return StudentRecord::where('my_parent_id', $parent_id)->with(['user', 'my_class'])->get();
    }

    public static function findTeacherSubjects($teacher_id)
    {
        return Subject::where('teacher_id', $teacher_id)->with('my_class')->get();
    }

    public static function findStudentRecord($user_id)
    {
        return StudentRecord::where('user_id', $user_id)->first();
    }

    public static function getMarkType($class_type)
    {
        return match ($class_type) {
            'J' => 'junior',
            'S' => 'senior',
            'N' => 'nursery',
            'P' => 'primary',
            'PN' => 'pre_nursery',
            'C' => 'creche',
            default => $class_type,
        };
    }

    public static function json($msg, $ok = TRUE, $arr = [])
    {
        return $arr ? response()->json($arr) : response()->json(['ok' => $ok, 'msg' => $msg]);
    }

    public static function jsonStoreOk()
    {
        return self::json(__('msg.store_ok'));
    }

    public static function jsonUpdateOk()
    {
        return self::json(__('msg.update_ok'));
    }

    public static function storeOk($routeName)
    {
        return self::goWithSuccess($routeName, __('msg.store_ok'));
    }

    public static function deleteOk($routeName)
    {
        return self::goWithSuccess($routeName, __('msg.del_ok'));
    }

    public static function updateOk($routeName)
    {
        return self::goWithSuccess($routeName, __('msg.update_ok'));
    }

    public static function goToRoute($goto, $status = 302, $headers = [], $secure = null)
    {
        $data = [];
        $to = (is_array($goto) ? $goto[0] : $goto) ?: 'dashboard';
        if(is_array($goto)){
            array_shift($goto);
            $data = $goto;
        }
        return app('redirect')->to(route($to, $data), $status, $headers, $secure);
    }

    public static function goWithDanger($to = 'dashboard', $msg = NULL)
    {
        $msg = $msg ? $msg : __('msg.rnf');
        return self::goToRoute($to)->with('flash_danger', $msg);
    }

    public static function goWithSuccess($to, $msg)
    {
        return self::goToRoute($to)->with('flash_success', $msg);
    }

    public static function getDaysOfTheWeek()
    {
        return ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    }

    public static function teacherIsClassTeacher($user_id = null)
    {
        if (!Auth::check()) return false;
        $user = $user_id ? User::find($user_id) : Auth::user();
        if (!$user || $user->user_type !== 'teacher') return false;

        return Section::withoutGlobalScopes()
            ->where('teacher_id', $user->id)
            ->when($user->school_id, fn($q) => $q->where('school_id', $user->school_id))
            ->exists();
    }

    public static function getTeacherHomeroomClass($user_id = null)
    {
        if (!Auth::check()) {
            return null;
        }
        $user = $user_id ? User::find($user_id) : Auth::user();
        if (!$user || $user->user_type !== 'teacher') {
            return null;
        }

        $section = Section::withoutGlobalScopes()
            ->where('teacher_id', $user->id)
            ->when($user->school_id, fn ($q) => $q->where('school_id', $user->school_id))
            ->with('my_class')
            ->first();

        return ($section && $section->my_class) ? ($section->my_class->name . ' - ' . $section->name) : null;
    }

    public static function getDailyHomeroomThoughts()
    {
        try {
            if (Schema::hasTable('homeroom_thoughts')) {
                $schoolId = TenantContext::getSchoolId() ?: (Auth::check() ? Auth::user()->school_id : null);
                $dbThoughts = HomeroomThought::query()
                    ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
                    ->with('teacher')
                    ->orderBy('id', 'desc')
                    ->get();
                if ($dbThoughts->isNotEmpty()) {
                    return $dbThoughts->map(function ($t) {
                        $teacherName = $t->teacher?->name ?: 'Class Teacher';
                        $className = $t->class_name ?: 'Homeroom';
                        return [
                            'id' => $t->id,
                            'title' => $t->title ?: 'Daily Homeroom Reflection',
                            'quote' => $t->quote,
                            'quote_author' => $t->author ?: $teacherName,
                            'reflection' => $t->reflection ?: ("Homeroom reflection for {$className}."),
                            'category' => $t->category ?: 'Growth Mindset & Character',
                            'category_color' => $t->category_color ?: '#10B981',
                            'category_icon' => $t->category_icon ?: 'icon-stars',
                            'class' => $className,
                            'teacher_name' => $teacherName,
                            'date' => $t->date_for ? Carbon::parse($t->date_for)->format('l, F j, Y') : ($t->created_at ? $t->created_at->format('l, F j, Y') : ''),
                            'active' => (bool) $t->is_active,
                            'created_at' => $t->created_at ? $t->created_at->toDateTimeString() : '',
                        ];
                    })->toArray();
                }
            }
        } catch (Throwable $e) {
            Log::warning('Failed to load homeroom thoughts: ' . $e->getMessage());
        }

        return [];
    }

    public static function getActiveDailyHomeroomThought()
    {
        $thoughts = self::getDailyHomeroomThoughts();
        foreach ($thoughts as $thought) {
            if (!empty($thought['active'])) {
                return $thought;
            }
        }
        return $thoughts[0] ?? null;
    }

    public static function getPrincipalActiveDirectives($audience = 'all')
    {
        try {
            return PrincipalAnnouncement::where('is_active', true)
                ->where(function ($q) use ($audience) {
                    $q->where('audience', 'all')->orWhere('audience', $audience);
                })
                ->latest()
                ->take(3)
                ->get();
        } catch (Exception) {
            return collect();
        }
    }

    public static function getStudentPrincipalHonors($studentId)
    {
        try {
            return PrincipalHonor::where('student_id', $studentId)
                ->latest()
                ->get();
        } catch (Exception) {
            return collect();
        }
    }

    public static function generateDailyPickupToken(int $studentId, int $parentId, ?string $ymd = null): string
    {
        $day = $ymd ?: date('Ymd');
        $key = (string) config('app.key', 'campus-gate-key');
        $mac = strtoupper(substr(hash_hmac('sha256', "{$studentId}|{$parentId}|{$day}", $key), 0, 8));

        return "LUM-PASS-{$day}-{$mac}";
    }

}
