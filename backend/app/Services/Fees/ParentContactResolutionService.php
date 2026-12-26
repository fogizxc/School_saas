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

    private function contactResult(
        string $status,
        string $routedTo,
        string $recipientName,
        ?string $phone = null,
        ?string $rawPhone = null,
        bool $sharedContact = false,
        ?string $exceptionReason = null
    ): array {
        return [
            'status'           => $status,
            'routed_to'        => $routedTo,
            'recipient_name'   => $recipientName,
            'phone'            => $phone,
            'raw_phone'        => $rawPhone,
            'shared_contact'   => $sharedContact,
            'exception_reason' => $exceptionReason,
        ];
    }

    /**
     * Resolves the primary contact for a student following the Father-First priority rule:
     * 1. Father's registered mobile number
     * 2. Mother's registered mobile number (only if Father is unavailable/invalid)
     * 3. Flagged as Missing Parent Contact exception
     */
    public function resolveContact(StudentRecord $student): array
    {
        if (!empty($student->whatsapp_opt_out) ||
            !empty($student->my_parent?->whatsapp_opt_out) ||
            !empty($student->user?->whatsapp_opt_out)) {
            return $this->contactResult(
                'opted_out',
                'none',
                'Opted Out Parent',
                exceptionReason: 'Parent/Guardian has actively opted out of automated WhatsApp communications.'
            );
        }

        // Priority 1: Father contact (student record first, then linked primary guardian).
        $rawFatherPhone = $student->father_phone;
        $sanitizedFatherPhone = $this->sanitizePhone($rawFatherPhone);
        $fatherName = $student->father_name;

        if ($sanitizedFatherPhone === null && $student->my_parent) {
            $parent = $student->my_parent;
            $rawFatherPhone = $parent->phone ?: $parent->phone2;
            $sanitizedFatherPhone = $this->sanitizePhone($rawFatherPhone);
            $fatherName = $fatherName ?: $parent->name;
        }

        // Pre-resolve Mother contact so shared-contact warnings are surfaced even when Father wins.
        $rawMotherPhone = $student->mother_phone;
        $sanitizedMotherPhone = $this->sanitizePhone($rawMotherPhone);
        $motherName = $student->mother_name;

        if ($sanitizedMotherPhone === null && !empty($student->guardian2_phone)) {
            $rel = strtolower(trim((string) $student->guardian2_relation));
            if ($rel === '' || str_contains($rel, 'mother') || str_contains($rel, 'mom') || str_contains($rel, 'parent')) {
                $rawMotherPhone = $student->guardian2_phone;
                $sanitizedMotherPhone = $this->sanitizePhone($rawMotherPhone);
                $motherName = $motherName ?: ($student->guardian2_name ?: 'Mother');
            }
        }

        if ($sanitizedFatherPhone !== null) {
            return $this->contactResult(
                'valid',
                'father',
                $fatherName ?: 'Father / Guardian',
                $sanitizedFatherPhone,
                $rawFatherPhone,
                $sanitizedMotherPhone !== null && $sanitizedFatherPhone === $sanitizedMotherPhone
            );
        }

        if ($sanitizedMotherPhone !== null) {
            return $this->contactResult(
                'valid',
                'mother',
                $motherName ?: 'Mother',
                $sanitizedMotherPhone,
                $rawMotherPhone
            );
        }

        return $this->contactResult(
            'missing',
            'none',
            'No Parent Contact',
            exceptionReason: 'Neither Father nor Mother has a valid international mobile phone number on file matching ITU-T E.164 and telecom numbering rules.'
        );
    }

    /**
     * Clean and normalize phone numbers to strict ITU-T E.164 format.
     */
    public function sanitizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $cleaned = preg_replace('/[^\d+]/', '', trim($phone));
        if (empty($cleaned)) {
            return null;
        }

        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+' . substr($cleaned, 2);
        }

        if (str_starts_with($cleaned, '+')) {
            return $this->isValidPhone($cleaned) ? $cleaned : null;
        }

        if (strlen($cleaned) === 11 && str_starts_with($cleaned, '0')) {
            $cleaned = substr($cleaned, 1);
        }

        if (strlen($cleaned) === 12 && str_starts_with($cleaned, '91')) {
            $national = substr($cleaned, 2);
            return $this->isValidIndianMobile($national) ? '+91' . $national : null;
        }

        if (strlen($cleaned) === 10) {
            return $this->isValidIndianMobile($cleaned) ? '+91' . $cleaned : null;
        }

        return null;
    }

    /**
     * Check if a phone string is a valid ITU-T E.164 mobile number.
     */
    public function isValidPhone(?string $phone): bool
    {
        if (empty($phone) || !str_starts_with($phone, '+')) {
            return false;
        }

        $digits = substr($phone, 1);
        if (strlen($digits) < 8 || strlen($digits) > 15 || $this->isAllSameDigits($digits) || $digits === '1234567890') {
            return false;
        }

        $countryCode = $this->extractCountryCode($digits);
        if (!$countryCode) {
            return false;
        }

        return $this->isValidNationalNumber($countryCode, substr($digits, strlen($countryCode)));
    }

    /**
     * Extracts valid ITU-T Country Calling Code from digits.
     */
    protected function extractCountryCode(string $digits): ?string
    {
        foreach ([3, 2, 1] as $len) {
            if (strlen($digits) >= $len) {
                $candidate = substr($digits, 0, $len);
                if (in_array($candidate, self::VALID_ITU_COUNTRY_CODES, true)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Validates national number length and numbering structure for specific countries.
     */
    protected function isValidNationalNumber(string $countryCode, string $national): bool
    {
        $len = strlen($national);

        return match ($countryCode) {
            '91' => $this->isValidIndianMobile($national),
            '1' => $len === 10 && preg_match('/^[2-9]\d{2}[2-9]\d{6}$/', $national) === 1,
            '44' => ($len === 9 || $len === 10) && !$this->isAllSameDigits($national),
            '61', '971' => $len === 9 && !$this->isAllSameDigits($national),
            default => ($len >= 5 && $len <= 14) && !$this->isAllSameDigits($national),
        };
    }

    /**
     * TRAI/DoT National Numbering Plan: Indian mobile numbers must be 10 digits starting with 6, 7, 8, or 9.
     */
    protected function isValidIndianMobile(string $tenDigits): bool
    {
        return preg_match('/^[6-9]\d{9}$/', $tenDigits) === 1 && !$this->isAllSameDigits($tenDigits);
    }

    /**
     * Rejects dummy repeated numbers like 0000000000, 1111111111, 9999999999.
     */
    protected function isAllSameDigits(string $digits): bool
    {
        return preg_match('/^(\d)\1+$/', $digits) === 1;
    }
}
