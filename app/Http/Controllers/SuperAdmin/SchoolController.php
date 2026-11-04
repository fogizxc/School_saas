<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SchoolController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('teamSA'); // Only platform super admin
    }

    /**
     * Display a listing of all schools on the platform.
     */
    public function index()
    {
        $schools = School::withCount(['users', 'student_records', 'my_classes'])->latest()->get();
        $activeSchoolId = TenantContext::getSchoolId();

        return view('pages.super_admin.schools.index', compact('schools', 'activeSchoolId'));
    }

    /**
     * Show form to create a new school.
     */
    public function create()
    {
        return view('pages.super_admin.schools.create');
    }

    /**
     * Store a new school in database.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:schools,code',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'subscription_plan' => 'required|in:starter,standard,premium,enterprise',
            'subscription_months' => 'required|integer|min:1|max:60',
        ]);

        $slug = Str::slug($request->name);
        $originalSlug = $slug;
        $counter = 1;
        while (School::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }

        $code = $request->code ?: 'LUM-' . strtoupper(Str::random(4));

        $school = School::create([
            'name' => $request->name,
            'slug' => $slug,
            'code' => $code,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'postal_code' => $request->postal_code,
            'status' => 'active',
            'subscription_plan' => $request->subscription_plan,
            'subscription_status' => 'active',
            'subscription_expires_at' => now()->addMonths((int) $request->subscription_months),
            'current_session' => $request->current_session ?: '2026-2027',
        ]);

        return redirect()->route('super_admin.schools.index')->with('flash_success', "School '{$school->name}' created successfully.");
    }

    /**
     * Show edit form for a school.
     */
    public function edit(School $school)
    {
        return view('pages.super_admin.schools.edit', compact('school'));
    }

    /**
     * Update school details and subscription status.
     */
    public function update(Request $request, School $school)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'status' => 'required|in:active,suspended,trial,inactive',
            'subscription_plan' => 'required|in:starter,standard,premium,enterprise',
            'subscription_status' => 'required|in:active,trial,past_due,canceled',
        ]);

        $school->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'status' => $request->status,
            'subscription_plan' => $request->subscription_plan,
            'subscription_status' => $request->subscription_status,
            'current_session' => $request->current_session ?: $school->current_session,
        ]);

        return redirect()->route('super_admin.schools.index')->with('flash_success', "School '{$school->name}' updated successfully.");
    }

    /**
     * Switch Super Admin context into a specific school.
     */
    public function switchSchool($id)
    {
        $school = School::findOrFail($id);
        TenantContext::setSchool($school->id);

        return redirect()->route('dashboard')->with('flash_success', "Switched into school context: '{$school->name}'. All views are now scoped to this school.");
    }

    /**
     * Exit school context and return to platform overview.
     */
    public function exitSchoolSwitch()
    {
        TenantContext::clearOverride();

        return redirect()->route('super_admin.schools.index')->with('flash_success', 'Exited school context. Operating at Platform Super Admin level.');
    }
}
