@php
    // ---------- Helpers ----------
    $fmt = fn($v, $d = 2) => number_format((float) $v, $d);
    $qc = fn($v, $suffix = '') => $v ? (is_numeric($v) ? number_format((float) $v, 2) . $suffix : $v) : '-';
    $qcClass = fn($v) => strtoupper(trim((string) $v)) === 'PASS' ? 'qc-pass' : '';

    // ---------- Company ----------
    $companyAddress = collect([$company->address, $company->city, $company->state, $company->pincode])->filter()->implode(', ');
    $companyGstin = $company->gstin ?: '-';
    $companyState = $company->state ?: '-';
    $companyStateCode = $company->state_code ?: '33';
    $companyPhone = collect([$company->phone, $company->phone_2])->filter()->implode(' / ') ?: '-';
    $logoPath = !empty($company->logo_base64)
        ? $company->logo_base64
        : (file_exists(public_path('chendur-emblem.png')) ? public_path('chendur-emblem.png') : null);

    // ---------- Vendor / Bill ----------
    $vendor = $settlement->vendor;
    $vendorName = $vendor->vendor_name ?? '-';
    $vendorAddress = $vendor->address ?? '';
    $vendorCity = trim(($vendor->city ?? '') . (!empty($vendor->pincode) ? ' - ' . $vendor->pincode : ''));
    $vendorGstin = $vendor->gstin ?? '-';
    $vendorPhone = collect([$vendor->phone ?? null, $vendor->phone_2 ?? null])->filter()->implode(' / ');
    $productName = $settlement->product->product_name ?? '-';
    $lotNumber = $settlement->lot_number ?: '-';
    $vehicleNumber = $settlement->vehicle_number ?: '-';

    $billNo = $settlement->bill_number ?: ($settlement->invoice?->invoice_number ?: '68');
    $billDateRaw = $settlement->bill_date ?: ($settlement->invoice?->invoice_date ?: $settlement->settlement_date);
    $billDate = $billDateRaw ? date('d/m/Y', strtotime($billDateRaw)) : '-';

    $tdsLabel = 'TDS Deduction' . ((!empty($settlement->tds_rate) && (float) $settlement->tds_rate > 0)
        ? ' (' . number_format((float) $settlement->tds_rate, 2) . '%)' : '');

    $remarksText = $settlement->remarks ?: (!empty($showNote)
        ? 'Auto-generated ' . ($debitNoteData['note_type_label'] ?? 'Debit Note') . ' posted to vendor ledger' : '');

    // ---------- Debit / Credit Note ----------
    $noteLabel = $debitNoteData['note_type_label'] ?? 'CREDIT NOTE';
    $isCredit = ($debitNoteData['transaction_type'] ?? 'debit') === 'credit';
    $noteColor = $isCredit ? '#A67C1A' : '#B3261E';
    $noteTotalLb = $isCredit ? 'Total (Credit)' : 'Total (Debit)';
    $noteDocLb = $debitNoteData['doc_number_label'] ?? 'CreditNote No:';
    $noteDate = !empty($debitNoteData['date']) ? date('d/m/Y', strtotime($debitNoteData['date'])) : '-';
    $noteInvDate = !empty($debitNoteData['invoice_date']) ? date('d/m/Y', strtotime($debitNoteData['invoice_date'])) : '-';
    $noteLot = $debitNoteData['lot_number'] ?? '-';
    $noteParticulars = $debitNoteData['particulars_label'] ?? 'Rebate (Oil Content & Quality Adjustment Difference)';

    $sigPath = !empty($company->signature_base64) ? $company->signature_base64 : null;
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Settlement Bill{{ !empty($showNote) ? ' & ' . $noteLabel : '' }} - {{ $settlement->settlement_number }}</title>
    <style>
        * {
            font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif;
            box-sizing: border-box;
        }

        @page {
            size: A4 portrait;
            margin: 16px 30px 86px 30px;
        }

        body {
            font-size: 10.5px;
            color: #1F2937;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .font-mono { font-family: 'DejaVu Sans Mono', 'DejaVu Sans', monospace; }
        .text-bold { font-weight: bold !important; }

        /* Header */
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; border: none; padding: 0; }
        .brand-logo { width: 74px; height: 74px; object-fit: contain; display: block; }
        .brand-cell { padding-left: 12px !important; }
        .company-name { font-size: 25px; font-weight: 900; color: #B3261E; letter-spacing: 1.2px; text-transform: uppercase; margin: 0; line-height: 1.05; }
        .company-tagline { font-size: 9.5px; font-weight: 800; color: #A67C1A; letter-spacing: 2px; text-transform: uppercase; margin-top: 4px; }
        .company-sub { font-size: 8.5px; font-weight: 600; color: #6B7280; margin-top: 3px; line-height: 1.35; }

        .meta-box { width: 200px; border: 1px solid #E8D9B8; border-left: 3px solid #C99A2E; background: #FFFBF3; padding: 7px 10px; border-radius: 4px; margin-left: auto; }
        .meta-line { width: 100%; border-collapse: collapse; }
        .meta-line td { padding: 1.5px 0; font-size: 9px; vertical-align: top; }
        .meta-k { color: #8A6D1F; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; width: 68px; }
        .meta-v { color: #1F2937; font-weight: 800; text-align: right; word-break: break-word; }

        .accent-bar { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 10px; }
        .accent-bar td { height: 4px; padding: 0; border: none; font-size: 0; line-height: 0; }
        .accent-red { width: 72%; background: #B3261E; }
        .accent-gold { width: 28%; background: #C99A2E; }

        .title-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .title-table td { vertical-align: middle; border: none; padding: 0; }
        .doc-kicker { font-size: 8.5px; font-weight: 800; color: #A67C1A; letter-spacing: 2.4px; text-transform: uppercase; }
        .doc-title { font-size: 19px; font-weight: 900; color: #1F2937; letter-spacing: 0.6px; text-transform: uppercase; margin-top: 1px; }
        .status-pill { display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 8.5px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; color: #ffffff; background: #B3261E; }
        .status-pill.is-gold { background: #A67C1A; }

        /* Info cards */
        .info-cards { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin: 0 -10px 6px -10px; }
        .info-cards > tbody > tr > td { width: 50%; vertical-align: top; border: 1px solid #EFE3C8; background: #FFFFFF; padding: 0; border-radius: 6px; }
        .card-head { background: #F7EBD3; border-bottom: 1px solid #E8D9B8; padding: 5px 10px; font-size: 8.5px; font-weight: 900; color: #B3261E; text-transform: uppercase; letter-spacing: 1.2px; }
        .card-body { padding: 6px 10px 8px 10px; }
        .kv-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .kv-table td { padding: 2.5px 0; font-size: 10px; vertical-align: top; border: none; }
        .kv-k { width: 42%; color: #6B7280; font-weight: 700; }
        .kv-v { width: 58%; color: #111827; font-weight: 800; word-wrap: break-word; }
        .vendor-name { font-size: 12px; font-weight: 900; color: #111827; margin-bottom: 2px; }
        .muted-line { color: #4B5563; font-size: 9.5px; line-height: 1.4; }

        /* Section bar */
        .section-bar { width: 100%; border-collapse: collapse; margin: 12px 0 6px 0; page-break-inside: avoid; }
        .section-bar td { background: #B3261E; color: #FFFFFF; padding: 6px 10px; font-size: 10px; font-weight: 900; text-transform: uppercase; letter-spacing: 1.4px; border: none; text-align: left; }
        .section-bar td.section-bar-right { text-align: right; background: #C99A2E; width: 230px; font-size: 8.5px; letter-spacing: 0.6px; }

        /* Data table */
        .data-table { width: 100%; border-collapse: collapse; border: 1px solid #D9B56A; }
        .data-table thead { display: table-header-group; }
        .data-table thead th { background: #FFFBF3; color: #8A1C16; border-bottom: 1.5px solid #D9B56A; border-right: 1px solid #EFE3C8; padding: 5px 7px; font-size: 8.5px; font-weight: 900; letter-spacing: 0.5px; text-transform: uppercase; vertical-align: middle; }
        .data-table thead th:last-child { border-right: none; }
        .data-table tbody td { padding: 5px 7px; font-size: 9.5px; border-bottom: 1px solid #EFE3C8; border-right: 1px solid #EFE3C8; vertical-align: middle; font-weight: 700; color: #1F2937; word-wrap: break-word; }
        .data-table tbody td:last-child { border-right: none; }
        .data-table tbody tr:nth-child(even) td { background: #FDF9F0; }
        .data-table tr.total-row td { background: #F7EBD3 !important; color: #8A1C16; font-weight: 900; border-top: 1.5px solid #D9B56A; }

        .cell-muted { color: #6B7280; font-weight: 700; }
        .cell-gold { color: #A67C1A; font-weight: 800; }
        .cell-navy { color: #B3261E; font-weight: 800; }
        .qc-pass { color: #1F7A4D !important; font-weight: 900; }

        /* KPI strip */
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 8px -8px 4px -8px; }
        .kpi-table td.kpi { width: 25%; border: 1px solid #EFE3C8; border-top: 3px solid #C99A2E; background: #FFFBF3; padding: 8px 10px; border-radius: 6px; vertical-align: top; }
        .kpi-table td.kpi-dark { background: #B3261E; border-color: #B3261E; border-top-color: #8A1C16; }
        .kpi-label { font-size: 8px; font-weight: 900; color: #8A6D1F; text-transform: uppercase; letter-spacing: 1px; }
        .kpi-table td.kpi-dark .kpi-label { color: #F7EBD3; }
        .kpi-value { font-size: 15px; font-weight: 900; color: #B3261E; margin-top: 2px; }
        .kpi-table td.kpi-dark .kpi-value { color: #FFFFFF; }
        .kpi-spacer { width: 1%; border: none; padding: 0; }

        /* Two panels for QC/Remarks and Account summary */
        .panel-table { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin: 10px -10px 0 -10px; }
        .panel-table > tbody > tr > td { vertical-align: top; border: none; padding: 0; }
        .panel-box { width: 100%; border: 1px solid #EFE3C8; border-collapse: collapse; border-radius: 6px; }
        .panel-box th { background: #F7EBD3; border-bottom: 1px solid #E8D9B8; padding: 5px 10px; font-size: 8.5px; font-weight: 900; color: #B3261E; text-transform: uppercase; letter-spacing: 1.2px; text-align: left; }
        .panel-box td { padding: 4.5px 10px; font-size: 9.5px; font-weight: 700; color: #1F2937; border-bottom: 1px solid #EFE3C8; }
        .panel-box tr:last-child td { border-bottom: none; }
        .panel-box tr:nth-child(even) td { background: #FDF9F0; }
        .panel-box tr.net-row td { background: #B3261E !important; color: #FFFFFF; font-weight: 900; font-size: 11px; padding: 7px 10px; }
        .panel-box tr.subtotal-row td { background: #F7EBD3 !important; color: #8A1C16; font-weight: 900; }
        .panel-box td.val { text-align: right; font-weight: 800; }

        .remarks-box { margin-top: 8px; border: 1px solid #EFE3C8; border-left: 3px solid #C99A2E; background: #FFFBF3; padding: 7px 10px; page-break-inside: avoid; }
        .remarks-title { font-size: 8.5px; font-weight: 900; color: #B3261E; text-transform: uppercase; letter-spacing: 1.1px; margin-bottom: 2px; }
        .remarks-text { font-size: 9.5px; color: #374151; line-height: 1.45; }

        /* Note section */
        .note-wrap { margin-top: 16px; page-break-inside: auto; }
        .note-table { width: 100%; border-collapse: collapse; border: 1px solid #D9B56A; }
        .note-table thead th { background: #FFFBF3; color: #8A1C16; border-bottom: 1.5px solid #D9B56A; border-right: 1px solid #EFE3C8; padding: 5px 7px; font-size: 8.5px; font-weight: 900; letter-spacing: 0.5px; text-transform: uppercase; }
        .note-table tbody td { padding: 5px 7px; font-size: 9.5px; border-bottom: 1px solid #EFE3C8; border-right: 1px solid #EFE3C8; font-weight: 700; color: #1F2937; }
        .note-table tbody tr:nth-child(even) td { background: #FDF9F0; }
        .note-table tbody td:last-child, .note-table thead th:last-child { border-right: none; }

        /* Signature + footer */
        .sign-table { width: 100%; border-collapse: collapse; margin-top: 24px; page-break-inside: avoid; }
        .sign-table td { width: 50%; vertical-align: bottom; border: none; padding: 0 10px; }
        .sign-box { text-align: center; width: 190px; margin-left: auto; }
        .sign-img { height: 42px; width: auto; max-width: 150px; object-fit: contain; display: block; margin: 0 auto 2px auto; }
        .sign-space { height: 44px; }
        .sign-line { border-top: 1.2px solid #9CA3AF; margin: 0 auto 4px auto; width: 170px; }
        .sign-name { font-size: 10px; font-weight: 900; color: #111827; text-transform: uppercase; letter-spacing: 0.5px; }
        .sign-title { font-size: 8.5px; font-weight: 800; color: #A67C1A; text-transform: uppercase; letter-spacing: 0.8px; margin-top: 1px; }
        .end-line { text-align: center; font-size: 8px; font-weight: 800; letter-spacing: 1.5px; color: #C99A2E; margin-top: 14px; text-transform: uppercase; }

        .footer-pinned { position: fixed; bottom: 0; left: 0; right: 0; width: 100%; border-top: 2px solid #C99A2E; padding-top: 5px; text-align: center; }
        .footer-brand { font-size: 10px; font-weight: 900; color: #B3261E; text-transform: uppercase; letter-spacing: 1.2px; }
        .footer-line { font-size: 8.5px; font-weight: 600; color: #4B5563; margin-top: 2px; line-height: 1.35; }
        .footer-note { font-size: 7.5px; font-weight: 500; color: #9CA3AF; margin-top: 2px; }
    </style>
</head>

<body>

    <!-- Header -->
    <table class="header-table">
        <tr>
            <td style="width: 62%;">
                <table style="border-collapse: collapse;">
                    <tr>
                        @if($logoPath)
                            <td style="width: 74px; vertical-align: middle;"><img src="{{ $logoPath }}" class="brand-logo" alt="Logo"></td>
                        @endif
                        <td class="brand-cell" style="vertical-align: middle;">
                            <div class="company-name">{{ $company->company_name }}</div>
                            @if(!empty($company->tagline))
                                <div class="company-tagline">{{ $company->tagline }}</div>
                            @endif
                            @if(!empty($company->sub_tagline))
                                <div class="company-sub">{{ $company->sub_tagline }}</div>
                            @endif
                            <div class="company-sub">{{ $companyAddress }}@if($companyPhone !== '-') &nbsp;&bull;&nbsp; {{ $companyPhone }}@endif @if(!empty($company->email)) &nbsp;&bull;&nbsp; {{ $company->email }}@endif</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 38%; text-align: right; vertical-align: middle;">
                <div class="meta-box">
                    <table class="meta-line">
                        <tr><td class="meta-k">Bill No</td><td class="meta-v">{{ $billNo }}</td></tr>
                        <tr><td class="meta-k">Bill Date</td><td class="meta-v">{{ $billDate }}</td></tr>
                        <tr><td class="meta-k">Settlement</td><td class="meta-v">{{ $settlement->settlement_number }}</td></tr>
                        <tr><td class="meta-k">GSTIN</td><td class="meta-v">{{ $companyGstin }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="accent-bar"><tr><td class="accent-red"></td><td class="accent-gold"></td></tr></table>

    <table class="title-table">
        <tr>
            <td>
                <div class="doc-kicker">Vendor Settlement Statement</div>
                <div class="doc-title">Settlement Bill</div>
            </td>
            <td style="text-align: right; width: 140px;"><span class="status-pill">Bill</span></td>
        </tr>
    </table>

    <!-- Vendor + Bill details cards -->
    <table class="info-cards">
        <tr>
            <td>
                <div class="card-head">Vendor Details</div>
                <div class="card-body">
                    <div class="vendor-name">{{ $vendorName }}</div>
                    @if(!empty($vendorAddress))
                        <div class="muted-line">{{ $vendorAddress }}</div>
                    @endif
                    @if(!empty($vendorCity))
                        <div class="muted-line">{{ $vendorCity }}</div>
                    @endif
                    <table class="kv-table" style="margin-top: 4px;">
                        <tr><td class="kv-k">GSTIN</td><td class="kv-v">{{ $vendorGstin }}</td></tr>
                        @if(!empty($vendorPhone))
                            <tr><td class="kv-k">Phone</td><td class="kv-v">{{ $vendorPhone }}</td></tr>
                        @endif
                        @if($settlement->settlement_type !== 'multiple')
                            <tr><td class="kv-k">Product</td><td class="kv-v cell-navy">{{ $productName }}</td></tr>
                        @else
                            <tr><td class="kv-k">Type</td><td class="kv-v cell-navy">MULTIPLE PRODUCTS ({{ $settlement->items->count() }})</td></tr>
                        @endif
                    </table>
                </div>
            </td>
            <td>
                <div class="card-head">Bill Details</div>
                <div class="card-body">
                    <table class="kv-table">
                        <tr><td class="kv-k">Lot Number</td><td class="kv-v">{{ $lotNumber }}</td></tr>
                        <tr><td class="kv-k">Vehicle Number</td><td class="kv-v">{{ $vehicleNumber }}</td></tr>
                        @if($settlement->settlement_type !== 'multiple')
                            <tr><td class="kv-k">Cont. Unit Rate</td><td class="kv-v">{{ $fmt($settlement->contract_unit_rate) }}</td></tr>
                            <tr><td class="kv-k">Final Unit Rate</td><td class="kv-v">{{ $fmt($settlement->final_unit_rate) }}</td></tr>
                        @endif
                        <tr><td class="kv-k">Total Final Wt (MT)</td><td class="kv-v">{{ $fmt($settlement->final_weight_mt, 3) }}</td></tr>
                        <tr><td class="kv-k">Jute Bag</td><td class="kv-v">{{ $fmt($settlement->jute_bag, 3) }}</td></tr>
                        <tr><td class="kv-k">PP Bag</td><td class="kv-v">{{ $fmt($settlement->pp_bag, 3) }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    @if($settlement->settlement_type === 'multiple' && $settlement->items && $settlement->items->count())
        <table class="section-bar">
            <tr>
                <td>Product Particulars</td>
                <td class="section-bar-right">{{ $settlement->items->count() }} Products</td>
            </tr>
        </table>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 26px; text-align: center;">#</th>
                    <th style="text-align: left;">Product</th>
                    <th style="text-align: left;">Lot No</th>
                    <th style="width: 66px; text-align: right;">Weight (MT)</th>
                    <th style="width: 48px; text-align: center;">Oil %</th>
                    <th style="width: 82px; text-align: center;">QC</th>
                    <th style="width: 76px; text-align: right;">Unit Rate (&#8377;)</th>
                    <th style="width: 78px; text-align: right;">Bag Amt (&#8377;)</th>
                    <th style="width: 82px; text-align: right;">Bran Value (&#8377;)</th>
                </tr>
            </thead>
            <tbody>
                @php $sumItemsWeight = 0; $sumItemsBran = 0; $sumItemsBag = 0; @endphp
                @foreach($settlement->items as $idx => $it)
                    @php
                        $sumItemsWeight += (float)$it->final_weight_mt;
                        $sumItemsBran += (float)$it->bran_value;
                        $sumItemsBag += (float)$it->bag_amount;
                    @endphp
                    <tr>
                        <td class="text-center cell-muted">{{ $idx + 1 }}</td>
                        <td class="text-bold">{{ $it->product?->product_name ?: 'Product #'.($it->product_id ?: ($idx+1)) }}</td>
                        <td class="cell-navy">{{ $it->lot_number ?: '-' }}</td>
                        <td class="text-right font-mono">{{ $fmt($it->final_weight_mt, 3) }}</td>
                        <td class="text-center text-bold cell-gold">{{ $fmt($it->oil_content) }}%</td>
                        <td class="text-center" style="font-size: 8px;">
                            <span class="{{ $qcClass($it->ffa) }}">F:{{ $it->ffa ?: 'P' }}</span>
                            <span class="{{ $qcClass($it->moisture) }}">| M:{{ $it->moisture ?: 'P' }}</span>
                        </td>
                        <td class="text-right font-mono">&#8377;{{ $fmt($it->final_unit_rate) }}</td>
                        <td class="text-right font-mono">&#8377;{{ $fmt($it->bag_amount) }}</td>
                        <td class="text-right font-mono cell-navy">&#8377;{{ $fmt($it->bran_value) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="3" class="text-right">SUB TOTAL (PRODUCTS)</td>
                    <td class="text-right font-mono">{{ $fmt($sumItemsWeight, 3) }} MT</td>
                    <td colspan="3"></td>
                    <td class="text-right font-mono">&#8377;{{ $fmt($sumItemsBag) }}</td>
                    <td class="text-right font-mono">&#8377;{{ $fmt($sumItemsBran) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <!-- KPI strip -->
    <table class="kpi-table">
        <tr>
            <td class="kpi">
                <div class="kpi-label">Final Weight (MT)</div>
                <div class="kpi-value">{{ $fmt($settlement->final_weight_mt, 3) }}</div>
            </td>
            <td class="kpi-spacer"></td>
            <td class="kpi">
                <div class="kpi-label">Final Unit Rate (&#8377;)</div>
                <div class="kpi-value">{{ $fmt($settlement->final_unit_rate) }}</div>
            </td>
            <td class="kpi-spacer"></td>
            <td class="kpi">
                <div class="kpi-label">Bran Value (&#8377;)</div>
                <div class="kpi-value">{{ $fmt($settlement->bran_value) }}</div>
            </td>
            <td class="kpi-spacer"></td>
            <td class="kpi kpi-dark">
                <div class="kpi-label">Net Payable (&#8377;)</div>
                <div class="kpi-value">{{ $fmt($settlement->net_payable) }}</div>
            </td>
        </tr>
    </table>

    <!-- QC / Summary + Account summary -->
    <table class="panel-table">
        <tr>
            <td style="width: 34%;">
                <table class="panel-box">
                    @if($settlement->settlement_type !== 'multiple')
                        <tr><th colspan="2">QC Test Particulars</th></tr>
                        <tr>
                            <td style="width: 58%;">Oil Content</td>
                            <td class="val text-center {{ $qcClass($settlement->oil_content) }}">{{ $qc($settlement->oil_content, ' %') }}</td>
                        </tr>
                        <tr>
                            <td>FFA</td>
                            <td class="val text-center {{ $qcClass($settlement->ffa) }}">{{ $qc($settlement->ffa) }}</td>
                        </tr>
                        <tr>
                            <td>SS (Sand Silica)</td>
                            <td class="val text-center {{ $qcClass($settlement->ss) }}">{{ $qc($settlement->ss) }}</td>
                        </tr>
                        <tr>
                            <td>Fibre</td>
                            <td class="val text-center {{ $qcClass($settlement->fibre) }}">{{ $qc($settlement->fibre) }}</td>
                        </tr>
                        <tr>
                            <td>Moisture</td>
                            <td class="val text-center {{ $qcClass($settlement->moisture) }}">{{ $qc($settlement->moisture) }}</td>
                        </tr>
                    @else
                        <tr><th colspan="2">Multiple Products Summary</th></tr>
                        <tr>
                            <td style="width: 58%;">Products Count</td>
                            <td class="val text-center cell-navy">{{ $settlement->items->count() }} Items</td>
                        </tr>
                        <tr>
                            <td>Total Final Wt</td>
                            <td class="val text-center font-mono">{{ $fmt($settlement->final_weight_mt, 3) }} MT</td>
                        </tr>
                        <tr>
                            <td>Total Oil Qty</td>
                            <td class="val text-center font-mono">{{ $fmt($settlement->oil_quantity_kg, 3) }} KG</td>
                        </tr>
                        <tr>
                            <td>Total Bran Value</td>
                            <td class="val text-center cell-navy">&#8377;{{ $fmt($settlement->bran_value) }}</td>
                        </tr>
                    @endif
                </table>

                @if(!empty($remarksText))
                    <div class="remarks-box">
                        <div class="remarks-title">Remarks</div>
                        <div class="remarks-text">{{ $remarksText }}</div>
                    </div>
                @endif
            </td>

            <td style="width: 66%;">
                <table class="panel-box">
                    <tr>
                        <th style="width: 68%;">Account Summary</th>
                        <th style="text-align: right; width: 32%;">Amount (&#8377;)</th>
                    </tr>
                    <tr>
                        <td>Total Value</td>
                        <td class="val">{{ $fmt($settlement->bran_value) }}</td>
                    </tr>
                    <tr>
                        <td>Bag Amount</td>
                        <td class="val">{{ $fmt($settlement->bag_amount) }}</td>
                    </tr>
                    <tr>
                        <td>Bran Value</td>
                        <td class="val">{{ $fmt($settlement->bran_value) }}</td>
                    </tr>
                    <tr>
                        <td>CGST ({{ $fmt($settlement->cgst_rate) }}%)</td>
                        <td class="val">{{ $fmt($settlement->cgst_amount) }}</td>
                    </tr>
                    <tr>
                        <td>SGST ({{ $fmt($settlement->sgst_rate) }}%)</td>
                        <td class="val">{{ $fmt($settlement->sgst_amount) }}</td>
                    </tr>
                    <tr>
                        <td>IGST ({{ $fmt($settlement->igst_rate) }}%)</td>
                        <td class="val">{{ $fmt($settlement->igst_amount) }}</td>
                    </tr>
                    <tr class="subtotal-row">
                        <td>Sub Total (Bran Value + GST)</td>
                        <td class="val">{{ $fmt($settlement->subtotal_amount) }}</td>
                    </tr>
                    <tr>
                        <td>Loading Charges</td>
                        <td class="val">{{ $fmt($settlement->loading_charges) }}</td>
                    </tr>
                    <tr>
                        <td>Unloading Charges</td>
                        <td class="val">{{ $fmt($settlement->unloading_charges) }}</td>
                    </tr>
                    <tr>
                        <td>{{ $tdsLabel }}</td>
                        <td class="val">{{ $fmt($settlement->tds) }}</td>
                    </tr>
                    <tr>
                        <td>Advance Paid</td>
                        <td class="val">{{ $fmt($settlement->advance_paid) }}</td>
                    </tr>
                    <tr>
                        <td>Lorry Freight</td>
                        <td class="val">{{ $fmt($settlement->lorry_freight) }}</td>
                    </tr>
                    <tr>
                        <td>Other Charges</td>
                        <td class="val">{{ $fmt($settlement->other_charges) }}</td>
                    </tr>
                    <tr class="net-row">
                        <td>Net Payable</td>
                        <td class="val">&#8377; {{ $fmt($settlement->net_payable) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if(!empty($showNote))
        <div class="note-wrap">
            <table class="section-bar">
                <tr>
                    <td style="background-color: {{ $noteColor }};">{{ $noteLabel }}</td>
                    <td class="section-bar-right" style="background-color: {{ $noteColor }};">{{ $noteDocLb }} {{ $debitNoteData['debit_note_number'] }} &nbsp;&bull;&nbsp; {{ $noteDate }}</td>
                </tr>
            </table>

            <table class="info-cards">
                <tr>
                    <td>
                        <div class="card-head">Vendor Details</div>
                        <div class="card-body">
                            <div class="vendor-name" style="font-size: 11px;">{{ $vendorName }}</div>
                            @if(!empty($vendorAddress))
                                <div class="muted-line">{{ $vendorAddress }}</div>
                            @endif
                            @if(!empty($vendorCity))
                                <div class="muted-line">{{ $vendorCity }}</div>
                            @endif
                            <table class="kv-table" style="margin-top: 4px;">
                                <tr><td class="kv-k">GSTIN</td><td class="kv-v">{{ $vendorGstin }}</td></tr>
                            </table>
                        </div>
                    </td>
                    <td>
                        <div class="card-head">Reference Details</div>
                        <div class="card-body">
                            <table class="kv-table">
                                <tr><td class="kv-k">Invoice No</td><td class="kv-v">{{ $debitNoteData['invoice_number'] }}</td></tr>
                                <tr><td class="kv-k">Invoice Date</td><td class="kv-v">{{ $noteInvDate }}</td></tr>
                                <tr><td class="kv-k">Lot No</td><td class="kv-v">{{ $noteLot }}</td></tr>
                            </table>
                        </div>
                    </td>
                </tr>
            </table>

            <table class="note-table">
                <thead>
                    <tr>
                        <th style="width: 8%; text-align: center;">S.No</th>
                        <th style="width: 67%; text-align: left;">Particulars</th>
                        <th style="width: 25%; text-align: right;">Amount (&#8377;)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center text-bold">1</td>
                        <td>{{ $noteParticulars }}</td>
                        <td class="text-right text-bold">&#8377; {{ $fmt($debitNoteData['rebate_amount']) }}</td>
                    </tr>
                </tbody>
            </table>

            <table class="panel-table">
                <tr>
                    <td style="width: 50%;">
                        <table class="panel-box">
                            <tr>
                                <th style="width: 62%;">Party Invoice</th>
                                <th style="width: 38%; text-align: right;">Amount (&#8377;)</th>
                            </tr>
                            <tr>
                                <td>Party Invoice</td>
                                <td class="val">&#8377; {{ $fmt($debitNoteData['invoice_value']) }}</td>
                            </tr>
                            <tr>
                                <td>CGST</td>
                                <td class="val">&#8377; {{ $fmt($debitNoteData['inv_cgst']) }}</td>
                            </tr>
                            <tr>
                                <td>SGST</td>
                                <td class="val">&#8377; {{ $fmt($debitNoteData['inv_sgst']) }}</td>
                            </tr>
                            <tr>
                                <td>IGST</td>
                                <td class="val">&#8377; {{ $fmt($debitNoteData['inv_igst']) }}</td>
                            </tr>
                            <tr class="subtotal-row">
                                <td>Total Party Invoice</td>
                                <td class="val">&#8377; {{ $fmt($debitNoteData['inv_total']) }}</td>
                            </tr>
                        </table>
                    </td>
                    <td style="width: 50%;">
                        <table class="panel-box">
                            <tr>
                                <th style="width: 62%;">{{ $noteLabel }}</th>
                                <th style="width: 38%; text-align: right;">Amount (&#8377;)</th>
                            </tr>
                            <tr>
                                <td>{{ $noteTotalLb }}</td>
                                <td class="val">&#8377; {{ $fmt($debitNoteData['rebate_amount']) }}</td>
                            </tr>
                            <tr>
                                <td>CGST</td>
                                <td class="val">&#8377; {{ $fmt($debitNoteData['rebate_cgst']) }}</td>
                            </tr>
                            <tr>
                                <td>SGST</td>
                                <td class="val">&#8377; {{ $fmt($debitNoteData['rebate_sgst']) }}</td>
                            </tr>
                            <tr>
                                <td>IGST</td>
                                <td class="val">&#8377; {{ $fmt($debitNoteData['rebate_igst']) }}</td>
                            </tr>
                            <tr class="net-row" style="background-color: {{ $noteColor }} !important;">
                                <td style="background-color: {{ $noteColor }} !important; color: #FFFFFF;">Total</td>
                                <td class="val" style="background-color: {{ $noteColor }} !important; color: #FFFFFF;">&#8377; {{ $fmt($debitNoteData['rebate_total']) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </div>
    @endif

    <!-- Signature -->
    <table class="sign-table">
        <tr>
            <td>
                <div style="font-size: 9px; font-weight: 700; color: #6B7280;">This is a computer-generated document.</div>
            </td>
            <td style="text-align: right;">
                <div class="sign-box">
                    @if($sigPath)
                        <img src="{{ $sigPath }}" class="sign-img" alt="Signature">
                    @else
                        <div class="sign-space">&nbsp;</div>
                    @endif
                    <div class="sign-line"></div>
                    <div class="sign-name">For {{ $company->company_name }}</div>
                    <div class="sign-title">Authorised Signatory</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="end-line">&mdash; End of Settlement Bill &mdash;</div>

    <!-- Fixed footer -->
    <div class="footer-pinned">
        <div class="footer-brand">{{ $company->company_name }}</div>
        <div class="footer-line">{{ $companyAddress }}@if($companyPhone !== '-') &nbsp;&bull;&nbsp; Ph: {{ $companyPhone }}@endif @if(!empty($company->email)) &nbsp;&bull;&nbsp; {{ $company->email }}@endif &nbsp;&bull;&nbsp; GSTIN: {{ $companyGstin }} &nbsp;&bull;&nbsp; State: {{ $companyState }} ({{ $companyStateCode }})</div>
        <div class="footer-note">This is a computer-generated settlement document.</div>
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
