<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Invoice</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16px 30px 86px 30px;
        }

        * {
            font-family: 'Krishi', 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif;
            box-sizing: border-box;
        }

        body {
            font-size: 11px;
            color: #1F2937;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        .watermark-container {
            position: fixed;
            top: 250px;
            left: 0;
            right: 0;
            width: 100%;
            text-align: center;
            z-index: 0;
            opacity: 0.035;
            pointer-events: none;
        }

        .watermark-img {
            width: 430px;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        /* ---------- Header ---------- */
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }

        .brand-logo {
            width: 74px;
            height: 74px;
            object-fit: contain;
            display: block;
        }

        .brand-cell {
            padding-left: 12px !important;
        }

        .company-name {
            font-size: 27px;
            font-weight: 900;
            color: #B3261E;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            margin: 0;
            line-height: 1.05;
        }

        .company-tagline {
            font-size: 9.5px;
            font-weight: 800;
            color: #A67C1A;
            letter-spacing: 2.2px;
            text-transform: uppercase;
            margin-top: 4px;
        }

        .company-sub {
            font-size: 8.5px;
            font-weight: 600;
            color: #6B7280;
            margin-top: 4px;
            line-height: 1.35;
        }

        .meta-box {
            width: 190px;
            border: 1px solid #E8D9B8;
            border-left: 3px solid #C99A2E;
            background: #FFFBF3;
            padding: 7px 10px;
            border-radius: 4px;
        }

        .meta-box .meta-line {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-box .meta-line td {
            padding: 1.5px 0;
            font-size: 9px;
            vertical-align: top;
        }

        .meta-box .meta-k {
            color: #8A6D1F;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            width: 68px;
        }

        .meta-box .meta-v {
            color: #1F2937;
            font-weight: 800;
            text-align: right;
            word-break: break-word;
        }

        .accent-bar {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 10px;
        }

        .accent-bar td {
            height: 4px;
            padding: 0;
            border: none;
            font-size: 0;
            line-height: 0;
        }

        .accent-red {
            width: 72%;
            background: #B3261E;
        }

        .accent-gold {
            width: 28%;
            background: #C99A2E;
        }

        /* ---------- Title ---------- */
        .title-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .title-table td {
            vertical-align: middle;
            border: none;
            padding: 0;
        }

        .doc-kicker {
            font-size: 8.5px;
            font-weight: 800;
            color: #A67C1A;
            letter-spacing: 2.4px;
            text-transform: uppercase;
        }

        .doc-title {
            font-size: 19px;
            font-weight: 900;
            color: #1F2937;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-top: 1px;
        }

        .status-pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 8.5px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #ffffff;
            background: #B3261E;
        }

        .status-pill.is-paid {
            background: #1F7A4D;
        }

        .status-pill.is-partial {
            background: #A67C1A;
        }

        /* ---------- Info cards ---------- */
        .info-cards {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 0;
            margin: 0 -10px 6px -10px;
        }

        .info-cards > tbody > tr > td {
            width: 50%;
            vertical-align: top;
            border: 1px solid #EFE3C8;
            background: #FFFFFF;
            padding: 0;
            border-radius: 6px;
        }

        .card-head {
            background: #F7EBD3;
            border-bottom: 1px solid #E8D9B8;
            padding: 5px 10px;
            font-size: 8.5px;
            font-weight: 900;
            color: #B3261E;
            text-transform: uppercase;
            letter-spacing: 1.2px;
        }

        .card-body {
            padding: 6px 10px 8px 10px;
        }

        .kv-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .kv-table td {
            padding: 2.5px 0;
            font-size: 10px;
            vertical-align: top;
            border: none;
        }

        .kv-k {
            width: 40%;
            color: #6B7280;
            font-weight: 700;
        }

        .kv-v {
            width: 60%;
            color: #111827;
            font-weight: 800;
            word-wrap: break-word;
        }

        /* ---------- Items ---------- */
        .section-bar {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 6px 0;
            page-break-inside: avoid;
        }

        .section-bar td {
            background: #B3261E;
            color: #FFFFFF;
            padding: 6px 10px;
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1.4px;
            border: none;
        }

        .section-bar td.section-bar-right {
            text-align: right;
            background: #C99A2E;
            width: 120px;
            font-size: 8.5px;
            letter-spacing: 0.8px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #D9B56A;
        }

        .items-table thead {
            display: table-header-group;
        }

        .items-table thead th {
            background: #FFFBF3;
            color: #8A1C16;
            border-bottom: 1.5px solid #D9B56A;
            border-right: 1px solid #EFE3C8;
            padding: 6px 8px;
            font-size: 9px;
            font-weight: 900;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            vertical-align: middle;
        }

        .items-table thead th:last-child {
            border-right: none;
        }

        .items-table tbody td {
            padding: 6px 8px;
            font-size: 11px;
            border-bottom: 1px solid #EFE3C8;
            border-right: 1px solid #EFE3C8;
            vertical-align: middle;
            font-weight: 700;
            color: #1F2937;
            word-wrap: break-word;
        }

        .items-table tbody td:last-child {
            border-right: none;
        }

        .items-table tbody tr:nth-child(even) td {
            background: #FDF9F0;
        }

        .item-name {
            font-weight: 900;
            color: #111827;
        }

        .item-unit {
            font-weight: 600;
            color: #6B7280;
        }

        .num {
            text-align: right;
            font-weight: 800;
            color: #111827;
        }

        /* ---------- Totals ---------- */
        .totals-wrap {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            page-break-inside: avoid;
        }

        .totals-table {
            width: 300px;
            border-collapse: collapse;
            margin-left: auto;
            border: 1px solid #D9B56A;
        }

        .totals-table td {
            border: 1px solid #EFE3C8;
            padding: 6px 10px;
            font-size: 11px;
            color: #374151;
            font-weight: 700;
        }

        .totals-table td.val {
            text-align: right;
            font-weight: 900;
            color: #111827;
        }

        .totals-table tr.grand td {
            background: #B3261E;
            color: #FFFFFF;
            font-size: 12.5px;
            font-weight: 900;
            border-color: #B3261E;
            padding: 8px 10px;
        }

        .totals-table tr.grand td.val {
            color: #FFFFFF;
        }

        /* ---------- Signatures ---------- */
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 26px;
            page-break-inside: avoid;
        }

        .sign-table td {
            width: 50%;
            vertical-align: bottom;
            border: none;
            padding: 0 18px;
        }

        .sign-box {
            text-align: center;
            width: 190px;
            margin-left: auto;
        }

        .sign-box.left {
            margin-left: 0;
        }

        .sign-img {
            height: 42px;
            width: auto;
            max-width: 150px;
            object-fit: contain;
            display: block;
            margin: 0 auto 2px auto;
        }

        .sign-space {
            height: 44px;
        }

        .sign-line {
            border-top: 1.2px solid #9CA3AF;
            margin: 0 auto 4px auto;
            width: 170px;
        }

        .sign-name {
            font-size: 10px;
            font-weight: 900;
            color: #111827;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sign-title {
            font-size: 8.5px;
            font-weight: 800;
            color: #A67C1A;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-top: 1px;
        }

        .end-line {
            text-align: center;
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 1.5px;
            color: #C99A2E;
            margin-top: 16px;
            text-transform: uppercase;
        }

        /* ---------- Footer ---------- */
        .footer-pinned {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            border-top: 2px solid #C99A2E;
            padding-top: 5px;
            text-align: center;
        }

        .footer-brand {
            font-size: 10px;
            font-weight: 900;
            color: #B3261E;
            text-transform: uppercase;
            letter-spacing: 1.2px;
        }

        .footer-line {
            font-size: 8.5px;
            font-weight: 600;
            color: #4B5563;
            margin-top: 2px;
            line-height: 1.35;
        }

        .footer-note {
            font-size: 7.5px;
            font-weight: 500;
            color: #9CA3AF;
            margin-top: 2px;
        }
    </style>
</head>

<body>
    @php
        $watermarkPath = public_path('chendur-emblem.png');
        $logoPath = $watermarkPath;
        $sigRel = preg_replace('~^storage/~', '', (string) ($lab->signature_path ?? ''));
        $sigPath = $sigRel !== '' && file_exists($sigAbs = storage_path('app/public/' . $sigRel)) ? $sigAbs : null;

        $gstin = $lab->gstin ?? '';
        $fmt = function ($v) { $v = round(floatval($v), 2); return (fmod($v, 1) == 0) ? number_format($v, 0) : number_format($v, 2); };

        $partyName = ($report?->party_name) ?: (($report?->customer_name) ?: ($report?->customer?->company_name ?: ($report?->customer?->name ?: ($invoice->party_name ?: ($invoice->customer_name ?: '—')))));
        $custGroup = $report?->customer?->group?->name ?? null;
        $custAddr = $report?->customer?->address ?: ($invoice->customer_address ?? '');
        $custGstin = $report?->customer?->gstin ?: ($invoice->customer_gstin ?? '');
        $custPhone = $report?->customer?->phone ?: ($invoice->customer_phone ?? '');
        $custEmail = $report?->customer?->email ?: ($invoice->customer_email ?? '');

        $phone = $lab->phone ?: '0431-2456789';
        $email = $lab->email ?: 'chendurfoods@example.com';
        $website = (string) ($lab->website ?? '');
        $websiteClean = preg_replace('#^https?://(www\.)?#i', '', $website);
        $labAddress = $lab->address ?: 'Ariyamangalam, Tiruchirappalli, Tamil Nadu';

        $statusStr = strtolower((string) ($invoice->status ?? 'unpaid'));
        $statusLabel = strtoupper($statusStr);

        $allInvoiceItems = $invoice->items;
        if ($allInvoiceItems->count() === 0) {
            $invItems = ($report?->results ?? collect())->filter(fn($r) => $r->enabled !== false && $r->parameter && $r->parameter->active)
                ->map(function ($res) {
                    return (object) [
                        'name' => $res->parameter->name,
                        'unit' => $res->parameter->unit,
                        'qty' => 1,
                        'rate' => floatval($res->parameter->price ?? 0),
                        'amount' => floatval($res->parameter->price ?? 0),
                    ];
                });
        } else {
            $invItems = $allInvoiceItems->sortBy('display_order');
        }
        $filteredItems = collect($invItems)->filter(function ($it) {
            return floatval($it->rate) > 0 && intval($it->qty) > 0;
        })->values();
    @endphp

    @if(file_exists($watermarkPath))
        <div class="watermark-container">
            <img src="{{ $watermarkPath }}" class="watermark-img" alt="">
        </div>
    @endif

    <!-- Header -->
    <table class="header-table">
        <tr>
            <td style="width: 62%;">
                <table style="border-collapse: collapse;">
                    <tr>
                        @if(file_exists($logoPath))
                            <td style="width: 74px; vertical-align: middle;">
                                <img src="{{ $logoPath }}" class="brand-logo" alt="Logo">
                            </td>
                        @endif
                        <td class="brand-cell" style="vertical-align: middle;">
                            <div class="company-name">{{ $lab->lab_name ?? 'CHENDUR FOODS' }}</div>
                            <div class="company-tagline">{{ $lab->tagline ?? 'PURE | HEALTHY | DELICIOUS' }}</div>
                            <div class="company-sub">{{ $labAddress }}@if($phone) &nbsp;&bull;&nbsp; {{ $phone }}@endif @if($email) &nbsp;&bull;&nbsp; {{ $email }}@endif</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 38%; text-align: right; vertical-align: middle;">
                <div class="meta-box" style="margin-left: auto;">
                    <table class="meta-line">
                        <tr>
                            <td class="meta-k">Invoice No</td>
                            <td class="meta-v">{{ $invoice->invoice_no }}</td>
                        </tr>
                        <tr>
                            <td class="meta-k">Invoice Date</td>
                            <td class="meta-v">{{ \Carbon\Carbon::parse($invoice->created_at)->format('d-M-Y') }}</td>
                        </tr>
                        @if($gstin)
                            <tr>
                                <td class="meta-k">GSTIN</td>
                                <td class="meta-v">{{ $gstin }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="accent-bar">
        <tr>
            <td class="accent-red"></td>
            <td class="accent-gold"></td>
        </tr>
    </table>

    <!-- Title -->
    <table class="title-table">
        <tr>
            <td>
                <div class="doc-kicker">Lab Services &amp; Testing Charges</div>
                <div class="doc-title">{{ ($invoice->is_custom ?? false) ? 'Custom Invoice' : 'Tax Invoice' }}</div>
            </td>
            <td style="text-align: right; width: 140px;">
                <span class="status-pill {{ $statusStr === 'paid' ? 'is-paid' : ($statusStr === 'partial' ? 'is-partial' : '') }}">{{ $statusLabel }}</span>
            </td>
        </tr>
    </table>

    <!-- Info cards -->
    <table class="info-cards">
        <tr>
            <td>
                <div class="card-head">Bill To</div>
                <div class="card-body">
                    <table class="kv-table">
                        @if(!empty($partyName) && $partyName !== '—')
                            <tr><td class="kv-k">Customer</td><td class="kv-v">{{ $partyName }}</td></tr>
                        @endif
                        @if(!empty($custGroup))
                            <tr><td class="kv-k">Group</td><td class="kv-v">{{ $custGroup }}</td></tr>
                        @endif
                        @if(!empty($custAddr))
                            <tr><td class="kv-k">Address</td><td class="kv-v">{{ $custAddr }}</td></tr>
                        @endif
                        @if(!empty($custPhone))
                            <tr><td class="kv-k">Contact No</td><td class="kv-v">{{ $custPhone }}</td></tr>
                        @endif
                        @if(!empty($custEmail))
                            <tr><td class="kv-k">Email</td><td class="kv-v">{{ $custEmail }}</td></tr>
                        @endif
                        @if(!empty($custGstin))
                            <tr><td class="kv-k">GSTIN</td><td class="kv-v">{{ $custGstin }}</td></tr>
                        @endif
                    </table>
                </div>
            </td>
            <td>
                <div class="card-head">Invoice Details</div>
                <div class="card-body">
                    <table class="kv-table">
                        <tr><td class="kv-k">Invoice No</td><td class="kv-v">{{ $invoice->invoice_no }}</td></tr>
                        <tr><td class="kv-k">Invoice Date</td><td class="kv-v">{{ \Carbon\Carbon::parse($invoice->created_at)->format('d-M-Y') }}</td></tr>
                        @if(!empty($report?->report_no))
                            <tr><td class="kv-k">Report No</td><td class="kv-v">{{ $report->report_no }}</td></tr>
                        @endif
                        @if(!empty($report?->sample_name))
                            <tr><td class="kv-k">Sample</td><td class="kv-v">{{ $report->sample_name }}</td></tr>
                        @endif
                        @if(!empty($report?->reportType?->name))
                            <tr><td class="kv-k">Test Type</td><td class="kv-v">{{ $report->reportType->name }}</td></tr>
                        @endif
                        @if($invoice->gst_enabled)
                            <tr><td class="kv-k">GST</td><td class="kv-v">{{ rtrim(rtrim(number_format($invoice->gst_percent, 2), '0'), '.') }}%</td></tr>
                        @endif
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <!-- Items -->
    <table class="section-bar">
        <tr>
            <td>Invoice Particulars</td>
            <td class="section-bar-right">{{ $filteredItems->count() }} Items</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 42px; text-align: center;">S.No</th>
                <th style="text-align: left;">Parameter / Description</th>
                <th style="width: 60px; text-align: center;">Qty</th>
                <th style="width: 110px; text-align: right;">Rate (&#8377;)</th>
                <th style="width: 125px; text-align: right;">Amount (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($filteredItems as $i => $it)
                <tr>
                    <td style="text-align: center; color: #6B7280;">{{ $i + 1 }}</td>
                    <td>
                        <span class="item-name">{{ $it->name }}</span>
                        @if(!empty($it->unit) && $it->unit !== '%')
                            <span class="item-unit">({{ $it->unit }})</span>
                        @endif
                    </td>
                    <td style="text-align: center;">{{ intval($it->qty) }}</td>
                    <td class="num">{{ $fmt($it->rate) }}</td>
                    <td class="num">{{ $fmt($it->amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #6B7280; padding: 10px;">No billable items</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Totals -->
    <table class="totals-wrap">
        <tr>
            <td style="border: none; padding: 0; vertical-align: top;">
                @if($statusStr === 'paid')
                    <div style="font-size: 9px; color: #1F7A4D; font-weight: 800; margin-top: 6px;">Payment received. Thank you.</div>
                @elseif($statusStr === 'partial')
                    <div style="font-size: 9px; color: #A67C1A; font-weight: 800; margin-top: 6px;">Partial payment received.</div>
                @else
                    <div style="font-size: 9px; color: #6B7280; font-weight: 700; margin-top: 6px;">Please pay the total amount on receipt of this invoice.</div>
                @endif
            </td>
            <td style="border: none; padding: 0; width: 300px; vertical-align: top;">
                <table class="totals-table">
                    <tr>
                        <td>Subtotal</td>
                        <td class="val">&#8377; {{ $fmt($invoice->subtotal) }}</td>
                    </tr>
                    @if($invoice->gst_enabled)
                        <tr>
                            <td>GST ({{ rtrim(rtrim(number_format($invoice->gst_percent, 2), '0'), '.') }}%)</td>
                            <td class="val">&#8377; {{ $fmt($invoice->gst_amount) }}</td>
                        </tr>
                    @endif
                    <tr class="grand">
                        <td>Total Amount</td>
                        <td class="val">&#8377; {{ $fmt($invoice->total_amount) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Signature -->
    <table class="sign-table">
        <tr>
            <td style="text-align: left;">
                <div class="sign-box left">
                    <div style="font-size: 9px; color: #6B7280; font-weight: 700;">For {{ $lab->lab_name ?? 'CHENDUR FOODS' }}</div>
                </div>
            </td>
            <td style="text-align: right;">
                <div class="sign-box">
                    @if($sigPath)
                        <img src="{{ $sigPath }}" class="sign-img" alt="Signature">
                    @else
                        <div class="sign-space">&nbsp;</div>
                    @endif
                    <div class="sign-line"></div>
                    <div class="sign-name">Authorized Signatory</div>
                    <div class="sign-title">{{ $lab->lab_name ?? 'CHENDUR FOODS' }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="end-line">&mdash; End of Invoice &mdash;</div>

    <!-- Footer -->
    <div class="footer-pinned">
        <div class="footer-brand">{{ $lab->lab_name ?? 'CHENDUR FOODS' }}</div>
        <div class="footer-line">
            {{ $labAddress }}@if($phone) &nbsp;&bull;&nbsp; Ph: {{ $phone }}@endif @if($email) &nbsp;&bull;&nbsp; {{ $email }}@endif @if(!empty($websiteClean)) &nbsp;&bull;&nbsp; {{ $websiteClean }}@endif
        </div>
        <div class="footer-note">This is a computer-generated invoice. Subject to local jurisdiction.</div>
    </div>

    <script type="text/php">
      if (isset($pdf)) {
        $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
          if ($pageCount > 1) {
            $text = "Page " . $pageNumber . " of " . $pageCount;
            $size = 8;
            $font = $fontMetrics->getFont("Helvetica");
            $width = $fontMetrics->getTextWidth($text, $font, $size);
            $x = ($canvas->get_width() - $width) / 2;
            $y = $canvas->get_height() - 8;
            $canvas->text($x, $y, $text, $font, $size, array(0.45, 0.38, 0.20));
          }
        });
      }
    </script>
</body>

</html>
