<html>
<head>
    <title>Tabulation Sheet - {{ $my_class->name.' '.$section->name.' - '.$ex->name.' ('.$year.')' }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/print_tabulation.css') }}" />
</head>
<body>
<div class="no-print" style="max-width: 100%; margin: 15px 20px; background: #10223D; color: #FFFFFF; padding: 12px 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="javascript:history.back()" class="btn btn-sm btn-secondary" style="border-radius: 4px; padding: 6px 14px; text-decoration: none; color: #fff; background: rgba(255,255,255,0.2); font-weight: 600;">&larr; Back</a>
        <div>
            <strong style="color: #D5AF62; font-size: 13px;">{{ strtoupper(Qs::getSetting('system_name')) }}</strong>
            <div style="font-size: 11px; color: #CBD5E1;">Official Class Examination Tabulation &bull; {{ $my_class->name }} ({{ $section->name }}) - {{ $ex->name }} ({{ $year }})</div>
        </div>
    </div>
    <div>
        <button onclick="window.print()" class="btn btn-sm" style="border-radius: 4px; padding: 6px 16px; border: none; font-weight: 700; background: #D5AF62; color: #10223D; cursor: pointer;">
            🖨️ Print Tabulation Sheet (A4 Landscape)
        </button>
    </div>
</div>
<div class="container">
    <div id="print" xmlns:margin-top="http://www.w3.org/1999/xhtml">
        {{--    Logo N School Details--}}
        <table width="100%">
            <tr>
                <td style="width: 100px; vertical-align: middle; text-align: left;">
                    <img src="{{ Qs::getSchoolLogoUrl() }}" style="max-height: 85px; max-width: 120px; object-fit: contain;">
                </td>

                <td style="text-align: center; vertical-align: middle;">
                    <strong><span style="color: #10223D; font-size: 22px; letter-spacing: 0.5px;">{{ strtoupper(Qs::getSetting('system_name')) }}</span></strong><br/>
                    <strong><span style="color: #4A5568; font-size: 13px;"><i>{{ ucwords($s['address'] ?? '') }}</i></span></strong><br/>
                    <strong><span style="color: #4E0D1B; font-size: 14px; letter-spacing: 0.5px;"> TABULATION SHEET FOR {{ strtoupper($my_class->name.' '.$section->name.' - '.$ex->name.' ('.$year.')' ) }}
                    </span></strong>
                </td>
                <td style="width: 100px;"></td>
            </tr>
        </table>
        <br/>

        {{-- Institutional Watermark Logo --}}
        <div class="page-watermark">
            <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark">
        </div>

        {{-- Tabulation Begins --}}
        <table style="width:100%; border-collapse:collapse; border: 1px solid #000; margin: 10px auto;" border="1">
            <thead>
            <tr>
                <th>#</th>
                <th>NAMES_OF_STUDENTS_IN_CLASS</th>
                @foreach($subjects as $sub)
                    <th rowspan="2">{{ strtoupper($sub->slug ?: $sub->name) }}</th>
                @endforeach
             {{--   @if($ex->term == 3)
                    <th>1ST TERM TOTAL</th>
                    <th>2ND TERM TOTAL</th>
                    <th>3RD TERM TOTAL</th>
                    <th style="color: darkred">CUM Total</th>
                    <th style="color: darkblue">CUM Average</th>
                @endif--}}
                <th style="color: darkred">Total</th>
                <th style="color: darkblue">Average</th>
                <th style="color: darkgreen">Position</th>
            </tr>
            </thead>
            <tbody>
            @foreach($students as $s)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td style="text-align: center">{{ $s->user->name }}</td>
                    @foreach($subjects as $sub)
                        <td>{{ $marks->where('student_id', $s->user_id)->where('subject_id', $sub->id)->first()->$tex ?? '-' ?: '-' }}</td>
                    @endforeach

                    {{--@if($ex->term == 3)
                        --}}{{--1st term Total--}}{{--
                        <td>{{ Mk::getTermTotal($s->user_id, 1, $year) ?: '-' }}</td>
                        --}}{{--2nd Term Total--}}{{--
                        <td>{{ Mk::getTermTotal($s->user_id, 2, $year) ?: '-' }}</td>
                        --}}{{--3rd Term total--}}{{--
                        <td>{{ Mk::getTermTotal($s->user_id, 3, $year) ?: '-' }}</td>
                    @endif--}}

                    <td style="color: darkred">{{ $exr->where('student_id', $s->user_id)->first()->total ?: '-' }}</td>
                    <td style="color: darkblue">{{ $exr->where('student_id', $s->user_id)->first()->ave ?: '-' }}</td>
                    <td style="color: darkgreen">{!! Mk::getSuffix($exr->where('student_id', $s->user_id)->first()->pos) ?: '-' !!}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
    window.print();
</script>
</body>
</html>
