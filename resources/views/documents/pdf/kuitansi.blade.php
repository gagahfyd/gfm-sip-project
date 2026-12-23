@php
    use App\Support\IndonesianText;

    $klien = $transaksi->klien;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi {{ $kuitansi->nomor_kuitansi }}</title>
    <style>
        @page {
            size: A5 landscape;
            margin: 12mm 14mm 12mm 14mm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 10pt;
            line-height: 1.35;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .receipt-box {
            border: 1.5px solid #000000;
            padding: 10px 14px;
        }
        .doc-title {
            text-align: center;
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.meta-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .terbilang-box {
            border: 1px solid #000000;
            background-color: #F3F4F6;
            padding: 5px 8px;
            font-style: italic;
            font-weight: bold;
        }
        .amount-box {
            border: 1.5px solid #000000;
            background-color: #F3F4F6;
            padding: 6px 12px;
            font-size: 12pt;
            font-weight: bold;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="receipt-box">
        @include('documents.pdf.partials._letterhead', ['compact' => true])

        <div class="doc-title">KUITANSI PEMBAYARAN</div>

        <table class="meta-table">
            <tr>
                <td style="width: 145px; font-weight: bold;">Nomor Kuitansi</td>
                <td style="width: 12px;">:</td>
                <td style="font-weight: bold;">{{ $kuitansi->nomor_kuitansi }}</td>
                <td style="width: 95px; font-weight: bold;">Tanggal</td>
                <td style="width: 10px;">:</td>
                <td>{{ IndonesianText::formatDate($kuitansi->tanggal_terbit) }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Telah Terima Dari</td>
                <td>:</td>
                <td colspan="4">{{ $klien?->nama_perusahaan ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Uang Sejumlah</td>
                <td>:</td>
                <td colspan="4">
                    <div class="terbilang-box">{{ IndonesianText::terbilangRupiah($kuitansi->jumlah_pembayaran) }}</div>
                </td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Untuk Pembayaran</td>
                <td>:</td>
                <td colspan="4">
                    <strong>{{ $paymentTypeLabel }}</strong> untuk proyek <strong>{{ $transaksi->nama_proyek }}</strong>
                    (Ref. Invoice: {{ $invoice->nomor_invoice }})
                </td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Metode Pembayaran</td>
                <td>:</td>
                <td colspan="4">{{ $pembayaran->metodePembayaranLabel() }}</td>
            </tr>
        </table>

        <table width="100%" cellspacing="0" cellpadding="0" style="margin-top: 8px;">
            <tr>
                <td style="width: 52%; vertical-align: bottom; padding-bottom: 10px;">
                    <div style="font-size: 9pt; margin-bottom: 4px;">Jumlah Diterima:</div>
                    <div class="amount-box">{{ IndonesianText::formatRupiah($kuitansi->jumlah_pembayaran) }}</div>
                </td>
                <td style="width: 48%; text-align: center; vertical-align: top;">
                    <div style="font-size: 9.5pt; margin-bottom: 2px;">
                        {{ $company['city'] }}, {{ IndonesianText::formatDate($kuitansi->tanggal_terbit) }}
                    </div>
                    <div style="display: inline-block;">
                        @include('documents.pdf.partials._signature', [
                            'heading' => '',
                            'showAssets' => true,
                            'compact' => true,
                        ])
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
