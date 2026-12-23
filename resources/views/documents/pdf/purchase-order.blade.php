<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order {{ $po->nomor_po }}</title>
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
            margin-top: 8px;
        }
        .doc-subtitle {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            margin-top: 2px;
            margin-bottom: 18px;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 16px;
        }
        table.items th,
        table.items td {
            border: 1px solid #000000;
            padding: 6px 8px;
            vertical-align: top;
            font-size: 10.5pt;
        }
        table.items th {
            background-color: #F3F4F6;
            font-weight: bold;
            text-align: center;
        }
        .text-center { text-align: center; }
        .signature-wrap {
            margin-top: 26px;
            width: 100%;
        }
    </style>
</head>
<body>
    @include('documents.pdf.partials._letterhead')

    <div class="doc-title">Purchase Order (PO)</div>
    <div class="doc-subtitle">Nomor PO: {{ $po->nomor_po }}</div>

    <div style="margin-bottom: 14px;">
        <div>Kepada Yth.</div>
        <div>{{ $po->vendor?->nama_vendor ?? '-' }}</div>
        <div>{{ $po->vendor?->alamat ?: '-' }}</div>
    </div>

    <div style="margin-bottom: 6px;">Dengan hormat,</div>
    <div style="margin-bottom: 10px;">
        Dengan ini kami mengirimkan daftar pesanan kami untuk {{ $po->vendor?->nama_vendor ?? '-' }} sebagai berikut:
    </div>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 34px;">No</th>
                <th style="width: 26%;">Nama Barang</th>
                <th style="width: 30%;">Spesifikasi</th>
                <th style="width: 56px;">Jml</th>
                <th style="width: 72px;">Satuan</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($po->details as $index => $detail)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $detail->nama_barang }}</td>
                    <td>{{ $detail->spesifikasi ?: '-' }}</td>
                    <td class="text-center">{{ number_format((int) $detail->jumlah_pesan, 0, ',', '.') }}</td>
                    <td class="text-center">{{ $detail->satuan }}</td>
                    <td>{{ $detail->detailPengadaan?->keterangan ?: '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin: 0 0 12px 0;">
        Demikian PO dari kami, apabila ada hal yang sekiranya masih belum jelas, bisa menghubungi Staf Administrasi {{ $company['name'] }}.
    </p>
    <p style="margin: 0 0 24px 0;">
        Atas perhatian dan kerjasamanya kami ucapkan banyak terima kasih.
    </p>

    <table class="signature-wrap" cellspacing="0" cellpadding="0">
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
