@php
    $copies = [
        ['title' => 'BANK COPY', 'bg' => '#EFF6FF', 'fg' => '#1E40AF', 'sub' => 'Collecting Bank Branch'],
        ['title' => 'SCHOOL COPY', 'bg' => '#FEF3C7', 'fg' => '#92400E', 'sub' => 'Accounts Department'],
        ['title' => 'STUDENT COPY', 'bg' => '#ECFDF5', 'fg' => '#065F46', 'sub' => 'Parent / Student Record'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Fee Challan - {{ $challanNo }}</title>
    <style>
        @page { size: a4 landscape; margin: 7mm 8mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 8.5px;
            color: #1E293B;
            margin: 0;
            padding: 0;
        }
        table.sheet {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        td.fold {
            width: 33.33%;
            vertical-align: top;
            padding: 8px 10px;
            border: 1px solid #CBD5E1;
            border-right: 1.5px dashed #64748B;
        }
        td.fold:last-child { border-right: 1px solid #CBD5E1; }
        .copy-tag {
            text-align: center;
            font-size: 8px;
            font-weight: bold;
            padding: 3px 5px;
            margin-bottom: 6px;
            border: 1px solid #CBD5E1;
        }
        .school-head {
            text-align: center;
            border-bottom: 1.5px solid #10223D;
            padding-bottom: 5px;
            margin-bottom: 6px;
        }
        .school-name { font-size: 10.5px; font-weight: bold; color: #10223D; text-transform: uppercase; }
        .school-sub { font-size: 7.5px; color: #475569; margin-top: 2px; }
        table.inner { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        table.inner td, table.inner th {
            border: 1px solid #CBD5E1;
            padding: 3px 5px;
            font-size: 8px;
        }
        table.inner th { background: #10223D; color: #FFFFFF; text-align: left; }
        .text-right { text-align: right; }
        .total-row td { background: #FAF6F0; font-weight: bold; color: #10223D; }
        .bank-box {
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            padding: 5px 6px;
            font-size: 7.5px;
            margin-bottom: 6px;
        }
        .bank-title { font-weight: bold; color: #4E0D1B; text-transform: uppercase; margin-bottom: 3px; }
        .terms { font-size: 7px; color: #475569; line-height: 1.35; margin-bottom: 14px; }
        table.sigs { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.sigs td {
            width: 33.33%;
            text-align: center;
            font-size: 7px;
            color: #475569;
            border-top: 1px solid #94A3B8;
            padding-top: 3px;
        }
    </style>
</head>
<body>
<table class="sheet">
    <tr>
        @foreach($copies as $copy)
            <td class="fold">
                <div class="copy-tag" style="background: {{ $copy['bg'] }}; color: {{ $copy['fg'] }};">
                    {{ $copy['title'] }} &bull; {{ $copy['sub'] }}
                </div>

                <div class="school-head">
                    <div class="school-name">{{ $school->name }}</div>
                    <div class="school-sub">
                        @if($school->affiliation_code) Affil: {{ $school->affiliation_code }} &bull; @endif
                        {{ trim(($school->city ?? '') . ($school->state ? ', ' . $school->state : '')) ?: ($school->address ?? 'Campus Office') }}
                        @if($school->phone) &bull; Ph: {{ $school->phone }} @endif
                    </div>
                </div>

                <table class="inner">
                    <tr>
                        <td><strong>{{ $challanNo }}</strong></td>
                        <td style="text-align: center;">Session: {{ $session }}</td>
                        <td class="text-right" style="color: #B91C1C;"><strong>Due: {{ $dueDate }}</strong></td>
                    </tr>
                </table>

                <table class="inner">
                    <tr><td style="width: 40%; color: #475569;">Student Name</td><td><strong>{{ strtoupper($st->user->name ?? 'Student') }}</strong></td></tr>
                    <tr><td style="color: #475569;">Admission No</td><td><strong>{{ $st->adm_no ?: 'N/A' }}</strong></td></tr>
                    <tr><td style="color: #475569;">Class &amp; Section</td><td>{{ $st->my_class->name ?? '' }} - {{ $st->section->name ?? 'A' }}</td></tr>
                    <tr><td style="color: #475569;">Guardian</td><td>{{ $st->my_parent->name ?? ($st->father_name ?? 'Guardian') }}</td></tr>
                    <tr><td style="color: #475569;">Term / Instalment</td><td>Instalment {{ $instalmentNo }} of 4</td></tr>
                </table>

                <table class="inner">
                    <thead>
                        <tr>
                            <th style="width: 22px;">#</th>
                            <th>Fee Particulars</th>
                            <th class="text-right" style="width: 72px;">Amount (&#8377;)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $sn = 1; @endphp
                        @foreach($feeItems as $item)
                            <tr>
                                <td>{{ $sn++ }}</td>
                                <td>{{ $item['name'] }}</td>
                                <td class="text-right">{{ number_format((float) $item['amount'], 2) }}</td>
                            </tr>
                        @endforeach
                        @if($arrears > 0)
                            <tr>
                                <td>{{ $sn++ }}</td>
                                <td style="color: #B91C1C; font-weight: bold;">Previous Arrears</td>
                                <td class="text-right" style="color: #B91C1C; font-weight: bold;">{{ number_format((float) $arrears, 2) }}</td>
                            </tr>
                        @endif
                        <tr class="total-row">
                            <td colspan="2">TOTAL PAYABLE</td>
                            <td class="text-right">&#8377;{{ number_format((float) $grandTotal, 2) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="bank-box">
                    <div class="bank-title">Collection Bank Details</div>
                    <div><strong>Bank:</strong> {{ $school->bank_name ?: 'School Fee Account (Configure in Settings)' }}</div>
                    @if($school->bank_account_number)
                        <div><strong>A/C No:</strong> {{ $school->bank_account_number }}</div>
                    @endif
                    @if($school->bank_ifsc_code)
                        <div><strong>IFSC:</strong> {{ $school->bank_ifsc_code }}</div>
                    @endif
                    <div><strong>Beneficiary:</strong> {{ $school->bank_account_name ?: $school->name }}</div>
                </div>

                <div class="terms">
                    &bull; Payable on or before <strong>{{ $dueDate }}</strong>.<br>
                    &bull; Late fine of &#8377;{{ number_format((float) ($school->daily_late_fine ?? 100), 2) }}/day applies after due date.
                </div>

                <table class="sigs">
                    <tr>
                        <td>Depositor Sign</td>
                        <td>School Cashier</td>
                        <td>Bank Stamp</td>
                    </tr>
                </table>
            </td>
        @endforeach
    </tr>
</table>
</body>
</html>
