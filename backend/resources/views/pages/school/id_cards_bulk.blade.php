<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk ID Cards Batch — {{ $school->name }} ({{ $students->count() }} Cards)</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-color: {{ $school->theme_color ?: '#10223D' }};
            --gold-accent: #D5AF62;
            --burgundy: #4E0D1B;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #F1F5F9;
            color: #1E293B;
            padding: 20px;
        }

        /* Toolbar */
        .no-print-toolbar {
            max-width: 900px;
            margin: 0 auto 20px auto;
            background: #10223D;
            color: #FFFFFF;
            padding: 12px 20px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 14px rgba(0,0,0,0.15);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 700;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            border: none;
        }
        .btn-print {
            background: var(--gold-accent);
            color: #10223D;
        }
        .btn-back {
            background: rgba(255,255,255,0.18);
            color: #FFFFFF;
        }

        /* 8-Card Grid Layout (2 cols x 4 rows per A4 page) */
        .sheet-container {
            max-width: 820px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .bulk-card {
            background: #FFFFFF;
            border: 1.5px dashed #CBD5E1;
            border-radius: 10px;
            overflow: hidden;
            height: 200px;
            display: flex;
            flex-direction: column;
            position: relative;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .card-header-band {
            background: var(--brand-color);
            color: #FFFFFF;
            padding: 6px 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 2px solid var(--gold-accent);
        }
        .card-crest {
            width: 28px;
            height: 28px;
            object-fit: contain;
            background: #FFFFFF;
            border-radius: 50%;
            padding: 2px;
            flex-shrink: 0;
        }
        .card-school-name {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .card-school-motto {
            font-size: 7px;
            color: var(--gold-accent);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .card-content {
            flex: 1;
            padding: 6px 10px;
            display: flex;
            gap: 10px;
        }

        .card-photo-box {
            width: 66px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .card-photo {
            width: 64px;
            height: 76px;
            object-fit: cover;
            border-radius: 4px;
            border: 1.5px solid var(--gold-accent);
        }
        .card-type-tag {
            background: var(--burgundy);
            color: #FFFFFF;
            font-size: 7px;
            font-weight: 800;
            padding: 2px 4px;
            border-radius: 3px;
            margin-top: 3px;
            text-align: center;
            width: 100%;
        }

        .card-meta {
            flex: 1;
            font-size: 8.5px;
            line-height: 1.35;
        }
        .card-student-name {
            font-size: 11px;
            font-weight: 800;
            color: #10223D;
            text-transform: uppercase;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .meta-line {
            display: flex;
            gap: 4px;
        }
        .meta-key {
            color: #64748B;
            width: 52px;
        }
        .meta-val {
            color: #0F172A;
            font-weight: 700;
        }

        .card-bottom-band {
            padding: 2px 10px 4px 10px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-top: 1px dashed #E2E8F0;
        }
        .card-barcode {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            letter-spacing: 2px;
            color: #10223D;
        }
        .card-sig-container {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .card-sig-img {
            max-height: 18px;
            max-width: 55px;
            object-fit: contain;
        }
        .card-sig-lbl {
            font-size: 6px;
            color: #64748B;
            font-weight: 700;
            border-top: 1px solid #CBD5E1;
            padding-top: 1px;
            width: 55px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm 6mm;
            }
            .no-print-toolbar {
                display: none !important;
            }
            body {
                background: #FFFFFF !important;
                padding: 0 !important;
            }
            .sheet-container {
                max-width: 100% !important;
                gap: 6mm !important;
            }
            .bulk-card {
                border: 1px dashed #94A3B8 !important;
                box-shadow: none !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>

    {{-- Non-Print Control Toolbar --}}
    <div class="no-print-toolbar">
        <div>
            <strong>Cohort PVC ID Card Batch</strong> &bull;
            {{ $school->name }} &bull; <strong>{{ $students->count() }}</strong> Cards in Queue
        </div>
        <div style="display: flex; gap: 8px;">
            @php
                $bulkBackRoute = Qs::userIsAccountManager() ? route('account_manager.id_cards') : (Qs::userIsSchoolOwner() ? route('owner.id_cards') : route('school.id_cards'));
                $bulkPdfRoute = Qs::userIsAccountManager() ? route('account_manager.id_cards.bulk.pdf', request()->query()) : (Qs::userIsSchoolOwner() ? route('owner.id_cards.bulk.pdf', request()->query()) : route('school.id_cards.bulk.pdf', request()->query()));
            @endphp
            <a href="{{ $bulkBackRoute }}" class="btn btn-back">
                &larr; Back to Studio
            </a>
            <a href="{{ $bulkPdfRoute }}" class="btn btn-print" style="background: #4E0D1B; color: #FFFFFF;">
                Download PDF
            </a>
            <button type="button" class="btn btn-print" onclick="window.print()">
                Print Cohort Batch
            </button>
        </div>
    </div>

    {{-- 8-Card Sheet Grid --}}
    <div class="sheet-container">
        @forelse($students as $st)
            @php
                $user = $st->user;
                $photo = $user && $user->photo ? $user->photo : Qs::getDefaultUserImage();
            @endphp
            <div class="bulk-card">
                <div class="card-header-band">
                    <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Logo" class="card-crest">
                    <div style="min-width: 0; flex: 1;">
                        <div class="card-school-name">{{ $school->name }}</div>
                        <div class="card-school-motto">{{ Qs::getSchoolMotto() ?: 'Academic Distinction' }}</div>
                    </div>
                </div>

                <div class="card-content">
                    <div class="card-photo-box">
                        <img src="{{ $photo }}" alt="{{ $user->name ?? 'Scholar' }}" class="card-photo" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                        <div class="card-type-tag">STUDENT</div>
                    </div>

                    <div class="card-meta">
                        <div class="card-student-name">{{ $user->name ?? 'Scholar Name' }}</div>
                        <div class="meta-line">
                            <span class="meta-key">Adm No:</span>
                            <span class="meta-val">{{ $st->adm_no ?: 'LUM-' . $st->id }}</span>
                        </div>
                        <div class="meta-line">
                            <span class="meta-key">Class:</span>
                            <span class="meta-val">{{ $st->my_class->name ?? 'Primary' }} @if($st->section) ({{ $st->section->name }}) @endif</span>
                        </div>
                        <div class="meta-line">
                            <span class="meta-key">Roll No:</span>
                            <span class="meta-val">{{ $st->roll_number ?: '01' }}</span>
                        </div>
                        <div class="meta-line">
                            <span class="meta-key">Emergency:</span>
                            <span class="meta-val" style="font-size: 8px;">{{ $st->emergency_contact_phone ?: ($st->my_parent->phone ?? $school->phone) }}</span>
                        </div>
                    </div>
                </div>

                <div class="card-bottom-band">
                    <div class="card-barcode">
                        <img src="{{ \App\Helpers\BarcodeSvg::toDataUri($st->adm_no ?: ('STU-' . $st->id), 22, 1.1, '#10223D') }}" alt="Student ID Barcode" style="height: 22px; max-width: 135px; display: block;">
                    </div>
                    <div class="card-sig-container">
                        @if($school->principal_signature)
                            <img src="{{ $school->principal_signature }}" alt="Sig" class="card-sig-img">
                        @else
                            <div style="font-size: 8px; font-weight: 700; color: var(--burgundy);">{{ $school->principal_name ?: (\App\Helpers\Qs::getSetting('principal_name', $school->id) ?: 'Principal') }}</div>
                        @endif
                        <div class="card-sig-lbl">HEAD OF SCHOOL</div>
                    </div>
                </div>
            </div>
        @empty
            <div style="grid-column: span 2; text-align: center; padding: 40px; background: #FFFFFF; border-radius: 8px;">
                <p>No student records found to generate batch cards.</p>
            </div>
        @endforelse
    </div>

</body>
</html>
