@php
    $schoolName = strtoupper($school?->name ?: (\App\Helpers\Qs::getSetting('system_name') ?: 'School Examination Board'));
    $schoolAddress = $school?->address ?: \App\Helpers\Qs::getSetting('address');
    $schoolPhone = $school?->phone ?: \App\Helpers\Qs::getSetting('phone');
    $schoolEmail = $school?->email ?: \App\Helpers\Qs::getSetting('system_email');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Examination Admit Card — {{ $admit_card_no }}</title>
    <style>
        @page { size: a4 portrait; margin: 12mm 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            color: #1E293B;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .sheet {
            border: 2px solid #10223D;
            padding: 18px 22px;
        }
        table { width: 100%; border-collapse: collapse; }
        .head-table { border-bottom: 2px solid #D5AF62; margin-bottom: 12px; }
        .head-table td { padding-bottom: 10px; vertical-align: middle; }
        .title-band {
            background: #FAF6F0;
            border: 1px solid #D5AF62;
            text-align: center;
            padding: 6px 10px;
            margin-bottom: 12px;
        }
        .bio-table td {
            border: 1px solid #CBD5E1;
            padding: 6px 8px;
            font-size: 9.5px;
        }
        .bio-lbl {
            background: #F8FAFC;
            font-weight: bold;
            color: #4E0D1B;
            width: 30%;
        }
        .sched-table { margin-top: 12px; margin-bottom: 12px; }
        .sched-table th {
            background: #10223D;
            color: #FFFFFF;
            padding: 6px 8px;
            font-size: 9px;
            text-transform: uppercase;
            border: 1px solid #10223D;
            text-align: left;
        }
        .sched-table td {
            border: 1px solid #CBD5E1;
            padding: 6px 8px;
            font-size: 9px;
        }
        .rules-box {
            background: #F8FAFC;
            border: 1px solid #CBD5E1;
            padding: 8px 12px;
            font-size: 8.5px;
            color: #475569;
            margin-bottom: 16px;
        }
        .sig-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: bottom;
            font-size: 8.5px;
            color: #475569;
        }
        .sig-line {
            border-top: 1px solid #334155;
            width: 150px;
            margin: 5px auto 3px auto;
        }
    </style>
</head>
<body>
<div class="sheet">
    <table class="head-table">
        <tr>
            <td style="width: 64px;">
                @if(!empty($logo_base64))
                    <img src="{{ $logo_base64 }}" alt="Logo" style="max-width: 56px; max-height: 56px; object-fit: contain;">
                @endif
            </td>
            <td style="padding-left: 10px;">
                <div style="font-size: 15px; font-weight: bold; color: #4E0D1B;">{{ $schoolName }}</div>
                <div style="font-size: 8.5px; color: #475569;">
                    Office of Examinations &bull; Session {{ $academic_session }}
                    @if($schoolAddress) <br>{{ $schoolAddress }} @endif
                    @if($schoolPhone) &bull; Tel: {{ $schoolPhone }} @endif
                    @if($schoolEmail) &bull; {{ $schoolEmail }} @endif
                </div>
            </td>
            <td style="width: 170px; text-align: right;">
                <div style="display: inline-block; padding: 3px 8px; font-size: 8.5px; font-weight: bold; border: 1px solid {{ $is_cleared ? '#047857' : '#B45309' }}; color: {{ $is_cleared ? '#065F46' : '#92400E' }}; background: {{ $is_cleared ? '#ECFDF5' : '#FFFBEB' }};">
                    {{ $is_cleared ? 'ACCOUNTS CLEARED' : 'PROVISIONAL / BALANCE DUE' }}
                </div>
                <div style="font-size: 9px; font-weight: bold; color: #10223D; margin-top: 4px;">{{ $admit_card_no }}</div>
            </td>
        </tr>
    </table>

    <div class="title-band">
        <div style="font-size: 13px; font-weight: bold; color: #10223D; text-transform: uppercase;">Examination Admit Card / Hall Ticket</div>
        <div style="font-size: 9px; color: #4E0D1B; font-weight: bold; margin-top: 2px;">{{ $exam_term }}</div>
    </div>

    <table>
        <tr>
            <td style="width: 118px; vertical-align: top; text-align: center; padding-right: 12px;">
                <div style="border: 1.5px solid #10223D; width: 106px; height: 124px; padding: 3px; background: #FFFFFF; margin: 0 auto;">
                    @if(!empty($photo_base64))
                        <img src="{{ $photo_base64 }}" alt="Candidate Photo" style="width: 98px; height: 116px; object-fit: cover;">
                    @else
                        <div style="padding-top: 46px; font-size: 8.5px; color: #64748B;">Candidate Photo</div>
                    @endif
                </div>
                <div style="font-size: 8px; color: #64748B; margin-top: 4px;">Photograph</div>
            </td>
            <td style="vertical-align: top;">
                <table class="bio-table">
                    <tr><td class="bio-lbl">Candidate Name</td><td><strong>{{ $candidate_name }}</strong></td></tr>
                    <tr><td class="bio-lbl">Admission Number</td><td><strong>{{ $adm_no }}</strong></td></tr>
                    <tr><td class="bio-lbl">Class &amp; Section</td><td>{{ $class_name }}</td></tr>
                    <tr><td class="bio-lbl">Examination Center</td><td>{{ $exam_center }}</td></tr>
                    <tr><td class="bio-lbl">Hall Ticket No</td><td><strong>{{ $admit_card_no }}</strong></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="sched-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Time Slot</th>
                <th>Code</th>
                <th>Subject Paper</th>
                <th>Venue</th>
            </tr>
        </thead>
        <tbody>
            @forelse($exam_schedule as $paper)
                <tr>
                    <td>{{ $paper['date'] }}</td>
                    <td>{{ $paper['time'] }}</td>
                    <td><strong>{{ $paper['code'] }}</strong></td>
                    <td>{{ $paper['subject'] }}</td>
                    <td>{{ $paper['room'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #64748B; padding: 10px;">
                        Examination timetable has not been published for this class yet.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="rules-box">
        <strong>Examination Hall Instructions:</strong>
        1. Candidates must bring this printed Admit Card to every examination session.<br>
        2. Report to the examination hall at least 15 minutes before the scheduled start time.<br>
        3. Answer booklets must bear candidate admission number <strong>{{ $adm_no }}</strong>.
    </div>

    <table class="sig-table">
        <tr>
            <td>
                <div style="height: 26px;"></div>
                <div class="sig-line"></div>
                <strong>Candidate Signature</strong>
            </td>
            <td>
                @if(!empty($seal_base64))
                    <img src="{{ $seal_base64 }}" alt="School Seal" style="max-height: 44px; max-width: 100px; object-fit: contain;">
                @else
                    <div style="border: 1px solid #D5AF62; padding: 4px 8px; display: inline-block; font-size: 8px; color: #4E0D1B;">SCHOOL SEAL</div>
                @endif
            </td>
            <td>
                @if(!empty($principal_sig))
                    <img src="{{ $principal_sig }}" alt="Principal Signature" style="max-height: 26px; max-width: 120px; object-fit: contain;">
                @else
                    <div style="height: 26px;"></div>
                @endif
                <div class="sig-line"></div>
                <strong>{{ $principal_name }}</strong><br>
                <span style="font-size: 7.5px;">Principal / Controller of Examinations</span>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
