<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TwoFactorAuthService
{
    private static $base32Chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /**
     * Generate a cryptographically secure 16-character Base32 secret for TOTP.
     */
    public static function generateSecret(int $length = 16): string
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::$base32Chars[random_int(0, 31)];
        }
        return $secret;
    }

    /**
     * Generate an otpauth:// URI for QR code integration.
     */
    public static function getQrCodeUri(string $companyName, string $accountName, string $secret): string
    {
        $issuer = rawurlencode($companyName);
        $account = rawurlencode($accountName);
        return "otpauth://totp/{$issuer}:{$account}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";
    }

    /**
     * Calculate the 6-digit TOTP code for a given timestamp and secret.
     */
    public static function calculateTotp(string $secret, ?int $timestamp = null): string
    {
        $timestamp = $timestamp ?? time();
        $timeSlice = floor($timestamp / 30);
        $timePack = pack('N*', 0) . pack('N*', $timeSlice);

        $secretBinary = self::base32Decode($secret);
        $hash = hash_hmac('sha1', $timePack, $secretBinary, true);

        $offset = ord(substr($hash, -1)) & 0x0F;
        $hashPart = substr($hash, $offset, 4);

        $value = unpack('N', $hashPart)[1];
        $value = $value & 0x7FFFFFFF;

        $modulo = pow(10, 6);
        return str_pad((string) ($value % $modulo), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a submitted TOTP code with time-drift window and replay protection.
     *
     * @param string $secret
     * @param string $code
     * @param int|string|null $userId
     * @param int $window Window of 30-second steps to check (+-1 step = 90s total window)
     * @return bool
     */
    public static function verifyCode(string $secret, string $code, $userId = null, int $window = 1): bool
    {
        $code = trim($code);
        if (strlen($code) !== 6 || !ctype_digit($code)) {
            return false;
        }

        // Replay protection: if code was already used for this user in recent window, reject immediately
        if ($userId) {
            $cacheKey = "mfa_used_{$userId}_{$code}";
            if (Cache::has($cacheKey)) {
                return false;
            }
        }

        $currentTime = time();
        for ($i = -$window; $i <= $window; $i++) {
            $calculated = self::calculateTotp($secret, $currentTime + ($i * 30));
            if (hash_equals($calculated, $code)) {
                if ($userId) {
                    Cache::put("mfa_used_{$userId}_{$code}", true, 120); // 2 minutes replay block
                }
                return true;
            }
        }

        return false;
    }

    /**
     * Generate a set of cryptographically secure one-time recovery codes.
     * Returns ['plaintext' => [...], 'hashed' => [...]]
     */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        $plaintext = [];
        $hashed = [];

        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(Str::random(5) . '-' . Str::random(5));
            $plaintext[] = $code;
            $hashed[] = Hash::make($code);
        }

        return [
            'plaintext' => $plaintext,
            'hashed' => $hashed,
        ];
    }

    /**
     * Verify and consume a recovery code from hashed storage.
     *
     * @param string $code
     * @param array $hashedCodes
     * @return array ['valid' => bool, 'remaining_hashed' => array]
     */
    public static function verifyAndConsumeRecoveryCode(string $code, array $hashedCodes): array
    {
        $code = strtoupper(trim($code));
        foreach ($hashedCodes as $index => $hashed) {
            if (Hash::check($code, $hashed)) {
                unset($hashedCodes[$index]);
                return [
                    'valid' => true,
                    'remaining_hashed' => array_values($hashedCodes)
                ];
            }
        }

        return [
            'valid' => false,
            'remaining_hashed' => $hashedCodes
        ];
    }

    /**
     * Base32 decoding implementation for RFC 4648 Base32 alphabet.
     */
    private static function base32Decode(string $b32): string
    {
        $b32 = strtoupper($b32);
        $buffer = 0;
        $length = 0;
        $binary = '';

        for ($i = 0; $i < strlen($b32); $i++) {
            $char = $b32[$i];
            $val = strpos(self::$base32Chars, $char);
            if ($val === false) {
                continue;
            }

            $buffer = ($buffer << 5) | $val;
            $length += 5;

            if ($length >= 8) {
                $length -= 8;
                $binary .= chr(($buffer >> $length) & 0xFF);
            }
        }

        return $binary;
    }
}
