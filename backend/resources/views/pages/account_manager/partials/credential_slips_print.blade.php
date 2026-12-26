<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $schoolName }} - Portal Credential Slips</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px; background: #FAF8F5; color: #181613; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; font-size: 12px; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; background: #181613; color: #FAF8F5; padding: 12px 18px; border-radius: 8px; margin-bottom: 18px; }
        .toolbar button { background: #FAF8F5; color: #181613; border: none; padding: 7px 14px; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .slip-card { background: #FFF; border: 1.5px dashed #B5ADA0; border-radius: 8px; padding: 12px 14px; break-inside: avoid; page-break-inside: avoid; }
        .slip-head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid #E5DFD5; padding-bottom: 6px; margin-bottom: 8px; }
        .school-label { font-weight: 700; font-size: 13px; }
        .slip-sub { font-size: 10px; color: #6E675E; }
        .adm-pill { background: #F3EFE9; border: 1px solid #E5DFD5; border-radius: 4px; padding: 2px 6px; font-family: monospace; font-weight: 700; font-size: 11px; }
        .meta-bar { display: flex; justify-content: space-between; font-size: 11px; margin-bottom: 8px; color: #47413B; }
        .cred-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px; }
        .cred-box { background: #FAF8F5; border: 1px solid #E5DFD5; border-radius: 6px; padding: 7px 9px; }
        .box-title { font-size: 10px; text-transform: uppercase; letter-spacing: .4px; color: #6E675E; font-weight: 700; margin-bottom: 4px; }
        .row-line { display: flex; justify-content: space-between; gap: 6px; font-size: 11px; margin-bottom: 2px; word-break: break-all; }
        .row-line span { color: #6E675E; white-space: nowrap; }
        .pwd { color: #9E2A2B; font-family: monospace; }
        .slip-foot { font-size: 10px; color: #6E675E; border-top: 1px solid #EFEAE2; padding-top: 5px; }
        @media print { body { background: #FFF; padding: 8px; } .toolbar { display: none; } .grid { gap: 10px; } }
        @media (max-width: 760px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>{{ $schoolName }}</strong> &mdash; {{ $scopeLabel }} ({{ count($entries) }} slips &bull; {{ $generated }})</div>
        <button onclick="window.print()">Print A4 Slips</button>
    </div>
    <div class="grid">
        @foreach($entries as $item)
            <div class="slip-card">
                <div class="slip-head">
                    <div>
                        <div class="school-label">{{ $schoolName }}</div>
                        <div class="slip-sub">Official Portal Access Slip</div>
                    </div>
                    <div class="adm-pill">Adm: {{ $item['adm_no'] }}</div>
                </div>
                <div class="meta-bar">
                    <span><strong>{{ $item['student_name'] }}</strong></span>
                    <span>
                        {{ $item['class_name'] }} - Sec {{ $item['section_name'] }}
                        @if($item['roll_no'] !== '-') &bull; Roll {{ $item['roll_no'] }} @endif
                    </span>
                </div>
                <div class="cred-grid">
                    <div class="cred-box">
                        <div class="box-title">Student Portal</div>
                        <div class="row-line"><span>Login (Email):</span><strong>{{ $item['student_login'] }}</strong></div>
                        <div class="row-line"><span>Password (DOB):</span><strong class="pwd">{{ $item['student_password'] }}</strong></div>
                    </div>
                    <div class="cred-box">
                        <div class="box-title">Parent Portal ({{ $item['parent_name'] }})</div>
                        <div class="row-line"><span>Login (Phone):</span><strong>{{ $item['parent_login'] }}</strong></div>
                        <div class="row-line"><span>Password:</span><strong class="pwd">{{ $item['parent_password'] }}</strong></div>
                    </div>
                </div>
                <div class="slip-foot">Portal URL: <code>{{ $loginUrl }}</code> &bull; Please keep confidential and change temporary password after login.</div>
            </div>
        @endforeach
    </div>
</body>
</html>
