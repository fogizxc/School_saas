<html>
<head>
    <title>Student Marksheet - {{ $sr->user->name }}</title>
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/my_print.css') }}" />
</head>
<body>
<div class="no-print" style="max-width: 900px; margin: 15px auto 20px auto; background: #10223D; color: #FFFFFF; padding: 12px 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
    <div style="display: flex; align-items: center; gap: 12px;">
        <a href="javascript:history.back()" class="btn btn-sm btn-secondary" style="border-radius: 4px; padding: 6px 14px; text-decoration: none; color: #fff; background: rgba(255,255,255,0.2); font-weight: 600;">&larr; Back</a>
        <div>
            <strong style="color: #D5AF62; font-size: 13px;">{{ strtoupper(Qs::getSetting('system_name')) }}</strong>
            <div style="font-size: 11px; color: #CBD5E1;">Academic Report Sheet &bull; {{ $sr->user->name }} ({{ $sr->adm_no }})</div>
        </div>
    </div>
    <div>
        <button onclick="window.print()" class="btn btn-sm" style="border-radius: 4px; padding: 6px 16px; border: none; font-weight: 700; background: #D5AF62; color: #10223D; cursor: pointer;">
            🖨️ Print / Save as PDF
        </button>
    </div>
</div>
<div class="container">
    <div id="print" xmlns:margin-top="http://www.w3.org/1999/xhtml">
        {{--    Logo N School Details--}}
        <table width="100%">
            <tr>
                <td><img src="{{ Qs::getSchoolLogoUrl() }}" style="max-height: 90px; max-width: 130px; object-fit: contain;"></td>

                <td style="text-align: center; ">
                    <strong><span style="color: #10223D; font-size: 22px; letter-spacing: 0.5px;">{{ strtoupper(Qs::getSetting('system_name')) }}</span></strong><br/>
                    <strong><span style="color: #4A5568; font-size: 13px;"><i>{{ ucwords($s['address']) }}</i></span></strong><br/>
                    <strong><span style="color: #4E0D1B; font-size: 14px; letter-spacing: 0.5px;"> OFFICIAL ACADEMIC REPORT SHEET {{ '('.strtoupper($class_type->name).')' }}
                    </span></strong>
                </td>
                <td style="width: 100px; height: 100px; text-align: right;">
                    <img src="{{ $sr->user->photo }}"
                         alt="..." style="width: 90px; height: 90px; object-fit: cover; border-radius: 6px; border: 1.5px solid #D5AF62;">
                </td>
            </tr>
        </table>
        <br/>

        {{-- Institutional Watermark Logo --}}
        <div class="page-watermark">
            <img src="{{ Qs::getSchoolLogoUrl() }}" alt="Watermark">
        </div>

        {{--<!-- SHEET BEGINS HERE-->--}}
@include('pages.support_team.marks.print.sheet')

        {{--Key to Grading--}}
        {{--@include('pages.support_team.marks.print.grading')--}}

        {{-- TRAITS - PSCHOMOTOR & AFFECTIVE --}}
        @include('pages.support_team.marks.print.skills')

        <div style="margin-top: 25px; clear: both;"></div>

        {{--    COMMENTS & SIGNATURE    --}}
        @include('pages.support_team.marks.print.comments')

    </div>
</div>

<script>
    window.print();
</script>
</body>

</html>
