@use('App\Helpers\Terbilang')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Sales Order - {{ $salesOrder->so_number }}</title>
    @include('pdf.partials.styles')
</head>
<body>
    <table class="header-wrap">
        <tr>
            <td style="width: 57%; vertical-align: top; padding-right: 12px;">
                @include('pdf.partials.letterhead')

                <table class="party-table">
                    <tr>
                        <td class="party-label">Order by</td>
                        <td class="party-colon">:</td>
                        <td class="party-box">
                            <div class="party-name">{{ $salesOrder->customer->name }}</div>
                            <div>{{ $salesOrder->customer->address ?: 'Di Tempat' }}</div>
                            <div>
                                T. {{ $salesOrder->customer->phone ?: '' }}
                                F.
                                CP. {{ $salesOrder->order_by ?: $salesOrder->customer->pic_name }}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="party-label" style="padding-top: 8px;">Ship To</td>
                        <td class="party-colon" style="padding-top: 8px;">:</td>
                        <td style="padding-top: 5px; font-size: 8.5px;">
                            <div class="ship-to-divider">
                                {{ $salesOrder->ship_to ?: ($salesOrder->customer->name . ' Di Tempat') }}
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 43%; vertical-align: top;">
                <div class="doc-heading">Sales Order</div>
                <table class="meta-box">
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">SO Date</div>
                            <div class="meta-val">{{ Terbilang::formatDateId($salesOrder->so_date) }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">SO Number</div>
                            <div class="meta-val">{{ $salesOrder->so_number }}</div>
                        </td>
                    </tr>
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">Terms</div>
                            <div class="meta-val">{{ $salesOrder->terms ?: '-' }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">FOB</div>
                            <div class="meta-val">{{ $salesOrder->fob ?: '' }}</div>
                        </td>
                    </tr>
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">Ship Via</div>
                            <div class="meta-val">{{ $salesOrder->ship_via ?: '' }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">Ship Date</div>
                            <div class="meta-val">{{ $salesOrder->ship_date ? Terbilang::formatDateId($salesOrder->ship_date) : '' }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="meta-col-left">
                            <div class="meta-lbl">PO. No.</div>
                            <div class="meta-val">{{ $salesOrder->po_wo_number ?: '' }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">SA</div>
                            <div class="meta-val">{{ $salesOrder->serviceAdvisor?->name ?: '' }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @php
        $itemCount = $salesOrder->items->count();
        $fillerHeight = $itemCount <= 10 ? max(40, (12 - $itemCount) * 26) : 0;
    @endphp

    <table class="items-grid">
        <thead>
            <tr>
                <th style="width: 17%;">Item</th>
                <th style="width: 35%;">Item Description</th>
                <th style="width: 7%;">Qty</th>
                <th style="width: 13%;">Unit Price</th>
                <th style="width: 7%;">Disc</th>
                <th style="width: 6%;">Tax</th>
                <th style="width: 15%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($salesOrder->items as $idx => $item)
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
                        <td class="say-box">{{ $salesOrder->terbilang }}</td>
                    </tr>
                </table>

                <div class="desc-box">
                    <div class="desc-title">Description:</div>
                    <div>{{ $salesOrder->vehicle_plate_snapshot }}</div>
                    <div>ODO {{ number_format($salesOrder->odometer, 0, '.', '.') }}</div>
                    @if ($salesOrder->notes)
                        <div style="margin-top: 2px; font-size: 8px; color: #374151;">{{ $salesOrder->notes }}</div>
                    @endif
                </div>

                <table class="sig-grid">
                    <tr>
                        <td style="width: 38%;">
                            <div>Prepared By</div>
                            <div class="sig-line"></div>
                            <div class="sig-name">{{ $salesOrder->prepared_by ?: '' }}</div>
                            <div style="margin-top: 6px;">Date:</div>
                        </td>
                        <td style="width: 38%;">
                            <div>Approved By</div>
                            <div class="sig-line"></div>
                            <div class="sig-name">{{ $salesOrder->approved_by ?: '' }}</div>
                            <div style="margin-top: 6px;">Date:</div>
                        </td>
                        <td style="width: 24%;"></td>
                    </tr>
                </table>
            </td>
            <td style="width: 38%; vertical-align: top;">
                <table class="summary-box">
                    <tr class="summary-row-line">
                        <td class="text-right" style="width: 55%;">Sub Total :</td>
                        <td class="text-right">{{ Terbilang::formatAmount($salesOrder->subtotal) }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Discount :</td>
                        <td class="text-right">{{ Terbilang::formatAmount($salesOrder->discount_amount) }}</td>
                    </tr>
                </table>

                <table class="summary-box">
                    <tr class="summary-row-line">
                        <td class="text-right" style="width: 55%;">{{ (float) $salesOrder->tax_total > 0 ? 'PPN :' : ':' }}</td>
                        <td class="text-right">{{ Terbilang::formatAmount($salesOrder->tax_total) }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">:</td>
                        <td class="text-right">0</td>
                    </tr>
                </table>

                <table class="summary-box">
                    <tr>
                        <td class="text-right" style="width: 55%;">Estimated Freight :</td>
                        <td class="text-right">{{ Terbilang::formatAmount($salesOrder->estimated_freight) }}</td>
                    </tr>
                </table>

                <table class="summary-grand">
                    <tr>
                        <td class="text-right" style="width: 55%;">Total Order :</td>
                        <td class="text-right">{{ Terbilang::formatAmount($salesOrder->total_order) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
