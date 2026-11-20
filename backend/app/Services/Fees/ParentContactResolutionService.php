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
     *   'status' => 'valid' | 'missing',
     *   'routed_to' => 'father' | 'mother' | 'none',
     *   'recipient_name' => string,
     *   'phone' => string|null,
     *   'raw_phone' => string|null,
     *   'exception_reason' => string|null,
     * ]
     */
    public function resolveContact(StudentRecord $student): array
    {
        // 0. Check Opt-Out Status
        if (!empty($student->whatsapp_opt_out) || !empty($student->my_parent?->whatsapp_opt_out)) {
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
        $fatherPhone = $this->sanitizePhone($student->father_phone);
        $fatherName = $student->father_name;

        // If father_phone is not directly on student record, check primary parent (my_parent)
        if (!$this->isValidPhone($fatherPhone) && $student->my_parent) {
            $parent = $student->my_parent;
            // Default primary user is treated as father unless explicitly labeled mother
            $fatherPhone = $this->sanitizePhone($parent->phone ?? $parent->phone2);
            $fatherName = $fatherName ?: $parent->name;
        }

        if ($this->isValidPhone($fatherPhone)) {
            return [
                'status' => 'valid',
                'routed_to' => 'father',
                'recipient_name' => $fatherName ?: 'Father / Guardian',
                'phone' => $fatherPhone,
                'raw_phone' => $student->father_phone ?: ($student->my_parent?->phone ?? null),
                'exception_reason' => null,
            ];
        }

        // 2. Priority 2: Fallback to Mother Contact (only if father unavailable or invalid)
        $motherPhone = $this->sanitizePhone($student->mother_phone);
        $motherName = $student->mother_name;

        // Also check guardian2 if marked as mother or secondary contact
        if (!$this->isValidPhone($motherPhone) && !empty($student->guardian2_phone)) {
            $rel = strtolower(trim((string) $student->guardian2_relation));
            if (empty($rel) || str_contains($rel, 'mother') || str_contains($rel, 'mom') || str_contains($rel, 'parent')) {
                $motherPhone = $this->sanitizePhone($student->guardian2_phone);
                $motherName = $motherName ?: ($student->guardian2_name ?: 'Mother');
            }
        }

        if ($this->isValidPhone($motherPhone)) {
            return [
                'status' => 'valid',
                'routed_to' => 'mother',
                'recipient_name' => $motherName ?: 'Mother',
                'phone' => $motherPhone,
                'raw_phone' => $student->mother_phone ?: ($student->guardian2_phone ?? null),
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
     * Clean and normalize phone numbers (e.g. +91 98765-43210 -> +919876543210 or 9876543210)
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

        // If it starts with +
        if (str_starts_with($cleaned, '+')) {
            $digits = substr($cleaned, 1);
            if (strlen($digits) >= 10 && strlen($digits) <= 15) {
                return '+' . $digits;
            }
            return null;
        }

        // 10-digit standard mobile (e.g. Indian standard)
        if (strlen($cleaned) === 10) {
            return $cleaned;
        }

        // 11 digits starting with 0 (e.g. 09876543210 -> 9876543210)
        if (strlen($cleaned) === 11 && str_starts_with($cleaned, '0')) {
            return substr($cleaned, 1);
        }

        // 12 digits starting with 91 (e.g. 919876543210)
        if (strlen($cleaned) === 12 && str_starts_with($cleaned, '91')) {
            return '+' . $cleaned;
        }

        // General E.164 without leading plus
        if (strlen($cleaned) >= 10 && strlen($cleaned) <= 15) {
            return $cleaned;
        }

        return null;
    }

    /**
     * Check if sanitized phone string is valid
     */
    public function isValidPhone(?string $phone): bool
    {
        if (empty($phone)) {
            return false;
        }

        $digits = preg_replace('/\D/', '', $phone);
        // Valid international/domestic mobile numbers have between 10 and 15 digits
        return strlen($digits) >= 10 && strlen($digits) <= 15;
    }
}
