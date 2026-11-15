<?php

namespace App\Http\Controllers;

use App\Helpers\Qs;
use App\Models\Notice;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoticeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display notices and calendar events for the active school.
     */
    public function index(Request $request)
    {
        $schoolId = TenantContext::getSchoolId();

        $query = Notice::orderBy('created_at', 'desc');

        if ($request->has('audience') && in_array($request->audience, ['all', 'students', 'parents', 'staff'])) {
            $query->where('audience', $request->audience);
        }

        $notices = $query->paginate(15);
        $upcomingEvents = Notice::whereNotNull('event_date')
            ->where('event_date', '>=', now()->toDateString())
            ->orderBy('event_date', 'asc')
            ->take(5)
            ->get();

        return view('pages.notices.index', compact('notices', 'upcomingEvents'));
    }

    /**
     * Store a newly created notice in storage.
     */
    public function store(Request $request)
    {
        if (!Qs::userIsTeamSA() && !Qs::userIsAdmin() && !Qs::userIsAccountant()) {
            return back()->with('pop_error', 'Unauthorized to publish school notices.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'event_date' => 'nullable|date',
            'audience' => 'required|in:all,students,parents,staff',
            'priority' => 'required|in:normal,high,urgent',
        ]);

        $validated['created_by'] = Auth::id();
        $validated['is_active'] = true;

        Notice::create($validated);

        return back()->with('flash_success', 'Notice published successfully to the school board.');
    }

    /**
     * Update the specified notice.
     */
    public function update(Request $request, $id)
    {
        if (!Qs::userIsTeamSA() && !Qs::userIsAdmin()) {
            return back()->with('pop_error', 'Unauthorized to modify school notices.');
        }

        $notice = Notice::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'event_date' => 'nullable|date',
            'audience' => 'required|in:all,students,parents,staff',
            'priority' => 'required|in:normal,high,urgent',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $notice->update($validated);

        return back()->with('flash_success', 'Notice updated successfully.');
    }

    /**
     * Remove the specified notice (Subject to SuperAdminDeleteOnly).
     */
    public function destroy($id)
    {
        if (!Qs::userIsSuperAdmin() && !Qs::userIsSchoolOwner()) {
            return back()->with('pop_error', 'Security Policy: Only School Owner or Platform Super Admin is authorized to delete notices.');
        }

        $notice = Notice::findOrFail($id);
        $notice->delete();

        return back()->with('flash_success', 'Notice removed successfully.');
    }
}
