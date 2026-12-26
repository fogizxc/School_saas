@php
    $schoolName = $school?->name ?: (\App\Helpers\Qs::getSetting('system_name') ?: 'School Payroll Office');
    $schoolAddress = $school?->address ?: '';
    $logoBase64 = \App\Helpers\Qs::getSchoolLogoBase64($school);
    $paidDays = max(0, (int) $payslip->working_days - (int) $payslip->absent_days);
    $basic = (float) $payslip->basic_salary;
    $hra = (float) ($structure?->hra ?? 0);
    $da = (float) ($structure?->da ?? 0);
    $ta = (float) ($structure?->ta ?? 0);
    $allowancesFallback = max(0, (float) $payslip->allowances - ($hra + $da + $ta));
    $pf = (float) ($structure?->pf_deduction ?? 0);
    $tds = (float) ($structure?->tds_deduction ?? 0);
    $absenceDed = max(0, round((float) $payslip->deductions - ($pf + $tds), 2));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Salary Payslip — {{ $payslip->payslip_no }}</title>
    <style>
        @page { size: a4 portrait; margin: 14mm 16mm; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10px; color: #1E293B; margin: 0; padding: 0; }
        .sheet { border: 1.5px solid #10223D; padding: 18px; }
        table { width: 100%; border-collapse: collapse; }
        .head-box { border-bottom: 2px solid #10223D; padding-bottom: 10px; margin-bottom: 12px; }
        .meta-table td { border: 1px solid #CBD5E1; padding: 6px 8px; font-size: 9.5px; }
        .lbl { font-size: 8px; text-transform: uppercase; color: #64748B; font-weight: bold; display: block; }
        .pay-table th { background: #10223D; color: #FFFFFF; padding: 6px 8px; font-size: 9px; text-align: left; }
        .pay-table td { border: 1px solid #CBD5E1; padding: 6px 8px; font-size: 9.5px; }
        .num { text-align: right; font-weight: bold; }
        .net-band { background: #F1F5F9; border: 1.5px solid #10223D; padding: 10px 12px; margin-top: 12px; }
    </style>
</head>
<body>
<div class="sheet">
    <div class="head-box">
        <table>
            <tr>
                <td style="width: 56px; vertical-align: middle;">
                    @if($logoBase64)
                        <img src="{{ $logoBase64 }}" alt="School Logo" style="max-height: 46px; max-width: 46px;">
                    @endif
                </td>
                <td style="vertical-align: middle;">
                    <div style="font-size: 15px; font-weight: bold; color: #10223D;">{{ strtoupper($schoolName) }}</div>
                    @if($schoolAddress)<div style="font-size: 8.5px; color: #475569;">{{ $schoolAddress }}</div>@endif
                    <div style="font-size: 9.5px; font-weight: bold; color: #4E0D1B; margin-top: 2px;">STAFF SALARY PAYSLIP — {{ $payslip->month_year }}</div>
                </td>
                <td style="text-align: right; vertical-align: middle;">
                    <div style="font-size: 9px; font-weight: bold;">Slip No: {{ $payslip->payslip_no }}</div>
                    <div style="font-size: 8.5px; color: #475569;">Status: {{ strtoupper($payslip->payment_status) }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table" style="margin-bottom: 14px;">
        <tr>
            <td style="width: 34%;">
                <span class="lbl">Employee Name</span>
                <strong>{{ $payslip->staff?->name ?? 'Staff Member' }}</strong>
            </td>
            <td style="width: 33%;">
                <span class="lbl">Designation / Role</span>
                <strong>{{ ucwords(str_replace('_', ' ', $payslip->staff?->user_type ?? 'staff')) }}</strong>
            </td>
            <td style="width: 33%;">
                <span class="lbl">Staff Code</span>
                <strong>{{ $payslip->staff?->code ?? ('EMP-' . $payslip->user_id) }}</strong>
            </td>
        </tr>
        <tr>
            <td>
                <span class="lbl">Payable / Working Days</span>
                <strong>{{ $paidDays }} paid / {{ $payslip->working_days }} working ({{ $payslip->absent_days }} absent)</strong>
            </td>
            <td>
                <span class="lbl">Bank Account</span>
                <strong>{{ $structure?->bank_account_no ?: 'On Office File' }}</strong>
            </td>
            <td>
                <span class="lbl">IFSC / Payment Mode</span>
                <strong>{{ $structure?->ifsc_code ?: ($payslip->payment_mode ?: 'Bank Transfer') }}</strong>
            </td>
        </tr>
    </table>

    <table>
        <tr>
            <td style="width: 49%; vertical-align: top; padding-right: 6px;">
                <table class="pay-table">
                    <thead>
                        <tr><th>Earnings</th><th class="num">Amount (₹)</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Basic Salary</td><td class="num">₹{{ number_format($basic, 2) }}</td></tr>
                        <tr><td>House Rent Allowance (HRA)</td><td class="num">₹{{ number_format($hra, 2) }}</td></tr>
                        <tr><td>Dearness Allowance (DA)</td><td class="num">₹{{ number_format($da, 2) }}</td></tr>
                        <tr><td>Travel Allowance (TA)</td><td class="num">₹{{ number_format($ta + $allowancesFallback, 2) }}</td></tr>
                        <tr style="background: #F8FAFC;">
                            <td><strong>Gross Earnings</strong></td>
                            <td class="num">₹{{ number_format($basic + (float) $payslip->allowances, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
            <td style="width: 51%; vertical-align: top; padding-left: 6px;">
                <table class="pay-table">
                    <thead>
                        <tr><th>Deductions</th><th class="num">Amount (₹)</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Provident Fund (PF)</td><td class="num">₹{{ number_format($pf, 2) }}</td></tr>
                        <tr><td>TDS / Income Tax</td><td class="num">₹{{ number_format($tds, 2) }}</td></tr>
                        <tr><td>Attendance Absence Deduction ({{ $payslip->absent_days }}d)</td><td class="num">₹{{ number_format($absenceDed, 2) }}</td></tr>
                        <tr><td>&nbsp;</td><td class="num">&nbsp;</td></tr>
                        <tr style="background: #F8FAFC;">
                            <td><strong>Total Deductions</strong></td>
                            <td class="num">₹{{ number_format((float) $payslip->deductions, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    <div class="net-band">
        <table>
            <tr>
                <td style="font-size: 11px; font-weight: bold; color: #10223D;">NET PAYABLE SALARY</td>
                <td style="text-align: right; font-size: 15px; font-weight: bold; color: #10223D;">₹{{ number_format((float) $payslip->net_salary, 2) }}</td>
            </tr>
        </table>
    </div>

    <table style="margin-top: 28px;">
        <tr>
            <td style="font-size: 8.5px; color: #64748B;">System-generated payroll statement &bull; Issued {{ date('d M Y') }}</td>
            <td style="text-align: right; font-size: 9px; font-weight: bold; color: #10223D;">Authorized Signatory / Bursar</td>
        </tr>
    </table>
</div>
</body>
</html>
