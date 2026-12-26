<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PushSubscriptionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'endpoint'    => 'required|url|max:1000',
            'keys.p256dh' => 'nullable|string|max:500',
            'keys.auth'   => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $endpoint = trim($validated['endpoint']);
        $hash = hash('sha256', $endpoint);

        $sub = PushSubscription::updateOrCreate(
            ['user_id' => $user->id, 'endpoint_hash' => $hash],
            [
                'school_id'  => TenantContext::getSchoolId() ?: $user->school_id,
                'endpoint'   => $endpoint,
                'p256dh'     => $request->input('keys.p256dh'),
                'auth'       => $request->input('keys.auth'),
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
            ]
        );

        return response()->json(['ok' => true, 'id' => $sub->id]);
    }

    public function destroy(Request $request)
    {
        $request->validate(['endpoint' => 'required|url|max:1000']);

        $hash = hash('sha256', trim($request->input('endpoint')));
        PushSubscription::where('user_id', Auth::id())
            ->where('endpoint_hash', $hash)
            ->delete();

        return response()->json(['ok' => true]);
    }
}
