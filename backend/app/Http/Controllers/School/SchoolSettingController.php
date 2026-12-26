<?php

namespace App\Http\Controllers\School;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\MyClass;
use App\Models\School;
use App\Models\Setting;
use App\Models\StudentRecord;
use App\Services\DocumentStorageService;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SchoolSettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('teamSA', ['except' => ['idCards', 'printStudentIdCard', 'printBulkIdCards', 'downloadStudentIdCardPdf', 'downloadBulkIdCardsPdf']]);
    }

    /**
     * Resolve the authorized target school for the current session.
     * Enforces strict multi-tenant boundaries: School owners and school admins
     * can NEVER access or manipulate any school other than their own.
     */
    protected function resolveTargetSchool(): ?School
    {
        $user = Auth::user();
        if ($user && $user->school_id) {
            return School::find($user->school_id);
        }

        $tenantSchool = TenantContext::getSchool();
        if ($tenantSchool) {
            return $tenantSchool;
        }

        if (Qs::userIsSuperAdmin() || Qs::userIsSoftwareOwner()) {
            return School::first();
        }

        return null;
    }

    /**
     * Show the School Settings & Branding page.
     */
    public function index()
    {
        $school = $this->resolveTargetSchool();

        if (!$school) {
            return redirect()->route('dashboard')->with('flash_danger', 'No authorized institution assigned to your profile.');
        }

        // Fetch settings keyed by type for this specific school
        $settings = Setting::where('school_id', $school->id)->pluck('description', 'type')->toArray();

        return view('pages.school.settings', compact('school', 'settings'));
    }

    /**
     * Update School Settings & Branding.
     * Allows configuring official logo, theme colors, digital signatures, seal stamp, and watermark policies.
     */
    public function update(Request $request)
    {
        $school = $this->resolveTargetSchool();

        if (!$school) {
            abort(403, 'Unauthorized. No institution assigned.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'motto' => 'nullable|string|max:255',
            'affiliation_code' => 'nullable|string|max:100',
            'website' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:50',
            'current_session' => 'required|string|max:20',
            'theme_color' => ['nullable', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'watermark_opacity' => 'nullable|numeric|min:0.01|max:100',
            'watermark_text' => 'nullable|string|max:150',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'favicon' => 'nullable|mimes:ico,png,jpg,webp|max:512',
            'principal_signature' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:1024',
            'bursar_signature' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:1024',
            'seal_stamp' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:1024',
        ]);

        $opacity = 6;
        if ($request->filled('watermark_opacity')) {
            $rawOp = (float) $request->watermark_opacity;
            $opacity = $rawOp < 1 ? (int) round($rawOp * 100) : (int) round($rawOp);
            $opacity = max(2, min(30, $opacity));
        }

        // Base School profile updates
        $schoolData = [
            'name' => $request->name,
            'motto' => $request->motto,
            'affiliation_code' => $request->affiliation_code,
            'website' => $request->website,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'postal_code' => $request->postal_code,
            'current_session' => $request->current_session,
            'theme_color' => $request->theme_color ?: '#10223D',
            'watermark_opacity' => $opacity,
            'watermark_text' => $request->watermark_text,
        ];

        // 1. Handle Logo Upload (Strictly restricted to SaaS Platform Software Owner / Super Admin)
        if ($request->hasFile('logo')) {
            if (!Qs::userIsSoftwareOwner() && !Qs::userIsSuperAdmin()) {
                abort(403, 'Institutional Crest Governance Policy: Only the SaaS Platform Software Owner can upload or alter the official school logo.');
            }

            $this->deleteStoredFile($school->logo);
            $logo = $request->file('logo');
            $f = Qs::getFileMetaData($logo);
            $filename = 'school_' . $school->id . '_logo_' . time() . '.' . $f['ext'];
            $path = $logo->storeAs('schools/' . $school->id, $filename, 'public');
            $logoUrl = '/storage/' . $path;
            $schoolData['logo'] = $logoUrl;

            Setting::updateOrCreate(
                ['type' => 'logo', 'school_id' => $school->id],
                ['description' => $logoUrl]
            );
        }

        // 2. Handle Browser Favicon Upload (Strictly restricted to SaaS Platform Software Owner / Super Admin)
        if ($request->hasFile('favicon')) {
            if (!Qs::userIsSoftwareOwner() && !Qs::userIsSuperAdmin()) {
                abort(403, 'Institutional Brand Governance Policy: Only the SaaS Platform Software Owner can upload or alter the application favicon.');
            }

            $this->deleteStoredFile($school->favicon);
            $favicon = $request->file('favicon');
            $f = Qs::getFileMetaData($favicon);
            $filename = 'school_' . $school->id . '_favicon_' . time() . '.' . $f['ext'];
            $path = $favicon->storeAs('schools/' . $school->id, $filename, 'public');
            $schoolData['favicon'] = asset('storage/' . $path);
        }

        // 3–5. Handle Private Institutional Signatures & Seal Uploads
        $privateAssets = [
            'principal_signature' => 'principal_sig',
            'bursar_signature'    => 'bursar_sig',
            'seal_stamp'          => 'seal_stamp',
        ];
        foreach ($privateAssets as $field => $slug) {
            if ($request->hasFile($field)) {
                $this->deleteStoredFile($school->{$field});
                $file = $request->file($field);
                $f = Qs::getFileMetaData($file);
                $filename = "school_{$school->id}_{$slug}_" . time() . '.' . $f['ext'];
                $schoolData[$field] = $file->storeAs("schools/{$school->id}/private", $filename, 'local');
            }
        }

        $school->update($schoolData);

        // Synchronize standard school settings table
        $settingsToSync = [
            'system_name' => $request->name,
            'system_title' => $school->code ?: 'LUM',
            'current_session' => $request->current_session,
            'phone' => $request->phone,
            'system_email' => $request->email,
            'address' => $request->address,
            'term_begins' => $request->term_begins,
            'term_ends' => $request->term_ends,
            'lock_exam' => $request->has('lock_exam') ? 1 : 0,
            'motto' => $request->motto,
            'affiliation_code' => $request->affiliation_code,
            'website' => $request->website,
            'theme_color' => $request->theme_color ?: '#10223D',
        ];

        foreach ($settingsToSync as $type => $value) {
            Setting::updateOrCreate(
                ['type' => $type, 'school_id' => $school->id],
                ['description' => $value ?? '']
            );
        }

        Qs::clearSettingsCache();

        $redirectRoute = request()->routeIs('owner.*') ? 'owner.settings' : 'school.settings';

        return redirect()->route($redirectRoute)->with('flash_success', 'School identity, signatures, branding, and document policies updated successfully.');
    }

    /**
     * Remove the active custom school logo.
     */
    public function removeLogo(Request $request)
    {
        return $this->removeAsset($request, 'logo');
    }

    /**
     * Unified Asset Removal Endpoint (logo, favicon, principal_signature, bursar_signature, seal_stamp).
     */
    public function removeAsset(Request $request, string $asset)
    {
        $school = $this->resolveTargetSchool();

        if (!$school) {
            abort(403, 'Unauthorized. No institution assigned.');
        }

        $allowedAssets = [
            'logo' => 'Official School Logo',
            'favicon' => 'Browser Favicon',
            'principal_signature' => 'Principal Digital Signature',
            'bursar_signature' => 'Bursar Official Signature',
            'seal_stamp' => 'Institutional Seal Stamp',
        ];

        if (!array_key_exists($asset, $allowedAssets)) {
            return back()->with('flash_danger', 'Invalid branding asset identifier specified.');
        }

        if ($asset === 'logo' || $asset === 'favicon') {
            if (!Qs::userIsSoftwareOwner() && !Qs::userIsSuperAdmin()) {
                abort(403, 'Institutional Brand Governance Policy: Only the SaaS Platform Software Owner can remove or alter application branding assets.');
            }
        }

        // Delete stored asset file from disk
        $this->deleteStoredFile($school->{$asset});

        // Reset column to null
        $school->update([$asset => null]);

        if ($asset === 'logo') {
            Setting::where('school_id', $school->id)->where('type', 'logo')->delete();
        }

        Qs::clearSettingsCache();

        $redirectRoute = request()->routeIs('owner.*') ? 'owner.settings' : 'school.settings';

        return redirect()->route($redirectRoute)->with('flash_success', "{$allowedAssets[$asset]} has been removed successfully.");
    }

    /**
     * ID Cards Generator Studio (Exclusively Managed by Account Manager / Accountant).
     */
    public function idCards(Request $request)
    {
        $school = $this->resolveAuthorizedIdCardSchool();

        $classes = MyClass::where('school_id', $school->id)->with('sections')->get();
        $selectedClassId = $request->get('class_id', $classes->first()?->id);

        $students = collect();
        if ($selectedClassId) {
            $students = StudentRecord::where('school_id', $school->id)
                ->where('my_class_id', $selectedClassId)
                ->with(['user', 'my_class', 'section'])
                ->get();
        }

        return view('pages.school.id_cards', compact('school', 'classes', 'selectedClassId', 'students'));
    }

    /**
     * Enforce role & tenant access for ID card studio & exports.
     */
    protected function resolveAuthorizedIdCardSchool(): School
    {
        $user = Auth::user();
        if ($user && $user->user_type === 'school_owner') {
            abort(403, 'Institutional Access Notice: ID Card Studio is exclusively managed by the Account Manager.');
        }
        if (!$user || !in_array($user->user_type, ['account_manager', 'accountant', 'admin', 'super_admin', 'software_owner', 'principal'])) {
            abort(403, 'Unauthorized.');
        }

        $school = $this->resolveTargetSchool();
        if (!$school) {
            abort(403);
        }

        return $school;
    }

    /**
     * Single Student ID Card Printable View.
     */
    public function printStudentIdCard(Request $request, $id)
    {
        $school = $this->resolveAuthorizedIdCardSchool();
        $student = $this->findAuthorizedIdCardStudent($school, $id);

        return view('pages.school.id_card_single', compact('school', 'student'));
    }

    /**
     * Single Student CR80 ID Card PDF Download.
     */
    public function downloadStudentIdCardPdf(Request $request, $id)
    {
        $school = $this->resolveAuthorizedIdCardSchool();
        $student = $this->findAuthorizedIdCardStudent($school, $id);

        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', $student->adm_no ?: ('STU_' . $student->id));

        return DocumentStorageService::downloadPdf(
            'pages.school.id_cards_pdf',
            ['mode' => 'single', 'school' => $school, 'student' => $student, 'students' => collect([$student])],
            "ID_Card_{$code}.pdf"
        );
    }

    /**
     * Bulk Student ID Cards Printable View (Class Cohort).
     */
    public function printBulkIdCards(Request $request)
    {
        $school = $this->resolveAuthorizedIdCardSchool();
        $students = $this->getBulkIdCardStudents($school, $request);

        return view('pages.school.id_cards_bulk', compact('school', 'students'));
    }

    /**
     * Bulk Student CR80 ID Cards PDF Download.
     */
    public function downloadBulkIdCardsPdf(Request $request)
    {
        $school = $this->resolveAuthorizedIdCardSchool();
        $students = $this->getBulkIdCardStudents($school, $request);

        return DocumentStorageService::downloadPdf(
            'pages.school.id_cards_pdf',
            ['mode' => 'bulk', 'school' => $school, 'student' => null, 'students' => $students],
            'Student_ID_Cards_Batch.pdf'
        );
    }

    protected function findAuthorizedIdCardStudent(School $school, $id): StudentRecord
    {
        return StudentRecord::where('school_id', $school->id)
            ->where('id', $id)
            ->with(['user', 'my_class', 'section', 'my_parent'])
            ->firstOrFail();
    }

    protected function getBulkIdCardStudents(School $school, Request $request)
    {
        $classId = $request->get('class_id');

        return StudentRecord::where('school_id', $school->id)
            ->when($classId, fn($q) => $q->where('my_class_id', $classId))
            ->with(['user', 'my_class', 'section', 'my_parent'])
            ->get();
    }

    public function servePrivateAsset(Request $request, int $schoolId, string $asset, string $file)
    {
        $user = Auth::user();
        if (!$user || (!Qs::userIsSuperAdmin() && (int) ($user->school_id ?: TenantContext::getSchoolId()) !== $schoolId)) {
            abort(403, 'TENANT SECURITY VIOLATION: Unauthorized institutional asset access.');
        }

        $school = School::findOrFail($schoolId);
        if (!in_array($asset, ['principal_signature', 'bursar_signature', 'seal_stamp'], true)) {
            abort(404);
        }

        $stored = $school->{$asset};
        $safeBase = basename($file);
        if (empty($stored) || basename($stored) !== $safeBase || str_contains($safeBase, '..')) {
            abort(404);
        }

        if (Storage::disk('local')->exists($stored)) {
            return response()->file(Storage::disk('local')->path($stored));
        }
        if (Storage::disk('public')->exists($stored)) {
            return response()->file(Storage::disk('public')->path($stored));
        }

        abort(404);
    }

    /**
     * Helper to safely remove existing stored file from private or public storage disk.
     */
    protected function deleteStoredFile(?string $url): void
    {
        if (empty($url)) {
            return;
        }

        if (preg_match('#/storage/(.+)$#', $url, $matches)) {
            Storage::disk('public')->delete($matches[1]);
        } elseif (str_starts_with($url, 'storage/')) {
            Storage::disk('public')->delete(substr($url, 8));
        } elseif (str_starts_with($url, 'schools/')) {
            Storage::disk('local')->delete($url);
            Storage::disk('public')->delete($url);
        }
    }
}
