<style>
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

    .meta-line {
        width: 100%;
        border-collapse: collapse;
    }

    .meta-line td {
        padding: 1.5px 0;
        font-size: 9px;
        vertical-align: top;
    }

    .meta-k {
        color: #8A6D1F;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        width: 68px;
    }

    .meta-v {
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

    .status-pill.is-gold {
        background: #A67C1A;
    }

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
        width: 130px;
        font-size: 8.5px;
        letter-spacing: 0.8px;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid #D9B56A;
    }

    .data-table thead {
        display: table-header-group;
    }

    .data-table thead th {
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

    .data-table thead th:last-child {
        border-right: none;
    }

    .data-table tbody td {
        padding: 6px 8px;
        font-size: 10.5px;
        border-bottom: 1px solid #EFE3C8;
        border-right: 1px solid #EFE3C8;
        vertical-align: middle;
        font-weight: 700;
        color: #1F2937;
        word-wrap: break-word;
    }

    .data-table tbody td:last-child {
        border-right: none;
    }

    .data-table tbody tr:nth-child(even) td {
        background: #FDF9F0;
    }

    .data-table tr.total-row td {
        background: #F7EBD3 !important;
        color: #8A1C16;
        font-weight: 900;
        border-top: 1.5px solid #D9B56A;
    }

    .cell-strong {
        font-weight: 900;
        color: #111827;
    }

    .cell-red {
        font-weight: 900;
        color: #B3261E;
    }

    .cell-muted {
        color: #6B7280;
        font-weight: 600;
    }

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
    }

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
