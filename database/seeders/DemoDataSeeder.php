<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\DetailPenerimaan;
use App\Models\DetailPengadaan;
use App\Models\DetailPurchaseOrder;
use App\Models\Invoice;
use App\Models\Ketidaksesuaian;
use App\Models\Klien;
use App\Models\Kontrak;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Models\PenawaranVendor;
use App\Models\PenempatanSdm;
use App\Models\PenerimaanBarang;
use App\Models\Pks;
use App\Models\PurchaseOrder;
use App\Models\TenagaKerja;
use App\Models\TindakLanjut;
use App\Models\TransaksiPengadaan;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Repeatable, idempotent fictional demo dataset for GFM-SIP dashboard & walkthrough validation.
 *
 * Safety rules:
 * - Separate from DatabaseSeeder / automated-test seeders.
 * - Never truncates or deletes existing data.
 * - Never creates, updates, or deletes user accounts; requires existing active accounts for all 3 roles.
 * - Uses deterministic 900-series document numbers so repeated runs do not duplicate records.
 */
class DemoDataSeeder extends Seeder
{
    private const DEMO_PDF_CONTENT = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    public function run(): void
    {
        $admin = $this->findActiveActor(UserRole::ADMIN);
        $director = $this->findActiveActor(UserRole::DIREKTUR);
        $field = $this->findActiveActor(UserRole::PENERIMA_LAPANGAN);

        $missingRoles = [];
        if ($admin === null) {
            $missingRoles[] = UserRole::ADMIN->value;
        }
        if ($director === null) {
            $missingRoles[] = UserRole::DIREKTUR->value;
        }
        if ($field === null) {
            $missingRoles[] = UserRole::PENERIMA_LAPANGAN->value;
        }

        if ($missingRoles !== []) {
            throw new RuntimeException(
                'DemoDataSeeder memerlukan akun aktif untuk seluruh role (admin, direktur, penerima_lapangan). Role aktif yang tidak ditemukan: '
                .implode(', ', $missingRoles).'.'
            );
        }

        DB::transaction(function () use ($admin, $director, $field): void {

            $klienNusantara = Klien::firstOrCreate(
                ['nama_perusahaan' => 'PT Contoh Nusantara Jaya (Demo)'],
                [
                    'alamat' => 'Jl. Raya Demo No. 10, Sragen',
                    'nama_kontak' => 'Raka Wijaya (Demo)',
                    'nomor_telepon' => '08110000901',
                    'email' => 'kontak.nusantara@demo.invalid',
                ]
            );

            $klienSentosa = Klien::firstOrCreate(
                ['nama_perusahaan' => 'PT Sentosa Mandiri Fiktif (Demo)'],
                [
                    'alamat' => 'Jl. Industri Fiktif No. 22, Solo',
                    'nama_kontak' => 'Nadia Sari (Demo)',
                    'nomor_telepon' => '08110000902',
                    'email' => 'kontak.sentosa@demo.invalid',
                ]
            );

            $klienCakra = Klien::firstOrCreate(
                ['nama_perusahaan' => 'PT Cakra Logistik Fiktif (Demo)'],
                [
                    'alamat' => 'Jl. Ringroad Contoh No. 8, Karanganyar',
                    'nama_kontak' => 'Bagus Putra (Demo)',
                    'nomor_telepon' => '08110000903',
                    'email' => 'kontak.cakra@demo.invalid',
                ]
            );

            $vendorMitra = Vendor::firstOrCreate(
                ['nama_vendor' => 'CV Mitra Perangkat Fiktif (Demo)'],
                [
                    'alamat' => 'Jl. Niaga Demo No. 5, Surakarta',
                    'nama_kontak' => 'Hendra Demo',
                    'nomor_telepon' => '08120000901',
                    'email' => 'sales.mitra@demo.invalid',
                ]
            );

            $vendorSumber = Vendor::firstOrCreate(
                ['nama_vendor' => 'PT Sumber Teknologi Demo (Demo)'],
                [
                    'alamat' => 'Jl. Pemuda Fiktif No. 14, Semarang',
                    'nama_kontak' => 'Dewi Demo',
                    'nomor_telepon' => '08120000902',
                    'email' => 'sales.sumber@demo.invalid',
                ]
            );

            $workerAktif = TenagaKerja::firstOrCreate(
                ['nama' => 'Budi Demo Pratama'],
                [
                    'alamat' => 'Sragen (Demo)',
                    'nomor_telepon' => '08130000901',
                    'keahlian' => 'IT Support & Jaringan',
                    'status' => TenagaKerja::STATUS_DITEMPATKAN,
                ]
            );

            $workerMenunggu = TenagaKerja::firstOrCreate(
                ['nama' => 'Sari Demo Wulandari'],
                [
                    'alamat' => 'Solo (Demo)',
                    'nomor_telepon' => '08130000902',
                    'keahlian' => 'System Support',
                    'status' => TenagaKerja::STATUS_TERSEDIA,
                ]
            );

            $this->seedScenario1GoodsPartialAndDiscrepancy($admin, $director, $field, $klienNusantara, $vendorMitra, $vendorSumber);
            $this->seedScenario2GoodsCompleted($admin, $director, $field, $klienSentosa, $vendorSumber);
            $this->seedScenario3ServicePksAndPlacement($admin, $director, $klienNusantara, $workerAktif, $workerMenunggu);
            $this->seedScenario4GoodsPendingApproval($admin, $klienCakra, $vendorMitra);
            $this->seedScenario5ServiceRejectedContract($admin, $director, $klienSentosa);
        });
    }

    private function findActiveActor(UserRole $role): ?User
    {
        return User::query()
            ->where('role', $role->value)
            ->where('status', true)
            ->orderBy('id_pengguna')
            ->first();
    }

    private function ensurePrivateDemoFile(string $relativePath): string
    {
        if (! Storage::disk('local')->exists($relativePath)) {
            Storage::disk('local')->put($relativePath, self::DEMO_PDF_CONTENT);
        }

        return $relativePath;
    }

    private function seedScenario1GoodsPartialAndDiscrepancy(
        User $admin,
        User $director,
        User $field,
        Klien $klien,
        Vendor $vendorTerpilih,
        Vendor $vendorPembanding
    ): void {
        $tx = TransaksiPengadaan::firstOrCreate(
            ['nomor_transaksi' => 'GFM/TRX/2026/901'],
            [
                'id_klien' => $klien->id_klien,
                'id_pengguna' => $admin->id_pengguna,
                'created_at' => '2026-12-01 09:00:00',
                'tanggal_transaksi' => '2026-12-01',
                'nama_proyek' => 'Pengadaan Perangkat Jaringan Cabang (Demo)',
                'jenis_pengadaan' => 'barang',
                'deskripsi' => 'Skenario demo barang: kontrak valid, pembayaran DP, 1 PO diterima dengan ketidaksesuaian, 1 PO siap terima.',
                'persentase_markup' => '10.00',
                'skema_pembayaran' => 'dp_lunas',
                'persentase_dp' => '30.00',
                'tanggal_jatuh_tempo_dp' => '2026-12-10',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-28',
                'status_transaksi' => 'berjalan',
                'total_harga_beli' => '12000000.00',
                'total_harga_jual' => '13200000.00',
            ]
        );

        $detail = DetailPengadaan::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi, 'nama_kebutuhan' => 'Switch Managed 24 Port (Demo)'],
            [
                'posisi_tenaga_kerja' => null,
                'spesifikasi' => '24x Gigabit + 4x SFP+ Managed L2+',
                'jumlah' => 10,
                'satuan' => 'unit',
                'harga_beli' => '1200000.00',
                'persentase_markup' => '10.00',
                'harga_jual' => '1320000.00',
                'keterangan' => 'Data demo fiktif',
            ]
        );

        PenawaranVendor::firstOrCreate(
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'id_vendor' => $vendorTerpilih->id_vendor],
            [
                'tanggal_penawaran' => '2026-12-02',
                'harga_penawaran' => '1200000.00',
                'jumlah_ditawarkan' => 10,
                'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
            ]
        );

        PenawaranVendor::firstOrCreate(
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'id_vendor' => $vendorPembanding->id_vendor],
            [
                'tanggal_penawaran' => '2026-12-02',
                'harga_penawaran' => '1280000.00',
                'jumlah_ditawarkan' => 10,
                'status_pemilihan' => PenawaranVendor::STATUS_TIDAK_DIPILIH,
            ]
        );

        $kontrak = Kontrak::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi],
            [
                'id_pengguna' => $director->id_pengguna,
                'nomor_kontrak' => 'GFM/KTR/DEMO/2026/901',
                'tanggal_pengajuan' => '2026-12-03',
                'tanggal_persetujuan' => '2026-12-04',
                'tanggal_validasi' => '2026-12-05',
                'status_kontrak' => 'valid',
                'file_kontrak' => $this->ensurePrivateDemoFile('kontrak/demo-kontrak-901.pdf'),
            ]
        );

        $invoice = Invoice::firstOrCreate(
            ['id_kontrak' => $kontrak->id_kontrak],
            [
                'nomor_invoice' => 'GFM/INV/2026/901',
                'tanggal_terbit' => '2026-12-05',
                'total_tagihan' => '13200000.00',
                'total_terbayar' => '3960000.00',
                'status_invoice' => 'dibayar_sebagian',
            ]
        );

        $pembayaran = Pembayaran::firstOrCreate(
            ['id_invoice' => $invoice->id_invoice, 'keterangan' => 'Pembayaran DP 30% (Demo 901)'],
            [
                'tanggal_pembayaran' => '2026-12-06',
                'jumlah_pembayaran' => '3960000.00',
                'metode_pembayaran' => 'transfer_bank',
                'file_bukti_pembayaran' => $this->ensurePrivateDemoFile('bukti-pembayaran/demo-bukti-901.pdf'),
            ]
        );

        Kuitansi::firstOrCreate(
            ['id_pembayaran' => $pembayaran->id_pembayaran],
            [
                'nomor_kuitansi' => 'GFM/KWT/2026/901',
                'tanggal_terbit' => '2026-12-06',
                'jumlah_pembayaran' => '3960000.00',
            ]
        );

        // PO #1 (6 unit, diterima dengan ketidaksesuaian + tindak lanjut dalam_proses)
        $po1 = PurchaseOrder::firstOrCreate(
            ['nomor_po' => 'GFM/PO/2026/901'],
            [
                'id_transaksi' => $tx->id_transaksi,
                'id_vendor' => $vendorTerpilih->id_vendor,
                'id_pengguna' => $admin->id_pengguna,
                'tanggal_po' => '2026-12-06',
                'status_po' => PurchaseOrder::STATUS_DITERIMA,
            ]
        );

        $detailPo1 = DetailPurchaseOrder::firstOrCreate(
            ['id_po' => $po1->id_po, 'id_detail_pengadaan' => $detail->id_detail_pengadaan],
            [
                'nama_barang' => $detail->nama_kebutuhan,
                'spesifikasi' => $detail->spesifikasi,
                'jumlah_pesan' => 6,
                'satuan' => $detail->satuan,
                'harga_beli' => '1200000.00',
            ]
        );

        $penerimaan1 = PenerimaanBarang::firstOrCreate(
            ['id_po' => $po1->id_po],
            [
                'id_pengguna' => $field->id_pengguna,
                'nomor_surat_jalan' => 'SJ-DEMO-901',
                'tanggal_terima' => '2026-12-07',
                'status_penerimaan' => PenerimaanBarang::STATUS_TERDAPAT_KETIDAKSESUAIAN,
                'catatan_pemeriksaan' => 'Diterima 5 dari 6 unit; 1 unit belum terkirim (Demo).',
            ]
        );

        $detailPenerimaan1 = DetailPenerimaan::firstOrCreate(
            ['id_penerimaan' => $penerimaan1->id_penerimaan, 'id_detail_po' => $detailPo1->id_detail_po],
            [
                'jumlah_diterima' => 5,
                'kondisi_barang' => '5 unit baik, 1 unit kurang',
                'hasil_pemeriksaan' => DetailPenerimaan::HASIL_TIDAK_SESUAI,
                'catatan' => 'Menunggu pengiriman kekurangan 1 unit.',
            ]
        );

        $discrepancy = Ketidaksesuaian::firstOrCreate(
            [
                'id_detail_penerimaan' => $detailPenerimaan1->id_detail_penerimaan,
                'jenis_ketidaksesuaian' => Ketidaksesuaian::JENIS_KURANG_JUMLAH,
            ],
            [
                'id_pengguna' => $field->id_pengguna,
                'jumlah_bermasalah' => 1,
                'deskripsi' => 'Kekurangan 1 unit Switch Managed pada pengiriman tahap pertama (Demo).',
                'tanggal_catat' => '2026-12-07',
                'status' => Ketidaksesuaian::STATUS_DALAM_PROSES,
            ]
        );

        TindakLanjut::firstOrCreate(
            [
                'id_ketidaksesuaian' => $discrepancy->id_ketidaksesuaian,
                'jenis_tindak_lanjut' => TindakLanjut::JENIS_PENGIRIMAN_KEKURANGAN,
            ],
            [
                'id_pengguna' => $admin->id_pengguna,
                'tanggal_tindak_lanjut' => '2026-12-07',
                'hasil_tindak_lanjut' => 'Vendor menjadwalkan pengiriman susulan 1 unit (Demo).',
                'status' => TindakLanjut::STATUS_DALAM_PROSES,
                'keterangan' => 'Koordinasi via telepon vendor.',
            ]
        );

        // PO #2 (4 unit, diterbitkan -> menunggu penerimaan di dashboard Staf Lapangan)
        $po2 = PurchaseOrder::firstOrCreate(
            ['nomor_po' => 'GFM/PO/2026/902'],
            [
                'id_transaksi' => $tx->id_transaksi,
                'id_vendor' => $vendorTerpilih->id_vendor,
                'id_pengguna' => $admin->id_pengguna,
                'tanggal_po' => '2026-12-07',
                'status_po' => PurchaseOrder::STATUS_DITERBITKAN,
            ]
        );

        DetailPurchaseOrder::firstOrCreate(
            ['id_po' => $po2->id_po, 'id_detail_pengadaan' => $detail->id_detail_pengadaan],
            [
                'nama_barang' => $detail->nama_kebutuhan,
                'spesifikasi' => $detail->spesifikasi,
                'jumlah_pesan' => 4,
                'satuan' => $detail->satuan,
                'harga_beli' => '1200000.00',
            ]
        );
    }

    private function seedScenario2GoodsCompleted(
        User $admin,
        User $director,
        User $field,
        Klien $klien,
        Vendor $vendor
    ): void {
        $tx = TransaksiPengadaan::firstOrCreate(
            ['nomor_transaksi' => 'GFM/TRX/2026/902'],
            [
                'id_klien' => $klien->id_klien,
                'id_pengguna' => $admin->id_pengguna,
                'created_at' => '2026-12-02 10:00:00',
                'tanggal_transaksi' => '2026-12-02',
                'nama_proyek' => 'Pengadaan Komputer Operasional Gudang (Demo)',
                'jenis_pengadaan' => 'barang',
                'deskripsi' => 'Skenario demo barang selesai: kontrak valid, invoice lunas, PO diterima sesuai.',
                'persentase_markup' => '12.00',
                'skema_pembayaran' => 'lunas',
                'persentase_dp' => null,
                'tanggal_jatuh_tempo_dp' => null,
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-20',
                'status_transaksi' => 'berjalan',
                'total_harga_beli' => '25000000.00',
                'total_harga_jual' => '28000000.00',
            ]
        );

        $detail = DetailPengadaan::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi, 'nama_kebutuhan' => 'PC Workstation Operasional (Demo)'],
            [
                'posisi_tenaga_kerja' => null,
                'spesifikasi' => 'Core i5, RAM 16GB, SSD 512GB + Monitor 24"',
                'jumlah' => 5,
                'satuan' => 'unit',
                'harga_beli' => '5000000.00',
                'persentase_markup' => '12.00',
                'harga_jual' => '5600000.00',
            ]
        );

        PenawaranVendor::firstOrCreate(
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'id_vendor' => $vendor->id_vendor],
            [
                'tanggal_penawaran' => '2026-12-02',
                'harga_penawaran' => '5000000.00',
                'jumlah_ditawarkan' => 5,
                'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
            ]
        );

        $kontrak = Kontrak::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi],
            [
                'id_pengguna' => $director->id_pengguna,
                'nomor_kontrak' => 'GFM/KTR/DEMO/2026/902',
                'tanggal_pengajuan' => '2026-12-03',
                'tanggal_persetujuan' => '2026-12-03',
                'tanggal_validasi' => '2026-12-04',
                'status_kontrak' => 'valid',
                'file_kontrak' => $this->ensurePrivateDemoFile('kontrak/demo-kontrak-902.pdf'),
            ]
        );

        $invoice = Invoice::firstOrCreate(
            ['id_kontrak' => $kontrak->id_kontrak],
            [
                'nomor_invoice' => 'GFM/INV/2026/902',
                'tanggal_terbit' => '2026-12-04',
                'total_tagihan' => '28000000.00',
                'total_terbayar' => '28000000.00',
                'status_invoice' => 'lunas',
            ]
        );

        $pembayaran = Pembayaran::firstOrCreate(
            ['id_invoice' => $invoice->id_invoice, 'keterangan' => 'Pelunasan penuh (Demo 902)'],
            [
                'tanggal_pembayaran' => '2026-12-05',
                'jumlah_pembayaran' => '28000000.00',
                'metode_pembayaran' => 'transfer_bank',
                'file_bukti_pembayaran' => $this->ensurePrivateDemoFile('bukti-pembayaran/demo-bukti-902.pdf'),
            ]
        );

        Kuitansi::firstOrCreate(
            ['id_pembayaran' => $pembayaran->id_pembayaran],
            [
                'nomor_kuitansi' => 'GFM/KWT/2026/902',
                'tanggal_terbit' => '2026-12-05',
                'jumlah_pembayaran' => '28000000.00',
            ]
        );

        $po = PurchaseOrder::firstOrCreate(
            ['nomor_po' => 'GFM/PO/2026/903'],
            [
                'id_transaksi' => $tx->id_transaksi,
                'id_vendor' => $vendor->id_vendor,
                'id_pengguna' => $admin->id_pengguna,
                'tanggal_po' => '2026-12-05',
                'status_po' => PurchaseOrder::STATUS_DITERIMA,
            ]
        );

        $detailPo = DetailPurchaseOrder::firstOrCreate(
            ['id_po' => $po->id_po, 'id_detail_pengadaan' => $detail->id_detail_pengadaan],
            [
                'nama_barang' => $detail->nama_kebutuhan,
                'spesifikasi' => $detail->spesifikasi,
                'jumlah_pesan' => 5,
                'satuan' => $detail->satuan,
                'harga_beli' => '5000000.00',
            ]
        );

        $penerimaan = PenerimaanBarang::firstOrCreate(
            ['id_po' => $po->id_po],
            [
                'id_pengguna' => $field->id_pengguna,
                'nomor_surat_jalan' => 'SJ-DEMO-902',
                'tanggal_terima' => '2026-12-06',
                'status_penerimaan' => PenerimaanBarang::STATUS_SESUAI,
                'catatan_pemeriksaan' => 'Seluruh 5 unit diterima lengkap dan berfungsi baik (Demo).',
            ]
        );

        DetailPenerimaan::firstOrCreate(
            ['id_penerimaan' => $penerimaan->id_penerimaan, 'id_detail_po' => $detailPo->id_detail_po],
            [
                'jumlah_diterima' => 5,
                'kondisi_barang' => 'Baik dan lengkap',
                'hasil_pemeriksaan' => DetailPenerimaan::HASIL_SESUAI,
            ]
        );
    }

    private function seedScenario3ServicePksAndPlacement(
        User $admin,
        User $director,
        Klien $klien,
        TenagaKerja $workerAktif,
        TenagaKerja $workerMenunggu
    ): void {
        $tx = TransaksiPengadaan::firstOrCreate(
            ['nomor_transaksi' => 'GFM/TRX/2026/903'],
            [
                'id_klien' => $klien->id_klien,
                'id_pengguna' => $admin->id_pengguna,
                'created_at' => '2026-12-03 11:00:00',
                'tanggal_transaksi' => '2026-12-03',
                'nama_proyek' => 'Layanan IT Support Proyek Regional (Demo)',
                'jenis_pengadaan' => 'jasa',
                'deskripsi' => 'Skenario demo jasa: kontrak valid, invoice belum dibayar, 1 PKS ditandatangani + penempatan berlangsung, 1 PKS menunggu TTD.',
                'persentase_markup' => '10.00',
                'skema_pembayaran' => 'dp_lunas',
                'persentase_dp' => '40.00',
                'tanggal_jatuh_tempo_dp' => '2026-12-15',
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-30',
                'status_transaksi' => 'berjalan',
                'total_harga_beli' => '8000000.00',
                'total_harga_jual' => '8800000.00',
            ]
        );

        DetailPengadaan::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi, 'nama_kebutuhan' => 'Tenaga IT Support Regional (Demo)'],
            [
                'posisi_tenaga_kerja' => 'IT Support Engineer',
                'spesifikasi' => 'Dukungan operasional harian onsite',
                'jumlah' => 2,
                'satuan' => 'orang',
                'harga_beli' => '4000000.00',
                'persentase_markup' => '10.00',
                'harga_jual' => '4400000.00',
            ]
        );

        $kontrak = Kontrak::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi],
            [
                'id_pengguna' => $director->id_pengguna,
                'nomor_kontrak' => 'GFM/KTR/DEMO/2026/903',
                'tanggal_pengajuan' => '2026-12-04',
                'tanggal_persetujuan' => '2026-12-04',
                'tanggal_validasi' => '2026-12-05',
                'status_kontrak' => 'valid',
                'file_kontrak' => $this->ensurePrivateDemoFile('kontrak/demo-kontrak-903.pdf'),
            ]
        );

        Invoice::firstOrCreate(
            ['id_kontrak' => $kontrak->id_kontrak],
            [
                'nomor_invoice' => 'GFM/INV/2026/903',
                'tanggal_terbit' => '2026-12-05',
                'total_tagihan' => '8800000.00',
                'total_terbayar' => '0.00',
                'status_invoice' => 'belum_dibayar',
            ]
        );

        $pksSigned = Pks::firstOrCreate(
            ['nomor_pks' => 'GFM/PKS/2026/901'],
            [
                'id_transaksi' => $tx->id_transaksi,
                'id_tenaga_kerja' => $workerAktif->id_tenaga_kerja,
                'tanggal_pembuatan' => '2026-12-05',
                'tanggal_penandatanganan' => '2026-12-06',
                'status_pks' => Pks::STATUS_DITANDATANGANI,
                'file_pks' => $this->ensurePrivateDemoFile('pks/demo-pks-901.pdf'),
            ]
        );

        PenempatanSdm::firstOrCreate(
            ['id_pks' => $pksSigned->id_pks],
            [
                'posisi_pekerjaan' => 'IT Support Engineer',
                'lokasi_proyek' => 'Kantor Cabang Sragen (Demo)',
                'tanggal_mulai' => '2026-12-07',
                'tanggal_selesai' => null,
                'status_penempatan' => PenempatanSdm::STATUS_BERLANGSUNG,
            ]
        );

        Pks::firstOrCreate(
            ['nomor_pks' => 'GFM/PKS/2026/902'],
            [
                'id_transaksi' => $tx->id_transaksi,
                'id_tenaga_kerja' => $workerMenunggu->id_tenaga_kerja,
                'tanggal_pembuatan' => '2026-12-07',
                'tanggal_penandatanganan' => null,
                'status_pks' => Pks::STATUS_MENUNGGU_TANDA_TANGAN,
                'file_pks' => null,
            ]
        );
    }

    private function seedScenario4GoodsPendingApproval(User $admin, Klien $klien, Vendor $vendor): void
    {
        $tx = TransaksiPengadaan::firstOrCreate(
            ['nomor_transaksi' => 'GFM/TRX/2026/904'],
            [
                'id_klien' => $klien->id_klien,
                'id_pengguna' => $admin->id_pengguna,
                'created_at' => '2026-12-05 13:00:00',
                'tanggal_transaksi' => '2026-12-05',
                'nama_proyek' => 'Pengadaan Perangkat Keamanan Gedung (Demo)',
                'jenis_pengadaan' => 'barang',
                'deskripsi' => 'Skenario demo barang: kontrak diajukan menunggu persetujuan Direktur.',
                'persentase_markup' => '10.00',
                'skema_pembayaran' => 'lunas',
                'persentase_dp' => null,
                'tanggal_jatuh_tempo_dp' => null,
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-29',
                'status_transaksi' => 'berjalan',
                'total_harga_beli' => '6000000.00',
                'total_harga_jual' => '6600000.00',
            ]
        );

        $detail = DetailPengadaan::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi, 'nama_kebutuhan' => 'Kamera CCTV IP 4MP (Demo)'],
            [
                'posisi_tenaga_kerja' => null,
                'spesifikasi' => 'Outdoor PoE IP67 Night Vision',
                'jumlah' => 8,
                'satuan' => 'unit',
                'harga_beli' => '750000.00',
                'persentase_markup' => '10.00',
                'harga_jual' => '825000.00',
            ]
        );

        PenawaranVendor::firstOrCreate(
            ['id_detail_pengadaan' => $detail->id_detail_pengadaan, 'id_vendor' => $vendor->id_vendor],
            [
                'tanggal_penawaran' => '2026-12-05',
                'harga_penawaran' => '750000.00',
                'jumlah_ditawarkan' => 8,
                'status_pemilihan' => PenawaranVendor::STATUS_DIPILIH,
            ]
        );

        Kontrak::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi],
            [
                'id_pengguna' => null,
                'nomor_kontrak' => 'GFM/KTR/DEMO/2026/904',
                'tanggal_pengajuan' => '2026-12-06',
                'tanggal_persetujuan' => null,
                'tanggal_validasi' => null,
                'status_kontrak' => 'diajukan',
                'file_kontrak' => null,
            ]
        );
    }

    private function seedScenario5ServiceRejectedContract(User $admin, User $director, Klien $klien): void
    {
        $tx = TransaksiPengadaan::firstOrCreate(
            ['nomor_transaksi' => 'GFM/TRX/2026/905'],
            [
                'id_klien' => $klien->id_klien,
                'id_pengguna' => $admin->id_pengguna,
                'created_at' => '2026-12-06 14:00:00',
                'tanggal_transaksi' => '2026-12-06',
                'nama_proyek' => 'Layanan Tenaga Administrasi Arsip (Demo)',
                'jenis_pengadaan' => 'jasa',
                'deskripsi' => 'Skenario demo jasa: kontrak ditolak Direktur, menunggu revisi Staf Administrasi.',
                'persentase_markup' => '10.00',
                'skema_pembayaran' => 'lunas',
                'persentase_dp' => null,
                'tanggal_jatuh_tempo_dp' => null,
                'tanggal_jatuh_tempo_pelunasan' => '2026-12-31',
                'status_transaksi' => 'draft',
                'total_harga_beli' => '3500000.00',
                'total_harga_jual' => '3850000.00',
            ]
        );

        DetailPengadaan::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi, 'nama_kebutuhan' => 'Tenaga Pengelola Arsip (Demo)'],
            [
                'posisi_tenaga_kerja' => 'Staf Administrasi Arsip',
                'spesifikasi' => 'Digitalisasi dan penataan dokumen proyek',
                'jumlah' => 1,
                'satuan' => 'orang',
                'harga_beli' => '3500000.00',
                'persentase_markup' => '10.00',
                'harga_jual' => '3850000.00',
            ]
        );

        Kontrak::firstOrCreate(
            ['id_transaksi' => $tx->id_transaksi],
            [
                'id_pengguna' => $director->id_pengguna,
                'nomor_kontrak' => 'GFM/KTR/DEMO/2026/905',
                'tanggal_pengajuan' => '2026-12-06',
                'tanggal_persetujuan' => null,
                'tanggal_validasi' => null,
                'status_kontrak' => 'ditolak',
                'file_kontrak' => null,
                'catatan_penolakan' => 'Mohon tinjau ulang jadwal pelunasan dan markup sebelum pengajuan ulang (Demo).',
            ]
        );
    }
}
