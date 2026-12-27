@use('App\Helpers\Terbilang')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sales Invoice - {{ $invoice->invoice_number }}</title>
    @include('pdf.partials.styles')
</head>
<body>
    <table class="header-wrap">
        <tr>
            <td style="width: 57%; vertical-align: top; padding-right: 12px;">
                @include('pdf.partials.letterhead')

                <table class="party-table">
                    <tr>
                        <td class="party-label">Bill To</td>
                        <td class="party-colon">:</td>
                        <td class="party-box">
                            <div class="party-name">{{ $invoice->customer->name }}</div>
                            <div>{!! nl2br(e($invoice->bill_to ?: ($invoice->customer->address ?: 'Di Tempat'))) !!}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="party-label" style="padding-top: 8px;">Ship To</td>
                        <td class="party-colon" style="padding-top: 8px;">:</td>
                        <td style="padding-top: 5px; font-size: 8.5px;">
                            <div class="ship-to-divider">
                                {{ $invoice->ship_to ?: ($invoice->customer->name . ' Di Tempat') }}
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 43%; vertical-align: top;">
                <div class="doc-heading">Sales Invoice</div>
                <table class="meta-box">
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">Invoice Date</div>
                            <div class="meta-val">{{ Terbilang::formatDateId($invoice->invoice_date) }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">Invoice No.</div>
                            <div class="meta-val">{{ $invoice->invoice_number }}</div>
                        </td>
                    </tr>
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">Terms</div>
                            <div class="meta-val">{{ $invoice->terms ?: '-' }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">FOB</div>
                            <div class="meta-val">{{ $invoice->fob ?: '' }}</div>
                        </td>
                    </tr>
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">Ship Via</div>
                            <div class="meta-val">{{ $invoice->ship_via ?: '' }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">Ship Date</div>
                            <div class="meta-val">{{ $invoice->ship_date ? Terbilang::formatDateId($invoice->ship_date) : '' }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="meta-col-left">
                            <div class="meta-lbl">PO. No.</div>
                            <div class="meta-val">{{ $invoice->po_wo_number ?: '' }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">Currency</div>
                            <div class="meta-val">{{ $invoice->currency ?: 'IDR' }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @php
        $itemCount = $invoice->items->count();
        $fillerHeight = $itemCount <= 10 ? max(50, (12 - $itemCount) * 26) : 0;
    @endphp

    <table class="items-grid">
        <thead>
            <tr>
                <th style="width: 15%;">Item</th>
                <th style="width: 30%;">Item Description</th>
                <th style="width: 5%;">Qty</th>
                <th style="width: 12%;">Unit Price</th>
                <th style="width: 6%;">Disc</th>
                <th style="width: 5%;">Tax</th>
                <th style="width: 13%;">Amount</th>
                <th style="width: 14%;">Serial Number</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $idx => $item)
                <tr>
                    <td class="text-left">{{ $item->item_code }}</td>
                    <td class="text-left">{{ $item->item_description }}</td>
                    <td class="text-right">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }}</td>
                    <td class="text-right">{{ Terbilang::formatAmount($item->unit_price) }}</td>
                    <td class="text-left">
                        @if ($item->discount_type === 'percent')
                            {{ rtrim(rtrim(number_format($item->discount_value, 2, ',', '.'), '0'), ',') }} %
                        @elseif ($idx === 0 && (float) $item->discount_value == 0.0)
                            0 %
                        @else
                            {{ Terbilang::formatAmount($item->discount_amount) }}
                        @endif
                    </td>
                    <td class="text-right">{{ (float) $item->tax_percent > 0 ? number_format($item->tax_percent, 0) . '%' : '' }}</td>
                    <td class="text-right">{{ Terbilang::formatAmount($item->amount) }}</td>
                    <td class="text-left">{{ $item->serial_number ?: '' }}</td>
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
                    <td></td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="footer-block">
        <tr>
            <td style="width: 62%; vertical-align: top; padding-right: 14px;">
                <table>
                    <tr>
                        <td class="say-label">Say :</td>
                        <td class="say-box">{{ $invoice->terbilang }}</td>
                    </tr>
                </table>

                <div class="desc-box">
                    <div class="desc-title">Description:</div>
                    <div>{{ $invoice->vehicle_plate_snapshot }}</div>
                    <div>ODO {{ number_format($invoice->odometer, 0, '.', '.') }} KM</div>
                    @if ($defaultBank)
                        <div style="margin-top: 2px; font-size: 7.8px; color: #374151;">
                            Transfer: {{ $defaultBank->account_code ? $defaultBank->account_code . ' / ' : '' }}{{ $defaultBank->bank_name }} {{ $defaultBank->account_number }} a.n. {{ $defaultBank->account_holder }}
                        </div>
                    @endif
                </div>

                <div class="sig-wrap">
                    @if (! empty($withSignature) && ! empty($signatureAssets['stamp']))
                        <img src="{{ $signatureAssets['stamp'] }}" alt="Cap KM Service" class="sig-stamp-overlay">
                    @endif
                    <table class="sig-grid">
                        <tr>
                            <td style="width: 25%;">
                                <div>Prepared By</div>
                                <div class="sig-line">
                                    @if (! empty($withSignature) && ! empty($signatureAssets['prepared']))
                                        <img src="{{ $signatureAssets['prepared'] }}" alt="TTD Prepared By" class="sig-img-prepared">
                                    @endif
                                </div>
                                <div class="sig-name">{{ $invoice->prepared_by ?: '' }}</div>
                            </td>
                            <td style="width: 25%;">
                                <div>Approved By</div>
                                <div class="sig-line">
                                    @if (! empty($withSignature) && ! empty($signatureAssets['approved']))
                                        <img src="{{ $signatureAssets['approved'] }}" alt="TTD Approved By" class="sig-img-approved">
                                    @endif
                                </div>
                                <div class="sig-name">{{ $invoice->approved_by ?: '' }}</div>
                            </td>
                            <td style="width: 25%;">
                                <div>Shipped By</div>
                                <div class="sig-line"></div>
                                <div class="sig-name">{{ $invoice->shipped_by ?: '' }}</div>
                            </td>
                            <td style="width: 25%; padding-right: 0;">
                                <div>Received By</div>
                                <div class="sig-line"></div>
                                <div class="sig-name">{{ $invoice->received_by ?: '' }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
            <td style="width: 38%; vertical-align: top;">
                <table class="summary-box">
                    <tr class="summary-row-line">
                        <td class="text-right" style="width: 55%;">Sub Total :</td>
                        <td class="text-right">{{ Terbilang::formatAmount($invoice->subtotal) }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Discount :</td>
                        <td class="text-right">{{ Terbilang::formatAmount($invoice->discount_amount) }}</td>
                    </tr>
                </table>

                <table class="summary-box">
                    <tr class="summary-row-line">
                        <td class="text-right" style="width: 55%;">{{ (float) $invoice->tax_total > 0 ? 'PPN :' : ':' }}</td>
                        <td class="text-right">{{ Terbilang::formatAmount($invoice->tax_total) }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">:</td>
                        <td class="text-right">0</td>
                    </tr>
                </table>

                <table class="summary-box">
                    <tr>
                        <td class="text-right" style="width: 55%;">Freight :</td>
                        <td class="text-right">{{ Terbilang::formatAmount($invoice->freight) }}</td>
                    </tr>
                </table>

                <table class="summary-grand">
                    <tr>
                        <td class="text-right" style="width: 55%;">Total Invoice :</td>
                        <td class="text-right">{{ Terbilang::formatAmount($invoice->total_invoice) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
