@use('App\Helpers\Terbilang')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Pernyataan Nomor Rekening Bank</title>
    <style>
        @page { margin: 16mm 18mm; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            color: #111827;
            line-height: 1.55;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .kop { border-bottom: 2.5px solid #111827; padding-bottom: 10px; margin-bottom: 18px; }
        .kop-name { font-size: 15px; font-weight: bold; letter-spacing: 0.4px; }
        .kop-sub { font-size: 9px; color: #374151; }
        .title {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.5px;
            margin: 14px 0 18px 0;
        }
        .bank-box {
            border: 1.5px solid #111827;
            border-radius: 4px;
            padding: 12px 16px;
            margin: 14px 0 18px 0;
            background-color: #f8fafc;
        }
        .bank-table td { padding: 4px 6px; font-size: 10.5px; vertical-align: top; }
        .bank-key { width: 160px; font-weight: bold; color: #334155; }
        .ref-box {
            border: 1px dashed #64748b;
            padding: 8px 12px;
            margin-bottom: 14px;
            font-size: 9.5px;
        }
        .sig-wrap { margin-top: 28px; }
        .sig-space { height: 64px; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            @if (!empty($logoDataUri))
                <td style="width: 110px; vertical-align: middle; padding-right: 12px;">
                    <img src="{{ $logoDataUri }}" alt="KM Service" style="width: 104px; height: auto;">
                </td>
            @endif
            <td style="vertical-align: middle;">
                <div class="kop-name">{{ $setting->name }}</div>
                <div class="kop-sub">{{ $setting->tagline ?: 'Bengkel Umum, Perawatan Armada & Suku Cadang' }}</div>
                <div class="kop-sub">{!! nl2br(e($setting->address)) !!}{{ $setting->city ? ', ' . $setting->city : '' }}</div>
                <div class="kop-sub">
                    {{ $setting->phone ? 'Telp/WA: ' . $setting->phone : '' }}
                    {{ $setting->email ? ' • Email: ' . $setting->email : '' }}
                    {{ $setting->npwp ? ' • NPWP: ' . $setting->npwp : '' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="title">SURAT PERNYATAAN NOMOR REKENING BANK</div>

    @php
        $refDoc = $invoice ?? $wo ?? $salesOrder;
        $refCustomer = $refDoc?->customer?->name;
        $refPlate = $refDoc?->vehicle_plate_snapshot;
        $refWo = $wo?->wo_number ?? ($invoice?->po_wo_number ?? $salesOrder?->po_wo_number);
        $refInv = $invoice?->invoice_number;
    @endphp

    @if ($refCustomer || $refWo || $refInv)
        <div class="ref-box">
            <strong>Referensi Penagihan:</strong><br>
            @if ($refCustomer) Pelanggan: <strong>{{ $refCustomer }}</strong><br> @endif
            @if ($refWo) No. Work Order / PO: <strong>{{ $refWo }}</strong> &nbsp; @endif
            @if ($refInv) | &nbsp; No. Invoice: <strong>{{ $refInv }}</strong> &nbsp; @endif
            @if ($refPlate) | &nbsp; No. Polisi: <strong>{{ $refPlate }}</strong> @endif
        </div>
    @endif

    <p>Yang bertanda tangan di bawah ini:</p>
    <table style="margin-bottom: 10px;">
        <tr>
            <td style="width: 140px; padding: 2px 0;">Nama</td>
            <td style="width: 14px;">:</td>
            <td><strong>{{ $setting->default_approved_by ?: 'Ari Kurnia' }}</strong></td>
        </tr>
        <tr>
            <td style="padding: 2px 0;">Jabatan</td>
            <td>:</td>
            <td>Pimpinan / Penanggung Jawab</td>
        </tr>
        <tr>
            <td style="padding: 2px 0;">Perusahaan</td>
            <td>:</td>
            <td><strong>{{ $setting->name }}</strong></td>
        </tr>
        <tr>
            <td style="padding: 2px 0;">Alamat</td>
            <td>:</td>
            <td>{{ str_replace("\n", ', ', (string) $setting->address) }}{{ $setting->city ? ', ' . $setting->city : '' }}</td>
        </tr>
    </table>

    <p>
        Dengan ini menyatakan bahwa seluruh pembayaran atas jasa perbaikan kendaraan maupun pengadaan suku cadang
        dari <strong>{{ $setting->name }}</strong> harap ditransfer secara resmi ke rekening bank berikut:
    </p>

    <div class="bank-box">
        <table class="bank-table">
            <tr>
                <td class="bank-key">Nama Bank</td>
                <td style="width: 14px;">:</td>
                <td><strong>{{ $bank->bank_name }}</strong>{{ $bank->branch ? ' (' . $bank->branch . ')' : '' }}</td>
            </tr>
            @if ($bank->account_code)
                <tr>
                    <td class="bank-key">Kode Perkiraan Bank</td>
                    <td>:</td>
                    <td>{{ $bank->account_code }}</td>
                </tr>
            @endif
            <tr>
                <td class="bank-key">Nomor Rekening</td>
                <td>:</td>
                <td><strong style="font-size: 12px;">{{ $bank->account_number }}</strong></td>
            </tr>
            <tr>
                <td class="bank-key">Atas Nama</td>
                <td>:</td>
                <td><strong>{{ $bank->account_holder }}</strong></td>
            </tr>
        </table>
    </div>

    <p>
        Demikian surat pernyataan nomor rekening bank ini kami buat dengan sebenar-benarnya untuk dapat dipergunakan
        sebagai kelengkapan administrasi penagihan dan pembayaran.
    </p>

    <table class="sig-wrap">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%; text-align: center;">
                <div>Bandar Lampung, {{ Terbilang::formatDateId(now()) }}</div>
                <div>Hormat kami,</div>
                <div><strong>{{ $setting->name }}</strong></div>
                <div class="sig-space"></div>
                <div><u><strong>{{ $setting->default_approved_by ?: 'Ari Kurnia' }}</strong></u></div>
                <div style="font-size: 9px; color: #475569;">Pimpinan Bengkel</div>
            </td>
        </tr>
    </table>
</body>
</html>
