<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>WORK ORDER - {{ $wo->wo_number }}</title>
    <style>
        @page { margin: 11mm 13mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            color: #111827;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .top-header td { vertical-align: top; }
        .wo-title { font-size: 21px; font-weight: bold; text-align: right; letter-spacing: 0.5px; }
        .kv-table td { padding: 1.5px 4px; font-size: 8.8px; vertical-align: top; }
        .kv-label { text-align: right; font-weight: bold; color: #1f2937; white-space: nowrap; }
        .kv-colon { width: 10px; text-align: center; }
        .section-grid { margin-top: 6px; }
        .section-grid td { padding: 1.5px 3px; font-size: 8.8px; vertical-align: top; }
        .tbl-items { margin-top: 8px; border-top: 1.5px solid #111827; border-bottom: 1.5px solid #111827; }
        .tbl-items thead th {
            border-bottom: 1px solid #111827;
            padding: 4px 5px;
            font-size: 8.5px;
            font-weight: bold;
            text-align: left;
        }
        .tbl-items tbody td { padding: 3.5px 5px; font-size: 8.4px; vertical-align: top; }
        .tbl-subtotal td { border-top: 1px solid #111827; padding: 4px 5px; font-size: 8.8px; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .sig-row { margin-top: 18px; page-break-inside: avoid; }
        .sig-row td { width: 33.33%; vertical-align: top; font-size: 8.8px; padding-right: 12px; }
        .sig-space { height: 48px; }
        .sig-line { border-top: 1px solid #111827; padding-top: 3px; }
        .notes-box {
            margin-top: 14px;
            border: 1px solid #111827;
            padding: 6px 9px;
            font-size: 8px;
            line-height: 1.4;
            page-break-inside: avoid;
        }
        .footer-gen {
            margin-top: 10px;
            text-align: center;
            font-size: 8.5px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    @php
        $clientLogo = $customerLogoDataUri ?? null;
        $vendorLogo = $vendorLogoDataUri ?? ($logoDataUri ?? null);
    @endphp

    {{-- Header: Requesting Client Logo & Address (Top-Left) + WORK ORDER Title & WO No/Category (Top-Right) --}}
    <table class="top-header">
        <tr>
            <td style="width: 58%;">
                <table>
                    <tr>
                        @if (!empty($clientLogo))
                            <td style="width: 76px; vertical-align: top; padding-right: 10px;">
                                <img src="{{ $clientLogo }}" alt="{{ $wo->customer->name }}" style="width: 70px; height: auto;">
                            </td>
                        @endif
                        <td style="vertical-align: top; font-size: 8.6px;">
                            <strong style="font-size: 11px;">{{ $wo->customer->name }}</strong><br>
                            {!! nl2br(e($wo->customer->address ?: '-')) !!}<br>
                            Tel. : {{ $wo->customer->phone ?: '-' }}<br>
                            @if ($wo->customer->fax)
                                Fax. : {{ $wo->customer->fax }}
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 42%;">
                <div class="wo-title">WORK ORDER</div>
                <table class="kv-table" style="margin-top: 6px;">
                    <tr>
                        <td class="kv-label">WO Number</td>
                        <td class="kv-colon">:</td>
                        <td><strong>{{ $wo->wo_number }}</strong></td>
                    </tr>
                    <tr>
                        <td class="kv-label">WO Category</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->wo_category }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Request Date (left) & Estimated Completion Date (right) on one row --}}
    <table class="section-grid">
        <tr>
            <td style="width: 50%; padding: 0; vertical-align: top;">
                <table>
                    <tr>
                        <td class="kv-label" style="width: 115px;">Request Date</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->request_date->translatedFormat('l, d-M-Y') }}</td>
                    </tr>
                </table>
            </td>
            <td style="width: 50%; padding: 0; vertical-align: top;">
                <table>
                    <tr>
                        <td class="kv-label" style="width: 148px;">Estimated Completion Date</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->estimated_completion_date ? $wo->estimated_completion_date->translatedFormat('l, d-M-Y') : '-' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Remark / Revise Revised Remark / Settled Km --}}
    <table class="section-grid" style="margin-top: 2px;">
        <tr>
            <td class="kv-label" style="width: 115px;">Remark</td>
            <td class="kv-colon">:</td>
            <td>{!! nl2br(e($wo->remark ?: '-')) !!}</td>
        </tr>
        <tr>
            <td class="kv-label">Revise Revised Remark</td>
            <td class="kv-colon">:</td>
            <td>{{ $wo->revised_remark ?: '' }}</td>
        </tr>
        <tr>
            <td class="kv-label">Settled Km</td>
            <td class="kv-colon">:</td>
            <td>{{ number_format($wo->settled_km, 0, '', '') }}</td>
        </tr>
    </table>

    {{-- Vendor (CV. Kurnia Mandiri Service) --}}
    <table class="section-grid">
        <tr>
            <td class="kv-label" style="width: 115px;">Vendor</td>
            <td class="kv-colon">:</td>
            <td>{{ $wo->vendor_name ?: $setting->name }}</td>
        </tr>
        <tr>
            <td class="kv-label">Cp. Name</td>
            <td class="kv-colon">:</td>
            <td>{{ $wo->vendor_cp_name ?: ($setting->default_approved_by ?: 'Ari Kurnia') }}</td>
        </tr>
        <tr>
            <td class="kv-label">Cp. Phone</td>
            <td class="kv-colon">:</td>
            <td>{{ $wo->vendor_cp_phone ?: $setting->phone }}</td>
        </tr>
        <tr>
            <td class="kv-label">Cp. Address</td>
            <td class="kv-colon">:</td>
            <td>{{ $wo->vendor_address ?: trim($setting->address . ($setting->city ? ', ' . $setting->city : '')) }}</td>
        </tr>
    </table>

    {{-- Vehicle & End-User Client --}}
    <table class="section-grid">
        <tr>
            <td style="width: 52%; vertical-align: top;">
                <table>
                    <tr>
                        <td class="kv-label" style="width: 115px;">Type</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->vehicle->brand }} {{ $wo->vehicle->model }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">License Plate</td>
                        <td class="kv-colon">:</td>
                        <td><strong>{{ $wo->vehicle_plate_snapshot }}</strong></td>
                    </tr>
                    <tr>
                        <td class="kv-label">Chassis Number</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->vehicle->chassis_number ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Machine Number</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->vehicle->engine_number ?: '-' }}</td>
                    </tr>
                </table>
            </td>
            <td style="width: 48%; vertical-align: top;">
                <table>
                    <tr>
                        <td class="kv-label" style="width: 72px;">Client</td>
                        <td class="kv-colon">:</td>
                        <td><strong>{{ $wo->vehicle->end_user_client ?: $wo->customer->name }}</strong></td>
                    </tr>
                    <tr>
                        <td class="kv-label">Name</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->vehicle->driver_name ?: ($wo->customer->pic_name ?: '-') }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Phone</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->vehicle->driver_phone ?: ($wo->customer->phone ?: '-') }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Year</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->vehicle->year ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td class="kv-label">Color</td>
                        <td class="kv-colon">:</td>
                        <td>{{ $wo->vehicle->color ?: '-' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @php
        $services = $wo->items->where('item_type', 'jasa')->values();
        $spareparts = $wo->items->where('item_type', '!=', 'jasa')->values();
    @endphp

    {{-- Table 1: Service / Sparepart --}}
    <table class="tbl-items">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th>Service / Sparepart</th>
                <th style="width: 85px; text-align: right;">Cost</th>
                <th style="width: 95px; text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($services as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>[{{ $item->item_code }}] {{ $item->item_description }}</td>
                    <td class="text-right">{{ number_format($item->unit_price, 0, '.', ',') }}</td>
                    <td class="text-right">{{ number_format($item->amount, 1, '.', ',') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center" style="color: #64748b;">-</td></tr>
            @endforelse
            <tr class="tbl-subtotal">
                <td colspan="2"></td>
                <td class="text-right">Total</td>
                <td class="text-right">{{ number_format($wo->service_total, 0, '.', ',') }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Table 2: Sparepart --}}
    <table class="tbl-items" style="margin-top: 6px;">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th>Sparepart</th>
                <th style="width: 82px;">Supplied By</th>
                <th style="width: 42px; text-align: right;">Qty</th>
                <th style="width: 80px; text-align: right;">Cost</th>
                <th style="width: 95px; text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($spareparts as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->item_description }}</td>
                    <td>{{ $item->supplied_by ?: 'WORKSHOP' }}</td>
                    <td class="text-right">{{ number_format($item->qty, 1, '.', ',') }}</td>
                    <td class="text-right">{{ number_format($item->unit_price, 0, '.', ',') }}</td>
                    <td class="text-right">{{ number_format($item->amount, 1, '.', ',') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center" style="color: #64748b;">-</td></tr>
            @endforelse
            <tr class="tbl-subtotal">
                <td colspan="4"></td>
                <td class="text-right">Total</td>
                <td class="text-right">{{ number_format($wo->sparepart_total, 0, '.', ',') }}</td>
            </tr>
            <tr>
                <td colspan="4"></td>
                <td class="text-right"><strong>Total</strong></td>
                <td class="text-right"><strong>{{ number_format($wo->grand_total, 0, '.', ',') }}</strong></td>
            </tr>
        </tbody>
    </table>

    {{-- Signatures --}}
    <table class="sig-row">
        <tr>
            <td>
                <div>Approved by,</div>
                <div class="sig-space"></div>
                <div class="sig-line">
                    <strong>{{ $wo->approved_by_client ?: ($wo->customer->pic_name ?: '-') }}</strong><br>
                    {{ $wo->approved_at ? $wo->approved_at->format('d-M-Y H:i') : '' }}
                </div>
            </td>
            <td>
                <div>Executed by,</div>
                <div class="sig-space"></div>
                <div class="sig-line">
                    <strong>{{ $wo->executed_by_client ?: ($wo->serviceAdvisor?->name ?: '-') }}</strong><br>
                    {{ $wo->executed_by_phone ?: '' }}<br>
                    Service Advisor
                </div>
            </td>
            <td style="padding-right: 0;">
                <div>Vendor,</div>
                <div class="sig-space" style="position: relative;">
                    @if (!empty($vendorLogo))
                        <img src="{{ $vendorLogo }}" alt="KM Service" style="width: 78px; height: auto; margin-top: 4px;">
                    @endif
                </div>
                <div class="sig-line">
                    <strong>{{ $wo->vendor_name ?: $setting->name }}</strong><br>
                    {{ $wo->vendor_cp_name ?: ($setting->default_approved_by ?: 'Ari Kurnia') }}<br>
                    {{ $wo->vendor_cp_phone ?: $setting->phone }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Notes --}}
    <div class="notes-box">
        <strong>Notes :</strong><br>
        {!! nl2br(e($wo->notes ?: \App\Models\JobWorkOrder::defaultNotes())) !!}
    </div>

    <div class="footer-gen">This is computer generated no signature required</div>
    <div style="margin-top: 4px; font-size: 7.5px; color: #4b5563;">
        printed by {{ auth()->user()?->name ?? ($setting->default_prepared_by ?: 'System') }} on {{ now()->format('d-M-Y H:i:s') }}
    </div>
</body>
</html>
