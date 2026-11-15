<?php

namespace App\Rules;

use App\Services\PwnedPasswordService;
use App\Services\SecurityAlertService;
use Illuminate\Contracts\Validation\Rule;

class UnpwnedPassword implements Rule
{
    protected int $threshold;
    protected int $breachCount = 0;
    protected bool $serviceUnavailable = false;

    /**
     * Create a new rule instance.
     *
     * @param int $threshold Maximum number of allowed breaches before rejection (default 0 = reject if seen at all)
     */
    public function __construct(int $threshold = 0)
    {
        $this->threshold = $threshold;
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        if (empty($value) || !is_string($value)) {
            return true;
        }

        $result = PwnedPasswordService::check($value);

        if ($result['status'] === 'service_unavailable') {
            $this->serviceUnavailable = true;
            $failOpen = config('auth.hibp_fail_open', env('HIBP_FAIL_OPEN', true));

            SecurityAlertService::log(
                'HIBP_SERVICE_UNAVAILABLE',
                "HIBP k-anonymity service check unavailable. Fail-open policy: " . ($failOpen ? 'ALLOWED' : 'BLOCKED'),
                SecurityAlertService::SEVERITY_LOW,
                ['fail_open' => $failOpen]
            );

            return (bool) $failOpen;
        }

        if ($result['pwned'] && $result['count'] > $this->threshold) {
            $this->breachCount = $result['count'];
            return false;
        }

        return true;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        if ($this->serviceUnavailable) {
            return 'The password security breach verification service is currently unavailable. Please try again shortly.';
        }

        return "This password has appeared in a known data breach (seen {$this->breachCount} times). In accordance with OWASP ASVS and NIST 800-63B guidelines, please choose a different, uncompromised password.";
    }
}
