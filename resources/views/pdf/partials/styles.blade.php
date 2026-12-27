<style>
    @page {
        margin: 10mm 11mm 10mm 11mm;
    }
    * {
        box-sizing: border-box;
    }
    body {
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 8.5px;
        color: #111827;
        line-height: 1.3;
        margin: 0;
        padding: 0;
    }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    .header-wrap {
        width: 100%;
        margin-bottom: 8px;
    }
    .company-box {
        border: 1px solid #333333;
        border-radius: 3px;
        padding: 4px 7px;
        font-size: 8.5px;
    }
    .company-title {
        font-size: 9.5px;
        font-weight: bold;
        padding-bottom: 2px;
        margin-bottom: 3px;
        border-bottom: 1px dashed #555555;
    }
    .party-table {
        margin-top: 6px;
    }
    .party-label {
        width: 62px;
        vertical-align: top;
        padding-top: 4px;
        font-size: 8.5px;
    }
    .party-colon {
        width: 10px;
        vertical-align: top;
        padding-top: 4px;
        font-size: 8.5px;
    }
    .party-box {
        border: 1px solid #333333;
        border-radius: 3px;
        padding: 4px 7px;
        font-size: 8.5px;
        vertical-align: top;
    }
    .party-name {
        font-weight: bold;
        font-size: 9px;
    }
    .ship-to-divider {
        border-top: 1px dashed #666666;
        margin: 4px 0 3px 0;
        padding-top: 3px;
    }
    .doc-heading {
        font-size: 20px;
        font-weight: normal;
        text-align: right;
        color: #111827;
        margin-bottom: 4px;
        line-height: 1.1;
    }
    .doc-heading-center {
        text-align: center;
    }
    .meta-box {
        border: 1px solid #333333;
        border-radius: 3px;
        width: 100%;
    }
    .meta-box td {
        padding: 3px 6px;
        vertical-align: top;
        font-size: 8.2px;
    }
    .meta-row-border td {
        border-bottom: 1px dashed #666666;
    }
    .meta-col-left {
        border-right: 1px dashed #666666;
        width: 50%;
    }
    .meta-col-right {
        width: 50%;
    }
    .meta-lbl {
        font-size: 7.8px;
        color: #1f2937;
    }
    .meta-val {
        font-size: 8.5px;
        text-align: center;
        padding-top: 2px;
        color: #111827;
    }
    .items-grid {
        width: 100%;
        border: 1px solid #333333;
        margin-top: 6px;
    }
    .items-grid thead th {
        border-bottom: 1px solid #333333;
        border-right: 1px solid #333333;
        padding: 4px 5px;
        font-size: 8.5px;
        font-weight: normal;
        text-align: center;
        background-color: #ffffff;
    }
    .items-grid thead th:last-child {
        border-right: none;
    }
    .items-grid tbody td {
        border-right: 1px solid #333333;
        padding: 3px 5px;
        font-size: 8.2px;
        vertical-align: top;
    }
    .items-grid tbody td:last-child {
        border-right: none;
    }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .text-left { text-align: left; }
    .footer-block {
        margin-top: 7px;
        page-break-inside: avoid;
    }
    .say-label {
        width: 32px;
        font-size: 8.5px;
        vertical-align: top;
        padding-top: 4px;
    }
    .say-box {
        border: 1px solid #333333;
        border-radius: 3px;
        padding: 4px 7px;
        font-size: 8.2px;
        min-height: 22px;
    }
    .desc-box {
        border: 1px solid #333333;
        border-radius: 4px;
        padding: 5px 8px;
        margin-top: 7px;
        min-height: 44px;
        font-size: 8.5px;
    }
    .desc-title {
        font-size: 8px;
        color: #1f2937;
        margin-bottom: 2px;
    }
    .summary-box {
        width: 100%;
        border: 1px solid #333333;
        border-radius: 3px;
        margin-bottom: 3px;
    }
    .summary-box td {
        padding: 3px 6px;
        font-size: 8.5px;
    }
    .summary-row-line td {
        border-bottom: 1px solid #333333;
    }
    .summary-grand {
        border: 1.5px solid #111827;
        border-radius: 3px;
        margin-top: 2px;
    }
    .summary-grand td {
        padding: 4px 6px;
        font-size: 9px;
        font-weight: bold;
    }
    .sig-wrap {
        position: relative;
        width: 100%;
    }
    .sig-stamp-overlay {
        position: absolute;
        left: 2%;
        top: 4px;
        width: 45%;
        height: auto;
        z-index: 1;
    }
    .sig-grid {
        position: relative;
        width: 100%;
        margin-top: 12px;
        z-index: 2;
    }
    .sig-grid td {
        vertical-align: top;
        font-size: 8.5px;
        padding-right: 8px;
    }
    .sig-line {
        position: relative;
        border-bottom: 1px solid #333333;
        height: 36px;
        margin-right: 10px;
    }
    .sig-img-prepared {
        position: absolute;
        left: 2px;
        bottom: -5px;
        height: 36px;
        width: auto;
        z-index: 2;
    }
    .sig-img-approved {
        position: absolute;
        left: -2px;
        bottom: -6px;
        height: 42px;
        width: auto;
        z-index: 2;
    }
    .sig-name {
        padding-top: 2px;
        font-size: 8.5px;
    }
    .receipt-sig-wrap {
        position: relative;
        margin-top: 8px;
        padding-left: 36px;
        width: 220px;
    }
    .receipt-sig-space {
        position: relative;
        height: 56px;
    }
    .receipt-stamp-overlay {
        position: absolute;
        left: -12px;
        top: 6px;
        width: 128px;
        height: auto;
        z-index: 1;
    }
    .receipt-sig-img {
        position: absolute;
        left: 38px;
        top: 2px;
        height: 48px;
        width: auto;
        z-index: 2;
    }
</style>
