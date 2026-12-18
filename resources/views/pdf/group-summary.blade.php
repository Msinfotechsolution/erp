<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Summary Statement</title>
    <style>
        @page { size: A4 portrait; margin: 16px 30px 86px 30px; }
    </style>
    @include('pdf._kl_base')
    <style>
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 6px -8px 4px -8px; }
        .kpi-table td { width: 25%; border: 1px solid #EFE3C8; border-top: 3px solid #C99A2E; background: #FFFBF3; padding: 8px 10px; border-radius: 6px; vertical-align: top; }
        .kpi-lbl { font-size: 8px; font-weight: 900; color: #8A6D1F; text-transform: uppercase; letter-spacing: 1px; }
        .kpi-val { font-size: 16px; font-weight: 900; color: #B3261E; margin-top: 2px; }
        .totals-table { width: 300px; border-collapse: collapse; margin-left: auto; border: 1px solid #D9B56A; }
        .totals-table td { border: 1px solid #EFE3C8; padding: 6px 10px; font-size: 11px; color: #374151; font-weight: 700; }
        .totals-table td.val { text-align: right; font-weight: 900; color: #111827; }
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

        $fmt = function ($v) { $v = round(floatval($v), 2); return (fmod($v, 1) == 0) ? number_format($v, 0) : number_format($v, 2); };
        $scopeName = $data['scope'] === 'group'
            ? ($data['group']->name ?? 'Group')
            : ($data['customer']->company_name ?? ($data['customer']->name ?? 'Customer'));
        $title = $data['scope'] === 'group' ? 'GROUP SUMMARY' : 'CUSTOMER SUMMARY';
        $balance = round($data['totals']['amount'] - $data['totals']['paid_amount'], 2);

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
                        <tr><td class="meta-k">Statement</td><td class="meta-v">{{ $title }}</td></tr>
                        <tr><td class="meta-k">Period</td><td class="meta-v">{{ \Carbon\Carbon::parse($data['range']['from'])->format('d-M-Y') }} to {{ \Carbon\Carbon::parse($data['range']['to'])->format('d-M-Y') }}</td></tr>
                        <tr><td class="meta-k">Generated</td><td class="meta-v">{{ \Carbon\Carbon::now()->format('d-M-Y') }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="accent-bar"><tr><td class="accent-red"></td><td class="accent-gold"></td></tr></table>

    <table class="title-table">
        <tr>
            <td>
                <div class="doc-kicker">Invoice &amp; Payment Overview</div>
                <div class="doc-title">{{ $title }}</div>
            </td>
            <td style="text-align: right; width: 140px;"><span class="status-pill is-gold">Summary</span></td>
        </tr>
    </table>

    <table class="info-cards">
        <tr>
            <td>
                <div class="card-head">{{ $data['scope'] === 'group' ? 'Group Details' : 'Customer Details' }}</div>
                <div class="card-body">
                    <table class="kv-table">
                        <tr><td class="kv-k">{{ $data['scope'] === 'group' ? 'Group Name' : 'Customer' }}</td><td class="kv-v">{{ $scopeName }}</td></tr>
                        <tr><td class="kv-k">Members</td><td class="kv-v">{{ count($data['rows']) }}</td></tr>
                    </table>
                </div>
            </td>
            <td>
                <div class="card-head">Statement Details</div>
                <div class="card-body">
                    <table class="kv-table">
                        <tr><td class="kv-k">From</td><td class="kv-v">{{ \Carbon\Carbon::parse($data['range']['from'])->format('d-M-Y') }}</td></tr>
                        <tr><td class="kv-k">To</td><td class="kv-v">{{ \Carbon\Carbon::parse($data['range']['to'])->format('d-M-Y') }}</td></tr>
                        <tr><td class="kv-k">Generated On</td><td class="kv-v">{{ \Carbon\Carbon::now()->format('d-M-Y') }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td><div class="kpi-lbl">Customers</div><div class="kpi-val">{{ count($data['rows']) }}</div></td>
            <td><div class="kpi-lbl">Invoices</div><div class="kpi-val">{{ $data['totals']['invoices'] }}</div></td>
            <td><div class="kpi-lbl">Total Billed</div><div class="kpi-val">&#8377; {{ $fmt($data['totals']['amount']) }}</div></td>
            <td><div class="kpi-lbl">Received</div><div class="kpi-val">&#8377; {{ $fmt($data['totals']['paid_amount']) }}</div></td>
        </tr>
    </table>

    <table class="section-bar">
        <tr>
            <td>Summary Breakdown</td>
            <td class="section-bar-right">{{ count($data['rows']) }} Customers</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 36px; text-align: center;">S.No</th>
                <th style="text-align: left;">Customer</th>
                <th style="width: 62px; text-align: center;">Invoices</th>
                <th style="width: 48px; text-align: center;">Paid</th>
                <th style="width: 55px; text-align: center;">Unpaid</th>
                <th style="width: 55px; text-align: center;">Partial</th>
                <th style="width: 95px; text-align: right;">Amount (&#8377;)</th>
                <th style="width: 95px; text-align: right;">Received (&#8377;)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data['rows'] as $i => $row)
                <tr>
                    <td style="text-align: center;" class="cell-muted">{{ $i + 1 }}</td>
                    <td class="cell-strong">{{ $row['party'] }}</td>
                    <td style="text-align: center;">{{ $row['invoices'] }}</td>
                    <td style="text-align: center; color: #1F7A4D; font-weight: 800;">{{ $row['paid'] }}</td>
                    <td style="text-align: center; color: #B3261E; font-weight: 800;">{{ $row['unpaid'] }}</td>
                    <td style="text-align: center; color: #A67C1A; font-weight: 800;">{{ $row['partial'] }}</td>
                    <td style="text-align: right; font-weight: 800;">{{ $fmt($row['amount']) }}</td>
                    <td style="text-align: right; font-weight: 800;">{{ $fmt($row['paid_amount']) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align: center; color: #6B7280; padding: 10px;">No records found for this period.</td></tr>
            @endforelse
            <tr class="total-row">
                <td colspan="2" style="text-align: right;">TOTAL</td>
                <td style="text-align: center;">{{ $data['totals']['invoices'] }}</td>
                <td colspan="3"></td>
                <td style="text-align: right;">{{ $fmt($data['totals']['amount']) }}</td>
                <td style="text-align: right;">{{ $fmt($data['totals']['paid_amount']) }}</td>
            </tr>
        </tbody>
    </table>

    <table style="width: 100%; border-collapse: collapse; margin-top: 8px; page-break-inside: avoid;">
        <tr>
            <td style="border: none; padding: 0; vertical-align: top;">
                <div style="font-size: 9px; color: #6B7280; font-weight: 700; margin-top: 6px;">Outstanding = Total Billed minus Received amount.</div>
            </td>
            <td style="border: none; padding: 0; width: 300px; vertical-align: top;">
                <table class="totals-table">
                    <tr class="grand">
                        <td>Outstanding</td>
                        <td class="val">&#8377; {{ $fmt($balance) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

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
        <div class="footer-note">This is a computer-generated summary statement.</div>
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
