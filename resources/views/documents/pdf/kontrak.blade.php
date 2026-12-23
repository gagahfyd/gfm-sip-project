@php
    use App\Support\IndonesianText;
    use App\Support\Money;

    $isJasa = $transaksi->jenis_pengadaan === 'jasa';
    $docDate = $kontrak->tanggal_persetujuan ?? $kontrak->tanggal_pengajuan ?? $transaksi->tanggal_transaksi;
    $totalCents = Money::toCents($transaksi->total_harga_jual);
    $totalDecimal = Money::toDecimal($totalCents);
    $klien = $transaksi->klien;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kontrak {{ $kontrak->nomor_kontrak }}</title>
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
        }
        .double-rule {
            border-top: 2.5px solid #000000;
            border-bottom: 1px solid #000000;
            height: 2px;
            margin: 10px 0 16px 0;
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
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px 0;
        }
        table.items th,
        table.items td {
            border: 1px solid #000000;
            padding: 5px 7px;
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
        ol.clauses {
            margin: 4px 0 8px 0;
            padding-left: 22px;
        }
        ol.clauses li {
            margin-bottom: 4px;
            text-align: justify;
        }
        .signature-block {
            margin-top: 28px;
            width: 100%;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <div class="header-title">
        SURAT PERJANJIAN KERJA SAMA {{ $isJasa ? 'PENGADAAN JASA TENAGA KERJA' : 'PENGADAAN BARANG' }}
    </div>
    <div class="header-number">Nomor: {{ $kontrak->nomor_kontrak }}</div>
    <div class="double-rule"></div>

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
            <strong>PIHAK PERTAMA ({{ $isJasa ? 'Penyedia Jasa' : 'Penyedia Barang' }})</strong>.
        </p>
    </div>

    <div style="margin-bottom: 12px;">
        <strong>2.</strong>
        <table class="party-table">
            <tr>
                <td style="width: 110px; font-weight: bold;">Nama</td>
                <td style="width: 12px;">:</td>
                <td>...........................................................................</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Jabatan</td>
                <td>:</td>
                <td>...........................................................................</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Perusahaan</td>
                <td>:</td>
                <td>{{ $klien?->nama_perusahaan ?? '-' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Alamat</td>
                <td>:</td>
                <td>{{ $klien?->alamat ?: '-' }}</td>
            </tr>
        </table>
        <p style="margin: 4px 0 0 18px; text-align: justify;">
            Dalam hal ini bertindak untuk dan atas nama {{ $klien?->nama_perusahaan ?? '-' }}, selanjutnya disebut sebagai
            <strong>PIHAK KEDUA ({{ $isJasa ? 'Pengguna Jasa' : 'Pemesan/Pembeli' }})</strong>.
        </p>
    </div>

    <p style="text-align: justify; margin: 0 0 8px 0;">
        <strong>PIHAK PERTAMA</strong> dan <strong>PIHAK KEDUA</strong> secara bersama-sama selanjutnya disebut sebagai <strong>PARA PIHAK</strong>.
    </p>
    <p style="text-align: justify; margin: 0 0 10px 0;">
        <strong>PARA PIHAK</strong> sepakat untuk mengikatkan diri dalam Surat Perjanjian Kerja Sama
        {{ $isJasa ? 'Pengadaan Jasa Tenaga Kerja' : 'Pengadaan Barang' }} untuk proyek
        <strong>{{ $transaksi->nama_proyek }}</strong> (selanjutnya disebut "Perjanjian") dengan syarat dan ketentuan sebagai berikut:
    </p>

    <div class="pasal-heading">
        PASAL 1<br>
        {{ $isJasa ? 'OBJEK DAN RINCIAN KEBUTUHAN JASA' : 'OBJEK DAN SPESIFIKASI PENGADAAN' }}
    </div>
    <ol class="clauses">
        <li>
            @if ($isJasa)
                <strong>PIHAK KEDUA</strong> menunjuk <strong>PIHAK PERTAMA</strong> untuk menyediakan tenaga kerja sesuai kebutuhan proyek, dan <strong>PIHAK PERTAMA</strong> menerima penunjukan tersebut.
            @else
                <strong>PIHAK KEDUA</strong> menunjuk <strong>PIHAK PERTAMA</strong> untuk melaksanakan pengadaan dan pengiriman barang sesuai pesanan, dan <strong>PIHAK PERTAMA</strong> menerima penunjukan tersebut.
            @endif
        </li>
        <li>
            @if ($isJasa)
                Rincian jenis tenaga kerja, jumlah personel, satuan, serta biaya jasa per tenaga kerja tercantum dalam tabel berikut:
            @else
                Rincian jenis, merek, tipe, jumlah, serta harga satuan barang tercantum dalam tabel berikut:
            @endif
        </li>
    </ol>

    <table class="items">
        <thead>
            @if ($isJasa)
                <tr>
                    <th style="width: 30px;">No</th>
                    <th>Jenis / Posisi Tenaga Kerja</th>
                    <th style="width: 44px;">Jml</th>
                    <th style="width: 68px;">Satuan</th>
                    <th style="width: 112px;">Biaya Jasa / Orang (Rp)</th>
                    <th style="width: 118px;">Total Harga (Rp)</th>
                </tr>
            @else
                <tr>
                    <th style="width: 30px;">No</th>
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
                            @if ($detail->posisi_tenaga_kerja && $detail->nama_kebutuhan !== $detail->posisi_tenaga_kerja)
                                <br>{{ $detail->nama_kebutuhan }}
                            @endif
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
            <tr style="background-color: #F3F4F6;">
                <td colspan="5" class="text-right font-bold">TOTAL NILAI KONTRAK</td>
                <td class="text-right font-bold">{{ IndonesianText::formatRupiah($totalDecimal) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="pasal-heading">
        PASAL 2<br>
        HARGA DAN TATA CARA PEMBAYARAN
    </div>
    <ol class="clauses">
        <li>
            Total nilai kontrak {{ $isJasa ? 'pengadaan jasa' : 'pengadaan barang' }} sebagaimana dimaksud pada Pasal 1 adalah sebesar
            <strong>{{ IndonesianText::formatRupiah($totalDecimal) }}</strong>
            (<em>{{ IndonesianText::terbilangRupiah($totalDecimal) }}</em>).
        </li>
        <li>
            Pembayaran dilakukan oleh <strong>PIHAK KEDUA</strong> kepada <strong>PIHAK PERTAMA</strong> melalui transfer bank dengan skema pembayaran sebagai berikut:
            @if ($transaksi->skema_pembayaran === 'dp_lunas' && $paymentSchedule !== null)
                <ol type="a" style="margin-top: 4px; padding-left: 20px;">
                    <li>
                        <strong>Pembayaran Tahap I (Uang Muka / DP {{ $transaksi->persentase_dp }}%):</strong>
                        Sebesar <strong>{{ IndonesianText::formatRupiah(Money::toDecimal($paymentSchedule['dpCents'])) }}</strong>
                        dibayarkan selambat-lambatnya pada tanggal
                        <strong>{{ IndonesianText::formatDate($transaksi->tanggal_jatuh_tempo_dp) }}</strong>
                        setelah Perjanjian ini ditandatangani dan Invoice DP diterima oleh <strong>PIHAK KEDUA</strong>.
                    </li>
                    <li>
                        <strong>Pembayaran Tahap II (Pelunasan {{ number_format(100 - (float) $transaksi->persentase_dp, 2, ',', '.') }}%):</strong>
                        Sebesar <strong>{{ IndonesianText::formatRupiah(Money::toDecimal($paymentSchedule['sisaCents'])) }}</strong>
                        dibayarkan selambat-lambatnya pada tanggal
                        <strong>{{ IndonesianText::formatDate($transaksi->tanggal_jatuh_tempo_pelunasan) }}</strong>
                        setelah seluruh {{ $isJasa ? 'layanan jasa diselesaikan' : 'barang diterima dengan baik' }} oleh <strong>PIHAK KEDUA</strong>
                        yang dibuktikan dengan diterimanya Invoice Pelunasan.
                    </li>
                </ol>
            @else
                <div style="margin-top: 4px;">
                    Pembayaran dilakukan secara <strong>Lunas (100%)</strong> sebesar
                    <strong>{{ IndonesianText::formatRupiah($totalDecimal) }}</strong>
                    selambat-lambatnya pada tanggal
                    <strong>{{ IndonesianText::formatDate($transaksi->tanggal_jatuh_tempo_pelunasan) }}</strong>
                    setelah Invoice diterima oleh <strong>PIHAK KEDUA</strong>.
                </div>
            @endif
        </li>
        <li>
            Seluruh pembayaran ditujukan ke rekening resmi <strong>PIHAK PERTAMA</strong>:
            <ul style="margin: 4px 0 0 0; padding-left: 18px;">
                <li><strong>Nama Bank:</strong> {{ $company['bank']['name'] }}</li>
                <li><strong>Nomor Rekening:</strong> {{ $company['bank']['account_number'] }}</li>
                <li><strong>Atas Nama:</strong> {{ $company['bank']['account_holder'] }}</li>
            </ul>
        </li>
    </ol>

    <div class="pasal-heading">
        PASAL 3<br>
        {{ $isJasa ? 'PELAKSANAAN DAN LOKASI PENEMPATAN' : 'WAKTU, LOKASI, DAN BIAYA PENGIRIMAN' }}
    </div>
    <ol class="clauses">
        @if ($isJasa)
            <li><strong>PIHAK PERTAMA</strong> wajib menyediakan dan menempatkan tenaga kerja sesuai spesifikasi posisi dan jumlah sebagaimana tercantum pada Pasal 1.</li>
            <li>Lokasi penempatan tenaga kerja berada di lokasi proyek <strong>PIHAK KEDUA</strong> di {{ $klien?->alamat ?: 'lokasi yang ditetapkan PIHAK KEDUA' }}.</li>
            <li><strong>PIHAK PERTAMA</strong> bertanggung jawab atas legalitas perjanjian kerja dengan masing-masing tenaga kerja yang ditempatkan.</li>
        @else
            <li><strong>PIHAK PERTAMA</strong> wajib mengirimkan seluruh barang sebagaimana tercantum pada Pasal 1 sesuai jadwal yang disepakati bersama <strong>PARA PIHAK</strong>.</li>
            <li>Lokasi pengiriman barang adalah di alamat berikut: {{ $klien?->alamat ?: '-' }}.</li>
            <li>Biaya pengiriman dan asuransi perjalanan hingga barang tiba di lokasi tujuan ditanggung oleh <strong>PIHAK PERTAMA</strong>.</li>
        @endif
    </ol>

    <div class="pasal-heading">
        PASAL 4<br>
        {{ $isJasa ? 'STANDAR KINERJA DAN PENGGANTIAN TENAGA KERJA' : 'PEMERIKSAAN, SERAH TERIMA, DAN GARANSI' }}
    </div>
    <ol class="clauses">
        @if ($isJasa)
            <li><strong>PIHAK KEDUA</strong> berhak melakukan evaluasi atas kesesuaian kompetensi dan kehadiran tenaga kerja yang ditempatkan.</li>
            <li>Apabila tenaga kerja yang ditempatkan tidak memenuhi kualifikasi atau berhalangan tetap, <strong>PIHAK KEDUA</strong> dapat mengajukan permintaan penggantian secara tertulis kepada <strong>PIHAK PERTAMA</strong>.</li>
            <li><strong>PIHAK PERTAMA</strong> wajib menindaklanjuti permintaan penggantian tenaga kerja sesuai ketentuan yang disepakati bersama.</li>
        @else
            <li>Pada saat barang tiba di lokasi tujuan, <strong>PIHAK KEDUA</strong> berhak melakukan pemeriksaan fisik terhadap jumlah, merek, dan kondisi barang.</li>
            <li>Apabila ditemukan barang yang cacat produksi, rusak akibat pengiriman, atau tidak sesuai spesifikasi, <strong>PIHAK KEDUA</strong> wajib memberitahukan secara tertulis kepada <strong>PIHAK PERTAMA</strong> maksimal 2 x 24 jam sejak barang diterima, dan <strong>PIHAK PERTAMA</strong> wajib mengganti barang tersebut selambat-lambatnya 7 hari kerja tanpa biaya tambahan.</li>
            <li><strong>PIHAK PERTAMA</strong> menjamin bahwa seluruh barang yang diserahkan adalah 100% baru, asli, dan dilengkapi dengan garansi resmi dari distributor/pabrikan sesuai ketentuan pabrikan.</li>
        @endif
    </ol>

    <div class="pasal-heading">
        PASAL 5<br>
        SANKSI DAN KETERLAMBATAN
    </div>
    <ol class="clauses">
        <li>Apabila <strong>PIHAK PERTAMA</strong> terlambat memenuhi kewajiban bukan karena keadaan kahar (<em>Force Majeure</em>), maka <strong>PIHAK PERTAMA</strong> dikenakan denda keterlambatan sebesar <strong>0,1%</strong> per hari dari nilai bagian yang terlambat, dengan denda maksimal sebesar <strong>5%</strong> dari Total Nilai Kontrak.</li>
        <li>Apabila <strong>PIHAK KEDUA</strong> terlambat melakukan pembayaran melewati batas waktu pada Pasal 2 ayat (2), maka <strong>PIHAK KEDUA</strong> dikenakan denda keterlambatan sebesar <strong>0,1%</strong> per hari dari jumlah tagihan yang tertunggak, dengan denda maksimal sebesar <strong>5%</strong> dari nilai tagihan tersebut.</li>
    </ol>

    <div class="pasal-heading">
        PASAL 6<br>
        KEADAAN KAHAR (FORCE MAJEURE)
    </div>
    <ol class="clauses">
        <li>Yang dimaksud dengan Keadaan Kahar (<em>Force Majeure</em>) adalah peristiwa di luar kemampuan wajar <strong>PARA PIHAK</strong> yang secara langsung memengaruhi pelaksanaan Perjanjian ini, meliputi namun tidak terbatas pada bencana alam, banjir, gempa bumi, kebakaran, perang, huru-hara, pemogokan massal, wabah penyakit, serta kebijakan pemerintah di bidang moneter atau kepabeanan.</li>
        <li>Pihak yang mengalami Keadaan Kahar wajib memberitahukan secara tertulis kepada pihak lainnya selambat-lambatnya 3 x 24 jam sejak kejadian berlangsung untuk dimusyawarahkan penyelesaiannya.</li>
    </ol>

    <div class="pasal-heading">
        PASAL 7<br>
        PENYELESAIAN PERSELISIHAN
    </div>
    <ol class="clauses">
        <li>Apabila terjadi perselisihan dalam penafsiran atau pelaksanaan Perjanjian ini, <strong>PARA PIHAK</strong> sepakat untuk menyelesaikannya secara musyawarah untuk mufakat dalam jangka waktu 14 hari kerja.</li>
        <li>Apabila musyawarah tidak mencapai kesepakatan, <strong>PARA PIHAK</strong> sepakat untuk menyelesaikan perselisihan tersebut melalui Pengadilan Negeri {{ $company['city'] }}.</li>
    </ol>

    <div class="pasal-heading">
        PASAL 8<br>
        PENUTUP
    </div>
    <ol class="clauses">
        <li>Perubahan atau penambahan atas isi Perjanjian ini hanya sah apabila dibuat secara tertulis dalam bentuk <strong>Addendum</strong> yang ditandatangani oleh <strong>PARA PIHAK</strong>.</li>
        <li>Perjanjian ini dibuat dalam rangkap 2 (dua) asli, bermeterai cukup, dan masing-masing memiliki kekuatan hukum yang sama setelah ditandatangani oleh <strong>PARA PIHAK</strong>.</li>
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
                    <div style="font-size: 11pt; font-weight: bold; margin-top: 2px;">{{ $klien?->nama_perusahaan ?? '-' }}</div>
                    <div style="height: 78px; margin: 4px auto; line-height: 78px; font-size: 9.5pt; font-style: italic; color: #4B5563;">
                        (Tanda Tangan &amp; Stempel Perusahaan)
                    </div>
                    <div style="border-bottom: 1px solid #000000; width: 190px; margin: 0 auto 3px auto;">&nbsp;</div>
                    <div style="font-size: 9.5pt;">Nama &amp; Jabatan</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
