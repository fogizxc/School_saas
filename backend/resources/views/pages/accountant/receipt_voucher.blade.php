<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt Voucher — {{ $receipt->receipt_no ?: 'LUM-REC-' . $receipt->id }}</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --lumora-navy: #10223D;
            --lumora-burgundy: #4E0D1B;
            --lumora-gold: #D5AF62;
            --lumora-border: #E2E8F0;
            --lumora-bg: #F8FAFC;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #F1F5F9;
            color: #1E293B;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px 20px;
            min-height: 100vh;
        }

        .action-bar {
            width: 100%;
            max-width: 800px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }

        .btn-primary {
            background: var(--lumora-burgundy);
            color: #FFFFFF;
        }

        .btn-primary:hover {
            background: #3B0914;
        }

        .btn-secondary {
            background: #FFFFFF;
            color: #475569;
            border-color: var(--lumora-border);
        }

        .btn-secondary:hover {
            background: #F8FAFC;
            color: #0F172A;
        }

        .receipt-card {
            width: 100%;
            max-width: 800px;
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid var(--lumora-border);
            box-shadow: 0 10px 25px rgba(16, 34, 61, 0.05);
            padding: 48px;
            position: relative;
            overflow: hidden;
        }

        .receipt-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: var(--lumora-navy);
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 110px;
            font-weight: 900;
            color: rgba(5, 150, 105, 0.04);
            letter-spacing: 12px;
            pointer-events: none;
            user-select: none;
            z-index: 0;
        }

        .receipt-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px dashed #E2E8F0;
            padding-bottom: 28px;
            margin-bottom: 28px;
            position: relative;
            z-index: 1;
        }

        .school-info h1 {
            font-size: 22px;
            font-weight: 800;
            color: var(--lumora-navy);
            letter-spacing: -0.3px;
            margin-bottom: 4px;
        }

        .school-info p {
            font-size: 12.5px;
            color: #64748B;
            line-height: 1.45;
        }

        .voucher-title-box {
            text-align: right;
        }

        .badge-voucher {
            display: inline-block;
            background: rgba(213, 175, 98, 0.15);
            color: #8C6D23;
            font-weight: 700;
            font-size: 11px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 4px;
            margin-bottom: 6px;
        }

        .voucher-no {
            font-family: 'JetBrains Mono', monospace;
            font-size: 17px;
            font-weight: 700;
            color: var(--lumora-burgundy);
            margin-bottom: 4px;
        }

        .voucher-date {
            font-size: 12px;
            color: #64748B;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            background: #F8FAFC;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 28px;
            position: relative;
            z-index: 1;
        }

        .info-item .label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: #64748B;
            letter-spacing: 0.04em;
            margin-bottom: 4px;
        }

        .info-item .value {
            font-size: 14px;
            font-weight: 600;
            color: #0F172A;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 28px;
            position: relative;
            z-index: 1;
        }

        .items-table th {
            text-align: left;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748B;
            padding: 12px 14px;
            background: #F8FAFC;
            border-bottom: 1px solid var(--lumora-border);
        }

        .items-table td {
            padding: 14px;
            font-size: 13.5px;
            border-bottom: 1px solid var(--lumora-border);
        }

        .amount-summary {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 32px;
            position: relative;
            z-index: 1;
        }

        .summary-box {
            width: 320px;
            background: #F8FAFC;
            border-radius: 12px;
            padding: 18px 20px;
            border: 1px solid var(--lumora-border);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            margin-bottom: 8px;
            color: #475569;
        }

        .summary-row.total {
            font-size: 16px;
            font-weight: 800;
            color: var(--lumora-navy);
            border-top: 1px solid var(--lumora-border);
            padding-top: 10px;
            margin-top: 10px;
            margin-bottom: 0;
        }

        .summary-row.balance {
            color: #DC2626;
            font-weight: 700;
        }

        .signatures {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding-top: 24px;
            border-top: 2px dashed #E2E8F0;
            position: relative;
            z-index: 1;
        }

        .sig-block {
            text-align: center;
            width: 200px;
        }

        .sig-line {
            border-bottom: 1px solid #94A3B8;
            margin-bottom: 6px;
            height: 36px;
        }

        .sig-title {
            font-size: 11px;
            font-weight: 700;
            color: #64748B;
            text-transform: uppercase;
        }

        .seal-stamp {
            display: inline-block;
            border: 2px solid #059669;
            color: #059669;
            padding: 6px 14px;
            border-radius: 6px;
            font-weight: 800;
            font-size: 12px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            transform: rotate(-5deg);
        }

        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }

        @media print {

            html,
            body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100%;
            }

            .action-bar {
                display: none !important;
            }

            .receipt-card {
                border: 1px solid #CBD5E1 !important;
                box-shadow: none !important;
                padding: 24px 28px !important;
                width: 100% !important;
                max-width: 100% !important;
                border-radius: 8px !important;
            }
        }
    </style>
</head>

<body>

    @if(empty($isPdf))
    <div class="action-bar">
        @if(Qs::userIsTeamAccount())
            <a href="{{ route('accountant.verifications') }}" class="btn btn-secondary">
                <i class="fa fa-arrow-left"></i> Back to Queue
            </a>
            <div style="display: flex; gap: 10px;">
                <a href="{{ route('accountant.dashboard') }}" class="btn btn-secondary">
                    <i class="fa fa-home"></i> Financial Desk
                </a>
        @else
                <a href="{{ route('parent.fees') }}" class="btn btn-secondary">
                    <i class="fa fa-arrow-left"></i> Back to Fees & Finance
                </a>
                <div style="display: flex; gap: 10px;">
            @endif
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fa fa-print"></i> Print Official Voucher
                </button>
            </div>
        </div>
    @endif

        <div class="receipt-card">
            {{-- Institutional Watermark Seal --}}
            <div
                style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); -webkit-transform: translate(-50%, -50%); opacity: {{ Qs::getSchoolWatermarkOpacity() }}; pointer-events: none; z-index: 0; text-align: center;">
                <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark"
                    style="width: 440px; height: 440px; object-fit: contain;">
            </div>

            <div class="watermark">{{ Qs::getSchoolWatermarkText() ?: 'PAID' }}</div>

            {{-- Header --}}
            @php
                $vSchool = $receipt->pr?->student?->school ?? $receipt->school ?? \App\Services\TenantContext::getSchool();
            @endphp
            <div class="receipt-header">
                <div class="school-info">
                    <img src="{{ Qs::getSchoolLogoUrl($vSchool) }}" alt="Crest"
                        style="height: 52px; width: 52px; object-fit: contain; margin-bottom: 6px;">
                    <h1>{{ strtoupper($vSchool?->name ?: (Qs::getSetting('system_name') ?: 'LUMORA CLUSTER')) }}</h1>
                    @if(Qs::getSchoolMotto($vSchool))
                        <div style="font-size: 11px; color: var(--lumora-gold); font-style: italic; margin-bottom: 3px;">
                            "{{ Qs::getSchoolMotto($vSchool) }}"</div>
                    @endif
                    <p>
                        @if($vSchool?->address || Qs::getSetting('address'))
                            {{ $vSchool?->address ?: Qs::getSetting('address') }}<br>
                        @endif
                        Phone: {{ $vSchool?->phone ?: (Qs::getSetting('phone') ?: 'Accounts Office') }} &bull; {{ $vSchool?->email ?: (Qs::getSetting('system_email') ?: 'accounts@school.edu') }}
                        @if(Qs::getSchoolWebsite($vSchool)) &bull; {{ Qs::getSchoolWebsite($vSchool) }} @endif
                        <br>
                        Academic Session: <strong>{{ $receipt->year ?: '2026-2027' }}</strong>
                        @if(Qs::getSchoolAffiliation($vSchool)) &bull; Affil Code:
                        <strong>{{ Qs::getSchoolAffiliation($vSchool) }}</strong> @endif
                    </p>
                </div>
                <div class="voucher-title-box">
                    <span class="badge-voucher">Official Fee Receipt</span>
                    <div class="voucher-no">
                        {{ $receipt->receipt_no ?: ('LUM-' . date('Y') . '-REC-' . str_pad($receipt->id, 5, '0', STR_PAD_LEFT)) }}
                    </div>
                    <div class="voucher-date">
                        <i class="far fa-calendar-alt"></i>
                        {{ $receipt->verified_at ? \Carbon\Carbon::parse($receipt->verified_at)->format('d M, Y h:i A') : $receipt->created_at->format('d M, Y') }}
                    </div>
                </div>
            </div>

            {{-- Info Grid --}}
            <div class="info-grid">
                <div class="info-item">
                    <div class="label">Student Full Name</div>
                    <div class="value">{{ $receipt->pr->student->name ?? 'Student' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">Admission / Roll No</div>
                    <div class="value">{{ $receipt->pr->student->student_record->adm_no ?? 'ADM-001' }}</div>
                </div>
                <div class="info-item">
                    <div class="label">Class & Section</div>
                    <div class="value">
                        {{ $receipt->pr->student->student_record->my_class->name ?? 'General Class' }}
                        @if($receipt->pr->student->student_record->section)
                            &bull; Section {{ $receipt->pr->student->student_record->section->name }}
                        @endif
                    </div>
                </div>
                <div class="info-item">
                    <div class="label">Payment Mode & Ref</div>
                    <div class="value" style="font-family: 'JetBrains Mono', monospace; font-size: 13px;">
                        {{ strtoupper(str_replace('_', ' ', $receipt->payment_method)) }} &bull;
                        {{ $receipt->transaction_reference ?: 'COUNTER-CASH' }}
                    </div>
                </div>
            </div>

            {{-- Items Table --}}
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Fee Category / Head</th>
                        <th>Fee Title & Term</th>
                        <th style="text-align: right; width: 140px;">Amount Paid</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>1</td>
                        <td>
                            <strong>{{ strtoupper($receipt->pr->payment->fee_head ?? 'Tuition Fee') }}</strong>
                        </td>
                        <td>
                            {{ $receipt->pr->payment->title ?? 'Session Fee Structure' }}
                            @if($receipt->notes)
                                <div style="font-size: 12px; color: #64748B; margin-top: 4px;">
                                    Note: {{ $receipt->notes }}
                                </div>
                            @endif
                        </td>
                        <td style="text-align: right; font-weight: 700; color: #059669; font-size: 15px;">
                            ₹{{ number_format($receipt->amt_paid, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- Amount Summary --}}
            <div class="amount-summary">
                <div class="summary-box">
                    <div class="summary-row">
                        <span>Total Fee Billed:</span>
                        <span>₹{{ number_format($receipt->pr->payment->amount ?? $receipt->amt_paid, 2) }}</span>
                    </div>
                    @if($receipt->pr && $receipt->pr->concession_amount > 0)
                        <div class="summary-row" style="color: #0F766E;">
                            <span>Concession / Scholarship:</span>
                            <span>-₹{{ number_format($receipt->pr->concession_amount, 2) }}</span>
                        </div>
                    @endif
                    <div class="summary-row total">
                        <span>Amount Paid (This Voucher):</span>
                        <span style="color: #059669;">₹{{ number_format($receipt->amt_paid, 2) }}</span>
                    </div>
                    <div class="summary-row balance" style="margin-top: 8px;">
                        <span>Remaining Balance:</span>
                        <span>₹{{ number_format($receipt->balance, 2) }}</span>
                    </div>
                </div>
            </div>

            {{-- Signatures & Verification --}}
            <div class="signatures">
                <div class="sig-block">
                    @if(Qs::getSchoolSealStampUrl())
                        <img src="{{ Qs::getSchoolSealStampUrl() }}" alt="Official Stamp"
                            style="max-height: 60px; max-width: 130px; object-fit: contain; margin-bottom: 4px;">
                    @else
                        <div class="seal-stamp">
                            <i class="fa fa-check-circle"></i> VERIFIED & RECORDED
                        </div>
                    @endif
                    <div style="font-size: 11px; color: #64748B; margin-top: 6px;">
                        Verified by: <strong>{{ $receipt->verifier->name ?? 'Accountant Desk' }}</strong>
                    </div>
                </div>

                <div class="sig-block">
                    @if(Qs::getSchoolBursarSignatureUrl())
                        <div
                            style="height: 44px; display: flex; align-items: flex-end; justify-content: center; margin-bottom: 2px;">
                            <img src="{{ Qs::getSchoolBursarSignatureUrl() }}" alt="Bursar Signature"
                                style="max-height: 44px; max-width: 160px; object-fit: contain;">
                        </div>
                    @endif
                    <div class="sig-line"></div>
                    <div class="sig-title">Cashier / Bursar Signature</div>
                </div>
            </div>
        </div>

</body>

</html>