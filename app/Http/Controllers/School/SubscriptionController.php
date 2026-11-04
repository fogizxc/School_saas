<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubscriptionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('teamSA');
    }

    /**
     * Show the subscription management portal for School Admin.
     */
    public function index()
    {
        $user = Auth::user();

        // Resolve school
        $school = TenantContext::getSchool();
        if (!$school && $user->school_id) {
            $school = School::find($user->school_id);
        }

        if (!$school) {
            return redirect()->route('dashboard')->with('flash_danger', 'No school tenant associated with your account.');
        }

        // Subscription Plans Catalog
        $plans = [
            'starter' => [
                'name' => 'Starter',
                'price_monthly' => 1499,
                'price_annual' => 14990,
                'student_limit' => 'Up to 250 Students',
                'features' => [
                    'Student & Staff Records',
                    'Class & Section Scheduling',
                    'Basic Exam & Grade Management',
                    'Attendance Tracking',
                    'Standard Email Support',
                ],
                'popular' => false,
            ],
            'standard' => [
                'name' => 'Standard',
                'price_monthly' => 2999,
                'price_annual' => 29990,
                'student_limit' => 'Up to 750 Students',
                'features' => [
                    'Everything in Starter',
                    'Fee Management & Receipts',
                    'Online Gateway Integration (Razorpay/Cashfree)',
                    'Student & Parent Mobile Portals',
                    '39-Field Bulk Excel & Photo ZIP Import',
                    'Priority Email & Chat Support',
                ],
                'popular' => true,
            ],
            'premium' => [
                'name' => 'Premium',
                'price_monthly' => 4999,
                'price_annual' => 49990,
                'student_limit' => 'Up to 2,000 Students',
                'features' => [
                    'Everything in Standard',
                    'Automated Fee Reminder & Notice Queues',
                    'WhatsApp Business Notification Support',
                    'Advanced Financial Reports & Analytics',
                    'Accountant Verification Workflows',
                    'Dedicated Account Manager',
                ],
                'popular' => false,
            ],
            'enterprise' => [
                'name' => 'Enterprise',
                'price_monthly' => 8999,
                'price_annual' => 89990,
                'student_limit' => 'Unlimited Students',
                'features' => [
                    'Everything in Premium',
                    'Multi-Campus Management',
                    'Custom Domain / Subdomain Setup',
                    'SLA Guarantee & 24/7 Priority Support',
                    'Custom Integration Assistance',
                ],
                'popular' => false,
            ],
        ];

        $studentCount = $school->student_records()->count();
        $daysRemaining = $school->daysLeftInSubscription();
        $isActive = $school->isSubscriptionActive();

        return view('pages.school.subscription', compact('school', 'plans', 'studentCount', 'daysRemaining', 'isActive'));
    }

    /**
     * Process subscription plan change or renewal.
     */
    public function updatePlan(Request $request)
    {
        $request->validate([
            'plan' => 'required|in:starter,standard,premium,enterprise',
            'billing_cycle' => 'required|in:monthly,annual',
        ]);

        $school = TenantContext::getSchool();
        if (!$school) {
            $user = Auth::user();
            if ($user->school_id) {
                $school = School::find($user->school_id);
            }
        }

        if (!$school) {
            return back()->with('flash_danger', 'School context could not be resolved.');
        }

        // Anti-Fraud SaaS Gate: Only Software Owner (Super Admin) can directly extend license dates without gateway payment
        if (Auth::user()->user_type !== 'super_admin') {
            return redirect()->route('school.subscription')->with('flash_warning', 'LICENSE REQUISITION SUBMITTED: Subscription upgrade to ' . ucfirst($request->plan) . ' (' . ucfirst($request->billing_cycle) . ') has been logged. Direct license extension requires Software Owner (Platform Super Admin) activation or online payment clearance.');
        }

        $durationMonths = ($request->billing_cycle === 'annual') ? 12 : 1;
        $currentExpiry = ($school->subscription_expires_at && $school->subscription_expires_at->isFuture())
            ? $school->subscription_expires_at
            : Carbon::now();

        $newExpiry = $currentExpiry->copy()->addMonths($durationMonths);

        $school->update([
            'subscription_plan' => $request->plan,
            'subscription_status' => 'active',
            'subscription_expires_at' => $newExpiry,
        ]);

        return redirect()->route('school.subscription')->with('flash_success', 'Subscription updated successfully to ' . ucfirst($request->plan) . ' plan. Valid until ' . $newExpiry->format('d M, Y') . '.');
    }
}
