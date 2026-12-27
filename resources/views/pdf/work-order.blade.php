@use('App\Helpers\Terbilang')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>PKB - {{ $workOrder->pkb_number }}</title>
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
                            <div class="party-name">{{ $workOrder->customer->name }}</div>
                            <div>{!! nl2br(e($workOrder->bill_to ?: ($workOrder->customer->address ?: 'Di Tempat'))) !!}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="party-label" style="padding-top: 8px;">Ship To</td>
                        <td class="party-colon" style="padding-top: 8px;">:</td>
                        <td style="padding-top: 5px; font-size: 8.5px;">
                            <div class="ship-to-divider">
                                {{ $workOrder->ship_to ?: ($workOrder->customer->name . ' Di Tempat') }}
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 43%; vertical-align: top;">
                <div class="doc-heading doc-heading-center">PKB</div>
                <table class="meta-box" style="margin-top: 8px;">
                    <tr class="meta-row-border">
                        <td class="meta-col-left">
                            <div class="meta-lbl">Job Date</div>
                            <div class="meta-val">{{ Terbilang::formatDateId($workOrder->job_date) }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">Job</div>
                            <div class="meta-val">{{ $workOrder->pkb_number }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td class="meta-col-left">
                            <div class="meta-lbl">Ship Via</div>
                            <div class="meta-val">{{ $workOrder->ship_via ?: '' }}</div>
                        </td>
                        <td class="meta-col-right">
                            <div class="meta-lbl">PO. No.</div>
                            <div class="meta-val">{{ $workOrder->po_wo_number ?: '' }}</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @php
        $itemCount = $workOrder->items->count();
        $fillerHeight = $itemCount <= 12 ? max(80, (14 - $itemCount) * 26) : 0;
    @endphp

    <table class="items-grid">
        <thead>
            <tr>
                <th style="width: 21%;">Item</th>
                <th style="width: 50%;">Item Description</th>
                <th style="width: 9%;">Qty</th>
                <th style="width: 20%;">Serial Number</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($workOrder->items as $item)
                <tr>
                    <td class="text-left">{{ $item->item_code }}</td>
                    <td class="text-left">{{ $item->item_description }}</td>
                    <td class="text-right">{{ rtrim(rtrim(number_format($item->qty, 2, ',', '.'), '0'), ',') }}</td>
                    <td class="text-left">{{ $item->serial_number ?: '' }}</td>
                </tr>
            @endforeach
            @if ($fillerHeight > 0)
                <tr>
                    <td style="height: {{ $fillerHeight }}px;">&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="footer-block">
        <tr>
            <td style="width: 53%; vertical-align: top; padding-right: 12px;">
                <div class="sig-wrap">
                    @if (! empty($withSignature) && ! empty($signatureAssets['stamp']))
                        <img src="{{ $signatureAssets['stamp'] }}" alt="Cap KM Service" class="sig-stamp-overlay">
                    @endif
                    <table class="sig-grid" style="margin-top: 2px;">
                        <tr>
                            <td style="width: 25%;">
                                <div>Prepared By</div>
                                <div class="sig-line">
                                    @if (! empty($withSignature) && ! empty($signatureAssets['prepared']))
                                        <img src="{{ $signatureAssets['prepared'] }}" alt="TTD Prepared By" class="sig-img-prepared">
                                    @endif
                                </div>
                                <div class="sig-name">{{ $workOrder->prepared_by ?: '' }}</div>
                            </td>
                            <td style="width: 25%;">
                                <div>Approved By</div>
                                <div class="sig-line">
                                    @if (! empty($withSignature) && ! empty($signatureAssets['approved']))
                                        <img src="{{ $signatureAssets['approved'] }}" alt="TTD Approved By" class="sig-img-approved">
                                    @endif
                                </div>
                                <div class="sig-name">{{ $workOrder->approved_by ?: '' }}</div>
                            </td>
                            <td style="width: 25%;">
                                <div>Shipped By</div>
                                <div class="sig-line"></div>
                                <div class="sig-name">{{ $workOrder->shipped_by ?: '' }}</div>
                            </td>
                            <td style="width: 25%; padding-right: 0;">
                                <div>Received By</div>
                                <div class="sig-line"></div>
                                <div class="sig-name">{{ $workOrder->received_by ?: '' }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
            <td style="width: 47%; vertical-align: top;">
                <div class="desc-box" style="margin-top: 0; min-height: 58px;">
                    <div class="desc-title">Description:</div>
                    <div>{{ $workOrder->vehicle_plate_snapshot }}</div>
                    <div>ODO {{ number_format($workOrder->odometer, 0, '.', '.') }}</div>
                    @if ($workOrder->mechanic_notes)
                        <div style="margin-top: 2px; font-size: 8px; color: #374151;">{{ $workOrder->mechanic_notes }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
