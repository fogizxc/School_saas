<?php

namespace App\Http\Controllers\Erp;

use App\Helpers\Qs;
use App\Models\AdmissionEnquiry;
use App\Models\MyClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnquiryController extends BaseErpController
{
    protected function canAccessEnquiries(): bool
    {
        return Qs::userIsSchoolOwner() || Qs::userIsPrincipal() || Qs::userIsAccountManager();
    }

    public function index(Request $request)
    {
        $this->authorizeErp($this->canAccessEnquiries());
        $schoolId = $this->schoolId();

        $status = $request->input('status', 'all');
        $search = trim((string) $request->input('search', ''));

        $query = AdmissionEnquiry::where('school_id', $schoolId)->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('student_name', $like, "%{$search}%")
                  ->orWhere('parent_name', $like, "%{$search}%")
                  ->orWhere('phone', $like, "%{$search}%")
                  ->orWhere('class_applied', $like, "%{$search}%");
            });
        }

        $enquiries = $query->limit(200)->get();
        $classes = MyClass::where('school_id', $schoolId)->orderBy('id')->get();

        $counts = AdmissionEnquiry::where('school_id', $schoolId)
            ->selectRaw(
                'COUNT(*) as total_count, '
                . "SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count, "
                . "SUM(CASE WHEN status = 'admitted' THEN 1 ELSE 0 END) as admitted_count, "
                . "SUM(CASE WHEN status IN ('new', 'contacted', 'test_scheduled') AND follow_up_date IS NOT NULL AND follow_up_date < ? THEN 1 ELSE 0 END) as follow_up_count",
                [now()->addDay()->toDateString()]
            )
            ->toBase()
            ->first();
        $newCount = (int) ($counts->new_count ?? 0);
        $followUpCount = (int) ($counts->follow_up_count ?? 0);
        $admittedCount = (int) ($counts->admitted_count ?? 0);
        $totalCount = (int) ($counts->total_count ?? 0);

        $statuses = ['new', 'contacted', 'test_scheduled', 'admitted', 'closed'];
        $sources = ['walk_in', 'phone', 'website', 'referral', 'advertisement'];

        return view('pages.erp.enquiries.index', compact(
            'enquiries',
            'classes',
            'status',
            'search',
            'newCount',
            'followUpCount',
            'admittedCount',
            'totalCount',
            'statuses',
            'sources'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeErp($this->canAccessEnquiries());
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'student_name'    => 'required|string|max:150',
            'parent_name'     => 'required|string|max:150',
            'phone'           => 'required|string|max:40',
            'email'           => 'nullable|email|max:150',
            'class_applied'   => 'required|string|max:80',
            'previous_school' => 'nullable|string|max:150',
            'source'          => 'nullable|in:walk_in,phone,website,referral,advertisement',
            'follow_up_date'  => 'nullable|date',
            'notes'           => 'nullable|string|max:1000',
        ]);

        AdmissionEnquiry::create([
            'school_id'       => $schoolId,
            'student_name'    => $validated['student_name'],
            'parent_name'     => $validated['parent_name'],
            'phone'           => $validated['phone'],
            'email'           => $validated['email'] ?? null,
            'class_applied'   => $validated['class_applied'],
            'previous_school' => $validated['previous_school'] ?? null,
            'source'          => $validated['source'] ?? 'walk_in',
            'follow_up_date'  => $validated['follow_up_date'] ?? now()->addDays(2)->toDateString(),
            'status'          => 'new',
            'notes'           => $validated['notes'] ?? null,
            'handled_by'      => Auth::id(),
        ]);

        return redirect()->route('erp.enquiries.index')
            ->with('flash_success', "Admission enquiry recorded for {$validated['student_name']}.");
    }

    protected function findOwnedEnquiry(int $schoolId, int $id): AdmissionEnquiry
    {
        $enquiry = AdmissionEnquiry::where('school_id', $schoolId)->find($id);
        $this->assertTenant($enquiry, $schoolId);

        return $enquiry;
    }

    public function updateStatus(Request $request, int $id)
    {
        $this->authorizeErp($this->canAccessEnquiries());
        $enquiry = $this->findOwnedEnquiry($this->schoolId(), $id);

        $validated = $request->validate([
            'status'         => 'required|in:new,contacted,test_scheduled,admitted,closed',
            'follow_up_date' => 'nullable|date',
            'notes'          => 'nullable|string|max:1000',
        ]);

        $enquiry->update([
            'status'         => $validated['status'],
            'follow_up_date' => $validated['follow_up_date'] ?? $enquiry->follow_up_date,
            'notes'          => $validated['notes'] ?? $enquiry->notes,
            'handled_by'     => Auth::id(),
        ]);

        return redirect()->route('erp.enquiries.index')
            ->with('flash_success', "Enquiry status updated to " . ucwords(str_replace('_', ' ', $validated['status'])) . '.');
    }

    public function convertToAdmission(int $id)
    {
        $this->authorizeErp($this->canAccessEnquiries());
        $enquiry = $this->findOwnedEnquiry($this->schoolId(), $id);

        if ($enquiry->status === 'new') {
            $enquiry->update(['status' => 'contacted']);
        }

        $targetRoute = Qs::userIsAccountManager()
            ? 'account_manager.student_management'
            : 'accountant.student_management';

        return redirect()->route($targetRoute, ['enquiry_id' => $enquiry->id])
            ->with('flash_success', "Loaded enquiry details for {$enquiry->student_name}. Complete admission below.");
    }

    public function destroy(int $id)
    {
        $this->authorizeErp($this->canAccessEnquiries());
        $enquiry = $this->findOwnedEnquiry($this->schoolId(), $id);

        $enquiry->delete();

        return redirect()->route('erp.enquiries.index')
            ->with('flash_success', 'Enquiry record removed.');
    }
}
