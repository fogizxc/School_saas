<?php

namespace App\Http\Controllers\Erp;

use App\Helpers\Qs;
use App\Models\School;
use App\Models\SchoolExpense;
use App\Models\StaffPayslip;
use App\Models\StaffSalaryStructure;
use App\Models\TeacherAttendance;
use App\Services\DocumentStorageService;
use App\Services\SpreadsheetExportService;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PayrollController extends BaseErpController
{
    private const PAYROLL_STAFF_TYPES = ['teacher', 'accountant', 'librarian', 'principal', 'admin', 'account_manager'];

    protected function canAccessPayroll(): bool
    {
        return Qs::userIsSchoolOwner() || Qs::userIsAccountant();
    }

    protected function resolveMonthYear(Request $request): string
    {
        $monthYear = $request->input('month_year', now()->format('Y-m'));

        return preg_match('/^\d{4}-\d{2}$/', (string) $monthYear) ? (string) $monthYear : now()->format('Y-m');
    }

    protected function findStaffMember(int $schoolId, int $userId): User
    {
        $staff = User::where('school_id', $schoolId)
            ->whereIn('user_type', self::PAYROLL_STAFF_TYPES)
            ->find($userId);
        $this->assertTenant($staff, $schoolId);

        return $staff;
    }

    public function index(Request $request)
    {
        $this->authorizeErp($this->canAccessPayroll());
        $schoolId = $this->schoolId();
        $monthYear = $this->resolveMonthYear($request);

        $staffMembers = User::where('school_id', $schoolId)
            ->whereIn('user_type', self::PAYROLL_STAFF_TYPES)
            ->orderBy('name')
            ->get();

        $structures = StaffSalaryStructure::where('school_id', $schoolId)
            ->get()
            ->keyBy('user_id');

        $payslips = StaffPayslip::where('school_id', $schoolId)
            ->where('month_year', $monthYear)
            ->with('staff')
            ->orderBy('id', 'desc')
            ->get();

        $monthStart = Carbon::createFromFormat('Y-m', $monthYear)->startOfMonth()->toDateString();
        $monthEnd = Carbon::createFromFormat('Y-m', $monthYear)->endOfMonth()->toDateString();
        $attendanceMonthCounts = TeacherAttendance::where('school_id', $schoolId)
            ->whereBetween('attendance_date', [$monthStart, $monthEnd])
            ->where('status', 'absent')
            ->select('teacher_id', DB::raw('COUNT(*) as absent_count'))
            ->groupBy('teacher_id')
            ->pluck('absent_count', 'teacher_id');

        $configuredCount = $structures->where('is_active', true)->count();
        $totalNetOutflow = (float) $payslips->sum('net_salary');
        $paidCount = $payslips->where('payment_status', 'paid')->count();
        $pendingCount = $payslips->where('payment_status', '!=', 'paid')->count();

        return view('pages.erp.payroll.index', compact(
            'monthYear',
            'staffMembers',
            'structures',
            'payslips',
            'attendanceMonthCounts',
            'configuredCount',
            'totalNetOutflow',
            'paidCount',
            'pendingCount'
        ));
    }

    public function saveStructure(Request $request)
    {
        $this->authorizeErp($this->canAccessPayroll());
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'user_id'                 => 'required|integer',
            'basic_salary'            => 'required|numeric|min:0|max:9999999',
            'hra'                     => 'nullable|numeric|min:0|max:999999',
            'da'                      => 'nullable|numeric|min:0|max:999999',
            'ta'                      => 'nullable|numeric|min:0|max:999999',
            'pf_deduction'            => 'nullable|numeric|min:0|max:999999',
            'tds_deduction'           => 'nullable|numeric|min:0|max:999999',
            'esi_deduction'           => 'nullable|numeric|min:0|max:999999',
            'annual_paid_leave_quota' => 'nullable|integer|min:0|max:60',
            'bank_account_no'         => 'nullable|string|max:60',
            'ifsc_code'               => 'nullable|string|max:30',
            'is_active'               => 'nullable|boolean',
        ]);

        $staff = $this->findStaffMember($schoolId, (int) $validated['user_id']);

        StaffSalaryStructure::updateOrCreate(
            ['school_id' => $schoolId, 'user_id' => $staff->id],
            [
                'basic_salary'            => (float) $validated['basic_salary'],
                'hra'                     => (float) ($validated['hra'] ?? 0),
                'da'                      => (float) ($validated['da'] ?? 0),
                'ta'                      => (float) ($validated['ta'] ?? 0),
                'pf_deduction'            => (float) ($validated['pf_deduction'] ?? 0),
                'tds_deduction'           => (float) ($validated['tds_deduction'] ?? 0),
                'esi_deduction'           => (float) ($validated['esi_deduction'] ?? 0),
                'annual_paid_leave_quota' => (int) ($validated['annual_paid_leave_quota'] ?? 12),
                'bank_account_no'         => $validated['bank_account_no'] ?? null,
                'ifsc_code'               => !empty($validated['ifsc_code']) ? strtoupper((string) $validated['ifsc_code']) : null,
                'is_active'               => $request->has('is_active') ? (bool) $request->boolean('is_active') : true,
            ]
        );

        return redirect()->route('erp.payroll.index')
            ->with('flash_success', "Salary structure saved for {$staff->name}.");
    }

    public function generateMonthly(Request $request)
    {
        $this->authorizeErp($this->canAccessPayroll());
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'month_year'   => 'required|regex:/^\d{4}-\d{2}$/',
            'working_days' => 'nullable|integer|min:1|max:31',
        ]);

        $monthYear = $validated['month_year'];
        $workingDays = (int) ($validated['working_days'] ?? 26);

        $monthStart = Carbon::createFromFormat('Y-m', $monthYear)->startOfMonth()->toDateString();
        $monthEnd = Carbon::createFromFormat('Y-m', $monthYear)->endOfMonth()->toDateString();

        $structures = StaffSalaryStructure::where('school_id', $schoolId)
            ->where('is_active', true)
            ->with('staff')
            ->get();

        $existingUserIds = StaffPayslip::where('school_id', $schoolId)
            ->where('month_year', $monthYear)
            ->pluck('user_id')
            ->flip();

        $attendanceByTeacher = TeacherAttendance::where('school_id', $schoolId)
            ->whereBetween('attendance_date', [$monthStart, $monthEnd])
            ->whereIn('status', ['absent', 'on_leave'])
            ->select('teacher_id', 'status', DB::raw('COUNT(*) as total'))
            ->groupBy('teacher_id', 'status')
            ->get()
            ->groupBy('teacher_id');

        $yearPrefix = substr($monthYear, 0, 4) . '-';
        $ytdLeaveByUser = StaffPayslip::where('school_id', $schoolId)
            ->where('month_year', Qs::likeOperator(), $yearPrefix . '%')
            ->where('month_year', '!=', $monthYear)
            ->select('user_id', DB::raw('SUM(paid_leave_days_used) as used'))
            ->groupBy('user_id')
            ->pluck('used', 'user_id');

        $generated = 0;
        $skipped = 0;

        foreach ($structures as $structure) {
            if (!$structure->staff) {
                continue;
            }

            if ($existingUserIds->has($structure->user_id)) {
                $skipped++;
                continue;
            }

            $teacherCounts = ($attendanceByTeacher->get($structure->user_id) ?? collect())->pluck('total', 'status');
            $unexcusedAbsentDays = (int) ($teacherCounts->get('absent', 0));
            $onLeaveDays = (int) ($teacherCounts->get('on_leave', 0));
            $usedYtd = (int) ($ytdLeaveByUser->get($structure->user_id, 0));

            $annualQuota = max(0, (int) ($structure->annual_paid_leave_quota ?? 12));
            $remainingQuota = max(0, $annualQuota - $usedYtd);
            $paidLeaveUsed = min($onLeaveDays, $remainingQuota);
            $excessLeaveDays = max(0, $onLeaveDays - $paidLeaveUsed);
            $unpaidAbsentDays = $unexcusedAbsentDays + $excessLeaveDays;
            $absentDays = $unexcusedAbsentDays + $onLeaveDays;

            $gross = $structure->grossSalary();
            $perDay = $workingDays > 0 ? ($gross / $workingDays) : 0;
            $absenceDeduction = round($unpaidAbsentDays * $perDay, 2);

            $allowances = $structure->allowancesTotal();
            $deductions = round($structure->monthlyDeductions() + $absenceDeduction, 2);
            $netSalary = max(0, round($gross - $deductions, 2));

            $payslipNo = 'PAY-' . str_replace('-', '', $monthYear) . '-' . $schoolId . '-' . $structure->user_id;

            StaffPayslip::create([
                'school_id'            => $schoolId,
                'user_id'              => $structure->user_id,
                'month_year'           => $monthYear,
                'payslip_no'           => $payslipNo,
                'working_days'         => $workingDays,
                'absent_days'          => $absentDays,
                'paid_leave_days_used' => $paidLeaveUsed,
                'unpaid_absent_days'   => $unpaidAbsentDays,
                'basic_salary'         => (float) $structure->basic_salary,
                'allowances'           => $allowances,
                'deductions'           => $deductions,
                'net_salary'           => $netSalary,
                'payment_status'       => 'generated',
                'generated_by'         => Auth::id(),
            ]);

            $generated++;
        }

        return redirect()->route('erp.payroll.index', ['month_year' => $monthYear])
            ->with('flash_success', "Payroll processed for {$monthYear}: {$generated} payslip(s) generated, {$skipped} already existed.");
    }

    public function markPaid(Request $request, int $id)
    {
        $this->authorizeErp($this->canAccessPayroll());
        $schoolId = $this->schoolId();

        $payslip = StaffPayslip::where('school_id', $schoolId)->with('staff')->find($id);
        $this->assertTenant($payslip, $schoolId);

        if ($payslip->payment_status === 'paid') {
            return redirect()->route('erp.payroll.index', ['month_year' => $payslip->month_year])
                ->with('flash_info', "Payslip {$payslip->payslip_no} is already marked paid.");
        }

        $paymentMode = $request->input('payment_mode', 'Bank Transfer');

        DB::transaction(function () use ($payslip, $schoolId, $paymentMode) {
            $payslip->update([
                'payment_status' => 'paid',
                'payment_mode'   => $paymentMode,
                'paid_at'        => now(),
            ]);

            SchoolExpense::firstOrCreate(
                [
                    'school_id'    => $schoolId,
                    'reference_no' => $payslip->payslip_no,
                ],
                [
                    'category'       => 'Staff Payroll',
                    'title'          => "Salary ({$payslip->month_year}) — " . ($payslip->staff?->name ?? 'Staff'),
                    'vendor_name'    => $payslip->staff?->name ?? 'Staff Member',
                    'amount'         => (float) $payslip->net_salary,
                    'expense_date'   => now()->toDateString(),
                    'payment_method' => $paymentMode,
                    'notes'          => "Auto-posted from payslip {$payslip->payslip_no}",
                    'recorded_by'    => Auth::id(),
                ]
            );
        });

        return redirect()->route('erp.payroll.index', ['month_year' => $payslip->month_year])
            ->with('flash_success', "Marked {$payslip->payslip_no} as paid and recorded ₹" . number_format((float) $payslip->net_salary, 2) . ' in School Expenses.');
    }

    public function downloadPayslipPdf(int $id)
    {
        $this->authorizeErp($this->canAccessPayroll());
        $schoolId = $this->schoolId();

        $payslip = StaffPayslip::where('school_id', $schoolId)->with(['staff', 'school'])->find($id);
        $this->assertTenant($payslip, $schoolId);

        $structure = StaffSalaryStructure::where('school_id', $schoolId)
            ->where('user_id', $payslip->user_id)
            ->first();

        $school = $payslip->school ?: School::find($schoolId);

        return DocumentStorageService::downloadPdf(
            'pages.erp.payroll.payslip_pdf',
            compact('payslip', 'structure', 'school'),
            "Payslip_{$payslip->payslip_no}.pdf"
        );
    }

    public function markStaffAttendance(Request $request)
    {
        $this->authorizeErp($this->canAccessPayroll());
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'user_id'         => 'required|integer',
            'attendance_date' => 'required|date',
            'status'          => 'required|in:present,absent,late,on_leave,half_day',
            'remarks'         => 'nullable|string|max:250',
        ]);

        $staff = $this->findStaffMember($schoolId, (int) $validated['user_id']);

        TeacherAttendance::updateOrCreate(
            [
                'school_id'       => $schoolId,
                'teacher_id'      => $staff->id,
                'attendance_date' => $validated['attendance_date'],
            ],
            [
                'status'       => $validated['status'],
                'arrival_time' => in_array($validated['status'], ['present', 'late'], true) ? now()->format('h:i A') : null,
                'remarks'      => $validated['remarks'] ?? null,
                'marked_by'    => Auth::id(),
            ]
        );

        return back()->with('flash_success', "Attendance ({$validated['status']}) recorded for {$staff->name} on {$validated['attendance_date']}.");
    }

    public function exportRegister(Request $request)
    {
        $this->authorizeErp($this->canAccessPayroll());
        $schoolId = $this->schoolId();

        $monthYear = $this->resolveMonthYear($request);
        $format = strtolower((string) $request->input('format', 'xlsx'));

        $structures = StaffSalaryStructure::where('school_id', $schoolId)->get()->keyBy('user_id');
        $payslips = StaffPayslip::where('school_id', $schoolId)
            ->where('month_year', $monthYear)
            ->with('staff')
            ->orderBy('id')
            ->get();

        $headers = ['Payslip No', 'Staff Name', 'Role', 'Bank Account No', 'IFSC', 'Working Days', 'Total Absent', 'Paid Leave Used', 'Unpaid Absences', 'Basic (INR)', 'Allowances (INR)', 'PF+ESI+TDS+Leave Deductions (INR)', 'Net Payable (INR)', 'Status'];
        $rows = [];
        foreach ($payslips as $slip) {
            $str = $structures->get($slip->user_id);
            $rows[] = [
                $slip->payslip_no,
                $slip->staff?->name ?? 'Staff',
                ucwords(str_replace('_', ' ', (string) ($slip->staff?->user_type ?? 'staff'))),
                $str?->bank_account_no ?: '-',
                $str?->ifsc_code ?: '-',
                (int) $slip->working_days,
                (int) $slip->absent_days,
                (int) ($slip->paid_leave_days_used ?? 0),
                (int) ($slip->unpaid_absent_days ?? 0),
                (float) $slip->basic_salary,
                (float) $slip->allowances,
                (float) $slip->deductions,
                (float) $slip->net_salary,
                strtoupper((string) $slip->payment_status),
            ];
        }

        $filename = 'payroll_register_' . $monthYear;
        return $format === 'csv'
            ? SpreadsheetExportService::downloadCsv($filename, $headers, $rows)
            : SpreadsheetExportService::downloadXlsx($filename, "Payroll {$monthYear}", $headers, $rows);
    }
}
