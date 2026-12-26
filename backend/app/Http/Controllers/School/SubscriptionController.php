<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\SubscriptionService;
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

    protected function resolveSchool(): ?School
    {
        $school = TenantContext::getSchool();
        $user = Auth::user();
        if (!$school && $user?->school_id) {
            return School::find($user->school_id);
        }

        return $school;
    }

    /**
     * Show the subscription management portal for School Admin.
     */
    public function index(SubscriptionService $subscriptionService)
    {
        $school = $this->resolveSchool();
        if (!$school) {
            return redirect()->route('dashboard')->with('flash_danger', 'No school tenant associated with your account.');
        }

        $catalog = $subscriptionService->getPlanCatalog();
        $planSpecs = [
            'starter'    => [2499, 599, false],
            'growth'     => [4999, 999, true],
            'premium'    => [6699, 1499, false],
            'mega'       => [8999, 2499, false],
            'enterprise' => [16999, null, false],
        ];

        $plans = [];
        foreach ($planSpecs as $key => [$defaultPrice, $defaultCap, $popular]) {
            $price = $catalog[$key]['price'] ?? $defaultPrice;
            $plans[$key] = [
                'name'          => ucfirst($key),
                'price_monthly' => $price,
                'price_annual'  => (int) round($price * 12 * 0.80),
                'student_limit' => $defaultCap !== null
                    ? 'Up to ' . number_format($catalog[$key]['capacity'] ?? $defaultCap) . ' Students'
                    : '5,000+ / Unlimited Students',
                'features'      => $catalog[$key]['features'] ?? [],
                'popular'       => $popular,
            ];
        }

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
            'plan' => 'required|in:starter,standard,growth,premium,mega,ultimate,enterprise',
            'billing_cycle' => 'required|in:monthly,annual',
        ]);

        $school = $this->resolveSchool();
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
