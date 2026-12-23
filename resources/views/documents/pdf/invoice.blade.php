@php
    use App\Support\IndonesianText;

    $isJasa = $transaksi->jenis_pengadaan === 'jasa';
    $klien = $transaksi->klien;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->nomor_invoice }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 20mm 18mm 20mm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .doc-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            margin-top: 6px;
        }
        .doc-meta {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            margin-top: 2px;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 12px;
        }
        table.items th,
        table.items td {
            border: 1px solid #000000;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 10pt;
        }
        table.items th {
            background-color: #F3F4F6;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        table.bank-table {
            border-collapse: collapse;
            margin: 4px 0 10px 0;
        }
        table.bank-table td {
            padding: 1.5px 6px 1.5px 0;
            vertical-align: top;
        }
    </style>
</head>
<body>
    @include('documents.pdf.partials._letterhead')

    <div class="doc-title">
        INVOICE{{ $stageLabel ? ' - '.strtoupper($stageLabel) : '' }}
    </div>
    <div class="doc-meta">Nomor Invoice: {{ $invoice->nomor_invoice }}</div>
    <div class="doc-meta">Tanggal Invoice: {{ IndonesianText::formatDate($invoice->tanggal_terbit) }}</div>
    @if ($dueDate !== null)
        <div class="doc-meta">Jatuh Tempo: {{ IndonesianText::formatDate($dueDate) }}</div>
    @endif

    <div style="margin-top: 16px; margin-bottom: 12px;">
        <div>Kepada Yth.</div>
        <div>{{ $klien?->nama_perusahaan ?? '-' }}</div>
        <div>{{ $klien?->alamat ?: '-' }}</div>
    </div>

    <div style="margin-bottom: 8px;">
        Bersama ini kami sampaikan tagihan {{ $isJasa ? 'pengadaan jasa tenaga kerja' : 'pembelian barang' }}
        @if ($stageLabel)
            untuk tahap <strong>{{ $stageLabel }}</strong>
        @endif
        proyek <strong>{{ $transaksi->nama_proyek }}</strong> sesuai dengan rincian berikut:
    </div>

    <table class="items">
        <thead>
            @if ($isJasa)
                <tr>
                    <th style="width: 32px;">No</th>
                    <th>Jenis / Posisi Tenaga Kerja</th>
                    <th style="width: 44px;">Jml</th>
                    <th style="width: 68px;">Satuan</th>
                    <th style="width: 112px;">Biaya Jasa / Orang (Rp)</th>
                    <th style="width: 118px;">Total Harga (Rp)</th>
                </tr>
            @else
                <tr>
                    <th style="width: 32px;">No</th>
                    <th>Nama &amp; Spesifikasi Barang</th>
                    <th style="width: 44px;">Jml</th>
                    <th style="width: 68px;">Satuan</th>
                    <th style="width: 112px;">Harga Satuan (Rp)</th>
                    <th style="width: 118px;">Total Harga (Rp)</th>
                </tr>
            @endif
        </thead>
        <tbody>
            @foreach ($transaksi->details as $idx => $detail)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        @if ($isJasa)
                            <strong>{{ $detail->posisi_tenaga_kerja ?: $detail->nama_kebutuhan }}</strong>
                            @if ($detail->spesifikasi)
                                <br><span style="font-size: 9.5pt;">{{ $detail->spesifikasi }}</span>
                            @endif
                        @else
                            <strong>{{ $detail->nama_kebutuhan }}</strong>
                            @if ($detail->spesifikasi)
                                <br><span style="font-size: 9.5pt;">{{ $detail->spesifikasi }}</span>
                            @endif
                        @endif
                    </td>
                    <td class="text-center">{{ number_format((int) $detail->jumlah, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $detail->satuan }}</td>
                    <td class="text-right">{{ number_format((float) $detail->harga_jual, 2, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($detail->totalHargaJual(), 2, ',', '.') }}</td>
                </tr>
            @endforeach

            @if ($stageLabel)
                <tr>
                    <td colspan="5" class="text-right font-bold">Total Nilai Kontrak</td>
                    <td class="text-right">{{ IndonesianText::formatRupiah($fullTotal) }}</td>
                </tr>
                <tr style="background-color: #F3F4F6;">
                    <td colspan="5" class="text-right font-bold">TOTAL TAGIHAN ({{ strtoupper($stageLabel) }})</td>
                    <td class="text-right font-bold">{{ IndonesianText::formatRupiah($billedAmount) }}</td>
                </tr>
            @else
                <tr style="background-color: #F3F4F6;">
                    <td colspan="5" class="text-right font-bold">TOTAL TAGIHAN</td>
                    <td class="text-right font-bold">{{ IndonesianText::formatRupiah($billedAmount) }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <p style="margin: 0 0 14px 0;">
        <strong>Terbilang:</strong> <em>{{ IndonesianText::terbilangRupiah($billedAmount) }}</em>
    </p>

    <div>Pembayaran dapat ditransfer ke:</div>
    <table class="bank-table">
        <tr>
            <td style="width: 105px; font-weight: bold;">Bank</td>
            <td style="width: 10px;">:</td>
            <td style="font-weight: bold;">{{ $company['bank']['name'] }}</td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Atas Nama</td>
            <td>:</td>
            <td style="font-weight: bold;">{{ $company['bank']['account_holder'] }}</td>
        </tr>
        <tr>
            <td style="font-weight: bold;">No. Rekening</td>
            <td>:</td>
            <td style="font-weight: bold;">{{ $company['bank']['account_number'] }}</td>
        </tr>
    </table>

    <p style="margin: 6px 0 8px 0;">
        Pembayaran secara tunai juga dapat dilakukan langsung di kantor kami pada alamat yang tertera di atas.
    </p>
    <p style="margin: 0 0 18px 0;">
        Mohon cantumkan nomor invoice pada berita transfer dan kirimkan bukti pembayaran ke {{ $company['phone'] }} setelah transaksi berhasil.
    </p>

    <table width="100%" cellspacing="0" cellpadding="0" style="page-break-inside: avoid;">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%; text-align: center;">
                @include('documents.pdf.partials._signature', [
                    'heading' => 'Hormat Kami,',
                    'showAssets' => true,
                ])
            </td>
        </tr>
    </table>
</body>
</html>
