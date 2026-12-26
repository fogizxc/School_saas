<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Batch Fee Demand Notices</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #0f172a; font-size: 11px; margin: 0; padding: 0; }
        .notice-page { border: 1.5px solid #1e293b; padding: 18px 20px; margin-bottom: 18px; page-break-after: always; }
        .notice-page:last-child { page-break-after: auto; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 12px; display: table; width: 100%; }
        .header-left { display: table-cell; vertical-align: middle; width: 70%; }
        .header-right { display: table-cell; vertical-align: middle; text-align: right; width: 30%; }
        h1 { margin: 0; font-size: 16px; color: #0f172a; text-transform: uppercase; }
        .sub { font-size: 10px; color: #475569; margin-top: 2px; }
        .badge { display: inline-block; background: #991b1b; color: #ffffff; padding: 3px 8px; font-weight: bold; font-size: 10px; border-radius: 3px; }
        table.meta, table.items { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 4px 6px; border: 1px solid #cbd5e1; }
        table.items th { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px; text-align: left; font-size: 10px; text-transform: uppercase; }
        table.items td { border: 1px solid #cbd5e1; padding: 6px; }
        .text-right { text-align: right; }
        .total-row { font-weight: bold; background: #fef2f2; }
        .footer { margin-top: 16px; font-size: 10px; color: #475569; border-top: 1px dashed #cbd5e1; padding-top: 8px; }
    </style>
</head>
<body>
@forelse($notices as $notice)
    <div class="notice-page">
        <div class="header">
            <div class="header-left">
                <h1>{{ $school->name ?? 'Educational Institution' }}</h1>
                <div class="sub">{{ $school->address ?? '' }} {{ $school->phone ? '| Tel: ' . $school->phone : '' }}</div>
            </div>
            <div class="header-right">
                <span class="badge">FEE DEMAND NOTICE</span>
                <div class="sub">Issued: {{ now()->format('d M Y') }} | Session {{ $session }}</div>
            </div>
        </div>

        <table class="meta">
            <tr>
                <td><strong>Scholar Name:</strong> {{ $notice['student_name'] }}</td>
                <td><strong>Admission No:</strong> {{ $notice['adm_no'] }}</td>
            </tr>
            <tr>
                <td><strong>Class / Section:</strong> {{ $notice['class_name'] }}</td>
                <td><strong>Guardian / Phone:</strong> {{ $notice['guardian_name'] }} ({{ $notice['guardian_phone'] ?: 'N/A' }})</td>
            </tr>
        </table>

        <p style="margin: 0 0 8px;">Dear Parent / Guardian, this is an official reminder that the following fee balance(s) remain outstanding on the scholar's institutional ledger:</p>

        <table class="items">
            <thead>
                <tr>
                    <th>Fee Head</th>
                    <th class="text-right">Total Billed (₹)</th>
                    <th class="text-right">Paid + Concession (₹)</th>
                    <th class="text-right">Overdue Balance (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($notice['items'] as $item)
                    <tr>
                        <td>{{ $item['title'] }}</td>
                        <td class="text-right">₹{{ number_format($item['amount'], 2) }}</td>
                        <td class="text-right">₹{{ number_format($item['paid'], 2) }}</td>
                        <td class="text-right"><strong>₹{{ number_format($item['balance'], 2) }}</strong></td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3" class="text-right">Total Immediate Payable Balance</td>
                    <td class="text-right">₹{{ number_format($notice['total_overdue'], 2) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="footer">
            <div>Please clear the due amount via your Parent/Student Online Portal or at the School Accounts Office within 7 days to avoid late penalty accrual or exam admit-card hold.</div>
            @if(!empty($school->bank_account_number))
                <div style="margin-top:4px;"><strong>Direct Bank Transfer:</strong> {{ $school->bank_name }} | A/C: {{ $school->bank_account_number }} | IFSC: {{ $school->bank_ifsc_code }}</div>
            @endif
        </div>
    </div>
@empty
    <div style="padding: 40px; text-align: center;">
        <h3>No Outstanding Fee Balances</h3>
        <p>All student fee ledgers for {{ $session }} are currently settled.</p>
    </div>
@endforelse
</body>
</html>
