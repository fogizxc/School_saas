<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>TimeTable — {{ $ttr->name.' - '.$ttr->year }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #FFFFFF;
            color: #10223D;
            font-size: 11px;
            padding: 10px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        @page {
            size: A4 landscape;
            margin: 8mm 10mm;
        }

        @media print {
            html, body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100%;
            }

            .no-print {
                display: none !important;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
        }

        .timetable-container {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
            position: relative;
        }

        .header-box {
            text-align: center;
            border-bottom: 2px solid #D5AF62;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }

        .school-title {
            color: #10223D;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .school-sub {
            color: #4A5568;
            font-size: 11px;
            margin-top: 2px;
        }

        .schedule-title {
            display: inline-block;
            background: #FAF6F0;
            border: 1px solid #D5AF62;
            color: #4E0D1B;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 14px;
            border-radius: 6px;
            margin-top: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            -webkit-transform: translate(-50%, -50%);
            width: 420px;
            height: 420px;
            opacity: 0.055;
            pointer-events: none;
            z-index: 0;
            text-align: center;
        }

        table.timetable-grid {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #10223D;
            background: rgba(255, 255, 255, 0.95);
            position: relative;
            z-index: 1;
        }

        table.timetable-grid th {
            background-color: #10223D;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 10.5px;
            padding: 8px 6px;
            border: 1px solid #2B4263;
            text-align: center;
        }

        table.timetable-grid td {
            padding: 10px 6px;
            border: 1px solid #CBD5E1;
            text-align: center;
            font-size: 10px;
            font-weight: 500;
            color: #1E293B;
        }

        table.timetable-grid tr:nth-child(even) td {
            background-color: #F8FAFC;
        }

        .day-cell {
            background-color: #FAF6F0 !important;
            color: #4E0D1B !important;
            font-weight: 700 !important;
            border-right: 1.5px solid #D5AF62 !important;
        }
    </style>
</head>
<body>
<div class="no-print" style="max-width: 100%; margin: 15px auto 20px auto; background: #10223D; color: #FFFFFF; padding: 12px 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="javascript:history.back()" class="btn btn-sm btn-secondary" style="border-radius: 4px; padding: 6px 14px; text-decoration: none; color: #fff; background: rgba(255,255,255,0.2); font-weight: 600;">&larr; Back</a>
        <div>
            <strong style="color: #D5AF62; font-size: 13px;">{{ strtoupper(config('app.name')) }}</strong>
            <div style="font-size: 11px; color: #CBD5E1;">Timetable Schedule &bull; {{ strtoupper($my_class->name.' ('.$ttr->year.')') }}</div>
        </div>
    </div>
    <div>
        <button onclick="window.print()" class="btn btn-sm" style="border-radius: 4px; padding: 6px 16px; border: none; font-weight: 700; background: #D5AF62; color: #10223D; cursor: pointer;">
            Print Timetable (A4 Landscape)
        </button>
    </div>
</div>
<div class="timetable-container">
    {{-- Header --}}
    <div class="header-box">
        <div class="school-title">{{ strtoupper($s['system_name'] ?? Qs::getSetting('system_name') ?? config('app.name')) }}</div>
        <div class="school-sub">{{ ucwords($s['address'] ?? '') }} &bull; {{ config('app.url') }}</div>
        <div class="schedule-title">Timetable Schedule &bull; {{ strtoupper($my_class->name.' ('.$ttr->year.')') }}</div>
    </div>

    {{-- Watermark Seal --}}
    <div class="watermark">
        <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark" style="width: 100%; height: 100%; object-fit: contain;">
    </div>

    {{-- Timetable Grid --}}
    <table class="timetable-grid">
        <thead>
        <tr>
            <th rowspan="2" style="width: 12%;">Day / Date</th>
            @foreach($time_slots as $tms)
                <th>{{ $tms->time_from }} &ndash; {{ $tms->time_to }}</th>
            @endforeach
        </tr>
        </thead>

        <tbody>
        @foreach($days as $day)
            <tr>
                @if($ttr->exam_id)
                    <td class="day-cell">{{ date('l', strtotime($day)) }}<br><span style="font-size: 9px; opacity: 0.85;">{{ date('d/m/Y', strtotime($day)) }}</span></td>
                @else
                    <td class="day-cell">{{ $day }}</td>
                @endif
                @foreach($d_time->where('day', $day) as $dt)
                    <td>{{ $dt['subject'] }}</td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<script>
    window.addEventListener('load', function() {
        window.print();
    });
</script>
</body>
</html>
