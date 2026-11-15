<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt_{{ $pr->ref_no }}_{{ $sr->user->name ?? 'Student' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --lumora-navy: #14243A;
            --lumora-cream: #F5F0E6;
            --lumora-burgundy: #762E42;
            --lumora-grey: #D8DCE2;
            --lumora-gold: #C5A059;
            --lumora-dark: #0D1726;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #E8ECEF;
            color: #2D3748;
            padding: 30px 15px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .receipt-container {
            max-width: 820px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(20, 36, 58, 0.12);
            overflow: hidden;
            border: 1px solid var(--lumora-grey);
            position: relative;
        }

        /* Top Action Bar (hidden during print) */
        .action-bar {
            background: var(--lumora-navy);
            color: #fff;
            padding: 12px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }

        .btn-print {
            background: var(--lumora-gold);
            color: var(--lumora-dark);
        }
        .btn-print:hover {
            background: #d4af37;
        }

        .btn-back {
            background: rgba(255,255,255,0.15);
            color: #fff;
            margin-right: 10px;
        }

        /* Receipt Header */
        .receipt-header {
            background: linear-gradient(135deg, var(--lumora-navy) 0%, #1e3656 100%);
            color: #fff;
            padding: 35px 40px 25px;
            border-bottom: 4px solid var(--lumora-gold);
            position: relative;
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .school-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .school-logo {
            width: 75px;
            height: 75px;
            object-fit: contain;
            border-radius: 12px;
            background: #fff;
            padding: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .school-name {
            font-family: 'Cinzel', Georgia, serif;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.5px;
            color: #FFFFFF;
            margin-bottom: 4px;
        }

        .school-meta {
            font-size: 13px;
            color: #D8DCE2;
            line-height: 1.4;
        }

        .receipt-badge-box {
            text-align: right;
        }

        .doc-title {
            font-family: 'Cinzel', Georgia, serif;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 1px;
            color: var(--lumora-gold);
            text-transform: uppercase;
        }

        .receipt-badge {
            display: inline-block;
            margin-top: 8px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-verified {
            background: #28a745;
            color: #fff;
        }

        .badge-pending {
            background: #ffc107;
            color: #000;
        }

        /* Meta Bar */
        .meta-bar {
            background: var(--lumora-cream);
            border-bottom: 1px solid var(--lumora-grey);
            padding: 14px 40px;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            font-size: 13px;
        }

        .meta-item .label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            color: #718096;
            margin-bottom: 3px;
        }

        .meta-item .val {
            font-weight: 700;
            color: var(--lumora-navy);
        }

        /* Body Sections */
        .receipt-body {
            padding: 30px 40px;
            position: relative;
            z-index: 1;
        }

        .section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--lumora-burgundy);
            border-bottom: 2px solid var(--lumora-grey);
            padding-bottom: 6px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 80px 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            align-items: center;
        }

        .student-photo {
            width: 75px;
            height: 75px;
            border-radius: 10px;
            object-fit: cover;
            border: 2px solid var(--lumora-grey);
        }

        .info-col p {
            font-size: 13px;
            margin-bottom: 6px;
            color: #4A5568;
        }

        .info-col p strong {
            color: var(--lumora-navy);
            display: inline-block;
            width: 110px;
        }

        /* Fee Table */
        .fee-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            font-size: 13px;
        }

        .fee-table th {
            background: var(--lumora-navy);
            color: #fff;
            padding: 10px 14px;
            font-weight: 600;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
        }

        .fee-table td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--lumora-grey);
            color: #2D3748;
        }

        .fee-table tbody tr:nth-child(even) {
            background-color: #F8FAFC;
        }

        .text-right {
            text-align: right;
        }

        .total-box {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 30px;
        }

        .total-card {
            width: 320px;
            background: var(--lumora-cream);
            border: 1px solid var(--lumora-grey);
            border-radius: 10px;
            padding: 15px;
            font-size: 13px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            color: #4A5568;
        }

        .total-row.grand {
            border-top: 2px solid var(--lumora-navy);
            padding-top: 8px;
            margin-top: 8px;
            font-size: 15px;
            font-weight: 800;
            color: var(--lumora-burgundy);
        }

        /* Payment Details & Verification Stamp */
        .verification-footer {
            display: grid;
            grid-template-columns: 1fr 200px;
            gap: 25px;
            border-top: 1px dashed var(--lumora-grey);
            padding-top: 25px;
            align-items: center;
        }

        .verification-details p {
            font-size: 12px;
            color: #4A5568;
            margin-bottom: 5px;
        }

        .verification-details p strong {
            color: var(--lumora-navy);
        }

        .stamp-box {
            text-align: center;
            border: 2px dashed var(--lumora-burgundy);
            border-radius: 10px;
            padding: 12px;
            background: rgba(118, 46, 66, 0.03);
        }

        .stamp-title {
            font-size: 10px;
            font-weight: 800;
            color: var(--lumora-burgundy);
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .stamp-verifier {
            font-size: 12px;
            font-weight: 700;
            color: var(--lumora-navy);
            margin: 4px 0;
        }

        .stamp-date {
            font-size: 10px;
            color: #718096;
        }

        /* Legal / Platform notice */
        .receipt-notes {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid var(--lumora-grey);
            font-size: 11px;
            color: #718096;
            text-align: center;
        }

        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }

        @media print {
            html, body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100%;
            }
            .action-bar {
                display: none !important;
            }
            .receipt-container {
                box-shadow: none !important;
                border: 1px solid #d8dce2 !important;
                width: 100% !important;
                max-width: 100% !important;
                border-radius: 8px !important;
            }
            .receipt-header {
                background: #14243A !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

<div class="receipt-container">
    {{-- Action Bar --}}
    <div class="action-bar">
        <div>
            <span style="font-weight: 600; font-size: 13px;">Lumora Institutional Billing Desk</span>
        </div>
        <div>
            <a href="javascript:history.back()" class="btn btn-back">&larr; Back</a>
            <a href="{{ route('payments.pdf_receipts', Qs::hash($pr->id)) }}" class="btn btn-print" style="background: var(--lumora-burgundy); color: #FFFFFF; border: 1px solid var(--lumora-gold); margin-right: 8px;">
                Download PDF
            </a>
            <button onclick="window.print()" class="btn btn-print">
                <svg style="width: 15px; height: 15px; margin-right: 6px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                Print / Save PDF
            </button>
        </div>
    </div>

    {{-- Official Receipt Header --}}
    <div class="receipt-header">
        <div class="header-top">
            <div class="school-info">
                @php
                    $logo = Qs::getSchoolLogoUrl();
                @endphp
                <img src="{{ $logo }}" alt="Logo" class="school-logo" style="object-fit: contain;">
                <div>
                    <h1 class="school-name">{{ strtoupper(Qs::getSetting('system_name')) }}</h1>
                    <div class="school-meta">{{ $s['address'] ?? 'Official Campus Address' }}</div>
                    <div class="school-meta">Contact: {{ $s['phone'] ?? '+1 800 LUMORA' }} &bull; Email: {{ $s['system_email'] ?? 'bursar@school.edu' }}</div>
                </div>
            </div>

            <div class="receipt-badge-box">
                <div class="doc-title">Fee Receipt</div>
                @php
                    $isVerified = $pr->paid || ($receipts->whereIn('status', ['issued', 'verified'])->count() > 0);
                @endphp
                <div class="receipt-badge {{ $isVerified ? 'badge-verified' : 'badge-pending' }}">
                    {{ $isVerified ? 'Verified & Issued' : 'Pending Verification' }}
                </div>
            </div>
        </div>
    </div>

    {{-- Metadata Bar --}}
    <div class="meta-bar">
        <div class="meta-item">
            <div class="label">Receipt Reference</div>
            <div class="val">{{ $pr->ref_no }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Date & Time</div>
            <div class="val">{{ $pr->updated_at ? $pr->updated_at->format('d M Y, h:i A') : date('d M Y') }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Academic Session</div>
            <div class="val">{{ $pr->year }}</div>
        </div>
        <div class="meta-item">
            <div class="label">Account Status</div>
            <div class="val" style="color: {{ $pr->balance <= 0 ? '#28a745' : '#dc3545' }};">
                {{ $pr->balance <= 0 ? 'CLEARED / PAID' : 'BALANCE DUE' }}
            </div>
        </div>
    </div>

    {{-- Receipt Body --}}
    <div class="receipt-body">
        {{-- Institutional Watermark Seal --}}
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); -webkit-transform: translate(-50%, -50%); opacity: 0.045; pointer-events: none; z-index: 0; text-align: center;">
            <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark" style="width: 440px; height: 440px; object-fit: contain;">
        </div>

        {{-- Student Profile --}}
        <div class="section-title">
            <span>Student Information</span>
            <span>ADM: {{ $sr->adm_no ?? 'N/A' }}</span>
        </div>

        <div class="info-grid">
            <img src="{{ $sr->user->photo ?? asset('assets/images/user.png') }}" alt="Student" class="student-photo">
            <div class="info-col">
                <p><strong>Student Name:</strong> {{ $sr->user->name ?? 'N/A' }}</p>
                <p><strong>Class:</strong> {{ $sr->my_class->name ?? '-' }} ({{ $sr->section->name ?? '-' }})</p>
                <p><strong>Gender / Blood:</strong> {{ $sr->user->gender ?? '-' }} / {{ $sr->user->blood_group ?? '-' }}</p>
            </div>
            <div class="info-col">
                <p><strong>Parent / Guardian:</strong> {{ $sr->my_parent->name ?? 'Parent' }}</p>
                <p><strong>Guardian Phone:</strong> {{ $sr->my_parent->phone ?? $sr->user->phone ?? '-' }}</p>
                <p><strong>Payment Account:</strong> {{ $sr->user->username ?? '-' }}</p>
            </div>
        </div>

        {{-- Fee Breakdown Table --}}
        <div class="section-title">
            <span>Fee Item & Payment Breakdown</span>
            <span>Ref Code: {{ $payment->ref_no }}</span>
        </div>

        <table class="fee-table">
            <thead>
                <tr>
                    <th>Fee Schedule / Title</th>
                    <th>Fee Head</th>
                    <th class="text-right">Scheduled Fee</th>
                    <th class="text-right">Concession</th>
                    <th class="text-right">Amount Paid</th>
                    <th class="text-right">Remaining Balance</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>{{ $payment->title }}</strong>
                        @if($payment->description)
                            <div style="font-size: 11px; color: #718096;">{{ $payment->description }}</div>
                        @endif
                    </td>
                    <td><span style="text-transform: capitalize;">{{ str_replace('_', ' ', $payment->fee_head ?? 'tuition') }}</span></td>
                    <td class="text-right">${{ number_format($payment->amount, 2) }}</td>
                    <td class="text-right">${{ number_format($pr->concession_amount ?? 0, 2) }}</td>
                    <td class="text-right" style="color: #28a745; font-weight: 700;">${{ number_format($pr->amt_paid ?? 0, 2) }}</td>
                    <td class="text-right" style="color: {{ $pr->balance <= 0 ? '#28a745' : '#dc3545' }}; font-weight: 700;">
                        ${{ number_format($pr->balance ?? 0, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>

        {{-- Transaction Receipts Sub-ledger --}}
        @if($receipts && $receipts->count() > 0)
        <div class="section-title" style="margin-top: 20px;">
            <span>Transaction Payment History (Installments & Offline Submissions)</span>
        </div>
        <table class="fee-table" style="font-size: 12px; margin-bottom: 20px;">
            <thead>
                <tr style="background: #2D3748;">
                    <th>Receipt No</th>
                    <th>Method</th>
                    <th>Transaction / UTR Reference</th>
                    <th>Date Verified</th>
                    <th class="text-right">Installment Paid</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($receipts as $rc)
                <tr>
                    <td><code>{{ $rc->receipt_no ?: ('REC-'.$rc->id) }}</code></td>
                    <td style="text-transform: uppercase;">{{ str_replace('_', ' ', $rc->payment_method ?? 'cash') }}</td>
                    <td><code>{{ $rc->transaction_reference ?: 'N/A' }}</code></td>
                    <td>{{ $rc->verified_at ? \Carbon\Carbon::parse($rc->verified_at)->format('d M Y, h:i A') : $rc->created_at->format('d M Y') }}</td>
                    <td class="text-right font-weight-bold" style="color: #28a745;">${{ number_format($rc->amt_paid, 2) }}</td>
                    <td>
                        @if(in_array($rc->status, ['issued', 'verified']))
                            <span style="color: #28a745; font-weight: 700;">&bull; Verified</span>
                        @elseif($rc->status == 'pending_verification')
                            <span style="color: #e0a800; font-weight: 700;">&bull; Pending Review</span>
                        @elseif($rc->status == 'reversed')
                            <span style="color: #6c757d; font-weight: 700;">&bull; Reversed</span>
                        @else
                            <span style="color: #dc3545; font-weight: 700;">&bull; {{ ucfirst($rc->status) }}</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        {{-- Total Calculation Summary Card --}}
        <div class="total-box">
            <div class="total-card">
                <div class="total-row">
                    <span>Base Amount:</span>
                    <span>${{ number_format($payment->amount, 2) }}</span>
                </div>
                @if($pr->concession_amount > 0)
                <div class="total-row">
                    <span>Scholarship / Concession:</span>
                    <span style="color: #28a745;">-${{ number_format($pr->concession_amount, 2) }}</span>
                </div>
                @endif
                @if($pr->late_fee_amount > 0)
                <div class="total-row">
                    <span>Late Fee Charge:</span>
                    <span style="color: #dc3545;">+${{ number_format($pr->late_fee_amount, 2) }}</span>
                </div>
                @endif
                <div class="total-row">
                    <span>Total Amount Paid:</span>
                    <span style="color: #28a745; font-weight: 700;">${{ number_format($pr->amt_paid ?? 0, 2) }}</span>
                </div>
                <div class="total-row grand">
                    <span>Outstanding Due:</span>
                    <span>${{ number_format($pr->balance ?? 0, 2) }}</span>
                </div>
            </div>
        </div>

        {{-- Verification Footer & Stamp --}}
        <div class="verification-footer">
            <div class="verification-details">
                <p><strong>Verification Mode:</strong> School Finance Counter & Certified Ledger</p>
                <p><strong>Transaction Security:</strong> Server-side signed & auditable under Tenant Context</p>
                <p><strong>Issuing Authority:</strong> {{ Qs::getSetting('system_name') }} Finance Desk</p>
            </div>

            <div class="stamp-box">
                <div class="stamp-title">Verified Official Receipt</div>
                <div class="stamp-verifier">ACCOUNTANT CERTIFIED</div>
                <div class="stamp-date">{{ date('d M Y') }}</div>
                <svg style="width: 42px; height: 42px; margin: 4px auto; display: block; color: var(--lumora-burgundy);" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                </svg>
                <div style="font-size: 9px; color: #718096;">DIGITALLY VALIDATED</div>
            </div>
        </div>

        {{-- Notes --}}
        <div class="receipt-notes">
            This is an official computer-generated receipt issued through <strong>Lumora Education Management Platform</strong>. All financial transactions are logged in an immutable audit ledger. For inquiries or discrepancies, please contact the school bursar desk.
        </div>
    </div>
</div>

</body>
</html>
