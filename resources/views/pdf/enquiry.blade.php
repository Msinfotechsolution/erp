<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Enquiry Acknowledgement</title>
    <style>
        @page { size: A4 portrait; margin: 16px 30px 86px 30px; }
    </style>
    @include('pdf._kl_base')
    <style>
        .ref-bar {
            border: 1px solid #EFE3C8;
            border-left: 3px solid #C99A2E;
            background: #FFFBF3;
            padding: 7px 10px;
            font-size: 10px;
            color: #374151;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .ref-bar b { color: #B3261E; font-weight: 900; }
        .message-box {
            margin-top: 10px;
            border: 1px solid #EFE3C8;
            border-radius: 6px;
            page-break-inside: avoid;
        }
        .message-box .h {
            background: #F7EBD3;
            border-bottom: 1px solid #E8D9B8;
            padding: 5px 10px;
            font-size: 8.5px;
            font-weight: 900;
            color: #B3261E;
            text-transform: uppercase;
            letter-spacing: 1.2px;
        }
        .message-box .b {
            padding: 9px 10px;
            font-size: 10.5px;
            color: #374151;
            line-height: 1.55;
            white-space: pre-wrap;
        }
        .steps-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 8px -8px 0 -8px; }
        .steps-table td { width: 33.33%; border: 1px solid #EFE3C8; border-top: 3px solid #C99A2E; background: #FFFBF3; padding: 8px 10px; border-radius: 6px; vertical-align: top; }
        .step-no { font-size: 8px; font-weight: 900; color: #A67C1A; text-transform: uppercase; letter-spacing: 1px; }
        .step-text { font-size: 9.5px; font-weight: 700; color: #1F2937; margin-top: 2px; line-height: 1.4; }
    </style>
</head>

<body>
    @php
        $watermarkPath = public_path('chendur-emblem.png');
        $logoPath = $watermarkPath;
        $lab = $lab ?? \App\Models\Kl\KlLabSetting::first();
        $sigRel = preg_replace('~^storage/~', '', (string) ($lab->signature_path ?? ''));
        $sigPath = $sigRel !== '' && file_exists($sigAbs = storage_path('app/public/' . $sigRel)) ? $sigAbs : null;

        $phone = $lab->phone ?: '0431-2456789';
        $email = $lab->email ?: 'chendurfoods@example.com';
        $website = (string) ($lab->website ?? '');
        $websiteClean = preg_replace('#^https?://(www\.)?#i', '', $website);
        $labAddress = $lab->address ?: 'Ariyamangalam, Tiruchirappalli, Tamil Nadu';
        $typeLabel = method_exists($e, 'typeLabel') ? $e->typeLabel() : 'ENQUIRY ACKNOWLEDGEMENT';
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
                        <tr><td class="meta-k">Reference</td><td class="meta-v">{{ $e->ref() }}</td></tr>
                        <tr><td class="meta-k">Received</td><td class="meta-v">{{ $e->created_at?->format('d-M-Y') }}</td></tr>
                        <tr><td class="meta-k">Time</td><td class="meta-v">{{ $e->created_at?->format('h:i A') }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="accent-bar"><tr><td class="accent-red"></td><td class="accent-gold"></td></tr></table>

    <table class="title-table">
        <tr>
            <td>
                <div class="doc-kicker">Thank you for contacting us</div>
                <div class="doc-title">{{ $typeLabel }}</div>
            </td>
            <td style="text-align: right; width: 140px;"><span class="status-pill is-gold">Received</span></td>
        </tr>
    </table>

    <div class="ref-bar">Reference: <b>{{ $e->ref() }}</b> &nbsp;&bull;&nbsp; Received: {{ $e->created_at?->format('d-M-Y, h:i A') }}</div>

    <table class="info-cards">
        <tr>
            <td>
                <div class="card-head">Customer Details</div>
                <div class="card-body">
                    <table class="kv-table">
                        <tr><td class="kv-k">Customer</td><td class="kv-v">{{ $e->name }}</td></tr>
                        <tr><td class="kv-k">Phone Number</td><td class="kv-v">{{ $e->phone ?: '—' }}</td></tr>
                        @if(!empty($e->email))
                            <tr><td class="kv-k">Email Address</td><td class="kv-v">{{ $e->email }}</td></tr>
                        @endif
                    </table>
                </div>
            </td>
            <td>
                <div class="card-head">Enquiry Details</div>
                <div class="card-body">
                    <table class="kv-table">
                        <tr><td class="kv-k">Type</td><td class="kv-v">{{ $typeLabel }}</td></tr>
                        @if(!empty($e->sample_type))
                            <tr><td class="kv-k">Sample Type</td><td class="kv-v">{{ $e->sample_type }}</td></tr>
                        @endif
                        <tr><td class="kv-k">Submitted On</td><td class="kv-v">{{ $e->created_at?->format('d-M-Y, h:i A') }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div class="message-box">
        <div class="h">Message / Requirements</div>
        <div class="b">{{ $e->message ?: '—' }}</div>
    </div>

    <table class="section-bar" style="margin-top: 12px;">
        <tr><td>Next Steps</td><td class="section-bar-right">How it works</td></tr>
    </table>

    <table class="steps-table">
        <tr>
            <td>
                <div class="step-no">Step 01</div>
                <div class="step-text">We call you to confirm the requirements and sample details.</div>
            </td>
            <td>
                <div class="step-no">Step 02</div>
                <div class="step-text">Sample collection or lab drop-off at your convenience.</div>
            </td>
            <td>
                <div class="step-no">Step 03</div>
                <div class="step-text">Report delivered within the promised turnaround with softcopy.</div>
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

    <div class="end-line">&mdash; End of Acknowledgement &mdash;</div>

    <div class="footer-pinned">
        <div class="footer-brand">{{ $lab->lab_name ?? 'CHENDUR FOODS' }}</div>
        <div class="footer-line">{{ $labAddress }}@if($phone) &nbsp;&bull;&nbsp; Ph: {{ $phone }}@endif @if($email) &nbsp;&bull;&nbsp; {{ $email }}@endif @if(!empty($websiteClean)) &nbsp;&bull;&nbsp; {{ $websiteClean }}@endif</div>
        <div class="footer-note">This is a computer-generated enquiry acknowledgement.</div>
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
