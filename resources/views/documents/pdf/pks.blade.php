@php
    use App\Support\IndonesianText;

    $docDate = $pks->tanggal_persetujuan ?? $pks->tanggal_pengajuan ?? $pks->tanggal_pembuatan;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>PKS {{ $pks->nomor_pks }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 20mm 18mm 20mm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            line-height: 1.45;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .header-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .header-number {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            margin-top: 3px;
            margin-bottom: 14px;
        }
        table.party-table {
            width: 100%;
            border-collapse: collapse;
            margin: 4px 0 6px 18px;
        }
        table.party-table td {
            padding: 1.5px 4px;
            vertical-align: top;
        }
        .pasal-heading {
            text-align: center;
            font-weight: bold;
            margin-top: 14px;
            margin-bottom: 6px;
            page-break-after: avoid;
        }
        ol.clauses {
            margin: 4px 0 8px 0;
            padding-left: 22px;
        }
        ol.clauses li {
            margin-bottom: 4px;
            text-align: justify;
        }
        table.terms-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px 0;
        }
        table.terms-table th,
        table.terms-table td {
            border: 1px solid #000000;
            padding: 5px 8px;
            vertical-align: top;
            font-size: 10.5pt;
        }
        table.terms-table th {
            width: 32%;
            text-align: left;
            background-color: #F3F4F6;
        }
        .signature-block {
            margin-top: 28px;
            width: 100%;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    @include('documents.pdf.partials._letterhead')

    <div class="header-title">PERJANJIAN KERJA SAMA TENAGA KERJA</div>
    <div class="header-number">Nomor: {{ $pks->nomor_pks }}</div>

    <p style="text-align: justify; margin: 0 0 10px 0;">
        Pada hari ini, <strong>{{ IndonesianText::dayName($docDate) }}</strong>,
        tanggal <strong>{{ $docDate ? $docDate->day : '-' }}</strong>
        bulan <strong>{{ $docDate ? IndonesianText::monthName($docDate->month) : '-' }}</strong>
        tahun <strong>{{ $docDate ? $docDate->year : '-' }}</strong>
        ({{ $docDate ? $docDate->format('d-m-Y') : '-' }}),
        bertempat di <strong>{{ $company['city'] }}</strong>, yang bertanda tangan di bawah ini:
    </p>

    <div style="margin-bottom: 10px;">
        <strong>1.</strong>
        <table class="party-table">
            <tr>
                <td style="width: 110px; font-weight: bold;">Nama</td>
                <td style="width: 12px;">:</td>
                <td>{{ $company['director']['name'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Jabatan</td>
                <td>:</td>
                <td>{{ $company['director']['title'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Perusahaan</td>
                <td>:</td>
                <td>{{ $company['name'] }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Alamat</td>
                <td>:</td>
                <td>{{ $company['address'] }}</td>
            </tr>
        </table>
        <p style="margin: 4px 0 0 18px; text-align: justify;">
            Dalam hal ini bertindak untuk dan atas nama {{ $company['name'] }}, selanjutnya disebut sebagai
            <strong>PIHAK PERTAMA</strong>.
        </p>
    </div>

    <div style="margin-bottom: 12px;">
        <strong>2.</strong>
        <table class="party-table">
            <tr>
                <td style="width: 110px; font-weight: bold;">Nama</td>
                <td style="width: 12px;">:</td>
                <td>{{ $worker?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Keahlian</td>
                <td>:</td>
                <td>{{ $worker?->keahlian ?: '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">No. Telepon</td>
                <td>:</td>
                <td>{{ $worker?->nomor_telepon ?: '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Alamat</td>
                <td>:</td>
                <td>{{ $worker?->alamat ?: '-' }}</td>
            </tr>
        </table>
        <p style="margin: 4px 0 0 18px; text-align: justify;">
            Dalam hal ini bertindak untuk dan atas nama pribadi, selanjutnya disebut sebagai
            <strong>PIHAK KEDUA (Tenaga Kerja)</strong>.
        </p>
    </div>

    <p style="text-align: justify; margin: 0 0 10px 0;">
        <strong>PIHAK PERTAMA</strong> dan <strong>PIHAK KEDUA</strong> (selanjutnya disebut <strong>PARA PIHAK</strong>)
        sepakat mengikatkan diri dalam Perjanjian Kerja Sama Tenaga Kerja untuk pelaksanaan proyek
        <strong>{{ $transaksi?->nama_proyek ?? '-' }}</strong>
        (Transaksi: {{ $transaksi?->nomor_transaksi ?? '-' }}, Klien: {{ $transaksi?->klien?->nama_perusahaan ?? '-' }})
        dengan ketentuan sebagai berikut:
    </p>

    <div class="pasal-heading">
        PASAL 1<br>
        LINGKUP PEKERJAAN DAN KETENTUAN KERJA
    </div>

    <table class="terms-table">
        <tr>
            <th>Upah dan Satuan</th>
            <td>
                {{ IndonesianText::formatRupiah($terms['upah']) }}
                / {{ $terms['satuan_upah'] }}
                (<em>{{ IndonesianText::terbilangRupiah($terms['upah']) }}</em>)
            </td>
        </tr>
        <tr>
            <th>Jadwal Kerja</th>
            <td>{{ $terms['jadwal_kerja'] }}</td>
        </tr>
        <tr>
            <th>Waktu Istirahat</th>
            <td>{{ $terms['waktu_istirahat'] }}</td>
        </tr>
        <tr>
            <th>Ketentuan Lembur</th>
            <td>{{ $terms['ketentuan_lembur'] }}</td>
        </tr>
        <tr>
            <th>Lokasi &amp; Durasi Penempatan</th>
            <td>{{ $terms['lokasi_penempatan'] }} - {{ $terms['durasi_kerja'] }}</td>
        </tr>
        <tr>
            <th>Fasilitas Kerja</th>
            <td>{{ ($terms['fasilitas'] ?? '') !== '' ? $terms['fasilitas'] : '-' }}</td>
        </tr>
    </table>

    <div class="pasal-heading">
        PASAL 2<br>
        HAK DAN KEWAJIBAN PARA PIHAK
    </div>
    <ol class="clauses">
        <li><strong>PIHAK KEDUA</strong> wajib melaksanakan pekerjaan sesuai jadwal, standar keselamatan kerja, dan instruksi kerja di lokasi penempatan.</li>
        <li><strong>PIHAK PERTAMA</strong> wajib membayarkan upah kepada <strong>PIHAK KEDUA</strong> sesuai kesepakatan pada Pasal 1 berdasarkan pelaksanaan pekerjaan.</li>
        <li><strong>PIHAK KEDUA</strong> wajib menjaga kerahasiaan data, peralatan, dan nama baik <strong>PIHAK PERTAMA</strong> maupun klien di lokasi penempatan.</li>
    </ol>

    @if (! empty($terms['ketentuan_tambahan']))
        <div class="pasal-heading">
            PASAL 3<br>
            KETENTUAN TAMBAHAN
        </div>
        <p style="text-align: justify; white-space: pre-line; margin: 4px 0 8px 0;">{{ $terms['ketentuan_tambahan'] }}</p>
    @endif

    <div class="pasal-heading">
        PASAL {{ ! empty($terms['ketentuan_tambahan']) ? '4' : '3' }}<br>
        PENUTUP
    </div>
    <ol class="clauses">
        <li>Perubahan atas ketentuan dalam Perjanjian ini hanya berlaku apabila disepakati secara tertulis oleh <strong>PARA PIHAK</strong>.</li>
        <li>Perjanjian ini dibuat dalam rangkap 2 (dua) bermeterai cukup dan mulai berlaku sejak ditandatangani oleh <strong>PARA PIHAK</strong>.</li>
    </ol>

    <table class="signature-block" cellspacing="0" cellpadding="0">
        <tr>
            <td style="width: 50%; text-align: center; vertical-align: top;">
                <div style="display: inline-block;">
                    @include('documents.pdf.partials._signature', [
                        'heading' => 'PIHAK PERTAMA',
                        'showAssets' => $showDirectorSignature,
                    ])
                </div>
            </td>
            <td style="width: 50%; text-align: center; vertical-align: top;">
                <div style="width: 220px; margin: 0 auto; text-align: center;">
                    <div style="font-size: 11pt; font-weight: bold;">PIHAK KEDUA</div>
                    <div style="font-size: 11pt; font-weight: bold; margin-top: 2px;">Tenaga Kerja</div>
                    <div style="height: 78px; margin: 4px auto; line-height: 78px; font-size: 9.5pt; font-style: italic; color: #4B5563;">
                        (Tanda Tangan Tenaga Kerja)
                    </div>
                    <div style="font-size: 11pt; font-weight: bold; text-decoration: underline;">
                        {{ $worker?->nama ?? '.....................................' }}
                    </div>
                    <div style="font-size: 9.5pt; margin-top: 1px;">Tenaga Kerja</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
