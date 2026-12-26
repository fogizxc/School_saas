<?php

namespace App\Http\Controllers\Fees;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\ClassFeeStructure;
use App\Models\PaymentRecord;
use App\Models\School;
use App\Models\StudentRecord;
use App\Services\DocumentStorageService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeeChallanController extends Controller
{
    /**
     * Generate CBSE / Indian Standard 3-Fold Printable Fee Challan
     */
    public function generateChallan(Request $request, $student_id, $instalment = 1)
    {
        $payload = $this->buildChallanPayload($student_id, $instalment);
        return view('pages.fees.three_fold_challan', $payload);
    }

    /**
     * Download 3-Fold Fee Challan as A4 Landscape PDF.
     */
    public function downloadChallanPdf(Request $request, $student_id, $instalment = 1)
    {
        $payload = $this->buildChallanPayload($student_id, $instalment);
        $filename = 'Fee_Challan_' . ($payload['challanNo'] ?? 'CHALLAN') . '.pdf';

        return DocumentStorageService::downloadPdf(
            'pages.fees.three_fold_challan_pdf',
            $payload,
            $filename,
            'a4',
            'landscape'
        );
    }

    /**
     * Build verified fee challan payload shared across HTML view & PDF export.
     */
    protected function buildChallanPayload($student_id, $instalment = 1): array
    {
        $user = Auth::user();
        if (!$user) {
            abort(401, 'Please sign in to view fee challan.');
        }

        if (!is_numeric($student_id)) {
            abort(404, 'Invalid student challan identifier.');
        }
        $studentKey = (int) $student_id;

        // 1. Locate student record (bypass global scope to enforce explicit tenant isolation check)
        $st = StudentRecord::withoutGlobalScopes()
            ->where(function ($q) use ($studentKey) {
                $q->where('id', $studentKey)
                  ->orWhere('user_id', $studentKey);
            })
            ->with(['user', 'my_class', 'section', 'my_parent'])
            ->firstOrFail();

        $this->authorizeChallanAccess($user, $st);

        if (!$st->school_id) {
            abort(404, 'School tenant could not be resolved for student challan.');
        }

        $school = School::findOrFail($st->school_id);
        $session = $st->session ?: ($st->year ?: (Qs::getCurrentSession() ?: '2026-2027'));
        $instalmentNo = max(1, min(12, (int) ($instalment ?: 1)));

        $structure = $this->resolvePublishedStructure($st, $session);
        [$feeItems, $termTotal, $annualTotal, $usedStructure] = $this->buildChallanFeeItems($structure, $st, $instalmentNo);
        $arrears = $this->calculatePriorArrears($st, $session, $instalmentNo, $usedStructure);

        $currentInstalmentAmount = $termTotal + $annualTotal;
        $grandTotal = $currentInstalmentAmount + $arrears;
        $dueDate = $this->resolveDueDate($instalmentNo);

        $schoolCode = strtoupper(substr($school->code ?: 'SCH', 0, 4));
        $admPart = preg_replace('/[^A-Za-z0-9]/', '', $st->adm_no ?: 'ST' . $st->id);
        $challanNo = "CHL-{$schoolCode}-{$admPart}-T{$instalmentNo}";

        return compact(
            'st',
            'school',
            'session',
            'instalmentNo',
            'structure',
            'feeItems',
            'termTotal',
            'annualTotal',
            'currentInstalmentAmount',
            'arrears',
            'grandTotal',
            'dueDate',
            'challanNo'
        );
    }

    private function resolvePublishedStructure(StudentRecord $st, string $session): ?ClassFeeStructure
    {
        $baseQuery = ClassFeeStructure::where('school_id', $st->school_id)
            ->where('my_class_id', $st->my_class_id)
            ->where('status', 'published')
            ->with('items.component');

        return (clone $baseQuery)->where('year', $session)->first()
            ?: $baseQuery->latest()->first();
    }

    private function buildChallanFeeItems(?ClassFeeStructure $structure, StudentRecord $st, int $instalmentNo): array
    {
        $feeItems = [];
        $termTotal = 0;
        $annualTotal = 0;

        if ($structure && $structure->items->isNotEmpty()) {
            foreach ($structure->items as $item) {
                if (isset($item->is_included) && !$item->is_included) {
                    continue;
                }
                $comp = $item->component;
                $amount = (float) $item->term_1_amount;
                if ($amount <= 0) {
                    continue;
                }

                $isAnnual = $item->billing_type === 'annual_one_time'
                    || in_array($comp ? $comp->code : '', ['DEV', 'ADM']);

                if ($isAnnual && $instalmentNo !== 1) {
                    continue;
                }

                $feeItems[] = [
                    'name'     => $comp ? $comp->name : ($isAnnual ? 'Development & Campus Fund' : 'Tuition Fee'),
                    'code'     => $comp ? $comp->code : ($isAnnual ? 'DEV' : 'TUI'),
                    'category' => $isAnnual ? 'Annual One-Time' : 'Recurring Term',
                    'amount'   => $amount,
                ];

                if ($isAnnual) {
                    $annualTotal += $amount;
                } else {
                    $termTotal += $amount;
                }
            }

            return [$feeItems, $termTotal, $annualTotal, true];
        }

        $prs = PaymentRecord::withoutGlobalScopes()
            ->where('student_id', $st->user_id)
            ->where('school_id', $st->school_id)
            ->with('payment')
            ->get();

        foreach ($prs as $pr) {
            $amt = (float) ($pr->payment->amount ?? ($pr->amt_paid + $pr->balance));
            if ($amt <= 0) {
                continue;
            }
            $feeItems[] = [
                'name'     => $pr->payment->title ?? 'School Fee Head',
                'code'     => 'FEE',
                'category' => 'Billed Ledger',
                'amount'   => $amt,
            ];
            $termTotal += $amt;
        }

        if (empty($feeItems)) {
            $feeItems[] = ['name' => 'Tuition Fee (Pending Published Fee Structure)', 'code' => 'TUI', 'category' => 'Awaiting Schedule', 'amount' => 0];
        }

        return [$feeItems, $termTotal, $annualTotal, false];
    }

    private function calculatePriorArrears(StudentRecord $st, string $session, int $instalmentNo, bool $usedStructure): float
    {
        if (!$usedStructure) {
            // Legacy fallback when challan sums PR ledger rows directly into $feeItems
            return 0.0;
        }

        $currentTermPrIds = PaymentRecord::withoutGlobalScopes()
            ->where('school_id', $st->school_id)
            ->where('student_id', $st->user_id)
            ->where('year', $session)
            ->whereHas('fee_structure_instalment', fn($q) => $q->where('instalment_number', $instalmentNo))
            ->pluck('id');

        return (float) PaymentRecord::withoutGlobalScopes()
            ->where('school_id', $st->school_id)
            ->where('student_id', $st->user_id)
            ->where('paid', false)
            ->where('balance', '>', 0)
            ->when($currentTermPrIds->isNotEmpty(), fn($q) => $q->whereNotIn('id', $currentTermPrIds))
            ->sum('balance');
    }

    private function resolveDueDate(int $instalmentNo): string
    {
        $dueDates = [
            1 => Carbon::createFromDate(null, 4, 15)->format('15-Apr-Y'),
            2 => Carbon::createFromDate(null, 7, 15)->format('15-Jul-Y'),
            3 => Carbon::createFromDate(null, 10, 15)->format('15-Oct-Y'),
            4 => Carbon::createFromDate(null, 1, 15)->addYear()->format('15-Jan-Y'),
        ];

        return $dueDates[$instalmentNo] ?? Carbon::now()->addDays(15)->format('d-M-Y');
    }

    /**
     * Verify whether authenticated user has authorization to view this challan.
     */
    private function authorizeChallanAccess($user, StudentRecord $st): void
    {
        if (Qs::userIsSuperAdmin()) {
            return;
        }

        // Staff / Admin / Owner / Accountant / Principal check
        if (in_array($user->user_type, ['school_owner', 'account_manager', 'accountant', 'admin', 'principal', 'teacher'], true)) {
            if (!$user->school_id || !$st->school_id || (int) $user->school_id !== (int) $st->school_id) {
                abort(403, 'TENANT SECURITY VIOLATION: Unauthorized access to another institution\'s student challan.');
            }
            return;
        }

        // Student self check
        if ($user->user_type === 'student') {
            if ((int) $user->id !== (int) $st->user_id) {
                abort(403, 'SECURITY VIOLATION: Students can only view their own fee challan.');
            }
            return;
        }

        // Parent check
        if ($user->user_type === 'parent') {
            if (!$user->school_id || !$st->school_id || (int) $user->school_id !== (int) $st->school_id) {
                abort(403, 'TENANT SECURITY VIOLATION: Unauthorized cross-institution challan access.');
            }
            if ($st->my_parent_id && (int) $st->my_parent_id === (int) $user->id) {
                return;
            }
            if ($st->user && (int) ($st->user->parent_id ?? 0) === (int) $user->id) {
                return;
            }
            abort(403, 'SECURITY VIOLATION: Parents can only access fee challans of their enrolled wards.');
        }

        abort(403, 'Access denied.');
    }
}
