<?php

namespace App\Helpers;

use App\Models\School;
use App\Models\Setting;
use App\Models\StudentRecord;
use App\Models\Subject;
use App\Models\Section;
use App\Services\TenantContext;
use App\User;
use Hashids\Hashids;
use Illuminate\Support\Facades\Auth;

class Qs
{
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
        $date = date('dMY').'LUMORA';
        $hash = new Hashids($date, 14);
        return $hash->encode($id);
    }

    public static function getUserRecord($remove = [])
    {
        $data = ['name', 'email', 'phone', 'phone2', 'dob', 'gender', 'address', 'bg_id', 'nal_id', 'state_id', 'lga_id'];

        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function getStaffRecord($remove = [])
    {
        $data = ['emp_date',];

        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function getStudentData($remove = [])
    {
        $data = ['my_class_id', 'section_id', 'my_parent_id', 'dorm_id', 'dorm_room_no', 'year_admitted', 'house', 'age'];

        return $remove ? array_values(array_diff($data, $remove)) : $data;

    }

    public static function decodeHash($str, $toString = true)
    {
        $date = date('dMY').'LUMORA';
        $hash = new Hashids($date, 14);
        $decoded = $hash->decode($str);
        return $toString ? implode(',', $decoded) : $decoded;
    }

    public static function getActiveUser()
    {
        if (request() && request()->user()) {
            return request()->user();
        }
        return Auth::user() ?: Auth::guard('api')->user();
    }

    protected static function isSchoolOwnerActiveView(): bool
    {
        if (request() && (request()->header('X-Active-Role') === 'school_owner' || request()->input('active_role') === 'school_owner')) {
            return true;
        }
        return (request() && request()->hasSession()) ? (session()->get('active_role_view') === 'school_owner') : false;
    }

    public static function userIsTeamAccount()
    {
        $u = self::getActiveUser();
        return $u && (
            in_array($u->user_type, self::getTeamAccount()) 
            || self::userIsSchoolOwner()
            || (self::userIsSuperAdmin() && self::isSchoolOwnerActiveView())
        );
    }

    public static function userIsTeamSA()
    {
        $u = self::getActiveUser();
        return $u && (
            in_array($u->user_type, self::getTeamSA()) 
            || self::userIsSchoolOwner()
            || (self::userIsSuperAdmin() && self::isSchoolOwnerActiveView())
        );
    }

    public static function userIsTeamSAT()
    {
        $u = self::getActiveUser();
        return $u && (
            in_array($u->user_type, self::getTeamSAT()) 
            || self::userIsSchoolOwner()
            || (self::userIsSuperAdmin() && self::isSchoolOwnerActiveView())
        );
    }

    public static function userIsAcademic()
    {
        $u = self::getActiveUser();
        return $u && (
            in_array($u->user_type, self::getTeamAcademic()) 
            || self::userIsSchoolOwner()
            || (self::userIsSuperAdmin() && self::isSchoolOwnerActiveView())
        );
    }

    public static function userIsAdministrative()
    {
        $u = self::getActiveUser();
        return $u && (
            in_array($u->user_type, self::getTeamAdministrative()) 
            || self::userIsSchoolOwner()
            || (self::userIsSuperAdmin() && self::isSchoolOwnerActiveView())
        );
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
            in_array($u->user_type, ['school_owner', 'admin']) 
            || (in_array($u->user_type, ['super_admin', 'software_owner']) && self::isSchoolOwnerActiveView())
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
        $type = Auth::user()->user_type;
        if ($type === 'super_admin' || $type === 'software_owner') {
            return 'software-owner-portal-theme';
        }
        if ($type === 'account_manager') {
            return 'account-manager-portal-theme';
        }
        if ($type === 'school_owner' || $type === 'admin') {
            return 'school-owner-portal-theme';
        }
        if ($type === 'teacher') {
            return 'teacher-portal-theme';
        }
        if ($type === 'student') {
            return 'student-portal-theme';
        }
        if ($type === 'accountant') {
            return 'accountant-portal-theme';
        }
        if ($type === 'principal') {
            return 'principal-portal-theme';
        }
        if ($type === 'librarian') {
            return 'teacher-portal-theme';
        }
        if ($type === 'parent') {
            return 'parent-portal-theme';
        }
        return 'staff-portal-theme';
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
        $data = ['user_id' => $student_id, 'my_parent_id' =>$parent_id];
        return StudentRecord::where($data)->exists();
    }

    public static function getSRByUserID($user_id)
    {
        return StudentRecord::where('user_id', $user_id)->first();
    }

    public static function getPTA()
    {
        return ['super_admin', 'admin', 'teacher', 'parent'];
    }

    /*public static function filesToUpload($programme)
    {
        return ['birth_cert', 'passport',  'neco_cert', 'waec_cert', 'ref1', 'ref2'];
    }*/

    public static function getPublicUploadPath()
    {
        return 'uploads/';
    }

    public static function getUserUploadPath()
    {
        return 'uploads/'.date('Y').'/'.date('m').'/'.date('d').'/';
    }

    public static function getUploadPath($user_type)
    {
        return 'uploads/'.$user_type.'/';
    }

    public static function getFileMetaData($file)
    {
        //$dataFile['name'] = $file->getClientOriginalName();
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

    protected static $settingsCache = null;

    public static function clearSettingsCache(): void
    {
        self::$settingsCache = null;
    }

    public static function getSetting($type)
    {
        if (self::$settingsCache === null) {
            try {
                self::$settingsCache = Setting::all()->keyBy('type');
            } catch (\Throwable $e) {
                self::$settingsCache = collect();
            }
        }

        $setting = self::$settingsCache->get($type);
        if ($setting && $setting->description !== null && $setting->description !== '') {
            return $setting->description;
        }

        // Dynamic fallbacks from active school tenant
        $school = \App\Services\TenantContext::getSchool();
        if ($school) {
            switch ($type) {
                case 'system_name':
                    return $school->name;
                case 'system_title':
                    return $school->code ?: 'LUM';
                case 'current_session':
                    return $school->current_session;
                case 'phone':
                    return $school->phone;
                case 'system_email':
                    return $school->email;
                case 'address':
                    return $school->address;
                case 'logo':
                    return $school->logo;
                case 'motto':
                    return $school->motto;
                case 'affiliation_code':
                    return $school->affiliation_code;
                case 'website':
                    return $school->website;
                case 'theme_color':
                    return $school->theme_color;
                case 'watermark_opacity':
                    return $school->watermark_opacity;
                case 'watermark_text':
                    return $school->watermark_text;
                case 'principal_signature':
                    return $school->principal_signature;
                case 'bursar_signature':
                    return $school->bursar_signature;
                case 'seal_stamp':
                    return $school->seal_stamp;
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
     * Resolve the public Web URL for the active school's crest/logo.
     * Gracefully falls back to default institution badge.
     */
    public static function getSchoolLogoUrl($school = null)
    {
        if (!$school) {
            $school = TenantContext::getSchool();
        }
        if (!$school && Auth::check() && Auth::user()->school_id) {
            $school = School::find(Auth::user()->school_id);
        }

        $logo = $school ? $school->logo : null;
        if (!$logo && $school) {
            $logo = Setting::where('school_id', $school->id)->where('type', 'logo')->value('description');
        }
        if (!$logo) {
            $logo = Setting::where('type', 'logo')->value('description');
        }

        if (!empty($logo)) {
            if (str_starts_with($logo, 'http://') || str_starts_with($logo, 'https://')) {
                return $logo;
            }
            if (str_starts_with($logo, 'storage/')) {
                return asset($logo);
            }
            if (str_starts_with($logo, 'schools/')) {
                return asset('storage/' . $logo);
            }
            return asset($logo);
        }

        return asset('assets/images/lumora-badge-square-light.png');
    }

    /**
     * Resolve the local disk absolute file path for PDF generation and file operations.
     */
    public static function getSchoolLogoPath($school = null)
    {
        if (!$school) {
            $school = TenantContext::getSchool();
        }
        if (!$school && Auth::check() && Auth::user()->school_id) {
            $school = School::find(Auth::user()->school_id);
        }

        $logo = $school ? $school->logo : null;
        if (!$logo && $school) {
            $logo = Setting::where('school_id', $school->id)->where('type', 'logo')->value('description');
        }
        if (!$logo) {
            $logo = Setting::where('type', 'logo')->value('description');
        }

        if (!empty($logo)) {
            // Check storage path extracted from full URL or relative URL
            if (preg_match('#/storage/(.+)$#', $logo, $matches)) {
                $rel = $matches[1];
                if (\Illuminate\Support\Facades\Storage::disk('public')->exists($rel)) {
                    return \Illuminate\Support\Facades\Storage::disk('public')->path($rel);
                }
                $candidate = storage_path('app/public/' . $rel);
                if (file_exists($candidate)) {
                    return $candidate;
                }
                $pubCandidate = public_path('storage/' . $rel);
                if (file_exists($pubCandidate)) {
                    return $pubCandidate;
                }
            }
            if (str_starts_with($logo, 'storage/')) {
                $rel = substr($logo, 8);
                if (\Illuminate\Support\Facades\Storage::disk('public')->exists($rel)) {
                    return \Illuminate\Support\Facades\Storage::disk('public')->path($rel);
                }
                $candidate = storage_path('app/public/' . $rel);
                if (file_exists($candidate)) {
                    return $candidate;
                }
                $pubCandidate = public_path($logo);
                if (file_exists($pubCandidate)) {
                    return $pubCandidate;
                }
            }
            if (str_starts_with($logo, 'schools/')) {
                if (\Illuminate\Support\Facades\Storage::disk('public')->exists($logo)) {
                    return \Illuminate\Support\Facades\Storage::disk('public')->path($logo);
                }
                $candidate = storage_path('app/public/' . $logo);
                if (file_exists($candidate)) {
                    return $candidate;
                }
            }
            if (file_exists(public_path($logo))) {
                return public_path($logo);
            }
        }

        return public_path('assets/images/lumora-badge-512.png');
    }

    /**
     * Resolve base64 data URI for DomPDF and inline print watermarks.
     */
    public static function getSchoolLogoBase64($school = null)
    {
        $path = self::getSchoolLogoPath($school);
        if (file_exists($path)) {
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

        return asset('assets/images/lumora-badge-512.png');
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

    /**
     * Resolve Principal Signature Web URL.
     */
    public static function getSchoolPrincipalSignatureUrl($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        if ($school && !empty($school->principal_signature)) {
            return str_starts_with($school->principal_signature, 'http') ? $school->principal_signature : asset($school->principal_signature);
        }
        return null;
    }

    /**
     * Resolve Principal Signature Base64 for DomPDF.
     */
    public static function getSchoolPrincipalSignatureBase64($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        if ($school && !empty($school->principal_signature)) {
            $path = self::resolveDiskPathFromUrl($school->principal_signature);
            if ($path && file_exists($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'png');
                $mime = $ext === 'svg' ? 'image/svg+xml' : 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return null;
    }

    /**
     * Resolve Bursar / Accountant Signature Web URL.
     */
    public static function getSchoolBursarSignatureUrl($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        if ($school && !empty($school->bursar_signature)) {
            return str_starts_with($school->bursar_signature, 'http') ? $school->bursar_signature : asset($school->bursar_signature);
        }
        return null;
    }

    /**
     * Resolve Bursar / Accountant Signature Base64 for DomPDF.
     */
    public static function getSchoolBursarSignatureBase64($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        if ($school && !empty($school->bursar_signature)) {
            $path = self::resolveDiskPathFromUrl($school->bursar_signature);
            if ($path && file_exists($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'png');
                $mime = $ext === 'svg' ? 'image/svg+xml' : 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return null;
    }

    /**
     * Resolve Institutional Seal / Stamp Web URL.
     */
    public static function getSchoolSealStampUrl($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        if ($school && !empty($school->seal_stamp)) {
            return str_starts_with($school->seal_stamp, 'http') ? $school->seal_stamp : asset($school->seal_stamp);
        }
        return null;
    }

    /**
     * Resolve Institutional Seal / Stamp Base64 for DomPDF.
     */
    public static function getSchoolSealStampBase64($school = null)
    {
        $school = self::resolveSchoolInstance($school);
        if ($school && !empty($school->seal_stamp)) {
            $path = self::resolveDiskPathFromUrl($school->seal_stamp);
            if ($path && file_exists($path)) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'png');
                $mime = $ext === 'svg' ? 'image/svg+xml' : 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }
        return null;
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
        if (empty($url)) return null;
        if (preg_match('#/storage/(.+)$#', $url, $matches)) {
            $rel = $matches[1];
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($rel)) {
                return \Illuminate\Support\Facades\Storage::disk('public')->path($rel);
            }
            $candidate = storage_path('app/public/' . $rel);
            if (file_exists($candidate)) return $candidate;
            $pubCandidate = public_path('storage/' . $rel);
            if (file_exists($pubCandidate)) return $pubCandidate;
        }
        if (str_starts_with($url, 'storage/')) {
            $rel = substr($url, 8);
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($rel)) {
                return \Illuminate\Support\Facades\Storage::disk('public')->path($rel);
            }
            $candidate = storage_path('app/public/' . $rel);
            if (file_exists($candidate)) return $candidate;
            $pubCandidate = public_path($url);
            if (file_exists($pubCandidate)) return $pubCandidate;
        }
        if (str_starts_with($url, 'schools/')) {
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($url)) {
                return \Illuminate\Support\Facades\Storage::disk('public')->path($url);
            }
            $candidate = storage_path('app/public/' . $url);
            if (file_exists($candidate)) return $candidate;
        }
        if (file_exists(public_path($url))) {
            return public_path($url);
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
       switch($class_type){
           case 'J' : return 'junior';
           case 'S' : return 'senior';
           case 'N' : return 'nursery';
           case 'P' : return 'primary';
           case 'PN' : return 'pre_nursery';
           case 'C' : return 'creche';
       }
        return $class_type;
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

        // Session override for testing/demo toggling
        if (session()->has('teacher_is_class_teacher')) {
            return (bool) session('teacher_is_class_teacher');
        }

        // Database check: Does this teacher manage any section as class teacher?
        $isSectionTeacher = Section::where('teacher_id', $user->id)->exists();
        if ($isSectionTeacher) {
            return true;
        }

        // Demo teacher (teacher@teacher.com or ID 3) is class teacher of Grade 5-B
        if ($user->email === 'teacher@teacher.com' || $user->id === 3) {
            return true;
        }

        return false;
    }

    public static function getTeacherHomeroomClass($user_id = null)
    {
        if (!self::teacherIsClassTeacher($user_id)) {
            return null;
        }
        $user = $user_id ? User::find($user_id) : Auth::user();
        if (!$user) return 'Grade 5-B';
        $section = Section::where('teacher_id', $user->id)->with('my_class')->first();
        if ($section && $section->my_class) {
            return $section->my_class->name . ' - ' . $section->name;
        }
        return 'Grade 5-B';
    }

    public static function getDailyHomeroomThoughts()
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('homeroom_thoughts')) {
                \App\Services\AcademicCollaborationService::ensureBaselineThoughts();
                $dbThoughts = \App\Models\HomeroomThought::orderBy('id', 'desc')->get();
                if ($dbThoughts->isNotEmpty()) {
                    return $dbThoughts->map(function ($t) {
                        return [
                            'id' => $t->id,
                            'title' => $t->title ?: 'Daily Homeroom Inspiration',
                            'quote' => $t->quote,
                            'quote_author' => $t->author ?: 'Mrs. Sarah Davis',
                            'reflection' => $t->reflection ?: ('Homeroom reflection for ' . ($t->class_name ?: 'Grade 5-B') . '. Read carefully and apply during your morning assembly.'),
                            'category' => $t->category ?: 'Growth Mindset & Character',
                            'category_color' => $t->category_color ?: '#10B981',
                            'category_icon' => $t->category_icon ?: 'icon-stars',
                            'class' => $t->class_name ?: 'Grade 5-B',
                            'teacher_name' => 'Mrs. Sarah Davis',
                            'date' => $t->date_for ? \Carbon\Carbon::parse($t->date_for)->format('l, F j, Y') : ($t->created_at ? $t->created_at->format('l, F j, Y') : date('l, F j, Y')),
                            'active' => (bool) $t->is_active,
                            'created_at' => $t->created_at ? $t->created_at->toDateTimeString() : date('Y-m-d H:i:s'),
                        ];
                    })->toArray();
                }
            }
        } catch (\Exception $e) {
            // Fallback to session/default if DB not ready
        }

        $thoughts = session('homeroom_daily_thoughts');
        if (!$thoughts || !is_array($thoughts)) {
            $thoughts = [
                [
                    'id' => 1,
                    'title' => 'The Power of "Yet" & Growth Mindset',
                    'quote' => 'Mistakes are proof that you are trying. You may not know how to solve it yet, but with patience and practice, you will.',
                    'quote_author' => 'Dr. Carol Dweck',
                    'reflection' => 'Good morning scholars! When tackling challenging math proofs or science lab hypotheses today, remind yourself that confusion is the first step toward genuine discovery. Ask questions freely and support your desk-mates with empathy.',
                    'category' => 'Growth Mindset & Resilience',
                    'category_color' => '#10B981',
                    'category_icon' => 'icon-stars',
                    'class' => 'Grade 5-B',
                    'teacher_name' => 'Mrs. Sarah Davis',
                    'date' => date('l, F j, Y'),
                    'active' => true,
                    'created_at' => date('Y-m-d H:i:s'),
                ],
                [
                    'id' => 2,
                    'title' => 'Curiosity as the Engine of Learning',
                    'quote' => 'The important thing is not to stop questioning. Curiosity has its own reason for existence.',
                    'quote_author' => 'Albert Einstein',
                    'reflection' => 'Scholars, bring your questions to our Science & Practical Lab session today. The best experiments begin with "What if?".',
                    'category' => 'Intellectual Curiosity',
                    'category_color' => '#3B82F6',
                    'category_icon' => 'icon-brain',
                    'class' => 'Grade 5-B',
                    'teacher_name' => 'Mrs. Sarah Davis',
                    'date' => date('l, F j, Y', strtotime('-1 day')),
                    'active' => false,
                    'created_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
                ],
                [
                    'id' => 3,
                    'title' => 'The Quiet Power of Everyday Kindness',
                    'quote' => 'No act of kindness, no matter how small, is ever wasted.',
                    'quote_author' => 'Aesop',
                    'reflection' => 'Notice the student sitting alone during lunch or someone struggling to carry their art folders. A warm word can illuminate someone\'s whole week.',
                    'category' => 'Character & Empathy',
                    'category_color' => '#D5AF62',
                    'category_icon' => 'icon-heart5',
                    'class' => 'Grade 5-B',
                    'teacher_name' => 'Mrs. Sarah Davis',
                    'date' => date('l, F j, Y', strtotime('-2 days')),
                    'active' => false,
                    'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
                ]
            ];
            session(['homeroom_daily_thoughts' => $thoughts]);
        }
        return $thoughts;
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
            return \App\Models\PrincipalAnnouncement::where('is_active', true)
                ->where(function ($q) use ($audience) {
                    $q->where('audience', 'all')->orWhere('audience', $audience);
                })
                ->latest()
                ->take(3)
                ->get();
        } catch (\Exception $e) {
            return collect();
        }
    }

    public static function getStudentPrincipalHonors($studentId)
    {
        try {
            return \App\Models\PrincipalHonor::where('student_id', $studentId)
                ->latest()
                ->get();
        } catch (\Exception $e) {
            return collect();
        }
    }

}
