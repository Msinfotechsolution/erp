<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Settlement Statement</title>
    <style>
        @page { size: A4 portrait; margin: 16px 30px 86px 30px; }
    </style>
    @include('pdf._kl_base')
    <style>
        .totals-table { width: 330px; border-collapse: collapse; margin-left: auto; border: 1px solid #D9B56A; }
        .totals-table td { border: 1px solid #EFE3C8; padding: 6px 10px; font-size: 11px; color: #374151; font-weight: 700; }
        .totals-table td.val { text-align: right; font-weight: 900; color: #111827; }
        .totals-table td.num { text-align: right; font-weight: 900; color: #111827; width: 100px; }
        .totals-table tr.grand td { background: #B3261E; color: #FFFFFF; font-size: 12.5px; font-weight: 900; border-color: #B3261E; padding: 8px 10px; }
        .totals-table tr.grand td.val { color: #FFFFFF; }
    </style>
</head>

<body>
    @php
        $watermarkPath = public_path('chendur-emblem.png');
        $logoPath = $watermarkPath;
        $lab = $lab ?? \App\Models\Kl\KlLabSetting::first();
        $sigRel = preg_replace('~^storage/~', '', (string) ($lab->signature_path ?? ''));
        $sigPath = $sigRel !== '' && file_exists($sigAbs = storage_path('app/public/' . $sigRel)) ? $sigAbs : null;

        $fmt = function ($v) { return number_format(round(floatval($v), 2), 2); };
        $custName = $data['customer_name'] ?? 'Customer';
        $custAddr = $data['customer_address'] ?? '';
        $fromFormatted = \Carbon\Carbon::parse($data['range']['from'])->format('d-M-Y');
        $toFormatted = \Carbon\Carbon::parse($data['range']['to'])->format('d-M-Y');

        $phone = $lab->phone ?: '0431-2456789';
        $email = $lab->email ?: 'chendurfoods@example.com';
        $website = (string) ($lab->website ?? '');
        $websiteClean = preg_replace('#^https?://(www\.)?#i', '', $website);
        $labAddress = $lab->address ?: 'Ariyamangalam, Tiruchirappalli, Tamil Nadu';
    @endphp

    @if(file_exists($watermarkPath))
        <div class="watermark-container"><img src="{{ $watermarkPath }}" class="watermark-img" alt=""></div>
    @endif

    <table class="header-table">
        <tr>
            <td style="width: 62%;">
                <table style="border-collapse: collapse;">
                    <tr>
                        @if(file_exists($logoPath))
                            <td style="width: 74px; vertical-align: middle;"><img src="{{ $logoPath }}" class="brand-logo" alt="Logo"></td>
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
                        <tr><td class="meta-k">Period</td><td class="meta-v">{{ $fromFormatted }} to {{ $toFormatted }}</td></tr>
                        <tr><td class="meta-k">Date</td><td class="meta-v">{{ \Carbon\Carbon::now()->format('d-M-Y') }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="accent-bar"><tr><td class="accent-red"></td><td class="accent-gold"></td></tr></table>

    <table class="title-table">
        <tr>
            <td>
                <div class="doc-kicker">Customer Account Statement</div>
                <div class="doc-title">Settlement Statement</div>
            </td>
            <td style="text-align: right; width: 140px;"><span class="status-pill is-gold">Statement</span></td>
        </tr>
    </table>

    <table class="info-cards">
        <tr>
            <td>
                <div class="card-head">Customer Details</div>
                <div class="card-body">
                    <table class="kv-table">
                        @if(!empty($custName) && $custName !== '—')
                            <tr><td class="kv-k">Customer</td><td class="kv-v">{{ $custName }}</td></tr>
                        @endif
                        @if(!empty($custAddr))
                            <tr><td class="kv-k">Address</td><td class="kv-v">{{ $custAddr }}</td></tr>
                        @endif
                        @if(!empty($data['filter_types_label']))
                            <tr><td class="kv-k">Report Type</td><td class="kv-v">{{ $data['filter_types_label'] }}</td></tr>
                        @endif
                    </table>
                </div>
            </td>
            <td>
                <div class="card-head">Statement Details</div>
                <div class="card-body">
                    <table class="kv-table">
                        <tr><td class="kv-k">From</td><td class="kv-v">{{ $fromFormatted }}</td></tr>
                        <tr><td class="kv-k">To</td><td class="kv-v">{{ $toFormatted }}</td></tr>
                        <tr><td class="kv-k">Statement Date</td><td class="kv-v">{{ \Carbon\Carbon::now()->format('d-M-Y') }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="section-bar">
        <tr>
            <td>Statement Particulars</td>
            <td class="section-bar-right">{{ count($data['statement_rows']) }} Entries</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 40px; text-align: center;">S.No</th>
                <th style="text-align: left;">Date &amp; Test Parameters / Description</th>
                <th style="width: 105px; text-align: right;">Debit (&#8377;)</th>
                <th style="width: 105px; text-align: right;">Credit (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data['statement_rows'] as $row)
                <tr>
                    <td style="text-align: center;" class="cell-muted">{{ $row['sno'] }}</td>
                    <td>
                        @if($row['type'] === 'ob')
                            <strong style="color: #B3261E;">O/B (Opening Balance)</strong>
                        @else
                            <span style="font-weight: 900; color: #B3261E; margin-right: 4px;">{{ $row['date'] }}</span>
                            <span class="cell-strong">{{ $row['params_text'] }}</span>
                            @if(!empty($row['vehicle_no']))
                                <span class="cell-muted">({{ $row['vehicle_no'] }})</span>
                            @endif
                            @if(!empty($row['buyer']) || !empty($row['seller']))
                                <div style="font-size: 9px; color: #6B7280; margin-top: 1px;">
                                    @if(!empty($row['buyer']))
                                        <span><strong style="color:#A67C1A;">Buyer:</strong> {{ $row['buyer'] }}</span>
                                    @endif
                                    @if(!empty($row['buyer']) && !empty($row['seller']))
                                        <span style="margin: 0 6px;">&bull;</span>
                                    @endif
                                    @if(!empty($row['seller']))
                                        <span><strong style="color:#A67C1A;">Seller:</strong> {{ $row['seller'] }}</span>
                                    @endif
                                </div>
                            @endif
                        @endif
                    </td>
                    <td style="text-align: right; font-weight: 800;">{{ $fmt($row['debit']) }}</td>
                    <td style="text-align: right; font-weight: 800;">{{ $fmt($row['credit']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align: center; color: #6B7280; padding: 10px;">No statement entries found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table style="width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid;">
        <tr>
            <td style="border: none; padding: 0; vertical-align: top;">
                <div style="font-size: 9px; color: #6B7280; font-weight: 700; margin-top: 6px;">Debit = billed amount. Credit = received amount.</div>
            </td>
            <td style="border: none; padding: 0; width: 330px; vertical-align: top;">
                <table class="totals-table">
                    <tr>
                        <td>Net Total</td>
                        <td class="num">{{ $fmt($data['totals']['total_debit']) }}</td>
                        <td class="num">{{ $fmt($data['totals']['total_credit']) }}</td>
                    </tr>
                    <tr class="grand">
                        <td>Balance Outstanding</td>
                        <td colspan="2" class="val">&#8377; {{ $fmt($data['totals']['balance']) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="note-box" style="margin-top: 10px;">
        <div class="note-title">Balance Summary</div>
        <div class="note-body"><strong style="color:#B3261E;">Balance Rs</strong> &nbsp; &#8377; {{ $fmt($data['totals']['balance']) }}/-</div>
    </div>

    <table class="sign-table">
        <tr>
            <td></td>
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

    <div class="end-line">&mdash; End of Statement &mdash;</div>

    <div class="footer-pinned">
        <div class="footer-brand">{{ $lab->lab_name ?? 'CHENDUR FOODS' }}</div>
        <div class="footer-line">{{ $labAddress }}@if($phone) &nbsp;&bull;&nbsp; Ph: {{ $phone }}@endif @if($email) &nbsp;&bull;&nbsp; {{ $email }}@endif @if(!empty($websiteClean)) &nbsp;&bull;&nbsp; {{ $websiteClean }}@endif</div>
        <div class="footer-note">This is a computer-generated account statement.</div>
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
