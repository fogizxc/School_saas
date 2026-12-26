<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PwnedPasswordService
{
    /**
     * Check if a password has appeared in a data breach using the HaveIBeenPwned k-Anonymity API.
     *
     * Privacy Guarantees:
     * - The plaintext password is never transmitted across the network.
     * - Only the first 5 characters of the SHA-1 hash are sent to the remote API.
     * - Suffix matching is performed locally.
     * - Passwords and hashes are never written to log files.
     * - Fail-safe availability: If HIBP API times out or is unreachable, the check fails open
     *   with a warning to prevent denial-of-service on legitimate users.
     *
     * @param string $password
     * @param int $timeoutSeconds
     * @return array ['pwned' => bool, 'count' => int, 'status' => 'checked'|'service_unavailable']
     */
    public static function check(string $password, int $timeoutSeconds = 2): array
    {
        if (empty($password)) {
            return ['pwned' => false, 'count' => 0, 'status' => 'checked'];
        }

        $sha1 = strtoupper(sha1($password));
        $prefix = substr($sha1, 0, 5);
        $suffix = substr($sha1, 5);

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Lumora-School-SaaS-Security-Sentinel',
                'Add-Padding' => 'true', // Enhances privacy against response length side-channel attacks
            ])->timeout($timeoutSeconds)->get("https://api.pwnedpasswords.com/range/{$prefix}");

            if (!$response->successful()) {
                Log::warning("HIBP k-anonymity range check returned non-200 status: {$response->status()}");
                if (!config('auth.hibp_fail_open', true)) {
                    return ['pwned' => true, 'count' => 0, 'status' => 'service_unavailable'];
                }
                return ['pwned' => false, 'count' => 0, 'status' => 'service_unavailable'];
            }

            $lines = explode("\r\n", $response->body());
            foreach ($lines as $line) {
                if (empty($line)) {
                    continue;
                }
                $parts = explode(':', trim($line));
                if (count($parts) === 2) {
                    $entrySuffix = strtoupper($parts[0]);
                    $count = (int) $parts[1];

                    if ($entrySuffix === $suffix) {
                        return [
                            'pwned' => true,
                            'count' => $count,
                            'status' => 'checked'
                        ];
                    }
                }
            }

            return ['pwned' => false, 'count' => 0, 'status' => 'checked'];
        } catch (\Throwable $e) {
            Log::warning("HIBP k-anonymity service check failed or timed out: " . $e->getMessage());
            if (!config('auth.hibp_fail_open', true)) {
                return ['pwned' => true, 'count' => 0, 'status' => 'service_unavailable'];
            }
            return ['pwned' => false, 'count' => 0, 'status' => 'service_unavailable'];
        }
    }
}
