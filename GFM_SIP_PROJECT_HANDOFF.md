# GFM-SIP Project Handoff Document

**Versi Dokumen:** 1.3  
**Tanggal Pembuatan:** 6 Desember 2026 (Diperbarui: 7 Desember 2026)  
**Status Dokumen:** Living Baseline Handoff (Pasca Penyelesaian Phase 7, Phase 8, Phase 9, & Phase 10)  
**Repository Root:** `c:\Users\user\Documents\TUGAS UTY\ISCP\GFM-SIP`  

> Dokumen ini berfungsi sebagai rujukan operasional utama bagi developer atau AI assistant berikutnya agar dapat melanjutkan pengembangan **GFM-SIP** tanpa bergantung pada riwayat percakapan sebelumnya. Pembaruan dokumen hanya boleh dilakukan secara eksplisit setelah suatu kelompok pekerjaan selesai dan disetujui pemilik proyek.

---

## 1. Project Identity and Mission

- **Nama Sistem:** GFM SIP - Sistem Informasi Pengadaan Barang dan Jasa
- **Studi Kasus / Organisasi:** PT Golden Fortune Makmur, Sragen
- **Jenis Produk:** Sistem Informasi Internal Berbasis Web
- **Metode Pengembangan:** Waterfall
- **Misi Proyek:** Membangun aplikasi internal terintegrasi untuk mengelola seluruh siklus pengadaan barang dan jasa perusahaan secara konsisten, terstruktur, dan dapat diaudit, mulai dari pencatatan transaksi pengadaan, detail kebutuhan, penawaran dan pemilihan vendor, perhitungan harga jual dan margin di backend, persetujuan kontrak oleh Direktur, penerbitan invoice dan pencatatan pembayaran beserta bukti privat dan kuitansi, penerbitan Purchase Order dan pemeriksaan penerimaan barang, hingga pengelolaan PKS serta penempatan tenaga kerja pada pengadaan jasa.

---

## 2. Project Objectives and Scope

### 2.1 Tujuan Utama (`docs/PRD.md` v1.3 Bagian 2.2)

1. Mengintegrasikan proses pengadaan barang dan jasa ke dalam satu sistem web internal.
2. Mempermudah pengelolaan master data klien, vendor barang, dan tenaga kerja.
3. Mempermudah pencatatan kebutuhan pengadaan dan perbandingan penawaran vendor.
4. Mendukung pemilihan satu vendor terpilih sebagai dasar harga beli, perhitungan harga jual, dan margin.
5. Mengelola siklus kontrak dan persetujuan atau penolakan Direktur beserta revisi yang terkendali.
6. Mengelola invoice, pencatatan pembayaran bertahap maupun lunas, bukti pembayaran privat, dan receipt (kuitansi).
7. Mengelola penerbitan Purchase Order (PO) dan pencatatan penerimaan barang satu kali (tanpa parsial).
8. Memfasilitasi pencatatan ketidaksesuaian barang beserta tindak lanjutnya.
9. Mengelola Perjanjian Kerja Sama (PKS) dan penempatan tenaga kerja pada pengadaan jasa.
10. Menyediakan visibilitas status pengadaan dan informasi finansial secara ketat sesuai role pengguna.

### 2.2 Ruang Lingkup (`docs/PRD.md` v1.3 Bagian 3)

**Termasuk dalam Ruang Lingkup (In-Scope):**
- Autentikasi pengguna dan pembatasan hak akses berbasis role.
- Dashboard relevan untuk Admin, Direktur, dan Staf Penerima Lapangan.
- Pengelolaan master data: Klien, Vendor barang, Tenaga Kerja, Pengguna sistem.
- Pengelolaan transaksi pengadaan (Barang dan Jasa), penomoran otomatis, skema pembayaran, dan jadwal jatuh tempo.
- Pencatatan detail kebutuhan (termasuk `posisi_tenaga_kerja` wajib pada pengadaan jasa) serta penawaran dan seleksi vendor untuk barang.
- Perhitungan backend harga beli, markup per detail (default 10%), harga jual per unit, total transaksi, dan margin.
- Pengelolaan kontrak, pengajuan, persetujuan/penolakan Direktur, revisi tanpa kembali ke Draft, penguncian sumber data, dan validasi dokumen bertanda tangan klien.
- Pengelolaan invoice (100% nilai kontrak, membaca jadwal dari transaksi), pencatatan pembayaran beserta bukti pembayaran wajib dan privat, dan receipt (kuitansi).
- Penerbitan PO (setelah kontrak `valid`, tanpa syarat pembayaran klien), penerimaan & pemeriksaan barang satu kali, ketidaksesuaian, dan tindak lanjut.
- Pengelolaan PKS dan penempatan SDM untuk pengadaan jasa.

**Di Luar Ruang Lingkup (Out-of-Scope):**
- Pengadaan kebutuhan internal perusahaan dan pelaksanaan pekerjaan konstruksi.
- Sistem penggajian (payroll) tenaga kerja.
- Integrasi payment gateway atau sistem perbankan otomatis.
- Notifikasi otomatis via WhatsApp, email, atau SMS.
- Portal login khusus untuk Klien, Vendor, maupun Tenaga Kerja.
- Pembatalan kontrak yang sudah berstatus `valid` melalui sistem.
- Pengelolaan logistik retur barang secara fisik secara menyeluruh.
- Pengelolaan biaya operasional perusahaan dan laporan keuangan perusahaan secara menyeluruh.
- Persetujuan PO oleh Direktur.

---

## 3. Technology Stack and Development Environment

Berdasarkan inspeksi langsung repository (`composer.json`, `package.json`, `phpunit.xml`, `config/app.php`, dan output CLI):

| Komponen | Versi / Konfigurasi Aktual |
|---|---|
| **Backend Framework** | Laravel Framework `12.74.0` (`laravel/framework: ^12.0`) |
| **Bahasa Pemrograman** | PHP `8.4.7` |
| **Database Produksi / Utama** | MySQL `8.4.3` (lingkungan Laragon; zona waktu aplikasi default `Asia/Jakarta`) |
| **Database Pengujian Unit/Feature** | SQLite `:memory:` (`phpunit.xml`) |
| **Frontend Templating & Interaktivitas** | Blade + Alpine.js (`alpinejs: ^3.17.5`) |
| **CSS & Asset Bundler** | Tailwind CSS v4 (`@tailwindcss/vite: ^4.0.0`, `tailwindcss: ^4.0.0`) + Vite (`vite: ^6.0.11`, `laravel-vite-plugin: ^1.2.0`) |
| **Tipografi Lokal** | Plus Jakarta Sans (`@fontsource/plus-jakarta-sans: ^5.3.0`) |
| **Testing & Code Style** | PHPUnit `^11.5.3`, Laravel Pint (`^1.13`), Mockery (`^1.6`) |
| **Lingkungan Lokal** | Windows (PowerShell 5.1) + Laragon (catatan: gunakan `npm.cmd` pada PowerShell jika skrip `npm.ps1` diblokir ExecutionPolicy) |

---

## 4. Authoritative Documents and Sources of Truth

Developer dan AI assistant wajib mematuhi hierarki dokumen berikut:

### 4.1 Sumber Kebenaran Otoritatif
1. **`docs/PRD.md`** - Versi `1.3` (6 Desember 2026): sumber kebenaran utama kebutuhan bisnis, role, alur proses, FR-01 s.d. FR-18, BR-01 s.d. BR-35, status sistem, NFR-01 s.d. NFR-06, dan acceptance criteria.
2. **`reference.md`** - Versi `1.1` (6 Desember 2026): referensi utama rancangan ERD (19 entitas), tipe data, PK/FK, constraint unik, aturan bisnis turunan ERD, dan spesifikasi nullability.
3. **`AGENTS.md`** - Pedoman kerja agen, batasan keamanan/backend, aturan lingkup, proses verifikasi, dan konfigurasi integrasi Antislop.
4. **`docs/UI_GUIDELINES.md`** - Pedoman desain antarmuka, komponen Blade, tabel, formulir, warna, dan konsistensi UX.
5. **Skill Antislop** (`.agents/skills/antislop/SKILL.md` dan 4 sub-skill: `antislop-code`, `antislop-human`, `antislop-layoutmobile`, `antislop-ui`) - Aturan mutu UI, aksesibilitas, responsivitas mobile, dan kebersihan komentar kode.

### 4.2 Dokumen Pendukung Desain & Daftar Tunda
- `docs/DESIGN_IMPROVEMENT_PROPOSAL.md` (v2.2) dan `docs/DESIGN_CHANGELOG.md` (v2.2): catatan rinci usulan dan keputusan perbaikan teknis Kelompok 1 & 2.
- `docs/PENDING_TASKS.md` (v1.1, 5 Desember 2026): mencatat secara resmi bahwa perancangan & implementasi PDF Invoice (`INV-PDF-01..04`, `IMP-PDF-02`) dan PDF Kuitansi (`KWT-PDF-01..04`, `IMP-PDF-03`) serta pemasangan Dompdf (`IMP-PDF-01`) **ditunda** dan belum dikerjakan.
- `docs/REFERENCES.md` dan `docs/DESIGN_BRIEF.md`: konteks visual shell dan referensi.

### 4.3 Dokumen Stale (Jangan Dijadikan Sumber Keputusan Bila Bertentangan)
- **`docs/IMPLEMENTATION_PLAN.md`**: dokumen rencana fase awal sebelum revisi PRD v1.3 dan keputusan PT-01 s.d. PT-11.
- **`docs/PHASE_6_SPECIFICATION.md`** (v1.3, 5 Desember 2026): secara eksplisit masih mengacu ke `docs/PRD.md` v1.2 dan `reference.md` v1.0 serta aturan lama jatuh tempo invoice 48 jam yang sudah dicabut oleh PRD v1.3.
- **`docs/ERD_ALIGNMENT_AUDIT.md`**: masih mencerminkan rekomendasi penambahan `vendor.jenis_vendor` yang telah dibatalkan oleh keputusan final PRD v1.3 BR-35.

---

## 5. User Roles and Access Control

Terdapat tepat **3 role internal** pada enum `App\Enums\UserRole` dan tabel `pengguna`:

| Role Kanonis (`pengguna.role`) | Label UI | Hak Akses Utama | Pembatasan Kritis |
|---|---|---|---|
| `admin` | Staf Administrasi | Akses penuh operasional administrasi: master data (Klien, Vendor, Tenaga Kerja, Pengguna), transaksi pengadaan, detail, penawaran vendor, perhitungan harga/margin, pembuatan & pengajuan/pengajuan ulang kontrak, unggah dokumen kontrak bertanda tangan, penerbitan invoice, pencatatan pembayaran & bukti pembayaran, daftar/detail kuitansi, penerbitan & pemantauan Purchase Order (termasuk informasi finansial), pemantauan penerimaan barang, pengelolaan tindak lanjut & penyelesaian ketidaksesuaian, serta pengelolaan penuh PKS (termasuk unggah/unduh dokumen bertanda tangan privat) dan Penempatan SDM. | Tidak boleh menyetujui atau menolak kontrak (`403`). Tidak boleh mencatat penerimaan barang di lapangan (`403`). Tidak boleh mengakses route khusus `direktur` atau `lapangan`. Tidak boleh menghapus transaksi pengadaan bernomor (`423`), PO, penerimaan, ketidaksesuaian, tindak lanjut, PKS non-draft/berpenempatan, maupun penempatan SDM. Tidak boleh mengubah status tenaga kerja dari `ditempatkan` saat ada penempatan `berlangsung`. |
| `direktur` | Direktur | Dashboard direktur, tinjau transaksi dan detail pengadaan, tinjau kontrak yang pernah/sedang diajukan (beserta jadwal pembayaran dan dokumen kontrak privat), menyetujui atau menolak kontrak dengan alasan wajib, serta akses baca-saja terhadap Invoice, Kuitansi, Purchase Order, Penerimaan Barang, Ketidaksesuaian, riwayat Tindak Lanjut, PKS (termasuk unduh dokumen bertanda tangan privat), dan Penempatan SDM. | **Read-only pada modul keuangan, PO, penerimaan barang, ketidaksesuaian, tindak lanjut, PKS, dan penempatan SDM**: dilarang menerbitkan invoice/PO/PKS, mencatat pembayaran/penerimaan/penempatan, mengubah status, mengunggah dokumen PKS, atau menghapus data (`403`). Tidak boleh melihat kontrak `draft` (`404`). Tidak melakukan approval PO. |
| `penerima_lapangan` | Staf Penerima Lapangan | Akses area lapangan (`/lapangan`), daftar & detail Purchase Order operasional, pencatatan penerimaan barang satu kali per PO (`diterbitkan`) beserta ketidaksesuaian, serta pemantauan riwayat penerimaan & status tindak lanjut secara baca-saja. | **Dilarang keras** mengakses harga beli, subtotal PO, total nilai PO, harga jual, persentase markup, margin, keuntungan perusahaan, modul kontrak, seluruh modul keuangan, maupun seluruh modul PKS dan Penempatan SDM (`403` pada seluruh endpoint termasuk unduh dokumen privat, dan tidak tampil pada navigasi). Isolasi finansial ditegakkan pada SQL projection, model/relasi, respons JSON, dan HTML/DOM. Tidak boleh mengelola tindak lanjut atau menutup ketidaksesuaian (`403`). |

**Aturan Tambahan Akses:**
- Klien, Vendor, dan Tenaga Kerja **bukan akun pengguna** dan tidak memiliki login aplikasi.
- Otorisasi wajib ditegakkan pada backend (middleware `role:...` dan FormRequest `authorize()`), tidak boleh hanya mengandalkan penyembunyian tombol UI.

---

## 6. Approved Business and Technical Decisions

Ringkasan seluruh keputusan bisnis dan teknis yang sudah final berdasarkan `docs/PRD.md` v1.3, `reference.md` v1.1, dan keputusan Kelompok 1:

1. **Penomoran Transaksi Otomatis (`B1`, `PT-04`, `D-03`):**
   - Format `GFM/TRX/{TAHUN}/{NOMOR_URUT}`, dibuat oleh backend dan tidak dapat diubah Admin.
   - Tahun diambil dari `transaksi_pengadaan.created_at` pada zona waktu `Asia/Jakarta`.
   - Nomor urut di-reset per tahun, memakai padding minimal 3 digit (`001`), dan berlanjut alami tanpa pemotongan atau reset setelah `999` (`1000`, `1001`, dst.).
   - Mekanisme concurrency menggunakan MySQL advisory lock pada level tahun + pemeriksaan urutan terakhir + unique index + retry loop (tanpa tabel counter terpisah).
2. **`created_at` Transaksi (`B3`, `D-01`):**
   - Kolom `transaksi_pengadaan.created_at` bertipe `DATETIME NOT NULL`, diisi backend saat pembuatan (`Asia/Jakarta`), immutable (`LogicException` bila diubah), tanpa kolom `updated_at`.
3. **Skema Pembayaran & Jadwal Jatuh Tempo (`B3`, `PT-01`, `PT-03`, `PT-11`, `BR-33`):**
   - Dua skema: `lunas` dan `dp_lunas`; label UI resmi diseragamkan menjadi **`DP + Lunas`** (termasuk opsi formulir, tampilan ringkasan, dan pesan validasi FormRequest).
   - `skema_pembayaran` (`VARCHAR(20) NOT NULL`) dan `tanggal_jatuh_tempo_pelunasan` (`DATE NOT NULL`) wajib untuk kedua skema.
   - Pada `lunas`: `persentase_dp` dan `tanggal_jatuh_tempo_dp` wajib `NULL`.
   - Pada `dp_lunas`: `persentase_dp` (`0 < nilai < 100`, maks 2 desimal, default bisnis `30.00%`) dan `tanggal_jatuh_tempo_dp` wajib terisi, dan tanggal jatuh tempo DP harus lebih awal daripada tanggal jatuh tempo pelunasan.
   - Pembulatan DP menggunakan half-up ke rupiah terdekat melalui `App\Support\PaymentSchedule` (DP dan sisa pelunasan merupakan nilai turunan, tidak disimpan sebagai kolom di DB).
4. **Larangan Penghapusan Transaksi Bernomor (`C3`):**
   - Transaksi pengadaan bernomor adalah catatan operasional permanen dan tidak boleh dihapus meskipun masih `draft` atau belum memiliki relasi.
   - Route `DELETE` dipertahankan untuk menolak permintaan Admin secara eksplisit dengan HTTP `423 Locked`, dilengkapi guard model `deleting()` yang melempar `LogicException`.
5. **Revisi Kontrak Tanpa Kembali ke Draft (`PT-08`, `BR-12`):**
   - Saat kontrak ditolak Direktur, `status_kontrak` tetap `ditolak` selama Admin memperbaiki transaksi pengadaan, detail kebutuhan, penawaran vendor, atau jadwal pembayaran yang menjadi dasarnya.
   - Admin mengajukan ulang langsung dari status `ditolak` -> `diajukan` melalui endpoint pengajuan yang sama (`administrasi.kontrak.ajukan`). Mekanisme lama pengembalian ke Draft (`revisi`) telah dihapus.
   - `nomor_kontrak` (yang diterbitkan saat Draft dibuat) dan `catatan_penolakan` sebelumnya tetap dipertahankan saat pengajuan ulang. `tanggal_pengajuan` hanya diperbarui ketika pengajuan ulang berhasil dan seluruh proses dibungkus transaksi database dengan rollback penuh bila validasi gagal.
6. **Penguncian Data Kontrak & Nilai Kontrak (`PT-09`, `PT-10`, `BR-32`):**
   - Seluruh data transaksi pengadaan yang memengaruhi kontrak dapat diubah ketika belum berkontrak, saat `draft`, atau saat `ditolak`.
   - Status `diajukan`, `disetujui`, `valid`, dan `dibatalkan` mengunci mutasi sumber di backend (`423 Locked`). Penguncian ditentukan oleh `status_kontrak`, bukan oleh keberadaan `tanggal_persetujuan` atau `tanggal_validasi`.
   - Urutan penguncian baris transaksi DB seragam (`transaksi_pengadaan` -> `kontrak` -> detail -> penawaran) untuk mencegah deadlock.
   - Nilai kontrak dan invoice (`total_tagihan`) bersumber langsung dari `transaksi_pengadaan.total_harga_jual` (100% nilai jual transaksi; DP tidak mengurangi nilai invoice). Kontrak tidak menyimpan salinan kolom nilai maupun kolom jadwal tersendiri.
7. **Proteksi Mass Assignment (`C1`) dan Race Condition Pengajuan Kontrak (`B2`):**
   - Field sensitif/backend-generated (seperti `nomor_transaksi`, status, atau total terhitung) tidak boleh dapat ditimpa lewat request payload pengguna. Pengajuan kontrak dan mutasi terkait menerapkan `lockForUpdate()`.
8. **Keputusan Kelompok 2 yang Sudah Disetujui di PRD v1.3 / `reference.md` v1.1 (Belum Diimplementasikan):**
   - **Vendor tanpa `jenis_vendor` (`PT-07`, `BR-35`, `D-05`):** seluruh vendor digunakan untuk pengadaan barang; kolom `vendor.jenis_vendor` beserta filter/validasinya akan dihapus melalui migration baru.
   - **Invoice tanpa `tanggal_jatuh_tempo` sendiri (`PT-02`, `BR-16`, `D-05`):** aturan `+48 jam` dicabut; kolom `invoice.tanggal_jatuh_tempo` akan dihapus melalui migration baru dan jadwal dibaca dari `transaksi_pengadaan`.
   - **Bukti Pembayaran Wajib & Privat (`PT-05`, `PT-06`, `D-02`, `D-04`, `BR-34`):** kolom `pembayaran.file_bukti_pembayaran` (`VARCHAR(255) NULL` hanya untuk kompatibilitas record lama) akan ditambahkan; pencatatan pembayaran baru wajib melampirkan 1 berkas (PDF/JPG/PNG, maks 5 MB), disimpan privat terikat per record pembayaran, terpisah dari `kuitansi.file_kuitansi`, dan penggantian file hanya boleh menghapus file lama setelah file baru tersimpan dan transaksi DB commit.
   - **Tombol Unduh Kuitansi Nonaktif (`FR-13`, `D-06`):** tombol unduh pada detail kuitansi ditampilkan dalam kondisi nonaktif dengan keterangan bahwa fitur unduh PDF belum tersedia (tanpa route palsu).
   - **Navigasi Cepat Klien & Vendor (`DESIGN_IMPROVEMENT_PROPOSAL` §5.9):** tautan navigasi cepat dan empty state untuk menambah Klien pada form transaksi dan menambah Vendor pada form penawaran vendor.
9. **Keputusan PO & SDM:**
   - PO hanya untuk pengadaan barang, diterbitkan setelah kontrak `valid` tanpa syarat pembayaran klien, tanpa approval Direktur (`BR-20`, `BR-23`).
   - Penerimaan barang dicatat satu kali per PO (tidak mendukung parsial, `BR-24`).
   - `detail_pengadaan.posisi_tenaga_kerja` wajib (maks 100 karakter) untuk pengadaan jasa dan `NULL` untuk barang (`FR-05`).
   - Satu tenaga kerja hanya boleh memiliki satu penempatan SDM berstatus `berlangsung` pada waktu yang sama (`BR-31`).
10. **Keputusan & Batasan Implementasi Phase 7 (Purchase Order, Kelompok 7A-7D):**
    - Satu PO hanya untuk satu vendor pada transaksi jenis `barang` dengan kontrak `valid`; identitas vendor, nama barang, spesifikasi, satuan, dan `harga_beli` diambil sepenuhnya dari backend (`PenawaranVendor` berstatus `dipilih`), bukan input tepercaya dari client.
    - Sisa kuantitas pemesanan dihitung di backend terhadap seluruh PO sebelumnya dengan `DB::transaction` dan `lockForUpdate()`.
    - `PurchaseOrder` dan `DetailPurchaseOrder` bersifat immutable setelah terbit (guard model melempar `LogicException` untuk penghapusan maupun perubahan atribut inti; hanya transisi status `diterbitkan -> diterima` yang diizinkan saat penerimaan selesai).
    - Otorisasi ditegakkan melalui `PurchaseOrderPolicy` dan `PurchaseOrderReadService` (proyeksi SQL operasional tanpa kolom finansial untuk `penerima_lapangan`; `direktur` read-only dengan data finansial).
11. **Keputusan Bisnis Phase 8 yang Disetujui (`A-01` s.d. `A-05`, Kelompok 8A-8D):**
    - **`A-01` (Dokumentasi Penerimaan / Upload):** Tidak ada fitur unggah file dokumentasi penerimaan pada Phase 8 (selaras dengan `reference.md` v1.1 yang tidak memiliki kolom file pada `penerimaan_barang` maupun `detail_penerimaan`).
    - **`A-02` (Penerimaan Non-Parsial & Validasi Ketidaksesuaian):** Penerimaan hanya untuk PO berstatus `diterbitkan` yang belum memiliki penerimaan, dikunci dengan `lockForUpdate()`, dan wajib mencakup seluruh detail PO dalam satu transaksi atomik. Batas jumlah: `0 <= jumlah_diterima <= jumlah_pesan`; jika `jumlah_diterima < jumlah_pesan`, wajib minimal 1 ketidaksesuaian jenis `kurang_jumlah`; jika `hasil_pemeriksaan = tidak_sesuai`, wajib minimal 1 ketidaksesuaian; satu detail penerimaan mendukung banyak ketidaksesuaian dengan `1 <= jumlah_bermasalah <= jumlah_pesan`; `nomor_surat_jalan` bersifat non-unik (maks 50 karakter); setelah penerimaan tersimpan, `status_po` berubah menjadi `diterima`.
    - **`A-03` (Immutability Penerimaan, Detail, & Ketidaksesuaian):** `PenerimaanBarang` dan `DetailPenerimaan` sepenuhnya immutable (update dan delete ditolak oleh guard model `LogicException`). `Ketidaksesuaian` mengunci seluruh atribut inti secara permanen dan tidak dapat dihapus; hanya kolom `status` yang dapat berubah melalui proses tindak lanjut Admin.
    - **`A-04` (Alur Tindak Lanjut & Penyelesaian Ketidaksesuaian):** Hanya `admin` yang dapat membuat dan mengelola tindak lanjut. Satu ketidaksesuaian dapat memiliki beberapa tindak lanjut. Status tindak lanjut hanya bergerak satu arah `dalam_proses -> selesai` (tidak dapat dikembalikan, dan catatan `selesai` tidak dapat diubah atau dihapus). Pembuatan tindak lanjut mengubah status ketidaksesuaian menjadi `dalam_proses`. Menyelesaikan satu tindak lanjut **tidak** otomatis menyelesaikan ketidaksesuaian; ketidaksesuaian hanya dapat menjadi `selesai` melalui tindakan eksplisit Admin setelah memiliki minimal 1 tindak lanjut dan seluruh tindak lanjut berstatus `selesai`. Setelah ketidaksesuaian `selesai`, penambahan tindak lanjut baru ditolak.
    - **`A-05` (Otorisasi Role & Isolasi Data Finansial):** Hanya `penerima_lapangan` yang dapat mencatat penerimaan dan ketidaksesuaian; hanya `admin` yang dapat mengelola tindak lanjut dan menutup ketidaksesuaian; `direktur` bersifat read-only terhadap penerimaan, ketidaksesuaian, dan tindak lanjut (dengan visibilitas finansial); `penerima_lapangan` tidak boleh menerima kolom/nilai finansial apa pun (`harga_beli`, `subtotal`, `total_nilai`, `harga_jual`, `persentase_markup`, `margin`) melalui SQL projection, relasi, JSON, maupun HTML/DOM.
12. **Keputusan Bisnis Phase 9 yang Disetujui (`D-901` s.d. `D-907`, Kelompok 9A-9D):**
    - **`D-901` (Prasyarat Kontrak PKS):** PKS hanya dapat dibuat untuk transaksi berjenis `jasa` yang kontraknya berstatus `valid`.
    - **`D-902` (Penomoran PKS Otomatis):** Nomor PKS dibuat otomatis oleh backend dalam format `GFM/PKS/{YEAR}/{SEQUENCE}` (padding minimal 3 digit, reset per tahun, advisory lock MySQL per DB/tahun + retry collision); input nomor dari client diabaikan.
    - **`D-903` (Siklus Hidup & Dokumen PKS Privat):** Transisi satu arah `draft -> menunggu_tanda_tangan -> ditandatangani`. Hanya `draft` tanpa penempatan yang boleh diubah atau dihapus; `menunggu_tanda_tangan` tidak dapat diubah/dihapus. Unggah dokumen bertanda tangan menerima PDF/JPG/PNG (maks 5 MB) pada disk privat `local` (`pks/`), otomatis mengubah status menjadi `ditandatangani` dan mencatat `tanggal_penandatanganan` (`Asia/Jakarta`), dengan pembersihan file baru otomatis bila transaksi DB gagal/rollback. PKS `ditandatangani` bersifat permanen (tanpa penggantian file atau penghapusan). Path mentah `file_pks` tidak pernah diekspos pada JSON maupun HTML; unduh hanya melalui route privat `pks.dokumen`.
    - **`D-904` (Prasyarat Penempatan SDM):** Penempatan SDM (`1:1` per PKS) hanya dapat dibuat untuk PKS berstatus `ditandatangani` dengan status awal wajib `direncanakan`.
    - **`D-905` (Kelayakan & Sinkronisasi Tenaga Kerja):** Tenaga kerja berstatus `tidak_aktif` ditolak untuk PKS maupun penempatan baru. Transisi penempatan satu arah: `direncanakan -> berlangsung -> selesai`. Saat penempatan menjadi `berlangsung`, `tenaga_kerja.status` disinkronkan ke `ditempatkan` dan `lockForUpdate()` pada baris tenaga kerja memastikan maksimal satu penempatan `berlangsung` lintas seluruh PKS/transaksi. Saat `selesai`, `tanggal_selesai` dicatat (`Asia/Jakarta`) dan status tenaga kerja kembali ke `tersedia` hanya bila tidak ada penempatan `berlangsung` lain serta tenaga kerja tidak berstatus `tidak_aktif`. Perubahan manual status tenaga kerja menjauh dari `ditempatkan` pada `TenagaKerjaController::update` ditolak selama penempatan `berlangsung` aktif.
    - **`D-906` (Batas Kuota & Keunikan Tenaga Kerja per Transaksi):** Satu tenaga kerja maksimal memiliki satu PKS per transaksi `jasa`, dan total PKS pada suatu transaksi tidak boleh melebihi jumlah `detail_pengadaan.jumlah` pada transaksi tersebut; ditegakkan secara atomik dengan `lockForUpdate()` pada baris `transaksi_pengadaan`.
    - **`D-907` (Otorisasi Role Phase 9):** `admin` memiliki pengelolaan penuh PKS & Penempatan SDM (kecuali generic update/delete penempatan); `direktur` bersifat read-only terhadap daftar/detail PKS, unduh dokumen privat `pks.dokumen`, dan daftar/detail Penempatan SDM tanpa kontrol mutasi; `penerima_lapangan` menerima `403` pada seluruh endpoint PKS dan Penempatan SDM (termasuk unduh dokumen privat).
13. **Keputusan Bisnis & Teknis Phase 10 yang Disetujui (`D-1001` s.d. `D-1004`, Kelompok 10A-10B):**
    - **`D-1001` (Ruang Lingkup Phase 10):** Phase 10 berfokus pada implementasi `FR-02` (dashboard per role) dan konsistensi UI/UX tanpa menambah modul ekspor/laporan CSV atau PDF baru (PDF Invoice/Kuitansi tetap terpisah di `docs/PENDING_TASKS.md`).
    - **`D-1002` (Ringkasan Finansial Dashboard):** Kartu ringkasan finansial berbasis kolom persistensi (`nilai_kontrak_valid`, `total_tagihan_invoice`, `total_terbayar_invoice`, `sisa_piutang_invoice`) ditampilkan hanya untuk Admin dan Direktur; dilarang keras pada dashboard Staf Penerima Lapangan.
    - **`D-1003` (Widget Tenaga Kerja & Batas Daftar):** Dashboard Admin dan Direktur menyertakan ringkasan PKS dan Penempatan SDM; seluruh daftar kerja/terbaru dibatasi maksimal 5 baris per bagian dengan tautan menuju halaman daftar penuh masing-masing modul.
    - **`D-1004` (Tanpa Library Chart Tambahan):** Dashboard menggunakan kartu KPI dan tabel terstruktur berbasis Blade/Tailwind CSS yang dirender di server (mengikuti `ENERGY 1 / RHYTHM 2 / MOTION 1`), tanpa ketergantungan library chart JS tambahan dan tanpa data/grafik palsu.

---

## 7. Database and ERD Overview

### 7.1 Daftar 19 Entitas (`reference.md` v1.1)

| No | Entitas / Tabel | Model Laravel | Peran Utama |
|---:|---|---|---|
| 1 | `pengguna` | `App\Models\User` | Akun pengguna internal (`admin`, `direktur`, `penerima_lapangan`) |
| 2 | `klien` | `App\Models\Klien` | Master data klien |
| 3 | `vendor` | `App\Models\Vendor` | Master data vendor barang |
| 4 | `tenaga_kerja` | `App\Models\TenagaKerja` | Master data tenaga kerja (pengadaan jasa) |
| 5 | `transaksi_pengadaan` | `App\Models\TransaksiPengadaan` | Induk transaksi pengadaan, nomor otomatis, skema & jadwal pembayaran |
| 6 | `detail_pengadaan` | `App\Models\DetailPengadaan` | Rincian kebutuhan barang/jasa, harga beli, markup, harga jual |
| 7 | `penawaran_vendor` | `App\Models\PenawaranVendor` | Penawaran harga vendor per detail barang (`dipilih` / `tidak_dipilih`) |
| 8 | `kontrak` | `App\Models\Kontrak` | Kontrak per transaksi (`1:1`), persetujuan Direktur, dokumen validasi |
| 9 | `invoice` | `App\Models\Invoice` | Tagihan 100% nilai kontrak (`1:1` per kontrak) |
| 10 | `pembayaran` | `App\Models\Pembayaran` | Pencatatan pembayaran aktual (`1:N` per invoice) |
| 11 | `kuitansi` | `App\Models\Kuitansi` | Receipt sistem (`1:1` per pembayaran) |
| 12 | `purchase_order` | `App\Models\PurchaseOrder` | PO ke satu vendor (`1:N` dari transaksi & vendor) |
| 13 | `detail_purchase_order` | `App\Models\DetailPurchaseOrder` | Rincian barang dipesan per PO |
| 14 | `penerimaan_barang` | `App\Models\PenerimaanBarang` | Catatan penerimaan satu kali per PO (`1:1`) |
| 15 | `detail_penerimaan` | `App\Models\DetailPenerimaan` | Pemeriksaan per detail PO (`1:1`) |
| 16 | `ketidaksesuaian` | `App\Models\Ketidaksesuaian` | Catatan masalah penerimaan barang |
| 17 | `tindak_lanjut` | `App\Models\TindakLanjut` | Tindak lanjut ketidaksesuaian oleh Admin |
| 18 | `pks` | `App\Models\Pks` | Perjanjian Kerja Sama per tenaga kerja pada transaksi jasa |
| 19 | `penempatan_sdm` | `App\Models\PenempatanSdm` | Penempatan kerja berbasis PKS (`1:1` per PKS) |

### 7.2 Kondisi Skema Aktual di Disk vs Target `reference.md` v1.1

Di folder `database/migrations/` saat ini terdapat **28 file migrasi** (19 tabel utama + migrasi users/sessions + unique constraints + `posisi_tenaga_kerja` + migrasi B3 `2026_12_06_000001_add_payment_schedule_and_created_at_to_transaksi_pengadaan_table.php`).

**Selisih skema yang masih menunggu implementasi Kelompok 2 (lewat migrasi baru, bukan mengubah migrasi lama):**
1. `vendor.jenis_vendor` masih ada pada `2026_11_30_192500_create_vendor_table.php` -> target dihapus.
2. `invoice.tanggal_jatuh_tempo` masih ada pada `2026_11_30_210400_create_invoice_table.php` -> target dihapus.
3. `pembayaran.file_bukti_pembayaran` belum ada pada `2026_11_30_210600_create_pembayaran_table.php` -> target ditambah sebagai `VARCHAR(255) NULL`.

**Peringatan Baseline MySQL:**
Berdasarkan riwayat pemeriksaan database pada sesi sebelumnya, database utama `gfm_sip` tercatat belum menjalankan migrasi ke-28 (`2026_12_06_000001`), sedangkan database uji `gfm_sip_rebuild_test_20261205` telah di-rebuild bersih dengan 28 migrasi untuk validasi B1/B3. Jangan mengubah keduanya tanpa izin eksplisit pemilik proyek.

---

## 8. Current Implementation Status

### 8.1 Inventaris Aktual Repository (Terverifikasi Read-Only Sekarang)

- **Controllers (15 file):**
  - Auth: `AuthenticatedSessionController`
  - Administrasi: `KlienController`, `VendorController`, `TenagaKerjaController`, `PenggunaController`, `TransaksiPengadaanController`, `DetailPengadaanController`, `PenawaranVendorController`, `KontrakController`
  - Direktur: `KontrakController`
  - Keuangan: `InvoiceController`, `InvoiceIssuanceController`, `PembayaranController`, `KuitansiController`
  - Base: `Controller`
- **Services (5 file):** `TransactionNumberGenerator`, `DocumentNumberGenerator`, `InvoiceIssuanceService`, `PaymentService`, `PaymentTokenService`.
- **Models (19 file):** mencakup seluruh 19 entitas domain pada `reference.md` (`User` memetakan tabel `pengguna`).
- **Views:** autentikasi, application shell (`app-layout`, `sidebar`, `header`, `role-area`), master data (`klien`, `vendor`, `tenaga-kerja`, `pengguna`), `transaksi-pengadaan`, `detail-pengadaan`, `penawaran-vendor`, `administrasi/kontrak`, `direktur/kontrak`, serta `keuangan` (`invoice`, `pembayaran`, `kuitansi`).
- **Tests:** `36` file Feature test dan `2` file Unit test.
  - Modul **PO, Penerimaan Barang, Detail Penerimaan, Ketidaksesuaian, Tindak Lanjut, PKS, dan Penempatan SDM** baru memiliki migrasi, model, dan test level tabel/relasi dasar (`ProcurementCoreTest`, `PurchaseOrderTest`, `PenerimaanBarangTest`, `DetailPenerimaanTest`, `KetidaksesuaianTest`, `TindakLanjutTest`, `PksTest`, `PenempatanSdmTest`); controller, request, dan view UI-nya **belum dibuat**.
  - Halaman beranda per role (`administrasi.index`, `direktur.index`, `lapangan.index`) masih menampilkan `resources/views/role-area.blade.php` placeholder shell ("Konten Dashboard Belum Diimplementasikan").

### 8.2 Status Kelompok 1 (Berdasarkan Laporan Final Cleanup Terakhir)

Kelompok 1 telah diselesaikan, diaudit, dan dibersihkan melalui rangkaian tugas berikut (berdasarkan laporan **Final Cleanup Kelompok 1** sebelum handoff ini dibuat):
- **B1:** Penomoran transaksi `GFM/TRX/{TAHUN}/{NOMOR_URUT}` beserta proteksi concurrency.
- **B2:** Proteksi race condition saat pembuatan/pengajuan kontrak.
- **B3:** Skema pembayaran (`lunas` / `dp_lunas`), jadwal jatuh tempo pada `transaksi_pengadaan`, serta `created_at` otomatis `Asia/Jakarta` dan `NOT NULL`.
- **C1:** Proteksi mass assignment pada input transaksi, kontrak, penawaran, invoice, dan pembayaran.
- **C3:** Proteksi penghapusan transaksi bernomor (`abort(423)` pada controller dan guard model `deleting()`).
- **PT-08:** Revisi transaksi saat kontrak `ditolak` tanpa kembali ke `draft`, pengajuan ulang langsung `ditolak` -> `diajukan`, `catatan_penolakan` dan `nomor_kontrak` terjaga, rollback atomik, penghapusan route/method lama `revisi`, serta penguncian 8 endpoint sumber.
- **PT-10:** Nilai kontrak & invoice bersumber dari `transaksi_pengadaan` dan ringkasan jadwal pembayaran tampil bersama pada `<x-kontrak-summary>` untuk Admin & Direktur melalui `PaymentSchedule::forTransaction()`.
- **Final Cleanup:** Penyeragaman 6 pesan validasi FormRequest menjadi `DP + Lunas` (bersama label detail & form transaksi), penghindaran pemanggilan domain helper ganda via `paymentScheduleResolved`, penghindaran duplikasi catatan penolakan & label historis `Catatan penolakan sebelumnya`, peringatan tanggal DP konsisten termasuk saat total Rp0, dan penguatan snapshot assertion non-mutasi sebelum/sesudah HTTP `423` pada 8 endpoint mutasi.

**Bukti hasil pengujian yang dilaporkan pada Final Cleanup Kelompok 1:**
- Targeted tests (`KontrakWorkflowTest`, `TransaksiPaymentScheduleTest`, `TransaksiPengadaanTest`): **75 passed, 579 assertions**.
- Full PHPUnit test suite (`php artisan test`, SQLite in-memory): **359 passed, 2.358 assertions, 0 failures, 0 errors**.
- Scan sisa label `DP lalu lunas` di `app/`, `resources/views/`, dan `tests/`: **0 hasil** (`NONE FOUND`).
- Pengujian MySQL 8.4.3 terpisah untuk B1/B2/B3 pernah dilakukan sebelum Kelompok 1 selesai pada `gfm_sip_rebuild_test_20261205`.
- Pada laporan Final Cleanup: tidak ada MySQL, migration, seeder, konfigurasi, atau dokumentasi lain yang diubah; jumlah entri `git status --short` tercatat 134 sebelum pembuatan dokumen handoff ini.

> Catatan pembeda: Verifikasi langsung pada sesi pembuatan handoff ini mengonfirmasi struktur direktori aktual, branch `main` (`be00550`), keberadaan seluruh controller/service/model/view/migration/test yang tercantum di Bagian 8.1, serta kondisi `git status --short` tepat **134** sebelum penambahan `GFM_SIP_PROJECT_HANDOFF.md`. Rangkaian test `359 passed / 2.358 assertions` berasal dari laporan Final Cleanup yang baru saja dijalankan tepat sebelum tugas dokumentasi ini (tidak dijalankan ulang saat membuat file markdown ini).

### 8.3 Pekerjaan Berikutnya: Kelompok 2 (Sudah Diaudit Read-Only, Belum Dimulai)

Berdasarkan audit kesiapan Group 2 sebelumnya, cakupan pekerjaan berikutnya meliputi:
1. Penghapusan `vendor.jenis_vendor` di model, factory, request, controller, view, 12 file test terkait, serta migration baru.
2. Penghapusan `invoice.tanggal_jatuh_tempo` (`+48 jam`) di model, `InvoiceIssuanceService`, 4 view (kontrak & invoice), 3 file test, serta migration baru agar jatuh tempo dibaca dari transaksi.
3. Implementasi bukti pembayaran wajib (`pembayaran.file_bukti_pembayaran` via migration baru, upload privat PDF/JPG/PNG maks 5 MB, unduh berotorisasi `admin,direktur`, unggah ulang aman per record pembayaran, serta keterangan untuk record lama `NULL`).
4. Penambahan tombol unduh kuitansi nonaktif dengan keterangan pada halaman detail kuitansi.
5. Quick links dan empty state menuju Klien (pada form transaksi) dan Vendor (pada form penawaran vendor), serta klarifikasi apakah juga ditampilkan di beranda `/administrasi`.

### 8.4 Status Phase 7 (Kelompok 7A-7D) dan Phase 8 (Kelompok 8A-8D)

Seluruh implementasi **Phase 7 (Purchase Order)** dan **Phase 8 (Penerimaan Barang, Ketidaksesuaian, dan Tindak Lanjut)** telah diselesaikan dan diverifikasi pada lapisan backend, otorisasi/isolasi data, serta antarmuka Blade per role tanpa mengubah migrasi maupun database MySQL:

- **Phase 7 (Purchase Order, Kelompok 7A-7D, Selesai):**
  - **7A (Backend & Business Logic):** `PurchaseOrderNumberGenerator`, `PurchaseOrderService`, `StorePurchaseOrderRequest`, `Administrasi\PurchaseOrderController`, guard immutability pada `PurchaseOrder` & `DetailPurchaseOrder` (`PurchaseOrderBackendTest`: 14 passed, 116 assertions; audit: PASS).
  - **7B (Authorization & Data Isolation):** `PurchaseOrderPolicy` (terdaftar di `AppServiceProvider`), `PurchaseOrderReadService` (proyeksi operasional bebas finansial untuk `penerima_lapangan`), `Procurement\PurchaseOrderReadController` (`PurchaseOrderAuthorizationTest`: 6 passed, 115 assertions; audit: PASS).
  - **7C (UI Admin PO):** `administrasi/purchase-order/{index,create,show}.blade.php`, menu sidebar Admin, tombol `Buat Purchase Order` pada detail transaksi barang berkontrak `valid` (`PurchaseOrderAdminUiTest`: 4 passed, 53 assertions; audit: `LAYAK MENUTUP 7C`).
  - **7D (UI Direktur & Penerima Lapangan PO):** `direktur/purchase-order/{index,show}.blade.php` (read-only dengan finansial), `lapangan/purchase-order/{index,show}.blade.php` (read-only operasional tanpa data finansial), menu sidebar Direktur & Lapangan (`PurchaseOrderRoleUiTest`: 3 passed, 143 assertions; audit: `LAYAK MENUTUP 7D`).

- **Phase 8 (Penerimaan Barang, Ketidaksesuaian, & Tindak Lanjut, Kelompok 8A-8D, Selesai):**
  - **8A (Backend Receiving + Discrepancies):** `GoodsReceivingService`, `GoodsReceivingConcurrencyException`, `StorePenerimaanBarangRequest`, `Lapangan\PenerimaanBarangController`, guard immutability pada `PenerimaanBarang`, `DetailPenerimaan`, dan `Ketidaksesuaian` (`GoodsReceivingBackendTest`: 9 passed, 84 assertions; audit terarah: `LAYAK MENUTUP 8A`).
  - **8B (Backend Follow-up, Authorization, & Data Isolation):** `PenerimaanBarangPolicy`, `TindakLanjutPolicy`, `DiscrepancyFollowUpService`, `GoodsReceivingReadService`, `StoreTindakLanjutRequest`, `UpdateTindakLanjutStatusRequest`, `Administrasi\TindakLanjutController`, `Receiving\PenerimaanBarangReadController`, guard one-way status & immutability pada `TindakLanjut` (`GoodsReceivingAuthorizationTest`: 5 passed, 184 assertions).
  - **8C (UI Staf Penerima Lapangan):** `lapangan/penerimaan/{index,create,show}.blade.php`, tombol `Catat Penerimaan` pada detail PO lapangan (hanya saat `diterbitkan`) / `Lihat Penerimaan` saat sudah diterima, menu sidebar `Penerimaan Barang` khusus `penerima_lapangan`, isolasi finansial HTML/SQL (`GoodsReceivingLapanganUiTest`: 2 passed, 108 assertions).
  - **8D (UI Admin & Direktur):** `administrasi/penerimaan/{index,show}.blade.php`, `administrasi/ketidaksesuaian/{index,show}.blade.php`, `direktur/penerimaan/{index,show}.blade.php`, `direktur/ketidaksesuaian/{index,show}.blade.php`, menu sidebar `Penerimaan Barang` dan `Ketidaksesuaian` untuk Admin & Direktur, alur multi-tindak lanjut, transisi satu arah `dalam_proses -> selesai`, penyelesaian eksplisit ketidaksesuaian oleh Admin, serta mode baca-saja ketat untuk Direktur (`DiscrepancyFollowUpUiTest`: 2 passed, 111 assertions).

- **Ringkasan Verifikasi Akhir Pasca-8D & Keterbatasan Pengujian:**
  - **Regression Suite Terarah Pasca-8D** (`DiscrepancyFollowUpUiTest`, `GoodsReceivingLapanganUiTest`, `GoodsReceivingAuthorizationTest`, `GoodsReceivingBackendTest`, `PurchaseOrderRoleUiTest`, `PurchaseOrderAdminUiTest`, `FinanceAuthorizationTest`): **30 passed, 0 failed (759 assertions)** pada SQLite `:memory:`.
  - **Build Aset Produksi Vite (`npm.cmd run build`):** `EXIT=0` (`vite v6.4.6`, 1.25s; `app-72-2g_7P.css` 81.00 kB, `app-CTpZwmd8.js` 115.14 kB).
  - **Keterbatasan Pengujian yang Diketahui:**
    1. Seluruh verifikasi otomatis Phase 7 dan Phase 8 dijalankan pada **SQLite `:memory:`** sesuai `phpunit.xml`; pengujian concurrency 2-proses langsung terhadap **MySQL 8.4.3** belum dijalankan khusus untuk skenario PO maupun Penerimaan/Tindak Lanjut.
    2. Pengujian pasca-8D menjalankan suite regresi terarah (30 test / 759 assertions), bukan keseluruhan full PHPUnit suite lintas semua modul proyek (full suite terakhir tercatat pada penutupan Phase 6 / Kelompok 3C).
    3. Pengujian visual lintas perangkat pada browser riil belum dijalankan; verifikasi UI dilakukan melalui Feature test HTML/DOM dan kompilasi Vite/Tailwind v4.
    4. Kedua database MySQL (`gfm_sip` dan `gfm_sip_rebuild_test_20261205`) tidak dimodifikasi selama Phase 7 dan Phase 8.

### 8.5 Status Phase 9 (Kelompok 9A-9D: PKS & Penempatan SDM)

Seluruh implementasi **Phase 9 (Pengadaan Jasa: PKS dan Penempatan SDM)** telah diselesaikan dan diverifikasi pada Kelompok 9A-9D tanpa menambah migrasi baru maupun memodifikasi database MySQL:

- **9A (Backend PKS & Penempatan SDM):** Guard domain & konstanta status pada `TenagaKerja`, `Pks`, dan `PenempatanSdm`; `PksConcurrencyException`, `PksNumberGenerator` (`GFM/PKS/{YEAR}/{SEQUENCE}` dengan advisory lock), `PksService` (prasyarat kontrak `valid`, kuota & keunikan pekerja `D-906` dengan `lockForUpdate()`, unggah dokumen privat `local` disk dengan pembersihan rollback), `PenempatanSdmService` (lock baris pekerja, satu penempatan `berlangsung`, sinkronisasi status pekerja `D-905`), proteksi `TenagaKerjaController::update`, serta 5 FormRequest `App\Http\Requests\Workforce\*`.
  - **Hasil Test 9A:** `PksBackendTest` + `PenempatanSdmBackendTest`: **7 passed / 63 assertions**; regresi gabungan (`PksBackendTest`, `PenempatanSdmBackendTest`, `DetailPengadaanJasaTest`, `MasterDataTenagaKerjaTest`, `PksTest`, `PenempatanSdmTest`): **40 passed / 233 assertions**. Audit read-only terarah 9A: **PASS / SAFE TO CLOSE**.
- **9B (Authorization & Read Layer):** `PksPolicy`, `PenempatanSdmPolicy` (terdaftar di `AppServiceProvider`), `PksReadService` & `PenempatanSdmReadService` (eager loading terarah, tanpa ekspos path `file_pks`), `Workforce\PksReadController` (termasuk unduh privat `pks.dokumen` dengan `404` aman), `Workforce\PenempatanSdmReadController`, `Administrasi\PksController`, `Administrasi\PenempatanSdmController`, dan 13 named routes pada `routes/web.php`.
  - **Hasil Test 9B:** `ServiceWorkforceAuthorizationTest`: **3 passed / 117 assertions**; regresi gabungan: **28 passed / 257 assertions**. Audit keamanan read-only terarah 9B: **PASS / SAFE TO CLOSE**.
- **9C (Admin UI):** `administrasi/pks/{index,create,edit,show}.blade.php`, `administrasi/penempatan-sdm/{index,create,show}.blade.php`, menu sidebar `PKS` & `Penempatan SDM` untuk Admin, tombol `Buat PKS` pada detail transaksi jasa berkontrak `valid`, form HTML & umpan balik validasi dengan tetap menjaga respons JSON 9B.
  - **Hasil Test 9C:** `ServiceWorkforceAdminUiTest`: **2 passed / 87 assertions**; regresi gabungan: **45 passed / 437 assertions**; Vite `npm.cmd run build` lulus (`EXIT=0`).
- **9D (Director Read-Only UI):** `direktur/pks/{index,show}.blade.php`, `direktur/penempatan-sdm/{index,show}.blade.php`, gating read-only `$isDirector` (tanpa form/tautan mutasi Admin, tautan transaksi menuju `direktur.transaksi-pengadaan.show`, unduh aman `pks.dokumen` tanpa ekspos path `file_pks`), dan menu sidebar `PKS` & `Penempatan SDM` untuk Direktur.
  - **Hasil Test 9D:** `ServiceWorkforceRoleUiTest`: **2 passed / 76 assertions**; regresi gabungan workforce (`ServiceWorkforceRoleUiTest`, `ServiceWorkforceAdminUiTest`, `ServiceWorkforceAuthorizationTest`, `PksBackendTest`, `PenempatanSdmBackendTest`, `PksTest`, `PenempatanSdmTest`, `MasterDataTenagaKerjaTest`, `DetailPengadaanJasaTest`): **47 passed / 510 assertions**; Vite `npm.cmd run build` lulus (`EXIT=0`).
- **Keterbatasan Pengujian Phase 9 yang Diketahui:**
  1. Seluruh pengujian otomatis dijalankan pada lingkungan **SQLite `:memory:`** dengan `Storage::fake('local')`.
  2. Verifikasi concurrency multi-proses nyata terhadap **MySQL 8.4.3** (untuk advisory lock `GET_LOCK` dan `lockForUpdate()` lintas proses) belum dijalankan.
  3. Inspeksi visual pada browser riil lintas perangkat belum dijalankan.

### 8.6 Status Phase 10 (Kelompok 10A-10B: Dashboard per Role `FR-02`)

Seluruh implementasi **Phase 10 (Role-Specific Dashboards)** telah diselesaikan dan diverifikasi pada Kelompok 10A-10B tanpa perubahan skema/migrasi maupun database MySQL:

- **10A (Dashboard Aggregation Services & Controller Wiring):** `AdminDashboardService`, `DirectorDashboardService`, `FieldDashboardService`, dan `DashboardController` menggantikan 3 closure inline pada `routes/web.php` dengan mempertahankan nama route (`administrasi.index`, `direktur.index`, `lapangan.index`) dan middleware role. Seluruh agregasi menggunakan query SQL (`COUNT`/`SUM`), proyeksi kolom eksplisit, eager loading, dan batas maksimal 5 baris per daftar.
  - **Hasil Test 10A:** `DashboardBackendTest`: **2 passed / 80 assertions**; regresi gabungan (`DashboardBackendTest`, `RoleAuthorizationTest`, `ServiceWorkforceRoleUiTest`, `GoodsReceivingLapanganUiTest`, `PurchaseOrderRoleUiTest`): **13 passed / 425 assertions**.
- **10B (Role-Specific Dashboard UI):** `administrasi/dashboard.blade.php`, `direktur/dashboard.blade.php`, dan `lapangan/dashboard.blade.php` menggantikan placeholder `resources/views/role-area.blade.php` (yang telah dipensiunkan setelah dipastikan tidak lagi direferensikan). Seluruh tampilan merender data langsung dari payload 10A tanpa query di Blade.
  - **Batasan Role Kritis:** Dashboard Direktur mengecualikan seluruh kontrak `draft`, membatasi antrean persetujuan ke `diajukan`, dan bersifat read-only tanpa tautan/form mutasi Admin (`/administrasi/`). Dashboard Staf Penerima Lapangan hanya memuat data operasional (PO siap terima, penerimaan terbaru, ketidaksesuaian & progres tindak lanjut) tanpa nilai/istilah finansial, kontrak, maupun PKS/Penempatan SDM.
  - **Hasil Test 10B:** `DashboardUiTest`: **2 passed / 60 assertions**; regresi gabungan (`DashboardUiTest`, `DashboardBackendTest`, `RoleAuthorizationTest`, `ServiceWorkforceRoleUiTest`, `GoodsReceivingLapanganUiTest`, `PurchaseOrderRoleUiTest`): **15 passed / 485 assertions**; Vite `npm.cmd run build` lulus (`EXIT=0`).
- **Keterbatasan Pengujian Phase 10 yang Diketahui:**
  1. Seluruh pengujian otomatis dijalankan pada **SQLite `:memory:`**.
  2. Inspeksi visual pada browser riil lintas perangkat belum dijalankan.
  3. Verifikasi concurrency multi-proses nyata pada **MySQL 8.4.3** (untuk modul transaksional terkait) masih tersisa untuk Tahap 11.

---

## 9. Master Development Roadmap

Pembagian 11 tahap berikut merupakan kerangka roadmap proyek yang diselaraskan dengan `docs/PRD.md` v1.3 dan kondisi implementasi aktual.

| Tahap | Ruang Lingkup Ringkas | Status Saat Ini |
|---:|---|---|
| **1** | Persiapan proyek, requirement, desain, lingkungan pengembangan | **Ditutup** (catatan minor sinkronisasi dokumen stale) |
| **2** | Database, migration, model, relasi, autentikasi | **Sedang Dikerjakan** (menunggu penyesuaian skema Group 2 & baseline `gfm_sip`) |
| **3** | Application shell, role, UI foundation, master data | **Sedang Dikerjakan** (terdampak penghapusan `jenis_vendor` di Group 2) |
| **4** | Transaksi pengadaan, detail kebutuhan, penawaran vendor | **Sedang Dikerjakan** (terdampak penawaran tanpa `jenis_vendor` & quick links Group 2) |
| **5** | Kontrak, persetujuan Direktur, revisi, validasi | **Terverifikasi** (alur inti PT-08/PT-10 selesai; catatan `Perlu Klarifikasi` untuk aksi pembatalan kontrak `BR-15`) |
| **6** | Invoice, pembayaran, bukti pembayaran, kuitansi | **Sedang Dikerjakan** (bagian dasar selesai, fitur Group 2 & PDF tertunda belum selesai) |
| **7** | Purchase Order dan detail PO | **Selesai / Terverifikasi** (Kelompok 7A-7D selesai & diaudit) |
| **8** | Penerimaan barang, pemeriksaan, ketidaksesuaian, tindak lanjut | **Selesai / Terverifikasi** (Kelompok 8A-8D selesai berdasarkan keputusan A-01 s.d. A-05) |
| **9** | PKS dan penempatan SDM | **Selesai / Terverifikasi** (Kelompok 9A-9D selesai berdasarkan keputusan D-901 s.d. D-907) |
| **10** | Dashboard, laporan, dan penyempurnaan UI/UX | **Selesai / Terverifikasi** (Kelompok 10A-10B selesai berdasarkan keputusan D-1001 s.d. D-1004; tanpa modul ekspor/laporan baru) |
| **11** | Integrasi end-to-end, pengujian regresi, UAT, keamanan, deployment | **Perlu Klarifikasi** (menunggu definisi UAT & target server deployment) |

### Rincian per Tahap Roadmap

#### Tahap 1: Persiapan Proyek, Requirement, Desain, dan Lingkungan Pengembangan
- **Tujuan:** Menyiapkan repository Laravel 12, standar arsitektur, pedoman UI, ERD, dan kebutuhan bisnis.
- **Requirement PRD terkait:** Seluruh konteks §1-3, §12-15 PRD v1.3.
- **Modul & Dependensi:** Environment PHP/MySQL/Node/Vite, `AGENTS.md`, `docs/PRD.md`, `reference.md`, `docs/UI_GUIDELINES.md`, Antislop.
- **Implementasi yang Tersedia:** Environment aktif (`PHP 8.4.7`, `Laravel 12.74.0`, `Vite`, `Tailwind v4`), PRD v1.3, `reference.md` v1.1, pedoman agen & UI lengkap.
- **Pekerjaan Tersisa:** Dokumen historis (`docs/IMPLEMENTATION_PLAN.md`, `docs/PHASE_6_SPECIFICATION.md`, `docs/ERD_ALIGNMENT_AUDIT.md`) berstatus stale dan perlu diperhatikan agar tidak menimpa aturan PRD v1.3.
- **Status:** `Ditutup`
- **Kriteria Penyelesaian:** Lingkungan lokal berjalan, dokumen acuan utama (`PRD` v1.3 dan `reference.md` v1.1) terbit dan disepakati.
- **Bukti Verifikasi:** File konfigurasi & dokumen acuan terverifikasi di repository; `php artisan` dan `npm.cmd run build` berjalan.

#### Tahap 2: Database, Migration, Model, Relasi, Autentikasi
- **Tujuan:** Membangun skema 19 tabel, model Eloquent, relasi, constraint FK/UNIQUE, serta login/logout & RBAC dasar.
- **Requirement PRD terkait:** `FR-01`, `BR-01`, `BR-02`, Data Requirements §9 PRD v1.3, ERD `reference.md` v1.1.
- **Modul & Dependensi:** 28 file migrasi, 19 model, `AuthenticatedSessionController`, `EnsureUserHasRole`, `UserRole`.
- **Implementasi yang Tersedia:** Seluruh 19 model dan skema dasar tersedia; autentikasi & middleware role aktif; B3 (`created_at` & kolom skema transaksi) sudah selesai.
- **Pekerjaan Tersisa:** 3 perubahan skema Kelompok 2 melalui migrasi baru (`drop vendor.jenis_vendor`, `drop invoice.tanggal_jatuh_tempo`, `add pembayaran.file_bukti_pembayaran`) serta sinkronisasi migrasi database utama `gfm_sip`.
- **Status:** `Sedang Dikerjakan`
- **Kriteria Penyelesaian:** Seluruh 19 entitas sesuai `reference.md` v1.1, constraint terverifikasi di SQLite & MySQL, dan `FR-01` lulus penuh.
- **Bukti Verifikasi:** `AuthTest`, `RoleAuthorizationTest`, `PenggunaMigrationTest`, `SchemaAlignmentTest`, `DatabaseIntegrationTest`, dan verifikasi MySQL B1/B3 di `gfm_sip_rebuild_test_20261205`.

#### Tahap 3: Application Shell, Role, UI Foundation, Master Data
- **Tujuan:** Menyediakan layout shell aplikasi, komponen UI bersama, serta CRUD master data Klien, Vendor, Tenaga Kerja, dan Pengguna.
- **Requirement PRD terkait:** `FR-01`, `FR-03`, `BR-01`, `BR-02`, `BR-35`, `NFR-03`, `NFR-06`.
- **Modul & Dependensi:** Tahap 2; `KlienController`, `VendorController`, `TenagaKerjaController`, `PenggunaController`, komponen `app-layout`, `sidebar`, `card`, `button`, `form-field`, `status-badge`, `empty-state`.
- **Implementasi yang Tersedia:** Shell UI lengkap, CRUD + otorisasi penuh untuk Klien, Vendor, Tenaga Kerja, dan Pengguna (beserta toggle status & reset password).
- **Pekerjaan Tersisa:** Menghapus kolom/filter/validasi/UI `jenis_vendor` pada modul Vendor serta menambahkan quick links Klien & Vendor (Kelompok 2).
- **Status:** `Sedang Dikerjakan`
- **Kriteria Penyelesaian:** Seluruh CRUD master data sesuai PRD v1.3 (`BR-35` tanpa `jenis_vendor`) dan tampilan responsif sesuai UI Guidelines.
- **Bukti Verifikasi:** `MasterDataKlienTest`, `MasterDataVendorTest`, `MasterDataTenagaKerjaTest`, `MasterDataPenggunaTest`, `MasterDataTest`, `RoleAuthorizationTest`.

#### Tahap 4: Transaksi Pengadaan, Detail Kebutuhan, Penawaran Vendor
- **Tujuan:** Pengelolaan transaksi barang & jasa, penomoran otomatis, skema & jadwal pembayaran, detail kebutuhan, perbandingan & pemilihan penawaran vendor, serta perhitungan backend harga jual & margin.
- **Requirement PRD terkait:** `FR-04`, `FR-05`, `FR-06`, `FR-07`, `FR-08`, `BR-03` s.d. `BR-09`, `BR-32`, `BR-33`, `BR-35`.
- **Modul & Dependensi:** Tahap 3; `TransaksiPengadaanController`, `DetailPengadaanController`, `PenawaranVendorController`, `TransactionNumberGenerator`, `PaymentSchedule`.
- **Implementasi yang Tersedia:** Penomoran `GFM/TRX/{TAHUN}/{NOMOR_URUT}` dengan advisory lock & retry, skema `lunas` & `dp_lunas` (`DP + Lunas`), `posisi_tenaga_kerja`, proteksi hapus `423`, penguncian sumber berdasarkan status kontrak, perhitungan backend & locking 8 endpoint teruji.
- **Pekerjaan Tersisa:** Menghapus filter/validasi `jenis_vendor` pada penawaran vendor serta menambah quick link & empty state Vendor/Klien pada form (Kelompok 2).
- **Status:** `Sedang Dikerjakan`
- **Kriteria Penyelesaian:** Semua vendor dapat dipakai untuk penawaran barang tanpa `jenis_vendor`, seluruh validasi & penguncian lulus, dan quick links form tersedia.
- **Bukti Verifikasi:** `TransaksiPengadaanTest`, `TransaksiPaymentScheduleTest`, `DetailPengadaanTest`, `DetailPengadaanJasaTest`, `PenawaranVendorManagementTest`, `PenawaranVendorTest`.

#### Tahap 5: Kontrak, Persetujuan Direktur, Revisi, Validasi
- **Tujuan:** Pembuatan draft kontrak, pengajuan ke Direktur, persetujuan/penolakan beserta alasan, revisi transaksi saat `ditolak` lalu pengajuan ulang langsung, penguncian sumber, dan validasi kontrak dengan unggah dokumen bertanda tangan privat.
- **Requirement PRD terkait:** `FR-09`, `FR-10`, `BR-10` s.d. `BR-15`, `BR-32`.
- **Modul & Dependensi:** Tahap 4; `Administrasi\KontrakController`, `Direktur\KontrakController`, `UploadKontrakRequest`, `SetujuiKontrakRequest`, `TolakKontrakRequest`, `<x-kontrak-summary>`, `<x-kontrak-status>`.
- **Implementasi yang Tersedia:** Seluruh siklus `draft`, `ditolak`, `diajukan`, `disetujui`, `valid` selesai dan lulus audit Kelompok 1 (termasuk jadwal pembayaran pada ringkasan kontrak bersama, penguncian 8 endpoint, dan penyimpanan dokumen privat).
- **Pekerjaan Tersisa:** Tidak ada pekerjaan tersisa dalam Kelompok 1/2 untuk alur utama. **Catatan `Perlu Klarifikasi`:** `BR-15` dan §8.1 PRD menyebut status `dibatalkan` ("Kontrak yang telah berstatus Valid tidak dapat dibatalkan melalui sistem"), dan kode saat ini mendukung penguncian status `dibatalkan` di model/controller/UI, tetapi belum ada route/aksi UI khusus bagi Admin/Direktur untuk melakukan transisi pembatalan kontrak sebelum `valid`. Perlu klarifikasi pemilik proyek apakah tombol pembatalan kontrak sebelum `valid` diperlukan atau cukup sebagai status pasif.
- **Status:** `Terverifikasi` *(untuk cakupan alur kontrak Kelompok 1; aspek aksi UI pembatalan `BR-15` berstatus `Perlu Klarifikasi`)*
- **Kriteria Penyelesaian:** Pengajuan, keputusan Direktur, revisi langsung `ditolak -> diajukan`, validasi dokumen privat, jadwal pembayaran kontrak, dan konfirmasi ruang lingkup `dibatalkan` selesai.
- **Bukti Verifikasi:** `KontrakWorkflowTest`, `KontrakAuthorizationTest`, `KontrakUiTest`, `KontrakValidationTest`, `KontrakTest`, dan Audit Independen Final Kelompok 1.

#### Tahap 6: Invoice, Pembayaran, Bukti Pembayaran, Kuitansi
- **Tujuan:** Penerbitan invoice 100% nilai kontrak tanpa jatuh tempo terpisah, pencatatan pembayaran bertahap/lunas dengan idempotency token dan bukti pembayaran wajib privat, pembaruan status invoice, dan penerbitan receipt (kuitansi) otomatis.
- **Requirement PRD terkait:** `FR-11`, `FR-12`, `FR-13`, `BR-16` s.d. `BR-19`, `BR-34`.
- **Modul & Dependensi:** Tahap 5 (kontrak `valid`); `InvoiceController`, `InvoiceIssuanceController`, `PembayaranController`, `KuitansiController`, `InvoiceIssuanceService`, `PaymentService`, `PaymentTokenService`, `DocumentNumberGenerator`.
- **Implementasi yang Tersedia:** Penerbitan invoice `1:1`, pencatatan pembayaran dengan idempotency token, nomor kuitansi otomatis, kalkulasi status `belum_dibayar` / `dibayar_sebagian` / `lunas`, isolasi RBAC Admin vs Direktur vs Penerima Lapangan.
- **Pekerjaan Tersisa:**
  1. Kelompok 2: hapus kolom & logika `+48 jam` `invoice.tanggal_jatuh_tempo` (alihkan tampilan ke jadwal transaksi); implementasi bukti pembayaran wajib (`file_bukti_pembayaran`, privat, re-upload aman, unduh berotorisasi); tambahkan tombol unduh kuitansi nonaktif dengan keterangan.
  2. Tertunda terpisah (`docs/PENDING_TASKS.md`): perancangan visual dan implementasi generasi PDF Invoice & Kuitansi menggunakan Dompdf (`INV-PDF-01..04`, `KWT-PDF-01..04`, `IMP-PDF-01..03`), lalu pengaktifan tombol unduh kuitansi.
- **Status:** `Sedang Dikerjakan`
- **Kriteria Penyelesaian:** Seluruh item Kelompok 2 selesai & terverifikasi, serta pekerjaan PDF pada `docs/PENDING_TASKS.md` disetujui dan diimplementasikan (atau secara eksplisit ditetapkan batas rilisnya).
- **Bukti Verifikasi:** `InvoiceTest`, `InvoiceIssuanceTest`, `PembayaranTest`, `PaymentReceiptTest`, `KuitansiTest`, `FinanceAuthorizationTest` (kondisi pra-Kelompok 2).

#### Tahap 7: Purchase Order dan Detail PO
- **Tujuan:** Pembuatan dan pengelolaan PO ke satu vendor per PO untuk pengadaan barang setelah kontrak `valid`, tanpa approval Direktur dan tanpa menunggu pembayaran klien.
- **Requirement PRD terkait:** `FR-14`, `BR-20`, `BR-21`, `BR-22`, `BR-23`.
- **Modul & Dependensi:** Tahap 5 (kontrak `valid`) dan Tahap 3/4 (Vendor barang & Detail pengadaan); `PurchaseOrder`, `DetailPurchaseOrder`, `PurchaseOrderNumberGenerator`, `PurchaseOrderService`, `PurchaseOrderReadService`, `PurchaseOrderPolicy`, `Administrasi\PurchaseOrderController`, `Procurement\PurchaseOrderReadController`.
- **Implementasi yang Tersedia:** Seluruh lapisan backend, otorisasi, isolasi data finansial, dan UI role Admin, Direktur, serta Staf Penerima Lapangan selesai pada Kelompok 7A-7D.
- **Pekerjaan Tersisa:** Tidak ada pekerjaan fungsional tersisa pada Phase 7 (uji concurrency 2-proses MySQL 8.4.3 & full E2E masuk cakupan Tahap 11).
- **Status:** `Terverifikasi` *(Kelompok 7A-7D selesai dan lulus audit)*
- **Kriteria Penyelesaian:** Admin dapat menerbitkan beberapa PO barang setelah kontrak `valid`, harga & vendor sesuai penawaran terpilih, Direktur hanya read-only tanpa approval PO, dan Penerima Lapangan tidak mengakses harga/nilai PO.
- **Bukti Verifikasi:** `PurchaseOrderBackendTest` (14), `PurchaseOrderAuthorizationTest` (6), `PurchaseOrderAdminUiTest` (4), `PurchaseOrderRoleUiTest` (3), serta audit read-only 7A, 7B, 7C, dan 7D.

#### Tahap 8: Penerimaan Barang, Pemeriksaan, Ketidaksesuaian, Tindak Lanjut
- **Tujuan:** Pencatatan penerimaan barang satu kali per PO (non-parsial) dan ketidaksesuaian oleh Staf Penerima Lapangan tanpa akses harga/margin, pengelolaan tindak lanjut ketidaksesuaian oleh Admin, serta pemantauan baca-saja oleh Direktur.
- **Requirement PRD terkait:** `FR-15`, `FR-16`, `BR-03`, `BR-24`, `BR-25`, `BR-26`, `BR-27`, serta keputusan Phase 8 `A-01` s.d. `A-05`.
- **Modul & Dependensi:** Tahap 7 (`PurchaseOrder`); `PenerimaanBarang`, `DetailPenerimaan`, `Ketidaksesuaian`, `TindakLanjut`, `GoodsReceivingService`, `DiscrepancyFollowUpService`, `GoodsReceivingReadService`, `PenerimaanBarangPolicy`, `TindakLanjutPolicy`, `Lapangan\PenerimaanBarangController`, `Administrasi\TindakLanjutController`, `Receiving\PenerimaanBarangReadController`.
- **Implementasi yang Tersedia:** Seluruh lapisan backend, immutability guard, otorisasi/isolasi data finansial, UI Staf Penerima Lapangan (8C), serta UI Admin & Direktur (8D) selesai pada Kelompok 8A-8D. Klarifikasi dokumentasi penerimaan telah diselesaikan melalui keputusan `A-01` (tanpa unggah file dokumentasi pada Phase 8).
- **Pekerjaan Tersisa:** Tidak ada pekerjaan fungsional tersisa pada Phase 8 (uji concurrency MySQL 8.4.3 & full E2E masuk cakupan Tahap 11).
- **Status:** `Terverifikasi` *(Kelompok 8A-8D selesai)*
- **Kriteria Penyelesaian:** Satu penerimaan per PO berjalan tanpa opsi parsial, ketidaksesuaian dan tindak lanjut terkelola sesuai aturan `A-01..A-05`, Direktur read-only, dan verifikasi nol kebocoran harga/margin ke Penerima Lapangan lulus.
- **Bukti Verifikasi:** `GoodsReceivingBackendTest` (9), `GoodsReceivingAuthorizationTest` (5), `GoodsReceivingLapanganUiTest` (2), `DiscrepancyFollowUpUiTest` (2), audit terarah 8A, serta suite regresi terarah pasca-8D (30 passed, 759 assertions) dan `npm.cmd run build` (`EXIT=0`).

#### Tahap 9: PKS dan Penempatan SDM
- **Tujuan:** Pengelolaan PKS per tenaga kerja untuk pengadaan jasa (termasuk unggah PKS bertanda tangan) dan pencatatan penempatan SDM dengan jaminan satu tenaga kerja maksimal satu penempatan `berlangsung` pada satu waktu.
- **Requirement PRD terkait:** `FR-17`, `FR-18`, `BR-28`, `BR-29`, `BR-30`, `BR-31`, serta keputusan Phase 9 `D-901` s.d. `D-907`.
- **Modul & Dependensi:** Tahap 3 (`TenagaKerja`) & Tahap 5 (`Kontrak` transaksi jasa); `Pks`, `PenempatanSdm`, `PksNumberGenerator`, `PksService`, `PenempatanSdmService`, `PksReadService`, `PenempatanSdmReadService`, `PksPolicy`, `PenempatanSdmPolicy`, `Administrasi\PksController`, `Administrasi\PenempatanSdmController`, `Workforce\PksReadController`, `Workforce\PenempatanSdmReadController`.
- **Implementasi yang Tersedia:** Seluruh lapisan backend, guard model, penomoran otomatis `GFM/PKS/{YEAR}/{SEQUENCE}`, penyimpanan dokumen bertanda tangan privat (`local` disk), concurrency lock penempatan aktif & sinkronisasi status tenaga kerja, policy/otorisasi, UI Admin (9C), serta UI read-only Direktur (9D) telah selesai pada Kelompok 9A-9D.
- **Pekerjaan Tersisa:** Tidak ada pekerjaan fungsional tersisa pada Phase 9 (uji concurrency multi-proses MySQL 8.4.3, inspeksi visual browser riil, dan full E2E lintas modul masuk cakupan Tahap 11).
- **Status:** `Terverifikasi` *(Kelompok 9A-9D selesai; 9A & 9B lulus audit read-only)*
- **Kriteria Penyelesaian:** Pengadaan jasa mendukung PKS per tenaga kerja, dokumen bertanda tangan privat tanpa ekspos path, penempatan SDM terlacak statusnya (`direncanakan`, `berlangsung`, `selesai`), validasi satu penempatan aktif & sinkronisasi status teruji, Direktur read-only, dan Penerima Lapangan menerima `403`.
- **Bukti Verifikasi:** `PksBackendTest` & `PenempatanSdmBackendTest` (7 passed / 63 assertions), `ServiceWorkforceAuthorizationTest` (3 passed / 117 assertions), `ServiceWorkforceAdminUiTest` (2 passed / 87 assertions), `ServiceWorkforceRoleUiTest` (2 passed / 76 assertions), regresi gabungan workforce pasca-9D (47 passed / 510 assertions pada SQLite `:memory:`), audit read-only 9A & 9B, dan `npm.cmd run build` (`EXIT=0`).

#### Tahap 10: Dashboard, Laporan, dan Penyempurnaan UI/UX
- **Tujuan:** Implementasi dashboard nyata per role (`admin`, `direktur`, `penerima_lapangan`) menggunakan data riil aplikasi dan penyelarasan UI/UX.
- **Requirement PRD terkait:** `FR-02`, `NFR-03`, `NFR-06`, serta keputusan Phase 10 `D-1001` s.d. `D-1004`.
- **Modul & Dependensi:** Tahap 3 s.d. 9; `AdminDashboardService`, `DirectorDashboardService`, `FieldDashboardService`, `DashboardController`, `administrasi/dashboard.blade.php`, `direktur/dashboard.blade.php`, `lapangan/dashboard.blade.php`.
- **Implementasi yang Tersedia:** Ketiga dashboard per role telah aktif menggantikan `role-area.blade.php` (telah dipensiunkan), menampilkan metrik SQL riil, daftar kerja maksimal 5 baris, empty state, dan isolasi role ketat (Direktur tanpa kontrak `draft`/mutasi; Penerima Lapangan operasional murni tanpa finansial/PKS/SDM). Klarifikasi "laporan" diselesaikan oleh `D-1001` (tanpa modul ekspor CSV/PDF baru pada Phase 10).
- **Pekerjaan Tersisa:** Tidak ada pekerjaan fungsional tersisa pada Phase 10 (inspeksi visual browser riil dan uji E2E lintas modul masuk Tahap 11).
- **Status:** `Terverifikasi` *(Kelompok 10A-10B selesai)*
- **Kriteria Penyelesaian:** Ketiga dashboard role menampilkan data operasional riil sesuai hak akses tanpa kebocoran finansial maupun kontrak `draft`, lulus test otomatis dan Vite build.
- **Bukti Verifikasi:** `DashboardBackendTest` (2 passed / 80 assertions; regresi 10A 13 passed / 425 assertions), `DashboardUiTest` (2 passed / 60 assertions; regresi 10B 15 passed / 485 assertions pada SQLite `:memory:`), `RoleAuthorizationTest`, dan `npm.cmd run build` (`EXIT=0`).

#### Tahap 11: Integrasi End-to-End, Pengujian Regresi, UAT, Keamanan, Deployment
- **Tujuan:** Memastikan seluruh alur barang & jasa berjalan utuh lintas role, keamanan/otorisasi lolos pemeriksaan, pengujian regresi SQLite dan MySQL 8.4 lulus, UAT ditandatangani, serta aplikasi siap deploy.
- **Requirement PRD terkait:** Seluruh `FR-01` s.d. `FR-18` dan `NFR-01` s.d. `NFR-06`, plus Bagian 11 Acceptance Criteria.
- **Modul & Dependensi:** Seluruh Tahap 1 s.d. 10 selesai.
- **Implementasi yang Tersedia:** Sebagian test integrasi awal dan verifikasi concurrency B1/B2/B3 di `gfm_sip_rebuild_test_20261205`.
- **Pekerjaan Tersisa:** End-to-end test lintas modul (barang & jasa), sinkronisasi migrasi `gfm_sip`, audit keamanan final, build produksi, UAT, panduan penggunaan/deployment. **Catatan `Perlu Klarifikasi`:** Target infrastruktur server produksi, prosedur deploy/backup operasional, serta skenario & format bukti persetujuan UAT resmi belum didefinisikan di dokumen repository.
- **Status:** `Perlu Klarifikasi` *(secara progres: `Belum Dimulai` untuk uji E2E final)*
- **Kriteria Penyelesaian:** Memenuhi seluruh Project Completion Criteria (Bagian 11).
- **Bukti Verifikasi:** Belum dijalankan pada lingkup end-to-end penuh.

---

## 10. Requirement-Level Progress Tracking

Matriks di bawah memetakan seluruh **18 Functional Requirements (`FR-01` s.d. `FR-18`)** dan **6 Non-Functional Requirements (`NFR-01` s.d. `NFR-06`)** dari `docs/PRD.md` v1.3. Status **Implementation** dan **Verification** dipisahkan secara ketat.

### 10.1 Matriks Functional Requirements (FR-01 s.d. FR-18)

| ID | Deskripsi Ringkas (`PRD.md` v1.3) | Tahap | Implementation Status | Verification Status | Bukti Test / Audit | Dependensi | Catatan Outstanding |
|---|---|---:|---|---|---|---|---|
| **FR-01** | Autentikasi pengguna & pembatasan akses per role | 2, 3 | Selesai | Terverifikasi | `AuthTest` (15), `RoleAuthorizationTest` (4) | Pengguna & session DB | Tidak ada |
| **FR-02** | Dashboard sesuai role (Admin, Direktur, Penerima Lapangan) | 10 | Selesai *(Kelompok 10A-10B, keputusan D-1001..D-1004)* | Terverifikasi *(SQLite & Vite build)* | `DashboardBackendTest` (2), `DashboardUiTest` (2), `RoleAuthorizationTest` (4) | Tahap 4 s.d. 9 | `role-area.blade.php` dipensiunkan; uji visual browser riil masuk Tahap 11 |
| **FR-03** | Pengelolaan Data Master (Klien, Vendor, Tenaga Kerja, Pengguna) | 3 | Sebagian *(UI/CRUD ada, tetapi `vendor.jenis_vendor` masih ada & quick links belum ada)* | Terverifikasi untuk kondisi lama | `MasterDataKlienTest`, `MasterDataVendorTest`, `MasterDataTenagaKerjaTest`, `MasterDataPenggunaTest` | Tahap 2 | Hapus `jenis_vendor` & tambah quick links Klien/Vendor (Kelompok 2) |
| **FR-04** | Pengelolaan transaksi pengadaan, nomor `GFM/TRX/...`, skema & jadwal pembayaran | 4 | Selesai | Terverifikasi | `TransaksiPengadaanTest` (19), `TransaksiPaymentScheduleTest` (19), uji MySQL B1/B3 | `klien`, `pengguna`, `TransactionNumberGenerator` | Tidak ada pada transaksi; quick link Klien ditangani di Kelompok 2 (`FR-03`/`G`) |
| **FR-05** | Detail kebutuhan barang & jasa (termasuk `posisi_tenaga_kerja` wajib jasa) | 4 | Selesai | Terverifikasi | `DetailPengadaanTest` (31), `DetailPengadaanJasaTest` (15) | `transaksi_pengadaan` | Tidak ada |
| **FR-06** | Pengelolaan penawaran vendor barang (tanpa klasifikasi `jenis_vendor`) | 4 | Sebagian *(fungsi penawaran berjalan, tetapi masih memfilter `jenis_vendor`)* | Terverifikasi untuk kondisi lama | `PenawaranVendorManagementTest` (17), `PenawaranVendorTest` (6) | `detail_pengadaan`, `vendor` | Hapus filter/validasi `jenis_vendor` & tambah quick link Vendor (Kelompok 2) |
| **FR-07** | Pemilihan tepat satu penawaran vendor sebagai dasar harga beli | 4 | Selesai | Terverifikasi | `PenawaranVendorManagementTest`, `KontrakWorkflowTest` | `FR-06` | Tidak ada |
| **FR-08** | Perhitungan backend harga beli, markup per detail (10%), harga jual & margin | 4 | Selesai | Terverifikasi | `DetailPengadaanTest`, `TransaksiPengadaanTest` | `FR-05`, `FR-07` | Tidak ada |
| **FR-09** | Kontrak: pengajuan, revisi tetap `ditolak`, jadwal transaksi, nilai dari transaksi, unggah valid | 5 | Selesai | Terverifikasi | `KontrakWorkflowTest` (33), `KontrakUiTest` (16), Audit Final Kelompok 1 | `FR-04` s.d. `FR-08` | Klarifikasi aksi UI pembatalan kontrak pra-valid (`BR-15`) terpisah |
| **FR-10** | Persetujuan & penolakan kontrak Direktur dengan alasan, pemeriksaan isi & jadwal lengkap | 5 | Selesai | Terverifikasi | `KontrakWorkflowTest`, `KontrakAuthorizationTest` (10), `KontrakUiTest` | `FR-09` | Tidak ada |
| **FR-11** | Pengelolaan Invoice (100% nilai kontrak, tanpa tanggal jatuh tempo sendiri, baca jadwal transaksi) | 6 | Sebagian *(terbit 100% & RBAC berjalan, tetapi masih ada `invoice.tanggal_jatuh_tempo` +48 jam)* | Terverifikasi untuk kondisi lama | `InvoiceIssuanceTest` (13), `InvoiceTest` (8), `FinanceAuthorizationTest` (5) | `FR-09`, `FR-10` | Hapus kolom/logika `invoice.tanggal_jatuh_tempo` & alihkan view ke jadwal transaksi (Kelompok 2) |
| **FR-12** | Pencatatan pembayaran klien bertahap/lunas & status invoice | 6 | Sebagian *(pembayaran & status jalan, tetapi upload bukti wajib belum ada)* | Terverifikasi untuk kondisi lama | `PaymentReceiptTest` (18), `PembayaranTest` (5) | `FR-11` | Tambah kewajiban upload bukti pembayaran pada pencatatan baru (Kelompok 2) |
| **FR-13** | Receipt (kuitansi) 1:1 terpisah dari bukti pembayaran wajib privat & tombol unduh kuitansi nonaktif | 6 | Sebagian *(kuitansi 1:1 sudah ada; bukti privat, unduh/re-upload bukti, tombol kuitansi nonaktif, dan PDF belum ada)* | Terverifikasi untuk kondisi lama | `KuitansiTest` (6), `PaymentReceiptTest`, `FinanceAuthorizationTest` | `FR-12` | Kelompok 2 (bukti pembayaran privat + tombol nonaktif) & `PENDING_TASKS.md` (PDF Kuitansi/Invoice) |
| **FR-14** | Purchase Order barang setelah kontrak `valid` (tanpa menunggu pembayaran, per vendor) | 7 | Selesai *(Kelompok 7A-7D)* | Terverifikasi *(SQLite & audit 7A-7D)* | `PurchaseOrderBackendTest` (14), `PurchaseOrderAuthorizationTest` (6), `PurchaseOrderAdminUiTest` (4), `PurchaseOrderRoleUiTest` (3) | `FR-09` (`valid`), `FR-03` (`vendor`) | Uji concurrency MySQL 8.4.3 masuk Tahap 11 |
| **FR-15** | Penerimaan & pemeriksaan barang satu kali per PO (non-parsial) | 8 | Selesai *(Kelompok 8A-8D, keputusan A-01..A-05)* | Terverifikasi *(SQLite & audit 8A)* | `GoodsReceivingBackendTest` (9), `GoodsReceivingAuthorizationTest` (5), `GoodsReceivingLapanganUiTest` (2) | `FR-14` | Tanpa upload file dokumentasi (`A-01`); uji MySQL 8.4.3 masuk Tahap 11 |
| **FR-16** | Pencatatan ketidaksesuaian & tindak lanjut oleh Admin | 8 | Selesai *(Kelompok 8A-8D, keputusan A-01..A-05)* | Terverifikasi *(SQLite)* | `GoodsReceivingBackendTest` (9), `GoodsReceivingAuthorizationTest` (5), `DiscrepancyFollowUpUiTest` (2) | `FR-15` | Uji concurrency MySQL 8.4.3 & full suite lintas modul masuk Tahap 11 |
| **FR-17** | Pengelolaan PKS per tenaga kerja (status & unggah dokumen) pada jasa | 9 | Selesai *(Kelompok 9A-9D, keputusan D-901..D-907)* | Terverifikasi *(SQLite & audit 9A-9B)* | `PksBackendTest`, `ServiceWorkforceAuthorizationTest`, `ServiceWorkforceAdminUiTest`, `ServiceWorkforceRoleUiTest`, `PksTest` | `FR-03` (`tenaga_kerja`), `FR-09` (`valid`) | Uji concurrency MySQL 8.4.3 & visual browser masuk Tahap 11 |
| **FR-18** | Pengelolaan & pemantauan penempatan SDM (maks 1 penempatan `berlangsung` per tenaga kerja) | 9 | Selesai *(Kelompok 9A-9D, keputusan D-901..D-907)* | Terverifikasi *(SQLite & audit 9A-9B)* | `PenempatanSdmBackendTest`, `ServiceWorkforceAuthorizationTest`, `ServiceWorkforceAdminUiTest`, `ServiceWorkforceRoleUiTest`, `PenempatanSdmTest` | `FR-17` (`ditandatangani`) | Uji concurrency MySQL 8.4.3 & visual browser masuk Tahap 11 |

### 10.2 Matriks Non-Functional Requirements (NFR-01 s.d. NFR-06)

| ID | Deskripsi Ringkas (`PRD.md` v1.3) | Tahap Terkait | Implementation Status | Verification Status | Bukti Test / Audit | Catatan Outstanding |
|---|---|---|---|---|---|---|
| **NFR-01** | Keamanan autentikasi & pembatasan hak akses antar role | Lintas Tahap | Sebagian *(modul Auth, Master Data, Transaksi, Kontrak, Keuangan terlindungi)* | Sebagian | `AuthTest`, `RoleAuthorizationTest`, `KontrakAuthorizationTest`, `FinanceAuthorizationTest` | Harus diverifikasi pada bukti pembayaran (Kelompok 2) serta modul Tahap 7-9 |
| **NFR-02** | Integritas data (transaksi DB, locking, FK, UNIQUE, validasi backend) | Lintas Tahap | Sebagian *(modul Transaksi, Kontrak, Keuangan memakai transaksi & lock)* | Sebagian | `TransaksiPaymentScheduleTest`, `KontrakWorkflowTest`, `PaymentReceiptTest`, uji MySQL B1/B3 | Harus diterapkan dan diuji untuk PO, penerimaan, PKS, dan penempatan SDM |
| **NFR-03** | Usability & konsistensi navigasi, formulir, tabel, status | Lintas Tahap | Sebagian *(shell, Master Data, Transaksi, Kontrak, Keuangan mengikuti UI Guidelines)* | Sebagian | `KontrakUiTest`, pemeriksaan manual | Butuh quick links Group 2, dashboard nyata (`FR-02`), dan UI Tahap 7-9 |
| **NFR-04** | Maintainability & konvensi Laravel | Lintas Tahap | Sebagian *(struktur controller/form request/service/blade rapi pada modul selesai)* | Sebagian | Audit kode Kelompok 1 | Perlu jaga konvensi saat membangun Tahap 7-9 dan Group 2 |
| **NFR-05** | Reliability & umpan balik sukses/gagal | Lintas Tahap | Sebagian *(flash message, validasi, retry nomor transaksi/invoice/kuitansi)* | Sebagian | `KontrakWorkflowTest`, `InvoiceIssuanceTest`, `PaymentReceiptTest` | Butuh verifikasi rollback upload bukti (Kelompok 2) & modul Tahap 7-9 |
| **NFR-06** | Responsive Interface (desktop, tablet, mobile) | Lintas Tahap | Sebagian *(shell, tabel `overflow-x-auto`, kartu responsif pada modul selesai)* | Sebagian | `KontrakUiTest::test_contract_tables_scroll_horizontally_on_small_screens` | Verifikasi visual browser menyeluruh belum dijalankan pada Tahap 11 |

### 10.3 Ringkasan Progress Resmi

- **Implementation Progress (Level FR):**
  - Selesai penuh pada cakupan PRD v1.3 (termasuk Phase 7, Phase 8, Phase 9, & Phase 10): **13 FR** (`FR-01, FR-02, FR-04, FR-05, FR-07, FR-08, FR-09, FR-10, FR-14, FR-15, FR-16, FR-17, FR-18`)
  - Diimplementasikan sebagian (catatan historis Kelompok 2 / PDF tertunda): **5 FR** (`FR-03, FR-06, FR-11, FR-12, FR-13`)
  - Belum dimulai pada lapisan aplikasi: **0 FR**
  - NFR (`NFR-01` s.d. `NFR-06`): seluruhnya berstatus `Sebagian` karena verifikasi end-to-end, MySQL multi-proses, visual browser, dan deployment berada pada Tahap 11.
- **Verification Progress (Level FR):**
  - Terverifikasi pada lapisan alur bisnis & otorisasi (SQLite `:memory:`): **13 FR** (`FR-01, FR-02, FR-04, FR-05, FR-07, FR-08, FR-09, FR-10, FR-14, FR-15, FR-16, FR-17, FR-18`)
  - Terverifikasi pada kondisi historis pra-PDF/Kelompok 2: **5 FR** (`FR-03, FR-06, FR-11, FR-12, FR-13`)
  - Belum terverifikasi pada lapisan alur bisnis: **0 FR**
- **Persentase Progres Resmi Keseluruhan Proyek:** **`Belum dapat dihitung secara akurat`**.
  - **Alasan:** Total granularity requirement formal belum seluruhnya diinventarisasi dan difinalisasi menjadi unit terukur yang setara (khususnya rincian sub-requirement untuk NFR, batas fitur PDF yang ditunda pada `docs/PENDING_TASKS.md`, rincian fitur yang berstatus `Perlu Klarifikasi` pada Tahap 5/8/10/11, serta konversi daftar `BR-01..BR-35` & `Acceptance Criteria` ke checklist verifikasi final).

---

## 11. Project Completion Criteria (Usulan Completion Framework)

Daftar berikut merupakan **usulan kriteria penyelesaian proyek**. Proyek **belum** memenuhi kriteria ini dan tidak boleh diklaim selesai sebelum seluruh bukti verifikasi tersedia:

| No | Kriteria Penyelesaian | Status Saat Ini |
|---:|---|---|
| 1 | Seluruh requirement wajib PRD v1.3 (`FR-01..FR-18`, `BR-01..BR-35`, `NFR-01..NFR-06`) selesai diimplementasikan (termasuk keputusan status item tertunda PDF di `PENDING_TASKS.md`) | Belum Terpenuhi |
| 2 | Alur bisnis end-to-end berjalan penuh untuk pengadaan Barang (sampai penerimaan & tindak lanjut) maupun Jasa (sampai PKS & penempatan SDM) | Belum Terpenuhi |
| 3 | Hak akses semua 3 role (`admin`, `direktur`, `penerima_lapangan`) terverifikasi tanpa celah bypass maupun kebocoran data finansial | Sebagian *(lulus s.d. Kelompok 1; perlu modul baru)* |
| 4 | Integritas data dan concurrency (penomoran transaksi/dokumen, lock pengajuan/pembayaran/penempatan SDM, rollback file & DB) teruji di SQLite dan MySQL 8.4 | Sebagian *(B1/B2/B3 & Kelompok 1 teruji)* |
| 5 | Pengelolaan dokumen privat aman (`file_kontrak`, `file_bukti_pembayaran`, `file_pks`, `file_kuitansi` bila aktif) tanpa akses publik langsung dan bersih dari orphan file | Sebagian *(baru `file_kontrak`)* |
| 6 | Seluruh test suite PHPUnit dan pengujian regresi lintas modul lulus 100% (`0 failures`, `0 errors`) | Sebagian *(359 passed pada kondisi pra-Kelompok 2)* |
| 7 | User Acceptance Testing (UAT) bersama pihak PT Golden Fortune Makmur / pemilik proyek diselesaikan dan disetujui | Belum Terpenuhi |
| 8 | Tidak ada bug Critical atau High yang terbuka | Sebagian *(0 Critical/High pada Kelompok 1; modul lain belum selesai)* |
| 9 | Dokumentasi teknis (termasuk sinkronisasi dokumen stale & handoff final) dan panduan penggunaan tersedia | Belum Terpenuhi |
| 10 | Kesiapan deployment produksi (konfigurasi, migrasi aman pada database target, backup, build aset Vite) diverifikasi | Belum Terpenuhi |

---

## 12. Database and Data Protection Policy

1. **Hanya Dua Database MySQL Persisten yang Diizinkan:**
   - **`gfm_sip`**: Database utama yang **dilindungi secara mutlak**. Tidak boleh diubah, di-reset, atau ditimpa tanpa perintah eksplisit dan strategi migrasi/backup yang disetujui pemilik proyek.
   - **`gfm_sip_rebuild_test_20261205`**: Satu-satunya database pengujian MySQL yang diperbolehkan untuk rebuild dan uji integrasi/concurrency MySQL dengan persetujuan eksplisit serta wajib didahului backup `mysqldump`.
2. **Dilarang membuat database ketiga** dengan nama apa pun di server MySQL lokal.
3. **Dilarang menjalankan** `php artisan migrate`, `migrate:fresh`, `db:wipe`, `db:seed`, atau query mutatif MySQL tanpa persetujuan eksplisit pada tugas berjalan.
4. **Pengujian rutin developer & CI menggunakan SQLite `:memory:`** sebagaimana dikonfigurasi di `phpunit.xml`.
5. **Dilarang mengubah `.env` maupun `phpunit.xml`** demi menjalankan pengujian atau pekerjaan kode rutin.

---

## 13. Git Working Tree Protection Policy

- **Branch Aktif:** `main`
- **Commit Terakhir:** `be00550 feat: implement authentication and role authorization`
- **Kondisi Working Tree Sebelum Penulisan `GFM_SIP_PROJECT_HANDOFF.md`:**
  - Total `git status --short`: **134 entri** (`13` ` M`, `4` `M `, `3` `MM`, `3` `A `, `4` `AM`, `107` `??`).
  - Seluruh pekerjaan fase sebelumnya hingga Kelompok 1 berada di working tree ini (termasuk file untracked seperti `kelompok-1-diff.txt` dan folder `scratch/`).
- **Aturan Proteksi Mutlak:**
  - **Dilarang** menjalankan `git reset --hard`, `git clean`, `git checkout -- ...`, atau `git restore` massal.
  - **Dilarang** menghapus, memindahkan, atau "merapikan" file existing maupun file untracked yang bukan bagian tugas saat ini.
  - **Dilarang** melakukan `git add`, `git commit`, atau `git push` tanpa instruksi eksplisit dari pemilik proyek.
  - Seluruh pekerjaan baru wajib mempertahankan seluruh staged, unstaged, dan untracked changes yang sudah ada.

---

## 14. UI Guidelines and Antislop

1. **Rujukan Visual Wajib:** `docs/UI_GUIDELINES.md` bersama 5 skill Antislop di `.agents/skills/`:
   - `antislop` (Core)
   - `antislop-ui`
   - `antislop-human`
   - `antislop-layoutmobile`
   - `antislop-code`
2. **Mode Antislop Aktif:** `during` (sesuai preferensi global di `C:\Users\user\AppData\Roaming\antislop\settings.json`). Agen wajib membaca aturan Antislop sebelum menyentuh UI dan mengumumkan mode aktif sesuai ketentuan `AGENTS.md`.
3. **Design Dials yang Ditetapkan:** `ENERGY 1 / RHYTHM 2 / MOTION 1`.
4. **Standar Application Shell:**
   - Sidebar putih, canvas abu-abu terang, menu aktif dark navy, aksen kuning `#FFCE2E` secara selektif, tipografi **Plus Jakarta Sans** lokal.
   - Tidak ada dekorasi/titik/ornamen tidak perlu, tidak ada redesign shell global, tidak ada tabel yang meluber tanpa pembungkus responsif (`overflow-x-auto` atau tampilan mobile cards).
   - **Dilarang keras** menggunakan karakter em dash (`\u{2014}`) atau placeholder `href="#"` pada template Blade maupun copy antarmuka pengguna (diuji otomatis oleh `KontrakUiTest::test_contract_pages_have_no_placeholder_actions_or_em_dash_copy`).
   - Dilarang menampilkan data palsu, grafik palsu, atau tombol aktif tanpa fungsi nyata (`docs/UI_GUIDELINES.md`).

---

## 15. Development Workflow and Division of Responsibilities

### 15.1 Pembagian Peran Tim

- **Pemilik Proyek (User / Project Owner):** Memberikan kebutuhan bisnis, menentukan prioritas kelompok kerja, mengambil keputusan atas ambiguitas/opsi bisnis, serta memberikan persetujuan akhir penutupan setiap kelompok pekerjaan atau perubahan database/Git.
- **ChatGPT (Architect / Reviewer):** Menyusun analisis masalah, strategi bertahap, perumusan prompt implementasi & audit, evaluasi hasil laporan, dan verifikasi kelengkapan terhadap spesifikasi.
- **Antigravity IDE Agent (Implementer / Auditor):** Menginspeksi codebase secara langsung, menulis kode sesuai scope, menulis/memperbarui test PHPUnit (dan uji MySQL bila diminta), menjalankan build aset, melakukan audit read-only independen, dan menyusun laporan faktual berbasis bukti aktual.

### 15.2 Alur Kerja Standar per Kelompok Pekerjaan

`Pemilik proyek -> ChatGPT menyusun prompt -> Pemilik menyetujui -> Antigravity mengimplementasikan -> Antigravity melaporkan -> ChatGPT mengevaluasi -> Pemilik menyetujui penutupan`

Aturan disiplin kerja:
- Kerjakan **satu kelompok atau scope yang diminta saja**; jangan melompat ke kelompok berikutnya tanpa persetujuan.
- Bila ditemukan ambiguitas aturan bisnis, perubahan skema destruktif, atau celah di luar scope, **berhenti dan laporkan** (lihat `AGENTS.md` §12 Stop Conditions).
- Audit independen read-only wajib memeriksa kode dan test aktual di disk, bukan hanya menyalin klaim laporan sebelumnya.

---

## 16. Testing and Verification Strategy

1. **Pengujian Regresi Otomatis (SQLite `:memory:`):**
   - Jalankan test terarah selama implementasi (`php artisan test tests/Feature/...`) dan **seluruh suite (`php artisan test`)** sebelum laporan final.
   - Test harus menguji perilaku bisnis nyata, nilai persistensi di database (refresh model setelah aksi), rollback atomik, concurrency/idempotency, dan isolasi otorisasi role (`403`/`404`/`423`), bukan sekadar keberadaan teks atau route.
2. **Pengujian MySQL 8.4 Terkontrol (Hanya Dengan Izin):**
   - Dilakukan bila terdapat perubahan migrasi atau perilaku kunci database spesifik MySQL (advisory lock, strict mode `NOT NULL`, foreign key restrict, `lockForUpdate`) pada satu-satunya DB uji `gfm_sip_rebuild_test_20261205` setelah backup `mysqldump`.
3. **Verifikasi Build Aset Frontend:**
   - Jalankan `npm.cmd run build` (Vite) setiap kali terdapat perubahan pada file Blade, CSS, atau JS agar memastikan kompilasi Tailwind CSS v4 berhasil tanpa error.
4. **Pemindaian Konsistensi & Audit Independen:**
   - Verifikasi penghapusan artefak lama (seperti pemindaian `DP lalu lunas` pada Kelompok 1, dan kelak pemindaian `jenis_vendor` serta `invoice.tanggal_jatuh_tempo` pada Kelompok 2).
   - Verifikasi hasil laporan hanya mencantumkan angka dan path yang benar-benar dijalankan setelah edit terakhir.

---

## 17. Known Risks and Outstanding Work

| No | Risiko / Pekerjaan Tertunda | Tingkat Dampak | Penjelasan Singkat |
|---:|---|---|---|
| 1 | **Kelompok 2 belum dimulai** | Tinggi | 5 perubahan wajib PRD v1.3 (`vendor.jenis_vendor`, `invoice.tanggal_jatuh_tempo`, `pembayaran.file_bukti_pembayaran` privat wajib, tombol unduh kuitansi nonaktif, dan quick links Klien/Vendor) belum dikerjakan. Penghapusan kolom akan memengaruhi 15+ file test lama dan wajib didahului pembersihan referensi kode. |
| 2 | **Ketidaksinkronan migrasi DB `gfm_sip`** | Tinggi | Database utama `gfm_sip` tercatat masih di 27 migrasi (sebelum migrasi B3 ke-28), sementara kode saat ini sudah mewajibkan 3 kolom `NOT NULL` dari migrasi ke-28 dan nanti akan ditambah 3 migrasi baru Kelompok 2. Sinkronisasi migrasi `gfm_sip` memerlukan rencana backup dan persetujuan terpisah. |
| 3 | **Tahap 11 (Integrasi E2E, UAT, & Deployment) belum dimulai** | Tinggi | Seluruh modul fungsional utama Phase 7 (PO), Phase 8 (Penerimaan/Ketidaksesuaian/Tindak Lanjut), Phase 9 (PKS & Penempatan SDM), dan Phase 10 (Dashboard per role) telah selesai; integrasi end-to-end lintas modul, UAT, dan kesiapan deployment berada pada Tahap 11. |
| 4 | **PDF Invoice & Kuitansi ditunda (`PENDING_TASKS.md`)** | Sedang | Dompdf belum terpasang, desain visual PDF Invoice & Kuitansi belum dibuat/disetujui (`INV-PDF-01..04`, `KWT-PDF-01..04`, `IMP-PDF-01..03`). |
| 5 | **Item `Perlu Klarifikasi` lintas tahap** | Sedang | Aksi pembatalan kontrak pra-valid (`BR-15`) dan target deployment/UAT di Tahap 11 menunggu keputusan pemilik proyek (klarifikasi Phase 8 selesai oleh `A-01`, Phase 9 oleh `D-901..D-907`, dan Phase 10 oleh `D-1001..D-1004`). |
| 6 | **Working tree Git besar belum ter-commit (`134+` entri)** | Sedang | Seluruh kode sejak fase 2 s.d. Phase 10 berada dalam kondisi uncommitted (`M`/`A`/`??`). Kesalahan perintah Git destruktif berisiko fatal jika policy Bagian 13 dilanggar. |
| 7 | **Deprecation warning PHPUnit 12 pada test lama** | Rendah | `ProcurementCoreTest` dan `PurchaseOrderTest` masih memakai metadata doc-comment yang memicu warning PHPUnit 11/12. |
| 8 | **Keterbatasan pengujian Phase 7, Phase 8, Phase 9, & Phase 10** | Sedang | Pengujian Phase 7-10 baru diverifikasi pada SQLite `:memory:` menggunakan suite regresi terarah dan Vite build; full PHPUnit suite pasca-10B, pengujian concurrency multi-proses nyata pada MySQL 8.4.3, serta inspeksi visual browser riil belum dijalankan. |

---

## 18. Instructions for Future Developers and AI Assistants

Sebelum menulis satu baris kode pun pada sesi baru, ikuti urutan wajib berikut:

1. **Baca dokumen otoritatif terlebih dahulu:**
   - `AGENTS.md` (termasuk aturan Antislop dan Stop Conditions).
   - `docs/PRD.md` v1.3 dan `reference.md` v1.1.
   - `GFM_SIP_PROJECT_HANDOFF.md` (dokumen ini) untuk memahami batas kelompok selesai dan status aktual.
   - `docs/UI_GUIDELINES.md` dan 5 file `SKILL.md` Antislop bila tugas menyentuh UI, copy, atau komentar kode.
2. **Jangan mengacu dokumen stale:** Abaikan aturan lama di `docs/IMPLEMENTATION_PLAN.md`, `docs/PHASE_6_SPECIFICATION.md`, dan `docs/ERD_ALIGNMENT_AUDIT.md` bila bertentangan dengan PRD v1.3 dan `reference.md` v1.1.
3. **Periksa kondisi aktual repository (Read-Only):**
   - Cek `git status --short` dan pastikan tidak menyentuh file di luar scope tugas.
   - Cari referensi kode terkait sebelum mengedit; jangan mengandalkan ingatan atau ringkasan lama tanpa memverifikasi file di disk.
4. **Patuhi batasan mutlak DB & Git:**
   - Jangan menyentuh MySQL (`gfm_sip` maupun `gfm_sip_rebuild_test_20261205`) atau menjalankan migrasi/seeder tanpa izin eksplisit.
   - Jangan jalankan perintah Git mutatif kecuali diminta eksplisit oleh pemilik proyek.
5. **Verifikasi sebelum melaporkan selesai:**
   - Jalankan test terarah + `php artisan test` (SQLite `:memory:`) + `npm.cmd run build` (bila menyentuh Blade/CSS/JS) setelah edit terakhir.
   - Jangan mengklaim test lulus bila belum dijalankan pasca-edit terakhir.
6. **Aturan Pembaruan Dokumen Handoff Ini:**
   - Perbarui `GFM_SIP_PROJECT_HANDOFF.md` **hanya** setelah suatu kelompok pekerjaan selesai, diverifikasi, dan disetujui pemilik proyek, sambil mencatat entri baru di Bagian 19 (Document Revision History).

---

## 19. Document Revision History

| Versi | Tanggal | Snapshot Status Proyek | Kelompok Selesai | Sumber Verifikasi |
|---|---|---|---|---|
| **v1.0** | 6 Desember 2026 | Initial baseline handoff; Kelompok 1 selesai, Kelompok 2 siap diawali pascapersetujuan, Tahap 7-11 (lapisan aplikasi PO, Penerimaan, PKS/SDM, Dashboard, E2E/UAT) belum dikerjakan | **Kelompok 1** (B1, B2, B3, C1, C3, PT-08, PT-10, dan Final Cleanup Kelompok 1) | Inspeksi read-only langsung repository (`main` / `be00550`, `composer.json`, `package.json`, `phpunit.xml`, `docs/PRD.md` v1.3, `reference.md` v1.1, `docs/IMPLEMENTATION_PLAN.md`, `docs/PHASE_6_SPECIFICATION.md` v1.3, `docs/PENDING_TASKS.md` v1.1, struktur `app/`, `database/migrations/`, `resources/views/`, `tests/`) serta bukti laporan Final Cleanup Kelompok 1 (`359 passed`, `2.358 assertions` pada SQLite in-memory). |
| **v1.1** | 7 Desember 2026 | Phase 7 (Purchase Order 7A-7D) dan Phase 8 (Goods Receiving, Discrepancies, Follow-up 8A-8D) selesai dan terverifikasi pada lapisan aplikasi, otorisasi, isolasi finansial, dan UI per role; Phase 9 (PKS & Penempatan SDM) belum dimulai | **Phase 7 (7A-7D)** & **Phase 8 (8A-8D)** beserta keputusan bisnis Phase 8 `A-01` s.d. `A-05` | Hasil test terarah & audit per kelompok (`PurchaseOrderBackendTest` 14, `PurchaseOrderAuthorizationTest` 6, `PurchaseOrderAdminUiTest` 4, `PurchaseOrderRoleUiTest` 3, `GoodsReceivingBackendTest` 9, `GoodsReceivingAuthorizationTest` 5, `GoodsReceivingLapanganUiTest` 2, `DiscrepancyFollowUpUiTest` 2), suite regresi terarah pasca-8D (`30 passed`, `759 assertions` pada SQLite `:memory:`), dan `npm.cmd run build` (`EXIT=0`). |
| **v1.2** | 7 Desember 2026 | Phase 9 (Service Procurement & Workforce Management: PKS dan Penempatan SDM, 9A-9D) selesai dan terverifikasi pada lapisan backend, otorisasi/unduh privat, UI Admin, dan UI read-only Direktur; Phase 10 (Dashboard) belum dimulai | **Phase 9 (9A-9D)** beserta keputusan bisnis Phase 9 `D-901` s.d. `D-907` | 9A (`7 passed / 63 assertions`; regresi `40 passed / 233 assertions`; audit PASS), 9B (`3 passed / 117 assertions`; regresi `28 passed / 257 assertions`; audit PASS), 9C (`2 passed / 87 assertions`; regresi `45 passed / 437 assertions`; Vite build `EXIT=0`), 9D (`2 passed / 76 assertions`; regresi workforce `47 passed / 510 assertions`; Vite build `EXIT=0`) pada SQLite `:memory:`. |
| **v1.3** | 7 Desember 2026 | Phase 10 (Role-Specific Dashboards `FR-02`, 10A-10B) selesai dan terverifikasi untuk Admin, Direktur, dan Staf Penerima Lapangan (`role-area.blade.php` dipensiunkan); Tahap 11 (Integrasi E2E, UAT, & Deployment) belum dimulai | **Phase 10 (10A-10B)** beserta keputusan `D-1001` s.d. `D-1004` | 10A (`DashboardBackendTest`: `2 passed / 80 assertions`; regresi gabungan `13 passed / 425 assertions`), 10B (`DashboardUiTest`: `2 passed / 60 assertions`; regresi gabungan `15 passed / 485 assertions`; Vite `npm.cmd run build` `EXIT=0`) pada SQLite `:memory:`. |
