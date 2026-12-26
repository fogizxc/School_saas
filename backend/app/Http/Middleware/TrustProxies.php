<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Http\Middleware\TrustProxies as Middleware;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application (empty/null by default to prevent header spoofing).
     * Configure TRUSTED_PROXIES env (comma-separated IPs/CIDRs or '*' behind verified LB).
     *
     * @var array|string|null
     */
    protected $proxies = null;

    public function __construct()
    {
        $configured = config('app.trusted_proxies');
        if (is_string($configured) && trim($configured) !== '') {
            $trimmed = trim($configured);
            $this->proxies = $trimmed === '*' ? '*' : array_map('trim', explode(',', $trimmed));
        }
    }

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}
