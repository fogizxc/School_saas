<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Challan - {{ $st->adm_no }} - {{ $school->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1a1a1a;
        }

        body {
            background-color: #f1f5f9;
            padding: 15px;
        }

        .no-print-bar {
            max-width: 1350px;
            margin: 0 auto 15px auto;
            background: #ffffff;
            padding: 12px 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #10223D;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #1A365D;
        }

        .btn-outline {
            background: #ffffff;
            border-color: #cbd5e1;
            color: #475569;
        }

        .btn-outline:hover {
            background: #f8fafc;
        }

        /* 3-Part Landscape Sheet */
        .challan-sheet {
            max-width: 1350px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 16px rgba(0,0,0,0.06);
            display: flex;
            min-height: 820px;
        }

        .challan-column {
            flex: 1;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .challan-column:not(:last-child) {
            border-right: 2px dashed #94a3b8;
        }

        .copy-badge {
            display: inline-block;
            width: 100%;
            text-align: center;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 3px 6px;
            border-radius: 4px;
            margin-bottom: 8px;
        }

        .copy-bank {
            background: #EFF6FF;
            color: #1E40AF;
            border: 1px solid #BFDBFE;
        }

        .copy-school {
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #FDE68A;
        }

        .copy-student {
            background: #ECFDF5;
            color: #065F46;
            border: 1px solid #A7F3D0;
        }

        .school-header {
            text-align: center;
            border-bottom: 1.5px solid #0f172a;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }

        .school-name {
            font-size: 13.5px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
            text-transform: uppercase;
        }

        .school-meta {
            font-size: 9.5px;
            color: #475569;
            margin-top: 2px;
            line-height: 1.3;
        }

        .challan-title-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 4px 8px;
            border-radius: 4px;
            margin-bottom: 8px;
            font-size: 10px;
        }

        .challan-no {
            font-weight: 700;
            color: #0f172a;
        }

        .challan-due {
            font-weight: 700;
            color: #dc2626;
        }

        .student-details {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 6px 8px;
            margin-bottom: 8px;
            font-size: 10px;
            background: #fafafa;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }

        .meta-row:last-child {
            margin-bottom: 0;
        }

        .meta-label {
            color: #64748b;
            font-weight: 600;
        }

        .meta-value {
            color: #0f172a;
            font-weight: 700;
            text-align: right;
        }

        /* Fee Breakdown Table */
        .fee-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 8px;
        }

        .fee-table th {
            background: #0f172a;
            color: #ffffff;
            font-weight: 700;
            padding: 4px 6px;
            text-align: left;
            font-size: 9.5px;
            text-transform: uppercase;
        }

        .fee-table th.text-right,
        .fee-table td.text-right {
            text-align: right;
        }

        .fee-table td {
            padding: 3.5px 6px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9.5px;
        }

        .fee-table tr.total-row td {
            background: #f8fafc;
            font-weight: 800;
            font-size: 10.5px;
            border-top: 1.5px solid #0f172a;
            border-bottom: 1.5px solid #0f172a;
            color: #0f172a;
        }

        .bank-details-box {
            border: 1px dashed #94a3b8;
            background: #fcfcfc;
            border-radius: 4px;
            padding: 6px 8px;
            font-size: 9px;
            margin-bottom: 8px;
        }

        .bank-title {
            font-weight: 800;
            text-transform: uppercase;
            font-size: 8.5px;
            color: #0f172a;
            margin-bottom: 3px;
        }

        .instructions {
            font-size: 8px;
            color: #64748b;
            line-height: 1.3;
            margin-bottom: 10px;
        }

        .sig-block {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 10px;
            padding-top: 15px;
            border-top: 1px dotted #cbd5e1;
        }

        .sig-box {
            text-align: center;
            font-size: 8px;
            font-weight: 700;
            color: #475569;
            border-top: 1px solid #94a3b8;
            padding-top: 3px;
            width: 30%;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }

            .no-print {
                display: none !important;
            }

            .challan-sheet {
                box-shadow: none;
                border: none;
                width: 100%;
                max-width: 100%;
                min-height: auto;
            }

            @page {
                size: landscape;
                margin: 4mm;
            }
        }
    </style>
</head>
<body>

    {{-- Top Action Bar (Screen Only) --}}
    <div class="no-print no-print-bar">
        <div>
            <span style="font-weight: 800; font-size: 16px; color: #10223D;">CBSE Standard 3-Fold Fee Challan</span>
            <span style="font-size: 13px; color: #64748b; margin-left: 10px;">
                {{ $st->user->name ?? 'Student' }} &bull; Class {{ $st->my_class->name ?? '' }}-{{ $st->section->name ?? '' }} (Adm: {{ $st->adm_no }})
            </span>
        </div>
        <div style="display: flex; gap: 8px;">
            <button onclick="window.print()" class="btn btn-primary">
                Print 3-Fold Challan (Landscape)
            </button>
            <button onclick="window.history.back()" class="btn btn-outline">
                Back
            </button>
        </div>
    </div>

    {{-- The 3-Fold Printable Challan Sheet --}}
    <div class="challan-sheet">

        @php
            $copies = [
                ['title' => 'BANK COPY', 'class' => 'copy-bank', 'sub' => 'To be retained by Collecting Branch / Bank'],
                ['title' => 'SCHOOL COPY', 'class' => 'copy-school', 'sub' => 'To be submitted to School Accounts Department'],
                ['title' => 'STUDENT COPY', 'class' => 'copy-student', 'sub' => 'To be retained permanently by Parent / Depositor'],
            ];
        @endphp

        @foreach($copies as $copy)
            <div class="challan-column">
                <div>
                    {{-- Copy Indicator Badge --}}
                    <div class="copy-badge {{ $copy['class'] }}">
                        {{ $copy['title'] }} &bull; {{ $copy['sub'] }}
                    </div>

                    {{-- School Header --}}
                    <div class="school-header">
                        <div class="school-name">{{ $school->name }}</div>
                        <div class="school-meta">
                            @if($school->affiliation_code) Affiliation No: {{ $school->affiliation_code }} &bull; @endif
                            {{ $school->city ?? 'Campus' }}, {{ $school->state ?? '' }}
                            @if($school->phone) &bull; Ph: {{ $school->phone }} @endif
                        </div>
                    </div>

                    {{-- Challan Number & Due Date --}}
                    <div class="challan-title-bar">
                        <span class="challan-no">{{ $challanNo }}</span>
                        <span style="font-weight: 600;">Session: {{ $session }}</span>
                        <span class="challan-due">Due: {{ $dueDate }}</span>
                    </div>

                    {{-- Student Information --}}
                    <div class="student-details">
                        <div class="meta-row">
                            <span class="meta-label">Student Name:</span>
                            <span class="meta-value">{{ strtoupper($st->user->name ?? 'STUDENT') }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Admission No:</span>
                            <span class="meta-value">{{ $st->adm_no }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Class &amp; Section:</span>
                            <span class="meta-value">{{ $st->my_class->name ?? '' }} - {{ $st->section->name ?? 'A' }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Father/Guardian:</span>
                            <span class="meta-value">{{ $st->my_parent->name ?? ($st->user->parent_name ?? 'Parent / Guardian') }}</span>
                        </div>
                        <div class="meta-row">
                            <span class="meta-label">Payment Term:</span>
                            <span class="meta-value">Installment {{ $instalmentNo }} of 4</span>
                        </div>
                    </div>

                    {{-- Fee Heads Breakdown Table --}}
                    <table class="fee-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Particulars / Fee Head</th>
                                <th class="text-right">Amount (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $sn = 1; @endphp
                            @foreach($feeItems as $item)
                                <tr>
                                    <td>{{ $sn++ }}</td>
                                    <td>{{ $item['name'] }}</td>
                                    <td class="text-right">{{ number_format($item['amount'], 2) }}</td>
                                </tr>
                            @endforeach

                            @if($arrears > 0)
                                <tr>
                                    <td>{{ $sn++ }}</td>
                                    <td style="color: #dc2626; font-weight: 700;">Previous Arrears / Pending Balance</td>
                                    <td class="text-right" style="color: #dc2626; font-weight: 700;">{{ number_format($arrears, 2) }}</td>
                                </tr>
                            @endif

                            <tr class="total-row">
                                <td colspan="2">TOTAL AMOUNT PAYABLE</td>
                                <td class="text-right">₹{{ number_format($grandTotal, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>

                    {{-- Bank Details for Direct Deposit --}}
                    <div class="bank-details-box">
                        <div class="bank-title">School Collection Bank Account</div>
                        @if(!empty($school->bank_account_number) && !empty($school->bank_ifsc_code))
                            <div class="meta-row">
                                <span class="meta-label">Bank:</span>
                                <span class="meta-value">{{ $school->bank_name ?: 'Designated Settlement Bank' }}</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-label">A/C No:</span>
                                <span class="meta-value" style="letter-spacing: 0.5px;">{{ $school->bank_account_number }}</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-label">IFSC Code:</span>
                                <span class="meta-value">{{ $school->bank_ifsc_code }}</span>
                            </div>
                            <div class="meta-row">
                                <span class="meta-label">Beneficiary:</span>
                                <span class="meta-value">{{ $school->bank_account_name ?: $school->name }}</span>
                            </div>
                        @else
                            <div class="meta-row">
                                <span class="meta-label">Status:</span>
                                <span class="meta-value text-muted">Online Checkout / Accounts Counter Only</span>
                            </div>
                        @endif
                    </div>

                    {{-- Terms & Late Fee Clause --}}
                    <div class="instructions">
                        &bull; Fee must be deposited on or before <strong>{{ $dueDate }}</strong>.<br>
                        &bull; Late fee of ₹{{ number_format($school->daily_late_fine ?? 100, 2) }}/day applies past the due date.<br>
                        &bull; Cheques subject to realization. Online settlement also available via Lumora Parent Portal.
                    </div>
                </div>

                {{-- Signature Blocks --}}
                <div class="sig-block">
                    <div class="sig-box">Depositor's Sign</div>
                    <div class="sig-box">Cashier / Bursar</div>
                    <div class="sig-box">Bank Officer &amp; Stamp</div>
                </div>
            </div>
        @endforeach

    </div>

</body>
</html>
