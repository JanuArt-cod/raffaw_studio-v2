<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $quotation->quotation_number }} — {{ $studioSettings['studio_name'] ?? 'Raffaw Studio' }}</title>
    <style>
        @page {
            margin: 18mm 16mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            line-height: 1.45;
            color: #111111;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #111111;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .header-table td {
            vertical-align: top;
        }

        .studio-name {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: #000000;
            margin: 0 0 3px 0;
        }

        .studio-tagline {
            font-size: 9px;
            color: #555555;
            margin: 0 0 6px 0;
        }

        .studio-contact {
            font-size: 8.5px;
            color: #333333;
            line-height: 1.4;
        }

        .doc-title-box {
            text-align: right;
        }

        .doc-title {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #000000;
            margin: 0 0 4px 0;
        }

        .doc-number {
            font-size: 11px;
            font-weight: bold;
            color: #111111;
            margin: 0 0 4px 0;
        }

        .status-badge {
            display: inline-block;
            border: 1px solid #111111;
            padding: 2px 7px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background-color: #f4f4f4;
            color: #111111;
        }

        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        .meta-grid td {
            vertical-align: top;
            width: 50%;
        }

        .box {
            border: 1px solid #cccccc;
            padding: 10px 12px;
            background-color: #fafafa;
        }

        .box-title {
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #555555;
            border-bottom: 1px solid #dddddd;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }

        .client-name {
            font-size: 11px;
            font-weight: bold;
            color: #000000;
            margin-bottom: 2px;
        }

        .meta-row {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-row td {
            padding: 2px 0;
            font-size: 9px;
        }

        .meta-label {
            color: #555555;
            width: 44%;
        }

        .meta-value {
            font-weight: bold;
            color: #111111;
            text-align: right;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .items-table th {
            background-color: #111111;
            color: #ffffff;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 7px 8px;
            border: 1px solid #111111;
            text-align: left;
        }

        .items-table th.text-right,
        .items-table td.text-right {
            text-align: right;
        }

        .items-table th.text-center,
        .items-table td.text-center {
            text-align: center;
        }

        .items-table td {
            border: 1px solid #cccccc;
            padding: 7px 8px;
            vertical-align: top;
            font-size: 9.5px;
        }

        .items-table tr:nth-child(even) td {
            background-color: #f9f9f9;
        }

        .item-title {
            font-weight: bold;
            color: #000000;
        }

        .item-desc {
            font-size: 8.5px;
            color: #444444;
            margin-top: 2px;
        }

        .totals-wrapper {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        .totals-table {
            width: 46%;
            margin-left: auto;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 6px 8px;
            border: 1px solid #cccccc;
            font-size: 9.5px;
        }

        .totals-table .grand-total td {
            background-color: #111111;
            color: #ffffff;
            font-weight: bold;
            font-size: 10.5px;
            border-color: #111111;
        }

        .notes-section {
            border: 1px solid #cccccc;
            padding: 9px 11px;
            margin-bottom: 14px;
            background-color: #ffffff;
        }

        .notes-title {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #111111;
            margin-bottom: 4px;
        }

        .notes-body {
            font-size: 9px;
            color: #333333;
            white-space: pre-line;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 22px;
        }

        .signature-table td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 9px;
        }

        .signature-space {
            height: 52px;
        }

        .signature-line {
            width: 68%;
            margin: 0 auto 4px auto;
            border-top: 1px solid #111111;
        }

        .footer-note {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #dddddd;
            font-size: 8px;
            color: #666666;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                <div class="studio-name">{{ $studioSettings['studio_name'] ?? 'Raffaw Studio' }}</div>
                <div class="studio-tagline">{{ $studioSettings['studio_tagline'] ?? 'One Stop Creative & Digital Solutions' }}</div>
                <div class="studio-contact">
                    @if(!empty($studioSettings['studio_address']))
                        <div>{{ $studioSettings['studio_address'] }}</div>
                    @endif
                    <div>
                        WhatsApp: {{ $studioSettings['whatsapp_number'] ?? '-' }}
                        @if(!empty($studioSettings['submission_email']))
                            &nbsp;|&nbsp; Email: {{ $studioSettings['submission_email'] }}
                        @endif
                    </div>
                </div>
            </td>
            <td class="doc-title-box" style="width: 42%;">
                <div class="doc-title">Penawaran Harga</div>
                <div class="doc-number">{{ $quotation->quotation_number }}</div>
                <div class="status-badge">
                    Status: {{ $quotation->status_label }}
                    @if($quotation->revision_number > 1)
                        &bull; Revisi {{ $quotation->revision_number }}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="meta-grid">
        <tr>
            <td style="padding-right: 8px;">
                <div class="box">
                    <div class="box-title">Ditujukan Kepada</div>
                    <div class="client-name">{{ $quotation->customer_name_snapshot }}</div>
                    @if($quotation->customer_organization_snapshot)
                        <div style="font-weight: bold; color: #333333; margin-bottom: 3px;">
                            {{ $quotation->customer_organization_snapshot }}
                        </div>
                    @endif
                    <div style="font-size: 9px; color: #333333;">
                        WhatsApp: {{ $quotation->customer_whatsapp_snapshot }}<br>
                        @if($quotation->customer_email_snapshot)
                            Email: {{ $quotation->customer_email_snapshot }}<br>
                        @endif
                        @if($quotation->customer_address_snapshot)
                            Alamat: {{ $quotation->customer_address_snapshot }}
                        @endif
                    </div>
                </div>
            </td>
            <td style="padding-left: 8px;">
                <div class="box">
                    <div class="box-title">Informasi Dokumen</div>
                    <table class="meta-row">
                        <tr>
                            <td class="meta-label">Layanan:</td>
                            <td class="meta-value">{{ $quotation->service_name_snapshot }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Ref. Permintaan:</td>
                            <td class="meta-value">{{ $quotation->inquiry?->reference_number ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Tanggal Terbit:</td>
                            <td class="meta-value">{{ $quotation->issued_at?->format('d/m/Y') ?? $quotation->created_at?->format('d/m/Y') }}</td>
                        </tr>
                        <tr>
                            <td class="meta-label">Berlaku Hingga:</td>
                            <td class="meta-value">{{ $quotation->valid_until?->format('d/m/Y') ?? '14 hari sejak terbit' }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 6%;">No</th>
                <th style="width: 44%;">Rincian Pekerjaan / Layanan</th>
                <th class="text-center" style="width: 12%;">Satuan</th>
                <th class="text-center" style="width: 8%;">Qty</th>
                <th class="text-right" style="width: 15%;">Harga Satuan</th>
                <th class="text-right" style="width: 15%;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotation->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <div class="item-title">{{ $item->item_name }}</div>
                        @if($item->description)
                            <div class="item-desc">{{ $item->description }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->unit_label }}</td>
                    <td class="text-center">{{ number_format($item->quantity, 0, ',', '.') }}</td>
                    <td class="text-right">{{ \App\Models\Quotation::formatCurrency($item->unit_price) }}</td>
                    <td class="text-right">{{ \App\Models\Quotation::formatCurrency($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-wrapper">
        <tr>
            <td>
                <table class="totals-table">
                    <tr>
                        <td>Subtotal</td>
                        <td style="text-align: right; font-weight: bold;">{{ \App\Models\Quotation::formatCurrency($quotation->subtotal) }}</td>
                    </tr>
                    <tr class="grand-total">
                        <td>TOTAL PENAWARAN</td>
                        <td style="text-align: right;">{{ \App\Models\Quotation::formatCurrency($quotation->total) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if($quotation->notes)
        <div class="notes-section">
            <div class="notes-title">Catatan Penawaran</div>
            <div class="notes-body">{{ $quotation->notes }}</div>
        </div>
    @endif

    @if($quotation->terms_notes)
        <div class="notes-section">
            <div class="notes-title">Syarat &amp; Ketentuan</div>
            <div class="notes-body">{{ $quotation->terms_notes }}</div>
        </div>
    @endif

    <table class="signature-table">
        <tr>
            <td>
                <div>Hormat Kami,</div>
                <div style="font-weight: bold;">{{ $studioSettings['studio_name'] ?? 'Raffaw Studio' }}</div>
                <div class="signature-space"></div>
                <div class="signature-line"></div>
                <div style="font-size: 8px; color: #555555;">Tim Operasional / Owner</div>
            </td>
            <td>
                <div>Persetujuan Pelanggan,</div>
                <div style="font-weight: bold;">{{ $quotation->customer_organization_snapshot ?: $quotation->customer_name_snapshot }}</div>
                <div class="signature-space"></div>
                <div class="signature-line"></div>
                <div style="font-size: 8px; color: #555555;">Nama &amp; Tanda Tangan / Konfirmasi</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen penawaran resmi ini diterbitkan oleh {{ $studioSettings['studio_name'] ?? 'Raffaw Studio' }} &bull; Nomor Referensi: {{ $quotation->quotation_number }}
    </div>
</body>
</html>