<?php

namespace App\Providers;

use App\Models\ApiDeviceToken;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        'App\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Auth::viaRequest('device-token', function (Request $request) {
            $token = $request->bearerToken() ?: ($request->isMethod('GET') ? null : $request->post('api_token'));
            if (!$token || !is_string($token)) {
                return null;
            }

            $tokenHash = hash('sha256', $token);
            $deviceToken = ApiDeviceToken::where('token_hash', $tokenHash)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->first();

            if ($deviceToken) {
                $user = User::withoutGlobalScopes()->find($deviceToken->user_id);
                if (!$user || in_array($user->status ?? 'active', ['inactive', 'suspended'], true)) {
                    return null;
                }
                if (!$deviceToken->last_used_at || $deviceToken->last_used_at->lt(now()->subMinutes(5))) {
                    $deviceToken->forceFill(['last_used_at' => now()])->save();
                }
                return $user;
            }

            // Legacy token lookup: hashed tokens match via SHA-256 digest; legacy raw tokens never allow passing raw 64-hex digests
            $isHex64 = (bool) preg_match('/^[a-f0-9]{64}$/i', $token);
            $user = User::withoutGlobalScopes()
                ->where(function ($q) use ($token, $tokenHash, $isHex64) {
                    $q->where('api_token', $tokenHash);
                    if (!$isHex64) {
                        $q->orWhere('api_token', $token);
                    }
                })
                ->first();

            if (!$user || in_array($user->status ?? 'active', ['inactive', 'suspended'], true)) {
                return null;
            }

            if ($user->api_token === $token && preg_match('/^[a-f0-9]{64}$/i', (string) $user->api_token)) {
                return null;
            }

            return $user;
        });
    }
}
