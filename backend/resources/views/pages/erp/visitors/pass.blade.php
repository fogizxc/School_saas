<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Visitor Gate Pass — {{ $visitor->pass_code }}</title>
    <style>
        body { font-family: Arial, sans-serif; background: #F8FAFC; color: #1E293B; padding: 24px; }
        .badge-card { max-width: 360px; margin: 0 auto; background: #FFF; border: 2px solid #10223D; padding: 18px; }
        .head { border-bottom: 2px solid #D5AF62; padding-bottom: 8px; margin-bottom: 12px; }
        .lbl { font-size: 11px; color: #64748B; text-transform: uppercase; font-weight: bold; }
        .val { font-size: 14px; font-weight: bold; margin-bottom: 8px; }
        .barcode { text-align: center; border-top: 1px dashed #CBD5E1; padding-top: 12px; margin-top: 10px; }
        @media print { body { background: #FFF; padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 14px;">
        <button onclick="window.print()" style="padding: 8px 16px; cursor: pointer;">Print Gate Badge</button>
    </div>
    <div class="badge-card">
        <div class="head">
            <div style="font-size: 15px; font-weight: bold; color: #10223D;">{{ \App\Helpers\Qs::getSetting('system_name') ?: 'Campus Security Desk' }}</div>
            <div style="font-size: 11px; color: #475569;">TEMPORARY VISITOR GATE PASS</div>
        </div>
        <div class="lbl">Visitor Name</div>
        <div class="val">{{ $visitor->visitor_name }}</div>
        <div class="lbl">Phone &amp; ID Reference</div>
        <div class="val">{{ $visitor->phone }} {{ $visitor->id_proof ? '(' . $visitor->id_proof . ')' : '' }}</div>
        <div class="lbl">Purpose / Visiting</div>
        <div class="val">{{ $visitor->purpose }} {{ $visitor->visiting_person ? '— ' . $visitor->visiting_person : '' }}</div>
        <div class="lbl">Checked In</div>
        <div class="val">{{ $visitor->checked_in_at?->format('d M Y, h:i A') }}</div>
        <div class="barcode">
            <img src="{{ \App\Helpers\BarcodeSvg::toDataUri($visitor->pass_code, 38, 1.3, '#10223D') }}" alt="Visitor Barcode" style="height: 40px; max-width: 240px;">
            <div style="font-family: monospace; font-size: 12px; font-weight: bold; margin-top: 4px;">{{ $visitor->pass_code }}</div>
        </div>
    </div>
</body>
</html>
