<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student ID Badge — {{ $student->user->name ?? 'Scholar' }} ({{ $student->adm_no ?: $student->id }})</title>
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 30px 15px;
        }

        /* Non-print action toolbar */
        .toolbar {
            width: 100%;
            max-width: 780px;
            background: #10223D;
            color: #FFFFFF;
            padding: 12px 20px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.12);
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
            transition: all 0.15s ease;
        }
        .btn-print {
            background: var(--gold-accent);
            color: #10223D;
        }
        .btn-print:hover {
            background: #C49E4F;
        }
        .btn-back {
            background: rgba(255,255,255,0.15);
            color: #FFFFFF;
        }
        .btn-back:hover {
            background: rgba(255,255,255,0.25);
        }

        /* Container for front & back cards */
        .cards-stage {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            justify-content: center;
            align-items: flex-start;
        }

        /* CR80 Standard Dimensions: 85.6mm x 53.98mm (~324px x 204px at 96dpi, 1012px x 638px at 300dpi) */
        .cr80-card {
            width: 340px;
            height: 215px;
            background: #FFFFFF;
            border-radius: 12px;
            border: 2px solid #D5AF62;
            box-shadow: 0 12px 30px rgba(16, 34, 61, 0.15);
            overflow: hidden;
            position: relative;
            display: flex;
            flex-direction: column;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* Front Card Header */
        .cr80-header {
            background: var(--brand-color);
            color: #FFFFFF;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 2px solid var(--gold-accent);
        }
        .cr80-crest {
            width: 34px;
            height: 34px;
            object-fit: contain;
            background: #FFFFFF;
            border-radius: 50%;
            padding: 2px;
            border: 1px solid var(--gold-accent);
            flex-shrink: 0;
        }
        .cr80-school-title {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            line-height: 1.15;
            color: #FFFFFF;
        }
        .cr80-school-motto {
            font-size: 7.5px;
            color: var(--gold-accent);
            font-style: italic;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 250px;
        }

        /* Front Card Body */
        .cr80-body {
            flex: 1;
            padding: 8px 12px;
            display: flex;
            gap: 10px;
            background: #FFFFFF;
            position: relative;
        }

        .cr80-photo-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 80px;
            flex-shrink: 0;
        }
        .cr80-photo {
            width: 76px;
            height: 90px;
            object-fit: cover;
            border-radius: 6px;
            border: 2px solid var(--gold-accent);
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        .cr80-badge-student {
            background: var(--burgundy);
            color: #FFFFFF;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 0.5px;
            padding: 2px 6px;
            border-radius: 4px;
            margin-top: 4px;
            text-align: center;
            width: 100%;
        }

        .cr80-details {
            flex: 1;
            font-size: 9.5px;
            line-height: 1.4;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }
        .cr80-name {
            font-size: 13px;
            font-weight: 800;
            color: #10223D;
            text-transform: uppercase;
            letter-spacing: -0.2px;
            line-height: 1.15;
            margin-bottom: 4px;
        }
        .cr80-row {
            display: flex;
            gap: 4px;
            margin-bottom: 2px;
        }
        .cr80-lbl {
            color: #64748B;
            width: 60px;
            font-weight: 600;
        }
        .cr80-val {
            color: #0F172A;
            font-weight: 700;
        }

        /* Front Card Footer with Signature & Barcode */
        .cr80-footer {
            height: 38px;
            padding: 0 12px 6px 12px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            background: #FFFFFF;
            border-top: 1px dashed #E2E8F0;
        }
        .cr80-barcode {
            font-family: 'JetBrains Mono', monospace;
            font-size: 13px;
            letter-spacing: 2px;
            color: #10223D;
            line-height: 1;
        }
        .cr80-sig-block {
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .cr80-sig-img {
            max-height: 20px;
            max-width: 65px;
            object-fit: contain;
        }
        .cr80-sig-fallback {
            font-family: 'Brush Script MT', 'Dancing Script', cursive;
            font-size: 11px;
            color: var(--burgundy);
            line-height: 1;
        }
        .cr80-sig-title {
            font-size: 6.5px;
            font-weight: 800;
            color: #64748B;
            border-top: 1px solid #94A3B8;
            padding-top: 1px;
            letter-spacing: 0.5px;
            width: 70px;
        }

        /* BACK CARD DESIGN */
        .cr80-back-header {
            background: #F8FAFC;
            padding: 6px 12px;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .cr80-back-title {
            font-size: 8.5px;
            font-weight: 800;
            text-transform: uppercase;
            color: #475569;
            letter-spacing: 0.5px;
        }
        .cr80-back-body {
            flex: 1;
            padding: 8px 12px;
            font-size: 8.5px;
            line-height: 1.45;
            color: #334155;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .cr80-return-policy {
            font-size: 7.5px;
            color: #64748B;
            font-style: italic;
            border-top: 1px solid #E2E8F0;
            padding-top: 4px;
            margin-top: 4px;
        }
        .cr80-back-footer {
            padding: 4px 12px 6px 12px;
            background: #F8FAFC;
            border-top: 1px solid #E2E8F0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        @media print {
            .toolbar {
                display: none !important;
            }
            body {
                background: #FFFFFF !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .cards-stage {
                gap: 15mm !important;
                padding: 10mm !important;
            }
            .cr80-card {
                box-shadow: none !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
    </style>
</head>
<body>

    {{-- Non-Print Control Toolbar --}}
    <div class="toolbar">
        <div>
            <strong>ISO CR80 Official Identification Badge</strong> &bull;
            {{ $student->user->name ?? 'Scholar' }} ({{ $student->adm_no ?: $student->id }})
        </div>
        <div style="display: flex; gap: 8px;">
            @php
                $idCardBackRoute = Qs::userIsAccountManager() ? route('account_manager.id_cards', ['class_id' => $student->my_class_id]) : (Qs::userIsSchoolOwner() ? route('owner.id_cards', ['class_id' => $student->my_class_id]) : route('school.id_cards', ['class_id' => $student->my_class_id]));
                $idCardPdfRoute = Qs::userIsAccountManager() ? route('account_manager.id_cards.student.pdf', $student->id) : (Qs::userIsSchoolOwner() ? route('owner.id_cards.student.pdf', $student->id) : route('school.id_cards.student.pdf', $student->id));
            @endphp
            <a href="{{ $idCardBackRoute }}" class="btn btn-back">
                &larr; Return to Studio
            </a>
            <a href="{{ $idCardPdfRoute }}" class="btn btn-print" style="background: #4E0D1B; color: #FFFFFF;">
                Download PDF
            </a>
            <button type="button" class="btn btn-print" onclick="window.print()">
                Print / Save PVC Badge
            </button>
        </div>
    </div>

    {{-- CR80 Side-by-Side Printable Card Deck --}}
    <div class="cards-stage">

        {{-- FRONT SIDE --}}
        <div class="cr80-card">
            {{-- Header --}}
            <div class="cr80-header">
                <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Crest" class="cr80-crest">
                <div style="flex: 1; min-width: 0;">
                    <div class="cr80-school-title">{{ $school->name }}</div>
                    <div class="cr80-school-motto">{{ Qs::getSchoolMotto() ?: 'Excellence • Discipline • Leadership' }}</div>
                </div>
            </div>

            {{-- Body --}}
            <div class="cr80-body">
                <div class="cr80-photo-wrap">
                    @php
                        $userPhoto = $student->user && $student->user->photo ? $student->user->photo : Qs::getDefaultUserImage();
                    @endphp
                    <img src="{{ $userPhoto }}" alt="{{ $student->user->name ?? 'Student' }}" class="cr80-photo" onerror="this.onerror=null;this.src='{{ Qs::getDefaultUserImage() }}';">
                    <div class="cr80-badge-student">STUDENT PASS</div>
                </div>

                <div class="cr80-details">
                    <div class="cr80-name">{{ $student->user->name ?? 'Student' }}</div>
                    <div class="cr80-row">
                        <span class="cr80-lbl">Adm No:</span>
                        <span class="cr80-val">{{ $student->adm_no ?: 'LUM-' . $student->id }}</span>
                    </div>
                    <div class="cr80-row">
                        <span class="cr80-lbl">Class:</span>
                        <span class="cr80-val">{{ $student->my_class->name ?? 'Primary' }} @if($student->section) ({{ $student->section->name }}) @endif</span>
                    </div>
                    <div class="cr80-row">
                        <span class="cr80-lbl">Roll No:</span>
                        <span class="cr80-val">{{ $student->roll_number ?: '01' }}</span>
                    </div>
                    <div class="cr80-row">
                        <span class="cr80-lbl">DOB / Age:</span>
                        <span class="cr80-val">{{ $student->user && $student->user->dob ? \Carbon\Carbon::parse($student->user->dob)->format('d/m/Y') : ($student->age ? $student->age . ' yrs' : 'N/A') }}</span>
                    </div>
                    <div class="cr80-row">
                        <span class="cr80-lbl">Session:</span>
                        <span class="cr80-val">{{ $student->session ?: Qs::getCurrentSession() }}</span>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="cr80-footer">
                <div class="cr80-barcode">
                    <img src="{{ \App\Helpers\BarcodeSvg::toDataUri($student->adm_no ?: ('STU-' . $student->id), 22, 1.2, '#10223D') }}" alt="Student ID Barcode" style="height: 22px; max-width: 145px; display: block;">
                </div>
                <div class="cr80-sig-block">
                    @if($school->principal_signature)
                        <img src="{{ $school->principal_signature }}" alt="Principal Signature" class="cr80-sig-img">
                    @else
                        <div class="cr80-sig-fallback" style="font-family: inherit; font-size: 9px;">{{ $school->principal_name ?: (\App\Helpers\Qs::getSetting('principal_name', $school->id) ?: 'Principal') }}</div>
                    @endif
                    <div class="cr80-sig-title">HEAD OF SCHOOL</div>
                </div>
            </div>
        </div>

        {{-- BACK SIDE --}}
        <div class="cr80-card">
            <div class="cr80-back-header">
                <span class="cr80-back-title">Security &amp; Emergency Protocols</span>
                @if($school->affiliation_code)
                    <span style="font-size: 7.5px; font-weight: 700; color: #0F172A; background: #E2E8F0; padding: 2px 4px; border-radius: 3px;">
                        AFFIL: {{ $school->affiliation_code }}
                    </span>
                @endif
            </div>

            <div class="cr80-back-body">
                <div>
                    <div><strong>Emergency Contact:</strong> {{ $student->emergency_contact_name ?: ($student->my_parent->name ?? 'Guardian Office') }}</div>
                    <div><strong>Emergency Telephone:</strong> {{ $student->emergency_contact_phone ?: ($student->my_parent->phone ?? $school->phone) }}</div>
                    @if($student->medical_alert)
                        <div style="color: #DC2626; font-weight: 700;"><strong>Medical Alert:</strong> {{ $student->medical_alert }}</div>
                    @endif
                </div>

                <div style="margin-top: 4px;">
                    @if($school->address)<div><strong>Campus Location:</strong> {{ $school->address }}</div>@endif
                    @if($school->phone)<div><strong>Office Phone:</strong> {{ $school->phone }}</div>@endif
                    @if($school->website)
                        <div><strong>Website:</strong> {{ $school->website }}</div>
                    @endif
                </div>

                <div class="cr80-return-policy">
                    Property of {{ $school->name }}. This badge is non-transferable and must be presented on campus. If found, please return to the school administration office.
                </div>
            </div>

            <div class="cr80-back-footer">
                <div style="font-size: 7px; color: #166534; font-weight: 700;">
                    &bull; SCHOOL ISSUED ID CARD
                </div>
                <div>
                    @if($school->seal_stamp)
                        <img src="{{ $school->seal_stamp }}" alt="Stamp" style="max-height: 24px; max-width: 60px; object-fit: contain;">
                    @else
                        <div style="font-size: 7px; font-weight: 800; color: var(--gold-accent); border: 1px solid var(--gold-accent); padding: 1px 4px; border-radius: 2px;">
                            OFFICIAL SEAL
                        </div>
                    @endif
                </div>
            </div>
        </div>

    </div>

</body>
</html>
