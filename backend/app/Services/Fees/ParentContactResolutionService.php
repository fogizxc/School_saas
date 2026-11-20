<?php

namespace App\Services\Fees;

use App\Models\StudentRecord;

/**
 * ParentContactResolutionService
 *
 * Implements Father-First parent contact resolution with ITU-T E.164 phone normalization,
 * TRAI/DoT Indian numbering plan validation, anti-dummy checks, and opt-out suppression.
 *
 * IMPORTANT GOVERNANCE & ARCHITECTURAL DISCLAIMER:
 * Syntactic E.164 format validity and national numbering compliance do NOT prove recipient identity,
 * active SIM card ownership, active WhatsApp Business Account registration, or carrier delivery.
 * Real carrier delivery is determined exclusively via downstream Meta Cloud API webhook delivery receipts
 * ('accepted' -> 'delivered' -> 'read') as tracked in WhatsAppNotification.
 */
class ParentContactResolutionService
{
    /**
     * Active ITU-T E.164 Country Calling Codes registry.
     * Prevents invalid/unassigned country codes like +999, +000, +422, +28, etc.
     */
    protected const VALID_ITU_COUNTRY_CODES = [
        // 1-digit codes
        '1', '7',
        // 2-digit codes
        '20', '27', '30', '31', '32', '33', '34', '36', '39', '40', '41', '43', '44', '45', '46', '47',
        '48', '49', '51', '52', '53', '54', '55', '56', '57', '58', '60', '61', '62', '63', '64', '65',
        '66', '81', '82', '84', '86', '90', '91', '92', '93', '94', '95', '98',
        // 3-digit codes (selected international)
        '211', '212', '213', '216', '218', '220', '221', '222', '223', '224', '225', '226', '227', '228',
        '229', '230', '231', '232', '233', '234', '235', '236', '237', '238', '239', '240', '241', '242',
        '243', '244', '245', '246', '247', '248', '249', '250', '251', '252', '253', '254', '255', '256',
        '257', '258', '260', '261', '262', '263', '264', '265', '266', '267', '268', '269', '290', '291',
        '297', '298', '299', '350', '351', '352', '353', '354', '355', '356', '357', '358', '359', '370',
        '371', '372', '373', '374', '375', '376', '377', '378', '379', '380', '381', '382', '383', '385',
        '386', '387', '389', '420', '421', '423', '500', '501', '502', '503', '504', '505', '506', '507',
        '508', '509', '590', '591', '592', '593', '594', '595', '596', '597', '598', '599', '670', '672',
        '673', '674', '675', '676', '677', '678', '679', '680', '681', '682', '683', '685', '686', '687',
        '688', '689', '690', '691', '692', '850', '852', '853', '855', '856', '880', '886', '960', '961',
        '962', '963', '964', '965', '966', '967', '968', '970', '971', '972', '973', '974', '975', '976',
        '977', '992', '993', '994', '995', '996', '998',
    ];

    /**
     * Resolves the primary contact for a student following the Father-First priority rule:
     * 1. Father's registered mobile number
     * 2. Mother's registered mobile number (only if Father is unavailable/invalid)
     * 3. Flagged as Missing Parent Contact exception
     *
     * @param StudentRecord $student
     * @return array
     */
    public function resolveContact(StudentRecord $student): array
    {
        // 0. Check Opt-Out Status across student record and parent account
        if (!empty($student->whatsapp_opt_out) ||
            !empty($student->my_parent?->whatsapp_opt_out) ||
            !empty($student->user?->whatsapp_opt_out)) {
            return [
                'status'           => 'opted_out',
                'routed_to'        => 'none',
                'recipient_name'   => 'Opted Out Parent',
                'phone'            => null,
                'raw_phone'        => null,
                'shared_contact'   => false,
                'exception_reason' => 'Parent/Guardian has actively opted out of automated WhatsApp communications.',
            ];
        }

        // 1. Priority 1: Father Contact Resolution
        $rawFatherPhone = $student->father_phone;
        $sanitizedFatherPhone = $this->sanitizePhone($rawFatherPhone);
        $fatherName = $student->father_name;

        // If father_phone is not directly on student record, fallback to primary parent (my_parent)
        if (!$this->isValidPhone($sanitizedFatherPhone) && $student->my_parent) {
            $parent = $student->my_parent;
            $rawFatherPhone = $parent->phone ?: $parent->phone2;
            $sanitizedFatherPhone = $this->sanitizePhone($rawFatherPhone);
            $fatherName = $fatherName ?: $parent->name;
        }

        // Check Mother Contact in advance to detect shared contacts
        $rawMotherPhone = $student->mother_phone;
        $sanitizedMotherPhone = $this->sanitizePhone($rawMotherPhone);
        $motherName = $student->mother_name;

        // Also check guardian2 if marked as mother or secondary contact
        if (!$this->isValidPhone($sanitizedMotherPhone) && !empty($student->guardian2_phone)) {
            $rel = strtolower(trim((string) $student->guardian2_relation));
            if (empty($rel) || str_contains($rel, 'mother') || str_contains($rel, 'mom') || str_contains($rel, 'parent')) {
                $rawMotherPhone = $student->guardian2_phone;
                $sanitizedMotherPhone = $this->sanitizePhone($rawMotherPhone);
                $motherName = $motherName ?: ($student->guardian2_name ?: 'Mother');
            }
        }

        $isSharedContact = ($sanitizedFatherPhone && $sanitizedMotherPhone && $sanitizedFatherPhone === $sanitizedMotherPhone);

        if ($this->isValidPhone($sanitizedFatherPhone)) {
            return [
                'status'           => 'valid',
                'routed_to'        => 'father',
                'recipient_name'   => $fatherName ?: 'Father / Guardian',
                'phone'            => $sanitizedFatherPhone,
                'raw_phone'        => $rawFatherPhone,
                'shared_contact'   => $isSharedContact,
                'exception_reason' => null,
            ];
        }

        // 2. Priority 2: Fallback to Mother Contact (only if father unavailable or invalid)
        if ($this->isValidPhone($sanitizedMotherPhone)) {
            return [
                'status'           => 'valid',
                'routed_to'        => 'mother',
                'recipient_name'   => $motherName ?: 'Mother',
                'phone'            => $sanitizedMotherPhone,
                'raw_phone'        => $rawMotherPhone,
                'shared_contact'   => false,
                'exception_reason' => null,
            ];
        }

        // 3. Priority 3: Missing Parent Contact Exception
        return [
            'status'           => 'missing',
            'routed_to'        => 'none',
            'recipient_name'   => 'No Parent Contact',
            'phone'            => null,
            'raw_phone'        => null,
            'shared_contact'   => false,
            'exception_reason' => 'Neither Father nor Mother has a valid international mobile phone number on file matching ITU-T E.164 and telecom numbering rules.',
        ];
    }

    /**
     * Clean and normalize phone numbers to strict ITU-T E.164 format.
     */
    public function sanitizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Strip whitespace, dashes, dots, brackets
        $cleaned = preg_replace('/[^\d+]/', '', trim($phone));
        if (empty($cleaned)) {
            return null;
        }

        // Handle leading 00 international prefix (e.g. 0091... -> +91...)
        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+' . substr($cleaned, 2);
        }

        // Explicit E.164 with '+'
        if (str_starts_with($cleaned, '+')) {
            $digits = substr($cleaned, 1);
            if ($this->isAllSameDigits($digits)) {
                return null;
            }

            // Length must be between 8 and 15 digits
            if (strlen($digits) < 8 || strlen($digits) > 15) {
                return null;
            }

            // Must have a valid assigned ITU-T Country Calling Code
            $countryCode = $this->extractCountryCode($digits);
            if (!$countryCode) {
                return null;
            }

            // Country-specific national length & numbering rules
            $nationalNumber = substr($digits, strlen($countryCode));
            if (!$this->isValidNationalNumber($countryCode, $nationalNumber)) {
                return null;
            }

            return '+' . $digits;
        }

        // 11 digits starting with 0 (domestic Indian trunk prefix, e.g. 09876543210 -> 9876543210)
        if (strlen($cleaned) === 11 && str_starts_with($cleaned, '0')) {
            $cleaned = substr($cleaned, 1);
        }

        // 12 digits starting with 91 (e.g. 919876543210 -> +919876543210)
        if (strlen($cleaned) === 12 && str_starts_with($cleaned, '91')) {
            $national = substr($cleaned, 2);
            if ($this->isValidIndianMobile($national)) {
                return '+91' . $national;
            }
            return null;
        }

        // 10 digits standard mobile (domestic context -> assumed India +91)
        if (strlen($cleaned) === 10) {
            if ($this->isValidIndianMobile($cleaned)) {
                return '+91' . $cleaned;
            }
            // If it is 10 digits but does NOT start with 6-9, it lacks valid country context or is invalid
            return null;
        }

        // Numbers shorter than 10 digits without '+' lack required country context
        return null;
    }

    /**
     * Check if a phone string is a valid ITU-T E.164 mobile number.
     */
    public function isValidPhone(?string $phone): bool
    {
        if (empty($phone)) {
            return false;
        }

        if (!str_starts_with($phone, '+')) {
            return false;
        }

        $digits = substr($phone, 1);
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            return false;
        }

        if ($this->isAllSameDigits($digits) || $digits === '1234567890') {
            return false;
        }

        $countryCode = $this->extractCountryCode($digits);
        if (!$countryCode) {
            return false;
        }

        $nationalNumber = substr($digits, strlen($countryCode));
        return $this->isValidNationalNumber($countryCode, $nationalNumber);
    }

    /**
     * Extracts valid ITU-T Country Calling Code from digits.
     */
    protected function extractCountryCode(string $digits): ?string
    {
        // Check 3-digit country code
        if (strlen($digits) >= 3) {
            $c3 = substr($digits, 0, 3);
            if (in_array($c3, self::VALID_ITU_COUNTRY_CODES, true)) {
                return $c3;
            }
        }

        // Check 2-digit country code
        if (strlen($digits) >= 2) {
            $c2 = substr($digits, 0, 2);
            if (in_array($c2, self::VALID_ITU_COUNTRY_CODES, true)) {
                return $c2;
            }
        }

        // Check 1-digit country code (1 or 7)
        $c1 = substr($digits, 0, 1);
        if (in_array($c1, self::VALID_ITU_COUNTRY_CODES, true)) {
            return $c1;
        }

        return null;
    }

    /**
     * Validates national number length and numbering structure for specific countries.
     */
    protected function isValidNationalNumber(string $countryCode, string $national): bool
    {
        $len = strlen($national);

        switch ($countryCode) {
            case '91': // India: exactly 10 digits starting with [6-9]
                return $this->isValidIndianMobile($national);

            case '1': // NANP (US/Canada): exactly 10 digits, area code [2-9]xx and central office [2-9]xx
                return ($len === 10) && preg_match('/^[2-9]\d{2}[2-9]\d{6}$/', $national) === 1;

            case '44': // UK: 9 or 10 digits
                return ($len >= 9 && $len <= 10) && !$this->isAllSameDigits($national);

            case '61': // Australia: 9 digits
                return ($len === 9) && !$this->isAllSameDigits($national);

            case '971': // UAE: 9 digits
                return ($len === 9) && !$this->isAllSameDigits($national);

            default:
                // General ITU-T E.164: national number must be between 5 and 14 digits
                return ($len >= 5 && $len <= 14) && !$this->isAllSameDigits($national);
        }
    }

    /**
     * TRAI/DoT National Numbering Plan: Indian mobile numbers must be 10 digits starting with 6, 7, 8, or 9.
     */
    protected function isValidIndianMobile(string $tenDigits): bool
    {
        if (strlen($tenDigits) !== 10) {
            return false;
        }

        if ($this->isAllSameDigits($tenDigits) || $tenDigits === '1234567890') {
            return false;
        }

        return preg_match('/^[6-9]\d{9}$/', $tenDigits) === 1;
    }

    /**
     * Rejects dummy repeated numbers like 0000000000, 1111111111, 9999999999.
     */
    protected function isAllSameDigits(string $digits): bool
    {
        return preg_match('/^(\d)\1+$/', $digits) === 1;
    }
}
