<?php

namespace App\Services\Fees;

use App\Models\StudentRecord;

class ParentContactResolutionService
{
    /**
     * Resolves the primary contact for a student following the Father-First priority rule:
     * 1. Father's registered mobile number
     * 2. Mother's registered mobile number (only if Father is unavailable/invalid)
     * 3. Flagged as Missing Parent Contact exception
     *
     * @param StudentRecord $student
     * @return array [
     *   'status' => 'valid' | 'missing' | 'opted_out',
     *   'routed_to' => 'father' | 'mother' | 'none',
     *   'recipient_name' => string,
     *   'phone' => string|null,
     *   'raw_phone' => string|null,
     *   'exception_reason' => string|null,
     * ]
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

        if ($this->isValidPhone($sanitizedFatherPhone)) {
            return [
                'status' => 'valid',
                'routed_to' => 'father',
                'recipient_name' => $fatherName ?: 'Father / Guardian',
                'phone' => $sanitizedFatherPhone,
                'raw_phone' => $rawFatherPhone,
                'exception_reason' => null,
            ];
        }

        // 2. Priority 2: Fallback to Mother Contact (only if father unavailable or invalid)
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

        if ($this->isValidPhone($sanitizedMotherPhone)) {
            return [
                'status' => 'valid',
                'routed_to' => 'mother',
                'recipient_name' => $motherName ?: 'Mother',
                'phone' => $sanitizedMotherPhone,
                'raw_phone' => $rawMotherPhone,
                'exception_reason' => null,
            ];
        }

        // 3. Priority 3: Missing Parent Contact Exception
        return [
            'status' => 'missing',
            'routed_to' => 'none',
            'recipient_name' => 'No Parent Contact',
            'phone' => null,
            'raw_phone' => null,
            'exception_reason' => 'Neither Father nor Mother has a valid 10-15 digit mobile phone number on file.',
        ];
    }

    /**
     * Clean and normalize phone numbers to strict ITU-T E.164 format.
     * Examples:
     * - "9876543210" -> "+919876543210" (Indian standard mobile)
     * - "09876543210" -> "+919876543210"
     * - "919876543210" -> "+919876543210"
     * - "+91 98765-43210" -> "+919876543210"
     * - "+1 (415) 555-2671" -> "+14155552671" (US/International standard E.164)
     */
    public function sanitizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Remove whitespace, dashes, brackets, dots
        $cleaned = preg_replace('/[^\d+]/', '', trim($phone));
        if (empty($cleaned)) {
            return null;
        }

        // Check if starts with '+'
        if (str_starts_with($cleaned, '+')) {
            $digits = substr($cleaned, 1);
            if ($this->isAllSameDigits($digits)) {
                return null;
            }
            if (strlen($digits) >= 8 && strlen($digits) <= 15) {
                // If it is Indian code +91
                if (str_starts_with($digits, '91') && strlen($digits) === 12) {
                    $national = substr($digits, 2);
                    if ($this->isValidIndianMobilePrefix($national)) {
                        return '+' . $digits;
                    }
                    return null;
                }
                return '+' . $digits;
            }
            return null;
        }

        // Strip leading zeros
        if (str_starts_with($cleaned, '00')) {
            $cleaned = substr($cleaned, 2);
            return $this->sanitizePhone('+' . $cleaned);
        }

        // 11 digits starting with 0 (e.g. 09876543210 -> 9876543210)
        if (strlen($cleaned) === 11 && str_starts_with($cleaned, '0')) {
            $cleaned = substr($cleaned, 1);
        }

        // 12 digits starting with 91 (e.g. 919876543210)
        if (strlen($cleaned) === 12 && str_starts_with($cleaned, '91')) {
            $national = substr($cleaned, 2);
            if ($this->isValidIndianMobilePrefix($national) && !$this->isAllSameDigits($national)) {
                return '+91' . $national;
            }
            return null;
        }

        // 10 digits standard mobile (India national number)
        if (strlen($cleaned) === 10) {
            if ($this->isValidIndianMobilePrefix($cleaned) && !$this->isAllSameDigits($cleaned) && $cleaned !== '1234567890') {
                return '+91' . $cleaned;
            }
            return null;
        }

        // Other international length without '+' (between 8 and 15 digits)
        if (strlen($cleaned) >= 8 && strlen($cleaned) <= 15 && !$this->isAllSameDigits($cleaned)) {
            return '+' . $cleaned;
        }

        return null;
    }

    /**
     * Check if sanitized phone string is valid ITU-T E.164.
     */
    public function isValidPhone(?string $phone): bool
    {
        if (empty($phone)) {
            return false;
        }

        // Must start with + followed by 8 to 15 digits
        if (!preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
            return false;
        }

        $digits = substr($phone, 1);
        if ($this->isAllSameDigits($digits)) {
            return false;
        }

        // If India (+91)
        if (str_starts_with($phone, '+91') && strlen($phone) === 13) {
            $national = substr($phone, 3);
            return $this->isValidIndianMobilePrefix($national);
        }

        return true;
    }

    /**
     * TRAI/DoT National Numbering Plan: Indian mobile numbers must start with 6, 7, 8, or 9
     */
    protected function isValidIndianMobilePrefix(string $tenDigits): bool
    {
        return preg_match('/^[6-9]\d{9}$/', $tenDigits) === 1;
    }

    /**
     * Rejects dummy repeated numbers like 0000000000, 1111111111, 9999999999
     */
    protected function isAllSameDigits(string $digits): bool
    {
        return preg_match('/^(\d)\1+$/', $digits) === 1;
    }
}
