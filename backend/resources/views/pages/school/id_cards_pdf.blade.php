@php
    $brandColor = $school->theme_color ?: '#10223D';
    $logoBase64 = \App\Helpers\Qs::getSchoolLogoBase64($school);
    $principalSigBase64 = \App\Helpers\Qs::getSchoolPrincipalSignatureBase64($school);
    $sealStampBase64 = \App\Helpers\Qs::getSchoolSealStampBase64($school);
    $principalName = $school->principal_name ?: (\App\Helpers\Qs::getSetting('principal_name', $school->id) ?: 'Principal');
    $schoolMotto = \App\Helpers\Qs::getSchoolMotto($school);
    $schoolAddress = $school->address ?: '';
    $schoolPhone = $school->phone ?: '';
    $cards = $mode === 'single' ? [$student] : $students;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Student ID Cards — {{ $school->name }}</title>
    <style>
        @page { size: a4 portrait; margin: 10mm 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 8.5px;
            color: #1E293B;
            margin: 0;
            padding: 0;
        }
        table.deck-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 12px;
            table-layout: fixed;
        }
        td.card-cell {
            width: 50%;
            vertical-align: top;
            border: 1.5px solid #D5AF62;
            background: #FFFFFF;
            padding: 0;
            page-break-inside: avoid;
        }
        .card-head {
            background: {{ $brandColor }};
            color: #FFFFFF;
            border-bottom: 2px solid #D5AF62;
            padding: 6px 8px;
        }
        table.clean { width: 100%; border-collapse: collapse; }
        .card-body { padding: 7px 9px; }
        .photo-frame {
            width: 58px;
            height: 68px;
            border: 1.5px solid #D5AF62;
            background: #F8FAFC;
            text-align: center;
        }
        .tag-student {
            background: #4E0D1B;
            color: #FFFFFF;
            font-size: 6.5px;
            font-weight: bold;
            text-align: center;
            padding: 2px 3px;
            margin-top: 2px;
        }
        .card-foot {
            border-top: 1px dashed #CBD5E1;
            padding: 4px 9px;
            background: #F8FAFC;
        }
    </style>
</head>
<body>
@if($mode === 'single' && $student)
    @php $stPhoto = \App\Helpers\Qs::imageToBase64($student->user?->photo); @endphp
    <table class="deck-grid">
        <tr>
            {{-- Front Card --}}
            <td class="card-cell">
                <div class="card-head">
                    <table class="clean">
                        <tr>
                            <td style="width: 30px;">
                                @if($logoBase64)
                                    <img src="{{ $logoBase64 }}" alt="Logo" style="width: 26px; height: 26px; object-fit: contain; background: #FFFFFF; padding: 1px;">
                                @endif
                            </td>
                            <td style="padding-left: 6px;">
                                <div style="font-size: 9.5px; font-weight: bold; text-transform: uppercase;">{{ $school->name }}</div>
                                <div style="font-size: 7px; color: #D5AF62;">{{ $schoolMotto }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="card-body">
                    <table class="clean">
                        <tr>
                            <td style="width: 64px; vertical-align: top;">
                                <div class="photo-frame">
                                    @if($stPhoto)
                                        <img src="{{ $stPhoto }}" alt="Student" style="width: 54px; height: 64px; object-fit: cover;">
                                    @else
                                        <div style="padding-top: 24px; font-size: 7px; color: #64748B;">Photo</div>
                                    @endif
                                </div>
                                <div class="tag-student">STUDENT PASS</div>
                            </td>
                            <td style="padding-left: 8px; vertical-align: top; line-height: 1.45;">
                                <div style="font-size: 10.5px; font-weight: bold; color: #10223D; text-transform: uppercase; margin-bottom: 3px;">
                                    {{ $student->user?->name ?? 'Student' }}
                                </div>
                                <div><strong>Adm No:</strong> {{ $student->adm_no ?: 'STU-' . $student->id }}</div>
                                <div><strong>Class:</strong> {{ $student->my_class?->name ?? 'Class' }}@if($student->section) ({{ $student->section->name }})@endif</div>
                                <div><strong>Roll No:</strong> {{ $student->roll_number ?: '-' }}</div>
                                <div><strong>DOB:</strong> {{ $student->user?->dob ? \Carbon\Carbon::parse($student->user->dob)->format('d/m/Y') : '-' }}</div>
                                <div><strong>Session:</strong> {{ $student->session ?: \App\Helpers\Qs::getCurrentSession() }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="card-foot">
                    <table class="clean">
                        <tr>
                            <td style="font-size: 8.5px; color: #475569;">
                                <div>ID: {{ $student->adm_no ?: $student->id }}</div>
                                <img src="{{ \App\Helpers\BarcodeSvg::toDataUri($student->adm_no ?: ('STU-' . $student->id), 18, 1.0, '#10223D') }}" alt="Barcode" style="height: 18px; width: 105px; margin-top: 2px;">
                            </td>
                            <td style="text-align: right;">
                                @if($principalSigBase64)
                                    <img src="{{ $principalSigBase64 }}" alt="Sig" style="max-height: 16px; max-width: 65px; object-fit: contain;"><br>
                                @endif
                                <span style="font-size: 6.5px; font-weight: bold; color: #475569; border-top: 1px solid #94A3B8; padding-top: 1px;">{{ $principalName }}</span>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>

            {{-- Back Card --}}
            <td class="card-cell">
                <div style="background: #F8FAFC; border-bottom: 1px solid #CBD5E1; padding: 6px 9px;">
                    <table class="clean">
                        <tr>
                            <td style="font-size: 8px; font-weight: bold; text-transform: uppercase; color: #475569;">Emergency &amp; School Contact</td>
                            <td style="text-align: right; font-size: 7px; font-weight: bold; color: #10223D;">
                                @if($school->affiliation_code) AFFIL: {{ $school->affiliation_code }} @endif
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="card-body" style="line-height: 1.5; font-size: 8px;">
                    <div><strong>Guardian Contact:</strong> {{ $student->emergency_contact_name ?: ($student->my_parent?->name ?? 'Guardian') }}</div>
                    <div><strong>Emergency Phone:</strong> {{ $student->emergency_contact_phone ?: ($student->my_parent?->phone ?? $schoolPhone) }}</div>
                    @if($student->medical_alert)
                        <div style="color: #B91C1C; font-weight: bold;"><strong>Medical Alert:</strong> {{ $student->medical_alert }}</div>
                    @endif
                    @if($schoolAddress)
                        <div style="margin-top: 4px;"><strong>Campus:</strong> {{ $schoolAddress }}</div>
                    @endif
                    @if($schoolPhone)
                        <div><strong>Office Phone:</strong> {{ $schoolPhone }}</div>
                    @endif
                    <div style="margin-top: 6px; padding-top: 4px; border-top: 1px solid #E2E8F0; font-size: 7px; color: #64748B;">
                        Property of {{ $school->name }}. Non-transferable. Please return to the school office if found.
                    </div>
                </div>
                <div class="card-foot">
                    <table class="clean">
                        <tr>
                            <td style="font-size: 7px; font-weight: bold; color: #047857;">ACTIVE ID BADGE</td>
                            <td style="text-align: right;">
                                @if($sealStampBase64)
                                    <img src="{{ $sealStampBase64 }}" alt="Seal" style="max-height: 20px; max-width: 55px; object-fit: contain;">
                                @else
                                    <span style="font-size: 7px; font-weight: bold; border: 1px solid #D5AF62; padding: 1px 4px; color: #4E0D1B;">SCHOOL SEAL</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>
@else
    <table class="deck-grid">
        @foreach($cards->chunk(2) as $pair)
            <tr>
                @foreach($pair as $st)
                    @php $stPhoto = \App\Helpers\Qs::imageToBase64($st->user?->photo); @endphp
                    <td class="card-cell">
                        <div class="card-head">
                            <table class="clean">
                                <tr>
                                    <td style="width: 28px;">
                                        @if($logoBase64)
                                            <img src="{{ $logoBase64 }}" alt="Logo" style="width: 24px; height: 24px; object-fit: contain; background: #FFFFFF; padding: 1px;">
                                        @endif
                                    </td>
                                    <td style="padding-left: 5px;">
                                        <div style="font-size: 8.5px; font-weight: bold; text-transform: uppercase;">{{ $school->name }}</div>
                                        <div style="font-size: 6.5px; color: #D5AF62;">{{ $schoolMotto }}</div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="card-body">
                            <table class="clean">
                                <tr>
                                    <td style="width: 62px; vertical-align: top;">
                                        <div class="photo-frame">
                                            @if($stPhoto)
                                                <img src="{{ $stPhoto }}" alt="Student" style="width: 54px; height: 64px; object-fit: cover;">
                                            @else
                                                <div style="padding-top: 24px; font-size: 7px; color: #64748B;">Photo</div>
                                            @endif
                                        </div>
                                        <div class="tag-student">STUDENT</div>
                                    </td>
                                    <td style="padding-left: 7px; vertical-align: top; line-height: 1.4;">
                                        <div style="font-size: 9.5px; font-weight: bold; color: #10223D; text-transform: uppercase; margin-bottom: 2px;">
                                            {{ $st->user?->name ?? 'Student' }}
                                        </div>
                                        <div><strong>Adm No:</strong> {{ $st->adm_no ?: 'STU-' . $st->id }}</div>
                                        <div><strong>Class:</strong> {{ $st->my_class?->name ?? 'Class' }}@if($st->section) ({{ $st->section->name }})@endif</div>
                                        <div><strong>Roll No:</strong> {{ $st->roll_number ?: '-' }}</div>
                                        <div><strong>Emergency:</strong> {{ $st->emergency_contact_phone ?: ($st->my_parent?->phone ?? $schoolPhone) }}</div>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="card-foot">
                            <table class="clean">
                                <tr>
                                    <td style="font-size: 7.5px; color: #475569;">
                                        <div>ID: {{ $st->adm_no ?: $st->id }}</div>
                                        <img src="{{ \App\Helpers\BarcodeSvg::toDataUri($st->adm_no ?: ('STU-' . $st->id), 18, 1.0, '#10223D') }}" alt="Barcode" style="height: 18px; width: 105px; margin-top: 2px;">
                                    </td>
                                    <td style="text-align: right;">
                                        <span style="font-size: 6.5px; font-weight: bold; color: #475569;">{{ $principalName }}</span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </td>
                @endforeach
                @if($pair->count() === 1)
                    <td style="width: 50%; border: none;"></td>
                @endif
            </tr>
        @endforeach
    </table>
@endif
</body>
</html>
