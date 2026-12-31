@use('App\Helpers\Terbilang')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kwitansi - {{ $receipt->form_number }}</title>
    @include('pdf.partials.styles')
</head>
<body>
    <table class="header-wrap">
        <tr>
            <td style="width: 57%; vertical-align: top; padding-right: 12px;">
                @include('pdf.partials.letterhead')

                <table class="party-table">
                    <tr>
                        <td class="party-label" style="width: 82px;">Received From</td>
                        <td class="party-colon">:</td>
                        <td class="party-box" style="min-height: 44px;">
                            <div class="party-name">{{ $receipt->received_from }}</div>
                            <div>{{ $receipt->customer->address ?: 'Di Tempat' }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 43%; vertical-align: top;">
                <div class="doc-heading">Kwitansi</div>
                <table class="meta-box">
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">Payment Date</div>
                            <div class="meta-val">{{ Terbilang::formatDateId($receipt->payment_date) }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">Form No.</div>
                            <div class="meta-val">{{ $receipt->form_number }}</div>
                        </td>
                    </tr>
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">Cheque Date</div>
                            <div class="meta-val">{{ $receipt->cheque_date ? Terbilang::formatDateId($receipt->cheque_date) : '' }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">Cheque No.</div>
                            <div class="meta-val">{{ $receipt->cheque_number ?: '' }}</div>
                        </td>
                    </tr>
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">Bank</div>
                            <div class="meta-val">
                                {{ $receipt->bankAccount?->account_code ?: $receipt->bankAccount?->bank_name }}<br>
                                {{ $receipt->bankAccount?->account_number }}
                            </div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">Cheque Amount</div>
                            <div class="meta-val">{{ Terbilang::formatAmount($receipt->cheque_amount) }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="meta-col-left">
                            <div class="meta-lbl">Currency</div>
                            <div class="meta-val">{{ $receipt->currency ?: 'IDR' }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">Rate</div>
                            <div class="meta-val">{{ rtrim(rtrim(number_format($receipt->rate, 4, ',', '.'), '0'), ',') ?: '1' }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @php
        $itemCount = $receipt->items->count();
        $fillerHeight = $itemCount <= 8 ? max(60, (9 - $itemCount) * 20) : 0;
        $totalOwingAfter = $receipt->items->sum('owing_after');
    @endphp

    <table class="items-grid">
        <thead>
            <tr>
                <th style="width: 17%;">Invoice No.</th>
                <th style="width: 15%;">Date</th>
                <th style="width: 18%;">Amount</th>
                <th style="width: 16%;">Owing</th>
                <th style="width: 19%;">Payment Amount</th>
                <th style="width: 15%;">Total Disc.</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->items as $item)
                <tr>
                    <td class="text-left">{{ $item->invoice_number_snapshot }}</td>
                    <td class="text-right">{{ Terbilang::formatDateId($item->invoice_date_snapshot) }}</td>
                    <td class="text-right">{{ Terbilang::formatAmount($item->invoice_amount) }}</td>
                    <td class="text-right">{{ Terbilang::formatAmount($item->owing_after) }}</td>
                    <td class="text-right">{{ Terbilang::formatAmount($item->payment_amount) }}</td>
                    <td class="text-right">{{ Terbilang::formatAmount($item->discount_amount) }}</td>
                </tr>
            @endforeach
            @if ($fillerHeight > 0)
                <tr>
                    <td style="height: {{ $fillerHeight }}px;">&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="footer-block">
        <tr>
            <td style="width: 58%; vertical-align: top; padding-right: 16px;">
                <table>
                    <tr>
                        <td class="say-label">Say :</td>
                        <td class="say-box">{{ $receipt->terbilang_rupiah }}</td>
                    </tr>
                </table>

                <div class="receipt-sig-wrap">
                    <div style="font-size: 9px; letter-spacing: 0.5px;">REGARDS</div>
                    <div class="receipt-sig-space">
                        @if (! empty($withSignature) && ! empty($signatureAssets['stamp']))
                            <img src="{{ $signatureAssets['stamp'] }}" alt="Cap KM Service" class="receipt-stamp-overlay">
                        @endif
                        @if (! empty($withSignature) && ! empty($signatureAssets['approved']))
                            <img src="{{ $signatureAssets['approved'] }}" alt="TTD Kwitansi" class="receipt-sig-img">
                        @endif
                    </div>
                    <div style="font-size: 9px; font-weight: bold;">{{ $receipt->regards_name ?: ($setting->default_approved_by ?: 'Ari Kurnia') }}</div>
                </div>
            </td>
            <td style="width: 42%; vertical-align: top;">
                <table class="summary-box">
                    <tr>
                        <td class="text-right" style="width: 55%;">Total Owing:</td>
                        <td class="text-right">{{ Terbilang::formatAmount($totalOwingAfter) }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Total Discount:</td>
                        <td class="text-right">{{ Terbilang::formatAmount($receipt->total_discount) }}</td>
                    </tr>
                </table>

                <table class="summary-grand" style="margin-bottom: 3px;">
                    <tr>
                        <td class="text-right" style="width: 55%;">Total Payment:</td>
                        <td class="text-right">{{ Terbilang::formatAmount($receipt->total_payment) }}</td>
                    </tr>
                </table>

                <table class="summary-box">
                    <tr>
                        <td class="text-right" style="width: 55%;">Overpay:</td>
                        <td class="text-right">{{ Terbilang::formatAmount($receipt->overpay) }}</td>
                    </tr>
                </table>

                <div class="desc-box" style="margin-top: 6px; min-height: 44px;">
                    <div class="desc-title">Memo</div>
                    <div>{{ $receipt->memo ?: '' }}</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
