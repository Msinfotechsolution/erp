<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Test Report</title>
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

        .status-pill.is-done {
            background: #1F7A4D;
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

        /* ---------- Results ---------- */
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

        .results-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #D9B56A;
        }

        .results-table thead {
            display: table-header-group;
        }

        .results-table thead th {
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

        .results-table thead th:last-child {
            border-right: none;
        }

        .results-table tbody td {
            padding: 6px 8px;
            font-size: 11px;
            border-bottom: 1px solid #EFE3C8;
            border-right: 1px solid #EFE3C8;
            vertical-align: middle;
            font-weight: 700;
            color: #1F2937;
            word-wrap: break-word;
        }

        .results-table tbody td:last-child {
            border-right: none;
        }

        .results-table tbody tr:nth-child(even) td {
            background: #FDF9F0;
        }

        .cell-param {
            font-weight: 900;
            color: #111827;
        }

        .cell-result {
            font-weight: 900;
            color: #B3261E;
        }

        .cell-muted {
            color: #4B5563;
            font-weight: 600;
        }

        /* ---------- Remarks / Notes ---------- */
        .note-box {
            margin-top: 8px;
            border-left: 3px solid #C99A2E;
            background: #FFFBF3;
            padding: 7px 10px;
            page-break-inside: avoid;
        }

        .note-title {
            font-size: 8.5px;
            font-weight: 900;
            color: #B3261E;
            text-transform: uppercase;
            letter-spacing: 1.1px;
            margin-bottom: 2px;
        }

        .note-body {
            font-size: 10px;
            color: #374151;
            line-height: 1.5;
            text-align: justify;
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

        $checkedByRel = preg_replace('~^storage/~', '', (string) ($lab->seal_path ?? ''));
        $checkedByPath = $checkedByRel !== '' && file_exists($cbAbs = storage_path('app/public/' . $checkedByRel)) ? $cbAbs : null;

        $customerName = $report->party_name ?: ($report->customer_name ?: ($report->customer?->company_name ?: ($report->customer?->name ?: '—')));
        $matchedCustomer = $report->customer ?: ($report->customer_id ? \App\Models\Kl\KlCustomer::find($report->customer_id) :
            \App\Models\Kl\KlCustomer::where('name', $customerName)->orWhere('company_name', $customerName)->first());
        $customerAddress = $report->address ?: ($matchedCustomer?->address ?: '');
        $customerPhone = $matchedCustomer?->phone ?? '';
        $customerGstin = $matchedCustomer?->gstin ?? '';

        $sampleDateFormatted = $report->sample_date ? \Carbon\Carbon::parse($report->sample_date)->format('d-M-Y') :
            ($report->created_at ? \Carbon\Carbon::parse($report->created_at)->format('d-M-Y') : '—');
        $coaDateFormatted = $report->coa_date ? \Carbon\Carbon::parse($report->coa_date)->format('d-M-Y') : $sampleDateFormatted;

        $showSpec = $report->reportType->show_specification ?? true;
        $customCols = $report->reportType->custom_columns ?? [];
        $quantityLabel = $report->reportType?->quantity_label ?: 'Tons / Bags';

        $phone = $lab->phone ?: '0431-2456789';
        $email = $lab->email ?: 'chendurfoods@example.com';
        $website = (string) ($lab->website ?? '');
        $websiteClean = preg_replace('#^https?://(www\.)?#i', '', $website);
        $labAddress = $lab->address ?: 'Ariyamangalam, Tiruchirappalli, Tamil Nadu';

        $rows = $report->results->filter(fn($r) => $r->enabled !== false && $r->parameter && $r->parameter->active)->values();
        $typeTitle = strtoupper($report->reportType?->title ?: 'TEST REPORT');
        $typeName = $report->reportType?->name ?? '';
        $statusStr = strtolower((string) ($report->status ?? ''));
        $statusLabel = $statusStr === 'completed' ? 'COMPLETED' : ($statusStr === 'draft' ? 'DRAFT' : strtoupper($statusStr ?: 'REPORT'));

        $tableCols = $report->reportType?->table_columns;
        if (!is_array($tableCols) || empty($tableCols)) {
            $tableCols = [['key' => 's_no', 'label' => 'S.No', 'visible' => true, 'type' => 'system']];
            if ($showSpec) {
                $tableCols[] = ['key' => 'specification', 'label' => 'Specification', 'visible' => true, 'type' => 'system'];
            }
            $tableCols[] = ['key' => 'parameter', 'label' => 'Parameter', 'visible' => true, 'type' => 'system'];
            foreach ($customCols as $cIdx => $cName) {
                $tableCols[] = ['key' => 'custom_' . $cIdx, 'label' => $cName, 'visible' => true, 'type' => 'custom'];
            }
            $tableCols[] = ['key' => 'result', 'label' => 'Result', 'visible' => true, 'type' => 'system'];
        }

        $hasSpecCol = in_array('specification', array_column($tableCols, 'key'));
        $normalizedCols = [];
        foreach ($tableCols as $c) {
            $isSpecLabel = strtoupper(trim((string) ($c['label'] ?? ''))) === 'SPECIFICATION';
            if (($c['type'] ?? '') === 'custom' && $isSpecLabel) {
                if ($hasSpecCol) {
                    continue;
                }
                $hasSpecCol = true;
                $c['key'] = 'specification';
                $c['type'] = 'system';
            }
            $normalizedCols[] = $c;
        }
        $tableCols = $normalizedCols;
        $activeTableCols = array_values(array_filter($tableCols, fn($c) => ($c['visible'] ?? true) !== false));

        $hasSpec = in_array('specification', array_column($activeTableCols, 'key'));
        $customColsList = array_filter($activeTableCols, fn($c) => ($c['type'] ?? '') === 'custom' || str_starts_with($c['key'] ?? '', 'custom_'));
        $customCount = count($customColsList);

        $rawWeights = [];
        foreach ($activeTableCols as $c) {
            $ckey = $c['key'] ?? '';
            if (!empty($c['width'])) {
                $wNum = floatval(preg_replace('/[^0-9.]/', '', (string) $c['width']));
                if ($wNum > 0) {
                    $rawWeights[$ckey] = $wNum;
                    continue;
                }
            }
            if ($ckey === 's_no') {
                $rawWeights[$ckey] = 8;
            } elseif ($ckey === 'result') {
                $rawWeights[$ckey] = 18;
            } elseif ($ckey === 'specification') {
                $rawWeights[$ckey] = 22;
            } elseif ($ckey === 'parameter') {
                if ($customCount > 0) {
                    $rawWeights[$ckey] = 34;
                } elseif (!$hasSpec) {
                    $rawWeights[$ckey] = 74;
                } else {
                    $rawWeights[$ckey] = 52;
                }
            } else {
                $rawWeights[$ckey] = 18 / max(1, $customCount);
            }
        }
        $totalWeight = array_sum($rawWeights);
        $colPercentWidths = [];
        if ($totalWeight > 0) {
            foreach ($rawWeights as $ckey => $val) {
                $colPercentWidths[$ckey] = round(($val / $totalWeight) * 100, 1) . '%';
            }
        }

        $remarksRaw = trim((string) ($report->remarks ?? ''));
        $remarksVisible = in_array('remarks', $report->reportType?->visible_fields ?? []);
        $remarksFormatted = '';
        if ($remarksRaw !== '') {
            $remarksFormatted = preg_replace('/\*\*(.*?)\*\*/', '<strong style="color:#111827;font-weight:900;">$1</strong>', e($remarksRaw));
            foreach (['2', 'Pass', 'Fail', 'PASS', 'FAIL'] as $kw) {
                $remarksFormatted = preg_replace('/\b(' . preg_quote($kw, '/') . ')\b/', '<strong style="color:#111827;font-weight:900;">$1</strong>', $remarksFormatted);
            }
        }
        $notesRaw = trim((string) ($report->notes ?? ''));
        if ($notesRaw === '' && !empty($report->reportType?->default_notes)) {
            $notesRaw = trim((string) $report->reportType->default_notes);
        }
        $notesFormatted = $notesRaw !== '' ? nl2br(e($notesRaw)) : '';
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
                            <td class="meta-k">Report No</td>
                            <td class="meta-v">{{ $report->report_no }}</td>
                        </tr>
                        <tr>
                            <td class="meta-k">Report Date</td>
                            <td class="meta-v">{{ $coaDateFormatted }}</td>
                        </tr>
                        <tr>
                            <td class="meta-k">Sample Date</td>
                            <td class="meta-v">{{ $sampleDateFormatted }}</td>
                        </tr>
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
                <div class="doc-kicker">Certificate of Analysis @if($typeName) &nbsp;&bull;&nbsp; {{ $typeName }} @endif</div>
                <div class="doc-title">{{ $typeTitle }}</div>
            </td>
            <td style="text-align: right; width: 140px;">
                <span class="status-pill {{ $statusStr === 'completed' ? 'is-done' : '' }}">{{ $statusLabel }}</span>
            </td>
        </tr>
    </table>

    <!-- Info cards -->
    <table class="info-cards">
        <tr>
            <td>
                <div class="card-head">Customer &amp; Sample</div>
                <div class="card-body">
                    <table class="kv-table">
                        @if(!empty($customerName) && $customerName !== '—')
                            <tr><td class="kv-k">Customer</td><td class="kv-v">{{ $customerName }}</td></tr>
                        @endif
                        @if(!empty($customerAddress))
                            <tr><td class="kv-k">Address</td><td class="kv-v">{{ $customerAddress }}</td></tr>
                        @endif
                        @if(!empty($customerPhone))
                            <tr><td class="kv-k">Contact</td><td class="kv-v">{{ $customerPhone }}</td></tr>
                        @endif
                        @if(!empty($customerGstin))
                            <tr><td class="kv-k">GSTIN</td><td class="kv-v">{{ $customerGstin }}</td></tr>
                        @endif
                        @if(!empty($report->sample_name))
                            <tr><td class="kv-k">Sample Name</td><td class="kv-v">{{ $report->sample_name }}</td></tr>
                        @endif
                        <tr><td class="kv-k">Nature of Sample</td><td class="kv-v">{{ $report->nature_of_sample ?: ($typeName ?: '—') }}</td></tr>
                    </table>
                </div>
            </td>
            <td>
                <div class="card-head">Sample Information</div>
                <div class="card-body">
                    <table class="kv-table">
                        @if(!empty($report->lot_no))
                            <tr><td class="kv-k">Lot No</td><td class="kv-v">{{ $report->lot_no }}</td></tr>
                        @endif
                        @if(!empty($report->bill_no))
                            <tr><td class="kv-k">Bill No</td><td class="kv-v">{{ $report->bill_no }}</td></tr>
                        @endif
                        @if(!empty($report->vehicle_no))
                            <tr><td class="kv-k">Vehicle No</td><td class="kv-v">{{ $report->vehicle_no }}</td></tr>
                        @endif
                        @if(!empty($report->bags_tons))
                            <tr><td class="kv-k">{{ $quantityLabel }}</td><td class="kv-v">{{ $report->bags_tons }}</td></tr>
                        @endif
                        @if(!empty($report->buyer))
                            <tr><td class="kv-k">Buyer</td><td class="kv-v">{{ $report->buyer }}</td></tr>
                        @endif
                        @if(!empty($report->seller))
                            <tr><td class="kv-k">Seller</td><td class="kv-v">{{ $report->seller }}</td></tr>
                        @endif
                        @if(!empty($report->depositor_name))
                            <tr><td class="kv-k">Depositor</td><td class="kv-v">{{ $report->depositor_name }}</td></tr>
                        @endif
                        @if(!empty($report->cid_no))
                            <tr><td class="kv-k">CID No</td><td class="kv-v">{{ $report->cid_no }}</td></tr>
                        @endif
                        @if(!empty($report->si_no))
                            <tr><td class="kv-k">SI No</td><td class="kv-v">{{ $report->si_no }}</td></tr>
                        @endif
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <!-- Results -->
    <table class="section-bar">
        <tr>
            <td>Test Results</td>
            <td class="section-bar-right">{{ count($rows) }} Parameters</td>
        </tr>
    </table>

    <table class="results-table" align="center">
        <colgroup>
            @foreach($activeTableCols as $col)
                @php
                    $ckey = $col['key'] ?? '';
                    $w = $colPercentWidths[$ckey] ?? 'auto';
                @endphp
                <col style="width: {{ $w }};">
            @endforeach
        </colgroup>
        <thead>
            <tr>
                @foreach($activeTableCols as $col)
                    @php
                        $ckey = $col['key'] ?? '';
                        $clabel = strtoupper($col['label'] ?? '');
                        $isSno = ($ckey === 's_no');
                        $isSpec = ($ckey === 'specification');
                        $isResult = ($ckey === 'result');
                        $align = $col['align'] ?? (($isSno || $isSpec || $isResult) ? 'center' : 'left');
                    @endphp
                    <th style="text-align: {{ $align }};">{{ $clabel }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $res)
                @php
                    $param = $res->parameter;
                    $spec = $res->specification ?: ($param->specification ?: '—');
                    $resultVal = ($res->result !== null && $res->result !== '') ? $res->result : '—';
                @endphp
                <tr>
                    @foreach($activeTableCols as $col)
                        @php
                            $ckey = $col['key'] ?? '';
                            $clabel = $col['label'] ?? '';
                            $isSno = ($ckey === 's_no');
                            $isSpec = ($ckey === 'specification');
                            $isResult = ($ckey === 'result');
                            $colAlign = $col['align'] ?? (($isSno || $isSpec || $isResult) ? 'center' : 'left');
                        @endphp
                        @if($ckey === 's_no')
                            <td style="text-align: {{ $colAlign }};" class="cell-muted">{{ $idx + 1 }}</td>
                        @elseif($ckey === 'specification')
                            <td style="text-align: {{ $colAlign }};" class="cell-muted">{{ $spec }}</td>
                        @elseif($ckey === 'parameter')
                            <td style="text-align: {{ $colAlign }};" class="cell-param">{{ $param->name ?? 'Parameter' }}</td>
                        @elseif($ckey === 'result')
                            <td style="text-align: {{ $colAlign }};" class="cell-result">{{ $resultVal }}</td>
                        @else
                            @php
                                $cVal = '';
                                if (is_array($res->custom_values)) {
                                    $cVal = $res->custom_values[$clabel] ?? ($res->custom_values[$ckey] ?? '');
                                }
                            @endphp
                            <td style="text-align: {{ $colAlign }};">{{ $cVal !== '' ? $cVal : '—' }}</td>
                        @endif
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($activeTableCols) }}" style="text-align: center; color: #6B7280; padding: 10px;">No test results recorded.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(!empty($remarksFormatted))
        <div class="note-box">
            <div class="note-title">Remarks</div>
            <div class="note-body">{!! $remarksFormatted !!}</div>
        </div>
    @endif

    @if(!empty($notesFormatted))
        <div class="note-box">
            <div class="note-title">Notes</div>
            <div class="note-body">{!! $notesFormatted !!}</div>
        </div>
    @endif

    <!-- Signatures -->
    <table class="sign-table">
        <tr>
            <td style="text-align: left;">
                <div class="sign-box left">
                    @if($checkedByPath)
                        <img src="{{ $checkedByPath }}" class="sign-img" alt="Checked By">
                    @else
                        <div class="sign-space">&nbsp;</div>
                    @endif
                    <div class="sign-line"></div>
                    <div class="sign-name">Checked By</div>
                    <div class="sign-title">Lab Incharge</div>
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

    <div class="end-line">&mdash; End of Report &mdash;</div>

    <!-- Footer -->
    <div class="footer-pinned">
        <div class="footer-brand">{{ $lab->lab_name ?? 'CHENDUR FOODS' }}</div>
        <div class="footer-line">
            {{ $labAddress }}@if($phone) &nbsp;&bull;&nbsp; Ph: {{ $phone }}@endif @if($email) &nbsp;&bull;&nbsp; {{ $email }}@endif @if(!empty($websiteClean)) &nbsp;&bull;&nbsp; {{ $websiteClean }}@endif
        </div>
        <div class="footer-note">Results relate only to the sample tested. This report shall not be reproduced in full or part without the written approval of the laboratory.</div>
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
