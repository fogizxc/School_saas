<?php

namespace App\Http\Controllers;

use App\Helpers\Qs;
use App\Models\Notice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoticeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function canManageNotices(): bool
    {
        return Qs::userIsSuperAdmin() || Qs::userIsTeamSA() || Qs::userIsAdmin() || Qs::userIsAccountant();
    }

    protected function validateNotice(Request $request, bool $includeActive = false): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'event_date' => 'nullable|date',
            'audience' => 'required|in:all,students,parents,staff',
            'priority' => 'required|in:normal,high,urgent',
        ];
        if ($includeActive) {
            $rules['is_active'] = 'nullable|boolean';
        }

        return $request->validate($rules);
    }

    /**
     * Display notices and calendar events for the active school.
     */
    public function index(Request $request)
    {
        $canManageAll = $this->canManageNotices();
        $allowedAudiences = $this->allowedAudiencesForCurrentUser();

        $query = Notice::with('creator')->orderBy('created_at', 'desc');
        if (!$canManageAll) {
            $query->where('is_active', true)->whereIn('audience', $allowedAudiences);
        }

        if ($request->filled('audience') && in_array($request->audience, ['all', 'students', 'parents', 'staff'])) {
            if ($canManageAll || in_array($request->audience, $allowedAudiences)) {
                $query->where('audience', $request->audience);
            }
        }

        $notices = $query->paginate(15)->withQueryString();

        $eventsQuery = Notice::whereNotNull('event_date')
            ->where('is_active', true)
            ->where('event_date', '>=', now()->toDateString())
            ->orderBy('event_date', 'asc');
        if (!$canManageAll) {
            $eventsQuery->whereIn('audience', $allowedAudiences);
        }
        $upcomingEvents = $eventsQuery->take(5)->get();

        return view('pages.notices.index', compact('notices', 'upcomingEvents', 'canManageAll', 'allowedAudiences'));
    }

    protected function allowedAudiencesForCurrentUser(): array
    {
        if (Qs::userIsStudent()) {
            return ['all', 'students'];
        }
        if (Qs::userIsParent()) {
            return ['all', 'parents'];
        }
        return ['all', 'staff'];
    }

    /**
     * Store a newly created notice in storage.
     */
    public function store(Request $request)
    {
        if (!$this->canManageNotices()) {
            return back()->with('pop_error', 'Unauthorized to publish school notices.');
        }

        $validated = $this->validateNotice($request);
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
        if (!$this->canManageNotices()) {
            return back()->with('pop_error', 'Unauthorized to modify school notices.');
        }

        $notice = Notice::findOrFail($id);
        $validated = $this->validateNotice($request, true);
        $validated['is_active'] = $request->boolean('is_active');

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
