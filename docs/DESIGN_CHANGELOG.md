# Changelog Rancangan GFM-SIP

| Identitas | Keterangan |
|---|---|
| Dokumen | `docs/DESIGN_CHANGELOG.md` |
| Versi | 2.2 |
| Tanggal | 6 Desember 2026 |
| Menggantikan | Versi 2.1 (6 Desember 2026) |
| Sifat | Catatan perubahan rancangan. Bukan izin implementasi. |
| Dokumen induk | `docs/DESIGN_IMPROVEMENT_PROPOSAL.md` versi 2.2 |
| Acuan | `docs/PRD.md`, `reference.md`, `docs/IMPLEMENTATION_PLAN.md`, `docs/PHASE_6_SPECIFICATION.md`, `docs/PENDING_TASKS.md`, `docs/UI_GUIDELINES.md`, `docs/ERD_ALIGNMENT_AUDIT.md` |

## 1. Cara memakai changelog ini

Setiap entri mencatat satu perubahan rancangan: identitas, kondisi asli, usulan, alasan, status, dokumen terdampak, dan tautan proposal.

| Status | Arti | Boleh diimplementasikan? |
|---|---|---|
| `Ditetapkan` | Keputusan bisnis atau teknis final dari pemilik proyek. | Hanya setelah dokumen asli direvisi. |
| `Diusulkan` | Rekomendasi teknis, belum disetujui. | Tidak. |
| `Ditutup` | Entri tidak lagi relevan. | Tidak. |

Konvensi: ID `DC-xx` tidak dipakai ulang. Bila status berubah, entri yang sama diperbarui dan perubahan dicatat pada **Riwayat revisi entri**. Keputusan bisnis atau teknis yang sudah final tidak boleh muncul lagi sebagai pertanyaan.

Changelog ini mencatat perubahan rancangan, bukan perubahan kode.

## 2. Ringkasan

| ID | Judul | Kategori | Status | Proposal |
|---|---|---|---|---|
| DC-01 | Nomor transaksi otomatis | Aturan + skema | `Ditetapkan` | 5.1 |
| DC-01a | `created_at` pada transaksi | Skema | `Ditetapkan` | 8.1 |
| DC-02 | Skema pembayaran `lunas`/`dp_lunas` | Aturan + skema | `Ditetapkan` | 5.2 |
| DC-03 | Penghapusan `jenis_vendor` | Skema | `Ditetapkan` | 5.7 |
| DC-04 | Bukti pembayaran wajib | Aturan + skema + keamanan | `Ditetapkan` | 5.6 |
| DC-05 | Navigasi tambah Klien | UI | `Ditetapkan` | 5.9 |
| DC-06 | Navigasi tambah Vendor | UI | `Ditetapkan` | 5.9 |
| DC-07 | Tombol unduh kuitansi nonaktif | UI | `Ditetapkan` | 5.8 |
| DC-08 | Pencabutan jatuh tempo 48 jam | Aturan | `Ditetapkan` (digantikan DC-11) | 5.3 |
| DC-09 | Nomor transaksi lama | Migrasi data | `Ditutup` | 5.1 |
| DC-10 | Unggah ulang bukti pembayaran | Aturan | `Ditetapkan` | 5.6 |
| DC-11 | Jadwal jatuh tempo pada transaksi | Aturan + skema | `Ditetapkan` | 5.3 |
| DC-12 | Penguncian seluruh isi kontrak | Aturan + alur | `Ditetapkan` | 5.4 |
| DC-13 | Pemeriksaan Direktur menyeluruh | Aturan + UI | `Ditetapkan` | 5.5 |
| DC-14 | Konsolidasi keputusan teknis PT-01–PT-11 | Aturan + skema | `Ditetapkan` | 12.2 |
| DC-15 | Struktur kolom dan detail teknis D-01–D-06 | Aturan + skema + UI | `Ditetapkan` | 12.3 |

Jumlah entri: 16 (DC-01, DC-01a, DC-02 sampai DC-15). Tidak ada entri `Diusulkan` yang tersisa; detail implementasi yang belum ditetapkan dicatat pada bagian 7.

## 3. Entri perubahan

### DC-01 Nomor transaksi otomatis

**Identitas.** Mengubah penetapan `nomor_transaksi` dari input manual menjadi dibuat backend dengan format `GFM/TRX/{TAHUN}/{NOMOR_URUT}`.

**Rancangan awal.** ERD hanya menetapkan `VARCHAR(30)` NOT NULL dan unik (`reference.md:103`, `:430`, `:558`). Tidak ada format atau mekanisme otomatis di PRD, ERD, implementation plan, maupun spesifikasi. Implementasi menerima input bebas (`_form.blade.php:2-13`), wajib unik (`StoreTransaksiPengadaanRequest.php:29`), dan masih dapat diubah saat edit (`UpdateTransaksiPengadaanRequest.php:33-38`).

**Rancangan yang diusulkan.** Format `GFM/TRX/{TAHUN}/{NOMOR_URUT}`; urut mulai 001 per tahun; tahun dari `created_at` zona `Asia/Jakarta`; dibuat backend; tidak dapat diubah Admin; tetap unik; tidak ada migrasi nomor lama karena belum ada data.

**Alasan.** Nomor manual tidak konsisten dengan tiga dokumen lain yang sudah otomatis dan rawan salah.

**Status keputusan.** `Ditetapkan` (keputusan A, PT-04, D-03). Mekanisme: database locking, unique constraint, pemeriksaan nomor terakhir, retry otomatis, tanpa tabel penghitung. Detail IM-01.

**Dokumen terdampak.** `docs/PRD.md` (FR-04), `reference.md` (aturan nomor), `docs/IMPLEMENTATION_PLAN.md` (Phase 3).

**Tautan proposal.** 5.1 dan 8.1.

**Riwayat revisi entri.** v1.0: format dan tahun dari `created_at`, kebijakan nomor lama masih terbuka. v2.0: `created_at` menjadi final, kebijakan nomor lama ditutup karena belum ada data. v2.1: syarat konkurensi dan retry menjadi final (PT-04). v2.2: mekanisme penomoran dirinci (D-03); batas jaminan konkurensi dicatat.

---

### DC-01a `created_at` pada `transaksi_pengadaan`

**Identitas.** Menambah `created_at` sebagai dasar tahun penomoran.

**Rancangan awal.** Tabel tanpa timestamps (`database/migrations/2026_11_30_193000_create_transaksi_pengadaan_table.php:14-33`); model `$timestamps = false` (`app/Models/TransaksiPengadaan.php:17`).

**Rancangan yang diusulkan.** Satu kolom `created_at` DATETIME NOT NULL, diisi otomatis saat transaksi pertama kali dibuat, zona `Asia/Jakarta`, tidak boleh diubah. `updated_at` **tidak** ditambahkan untuk kebutuhan penomoran.

**Alasan.** Keputusan A memakai `created_at`, tetapi kolom itu belum ada.

**Status keputusan.** `Ditetapkan` (OD-01, PT-04, D-01). Tipe dan nullability final.

**Dokumen terdampak.** `reference.md` (entitas transaksi), `docs/IMPLEMENTATION_PLAN.md` (Phase 3).

**Tautan proposal.** 8.1 dan 12.1.

**Riwayat revisi entri.** v1.0: `created_at` dan `updated_at` diusulkan dengan status menunggu keputusan. v2.0: hanya `created_at`, status final. v2.1: perilaku pengisian ditegaskan (PT-04). v2.2: tipe DATETIME NOT NULL final (D-01).

---

### DC-02 Skema pembayaran `lunas`/`dp_lunas`

**Identitas.** Menambah konsep skema pembayaran dan menempatkannya pada transaksi pengadaan.

**Rancangan awal.** Tidak ada konsep DP atau termin di PRD maupun ERD. Invoice selalu penuh (`InvoiceIssuanceService.php:80-103`); pembayaran bertahap hanya lewat pencatatan berulang (`docs/PHASE_6_SPECIFICATION.md:202`).

**Rancangan yang diusulkan.**

- Dua pilihan: `lunas`, `dp_lunas`.
- DP default bisnis 30%, harus lebih besar dari 0% dan kurang dari 100%; DP 100% tidak diperbolehkan.
- Nominal DP = persentase × total nilai kontrak, dibulatkan ke rupiah terdekat.
- Sisa pelunasan = total kontrak − nominal DP aktual setelah pembulatan.
- Invoice tetap 100% nilai kontrak; pembayaran boleh lebih dari satu kali.
- Atribut disimpan pada `transaksi_pengadaan`; kontrak dan invoice membaca dari sana.
- Struktur: `skema_pembayaran` VARCHAR(20) NOT NULL, `persentase_dp` DECIMAL(5,2) NULL.

**Alasan.** Kesepakatan DP tidak tertampung skema mana pun dan tidak terlihat oleh Direktur.

**Status keputusan.** `Ditetapkan` (keputusan B, PT-03, D-01).

**Dokumen terdampak.** `docs/PRD.md` (FR-09/FR-11/FR-12), `reference.md` (transaksi), `docs/IMPLEMENTATION_PLAN.md` (Phase 5).

**Tautan proposal.** 5.2 dan 8.1.

**Riwayat revisi entri.** v1.0: DP maksimal 100% dan pembulatan belum diputuskan. v2.0: DP harus di bawah 100%, pembulatan ke rupiah terdekat, sisa dari DP aktual. v2.1: letak atribut dipindahkan dari kontrak ke `transaksi_pengadaan` (PT-03), sehingga kontrak tidak menyimpan salinan. v2.2: tipe dan nullability final (D-01).

---

### DC-03 Penghapusan `jenis_vendor`

**Identitas.** Menghapus atribut `jenis_vendor` dari rancangan dan sistem.

**Rancangan awal.** ENUM(`barang`,`jasa`,`keduanya`) NOT NULL (`reference.md:83`, `:407`, `:533-538`), dipakai pada validasi (`VendorRequest.php:24`), filter (`VendorController.php:18-26`), badge (`vendor/index.blade.php:66-79`, `vendor/show.blade.php:16`), dan kelayakan penawaran (`PenawaranVendorController.php:200-206`). `docs/ERD_ALIGNMENT_AUDIT.md:90` mencatat kolom ini pernah MISSING lalu ditambahkan.

**Rancangan yang diusulkan.** Kolom dihapus; semua vendor adalah vendor barang; filter, pilihan, badge, dan syarat kelayakan dihapus. Penghapusan kolom memakai migration baru setelah rancangan diperbarui dan implementasi disetujui; migration lama tidak diubah.

**Alasan.** Vendor hanya dipakai untuk pengadaan barang; pengadaan jasa memakai tenaga kerja (`docs/PRD.md:192-214`).

**Status keputusan.** `Ditetapkan` (keputusan G, PT-07, D-05).

**Dokumen terdampak.** `reference.md`, `docs/ERD_ALIGNMENT_AUDIT.md`, `docs/PRD.md` (FR-03/FR-06), `docs/IMPLEMENTATION_PLAN.md` (Phase 2).

**Tautan proposal.** 5.7 dan 8.4.

**Catatan.** Entri ini menggantikan rekomendasi audit ERD sebelumnya yang menyarankan penambahan kolom. Rollback tidak memulihkan data kolom yang dihapus.

**Riwayat revisi entri.** v2.1: ketentuan migration dan konsekuensi rollback ditegaskan (PT-07). v2.2: strategi migration baru dan larangan mengubah migration lama ditegaskan (D-05).

---

### DC-04 Bukti pembayaran wajib

**Identitas.** Menambah unggahan bukti pembayaran yang **wajib** pada setiap pencatatan pembayaran.

**Rancangan awal.** `pembayaran` tanpa atribut berkas (`reference.md:171-180`). Bukti pembayaran dalam PRD adalah kuitansi terbitan sistem (`docs/PRD.md:281-283`, `:384-386`). `file_kuitansi` tidak diisi dan tidak boleh dipakai untuk PDF (`docs/PHASE_6_SPECIFICATION.md:224`, `:633`).

**Rancangan yang diusulkan.**

- Wajib untuk semua pencatatan, tanpa memandang metode.
- Tepat satu berkas per pencatatan; bukti DP dan pelunasan terpisah.
- PDF/JPG/PNG, maksimal 5 MB, disimpan privat.
- Terpisah dari kuitansi; `kuitansi.file_kuitansi` tidak dipakai.
- Atribut `file_bukti_pembayaran` VARCHAR(255) NULL menyimpan path privat.
- Record lama tanpa bukti tidak diberi berkas palsu; ditampilkan dengan keterangan.

**Alasan.** Bukti transfer atau tanda terima adalah dokumen eksternal yang tidak tertampung skema mana pun.

**Status keputusan.** `Ditetapkan` (keputusan F, PT-05, D-02). Penyimpanan: D-04.

**Dokumen terdampak.** `docs/PRD.md` (FR-13/BR-19), `reference.md` (pembayaran), `docs/PHASE_6_SPECIFICATION.md`, `docs/PENDING_TASKS.md`.

**Tautan proposal.** 5.6, 8.3, 9.4, 9.5.

**Riwayat revisi entri.** v1.0: opsional. v2.0: wajib, satu berkas per pencatatan. v2.1: nama dan tipe atribut menjadi final (PT-05). v2.2: nullability dan perlakuan data lama final (D-02).

---

### DC-05 Navigasi tambah Klien dari form transaksi

**Identitas.** Menambah tautan pembuatan Klien dan empty state pada form transaksi.

**Rancangan awal.** Hanya dropdown klien (`transaksi-pengadaan/_form.blade.php:26-44`), tanpa tautan dan tanpa empty state. FR-03/FR-04 tidak mewajibkan pembuatan klien di dalam transaksi.

**Rancangan yang diusulkan.** Tautan sekunder ke `administrasi.klien.create` dan empty state.

**Alasan.** Hambatan alur kerja; pengguna harus berpindah menu dan kehilangan isian.

**Status keputusan.** `Ditetapkan` (keputusan I).

**Dokumen terdampak.** `docs/UI_GUIDELINES.md` bila pola serupa dicatat.

**Tautan proposal.** 5.9.

---

### DC-06 Navigasi tambah Vendor dari form penawaran

**Identitas.** Menambah tautan pembuatan Vendor dan empty state pada form penawaran vendor.

**Rancangan awal.** Hanya dropdown dari `eligibleVendors()` (`PenawaranVendorController.php:200-206`), tanpa tautan dan empty state.

**Rancangan yang diusulkan.** Tautan sekunder ke `administrasi.vendor.create` dan empty state.

**Alasan.** Tanpa vendor layak, form tidak dapat dikirim tanpa penjelasan.

**Status keputusan.** `Ditetapkan` (keputusan I).

**Dokumen terdampak.** `docs/UI_GUIDELINES.md` bila perlu.

**Tautan proposal.** 5.9.

**Catatan.** Setelah DC-03, semua vendor layak, sehingga empty state hanya muncul bila belum ada vendor.

---

### DC-07 Tombol unduh kuitansi nonaktif

**Identitas.** Menambah tombol unduh pada detail kuitansi dalam keadaan belum berfungsi.

**Rancangan awal.** Hanya aksi Daftar Kuitansi dan Lihat Invoice (`keuangan/kuitansi/show.blade.php:9-13`); route hanya `index` dan `show` (`routes/web.php:90-91`). PDF ditunda (`docs/PENDING_TASKS.md:23-47`).

**Rancangan yang diusulkan.** Tombol nonaktif dengan keterangan bahwa unduhan belum tersedia; aktif setelah PDF diimplementasikan. Tanpa route atau fungsi palsu.

**Alasan.** Permintaan pemilik proyek agar tombol siap saat PDF tersedia.

**Status keputusan.** `Ditetapkan` (keputusan H, D-06). Teks dan atribut aksesibilitas pada IM-07.

**Dokumen terdampak.** `docs/UI_GUIDELINES.md` (pengecualian), `docs/PENDING_TASKS.md`.

**Tautan proposal.** 5.8.

**Catatan.** Bertabrakan dengan `docs/UI_GUIDELINES.md:149-151`; konflik dicatat sebagai K-06.

**Riwayat revisi entri.** v2.1: rujukan detail berpindah dari PT-10 lama ke D-06. v2.2: perilaku tombol terlihat dan nonaktif ditegaskan (D-06).

---

### DC-08 Pencabutan jatuh tempo 48 jam

**Identitas.** Mencabut aturan `tanggal_jatuh_tempo = issuedAt + 48 jam`.

**Rancangan awal.** `InvoiceIssuanceService.php:99` menghitung 48 jam setelah penerbitan; `docs/PHASE_6_SPECIFICATION.md:751` menguji aturan itu. Tidak ada status terlambat, sehingga nilainya informatif.

**Rancangan yang diusulkan.** Aturan dicabut. Tenggat mengikuti jadwal kesepakatan pada transaksi pengadaan (DC-11).

**Alasan.** Dengan skema DP, pelunasan wajar terjadi jauh setelah 48 jam; tenggat tetap menjadi menyesatkan.

**Status keputusan.** `Ditetapkan`. Digantikan DC-11. Invoice tidak menyimpan atribut tanggal jatuh tempo (PT-02); kolom dihapus melalui migration baru (D-05).

**Dokumen terdampak.** `docs/PHASE_6_SPECIFICATION.md` (§3.1, §13.8), `docs/PRD.md` bila aturan tenggat dicatat.

**Tautan proposal.** 5.3 dan 8.5.

**Riwayat revisi entri.** v1.0: status menunggu keputusan. v2.0: dicabut dan diganti jadwal kontrak. v2.1: jadwal dipastikan berada pada transaksi, bukan kontrak (PT-01, PT-02). v2.2: mekanisme penghapusan kolom ditetapkan (D-05).

---

### DC-09 Nomor transaksi lama

**Identitas.** Kebijakan terhadap nomor transaksi yang sudah ada.

**Rancangan awal.** Nomor format bebas, tanpa aturan migrasi.

**Rancangan yang diusulkan.** Tidak ada kebijakan khusus karena belum ada data transaksi lama.

**Alasan.** Tidak ada baris yang perlu dimigrasikan, sehingga pertanyaan ini tidak relevan.

**Status keputusan.** `Ditutup`. Dihapus dari daftar keputusan terbuka.

**Dokumen terdampak.** Tidak ada.

**Tautan proposal.** 5.1 dan 12.1.

**Riwayat revisi entri.** v1.0: menunggu keputusan. v2.0: ditutup.

---

### DC-10 Unggah ulang bukti pembayaran

**Identitas.** Aturan penggantian berkas bukti pada pencatatan pembayaran.

**Rancangan awal.** Pembayaran tidak dapat diubah atau dihapus (`docs/PHASE_6_SPECIFICATION.md:208`); belum ada atribut berkas.

**Rancangan yang diusulkan.** Unggah ulang pada pencatatan yang sama menimpa berkas sebelumnya. Unggahan untuk pencatatan lain tidak boleh menimpa bukti pencatatan berbeda. Tidak ada route edit atau hapus pembayaran. Berkas lama dihapus hanya setelah berkas baru tersimpan dan database diperbarui. Penyimpanan privat dengan nama unik dan akses melalui route ber-otorisasi.

**Alasan.** Kesalahan unggah perlu dapat diperbaiki tanpa melanggar kekekalan data pembayaran.

**Status keputusan.** `Ditetapkan` (OD-09, PT-06, D-04). Route dan pola path pada IM-03.

**Dokumen terdampak.** `docs/PRD.md`, `docs/PHASE_6_SPECIFICATION.md`, `reference.md`.

**Tautan proposal.** 5.6 dan 11.1 (K-05).

**Riwayat revisi entri.** v1.0: menunggu keputusan. v2.0: ditetapkan menimpa pada pencatatan yang sama. v2.1: urutan hapus berkas lama menjadi final (PT-06). v2.2: penyimpanan privat dan akses ber-otorisasi final (D-04).

---

### DC-11 Jadwal jatuh tempo pada transaksi

**Identitas.** Mengganti tenggat berbasis penerbitan invoice dengan jadwal kesepakatan yang diinput Admin saat membuat transaksi.

**Rancangan awal.** Satu `invoice.tanggal_jatuh_tempo` dari `issuedAt + 48 jam`; tidak ada jadwal pada transaksi atau kontrak.

**Rancangan yang diusulkan.**

- Jadwal diinput Admin saat membuat transaksi pengadaan dan disimpan pada `transaksi_pengadaan`.
- `lunas`: satu tanggal jatuh tempo pelunasan.
- `dp_lunas`: tanggal jatuh tempo DP dan tanggal jatuh tempo pelunasan; DP lebih dahulu, lalu pelunasan.
- Tanggal jatuh tempo DP harus lebih awal daripada tanggal pelunasan.
- Jadwal tercantum dalam kontrak dan dapat disesuaikan selama transaksi masih Draft atau Ditolak/Revisi.
- Invoice tidak menyimpan atribut tanggal jatuh tempo; invoice membaca dan menampilkan jadwal dari transaksi terhubung.
- `tanggal_jatuh_tempo_pelunasan` DATE NOT NULL; `tanggal_jatuh_tempo_dp` DATE NULL; `persentase_dp` DECIMAL(5,2) NULL.

**Alasan.** Tenggat harus berasal dari kesepakatan, bukan dari jam penerbitan dokumen.

**Status keputusan.** `Ditetapkan` (keputusan C, PT-01, PT-02, PT-11, D-01).

**Dokumen terdampak.** `docs/PRD.md`, `reference.md` (transaksi dan invoice), `docs/PHASE_6_SPECIFICATION.md` (§3.1, §13.8).

**Tautan proposal.** 5.3, 8.1, 8.5.

**Riwayat revisi entri.** v2.0: jadwal pada kontrak, letak dan pemetaan invoice masih terbuka. v2.1: jadwal final pada `transaksi_pengadaan`, invoice tanpa atribut (PT-01, PT-02), urutan tanggal final (PT-11). v2.2: tipe dan nullability kolom final (D-01). Catatan risiko v2.0 tentang letak jadwal tidak lagi berlaku.

---

### DC-12 Penguncian seluruh isi kontrak

**Identitas.** Menetapkan cakupan dan masa berlaku kunci kontrak.

**Rancangan awal.** `LOCKED_STATUSES` memuat `ditolak`, `diajukan`, `disetujui`, `valid` (`app/Models/Kontrak.php:12`); kunci terutama menyangkut harga, ditegakkan pada detail dan penawaran.

**Rancangan yang diusulkan.**

| Kondisi | Hak perubahan |
|---|---|
| Draft / penyusunan awal | seluruh isi kontrak |
| Ditolak/Revisi | seluruh isi kontrak, lingkup sama dengan penyusunan awal |
| Diajukan | terkunci |
| Disetujui / Valid | terkunci |

Cakupan: detail kebutuhan, spesifikasi, nilai transaksi, komponen komersial, skema pembayaran, persentase dan nominal DP, tanggal jatuh tempo, dan informasi lain dalam kontrak. Tidak ada pembatasan khusus untuk atribut pembayaran.

**Alasan.** Admin memerlukan kebebasan yang sama saat menyusun awal maupun merevisi.

**Status keputusan.** `Ditetapkan` (keputusan D, PT-08, PT-09, PT-10).

**Dokumen terdampak.** `docs/PRD.md` (alur kontrak), `docs/PHASE_6_SPECIFICATION.md` bila menyebut penguncian, `docs/IMPLEMENTATION_PLAN.md` (Phase 5).

**Tautan proposal.** 5.4, 7.2, 11.1 (K-01, K-02, K-03).

**Catatan.** Bertentangan dengan perilaku saat ini pada tiga titik: `ditolak` masih terkunci, `revisi()` masih mengembalikan status ke Draft, dan form transaksi belum memeriksa kunci. Ketiganya diselesaikan sebagai keputusan oleh PT-08 dan PT-09; kode belum diubah.

**Riwayat revisi entri.** v2.0: kunci seluruh isi, perlakuan `ditolak` masih terbuka. v2.1: status revisi tetap `Ditolak/Revisi`, revisi dilakukan pada transaksi, penguncian transaksi dan sumber nilai kontrak ditetapkan (PT-08, PT-09, PT-10).

---

### DC-13 Pemeriksaan Direktur menyeluruh

**Identitas.** Menetapkan cakupan informasi yang diperiksa Direktur.

**Rancangan awal.** Halaman Direktur memakai `x-kontrak-summary` dan menampilkan informasi kontrak, rincian kebutuhan, dan total; blok pembayaran tidak ada, hanya tanggal jatuh tempo invoice (`direktur/kontrak/show.blade.php:87`).

**Rancangan yang diusulkan.** Pemeriksaan memuat seluruh detail transaksi ditambah informasi pembayaran: skema, persentase dan nominal DP, sisa pelunasan, tanggal jatuh tempo DP dan/atau pelunasan. Tidak ada tampilan sebagian. Tanggal jatuh tempo dibaca dari transaksi, memakai komponen dan tata letak yang ada.

**Alasan.** Persetujuan Direktur harus berdasarkan gambaran lengkap, termasuk komitmen pembayaran.

**Status keputusan.** `Ditetapkan` (keputusan E, PT-02, D-06).

**Dokumen terdampak.** `docs/PRD.md` (peran Direktur), `docs/PHASE_6_SPECIFICATION.md` bila menyebut tampilan Direktur, `docs/UI_GUIDELINES.md` bila pola ringkasan berubah.

**Tautan proposal.** 5.5 dan 9.2.

**Riwayat revisi entri.** v2.1: sumber tanggal jatuh tempo dipastikan dari transaksi (PT-02). v2.2: komponen tanpa redesign ditegaskan (D-06).

---

### DC-14 Konsolidasi keputusan teknis PT-01–PT-11

**Identitas.** Mencatat sebelas keputusan teknis final yang menetapkan lokasi data, alur revisi, penguncian, dan sumber nilai kontrak.

**Rancangan awal.** Versi 2.0 masih menyisakan PT-01 sampai PT-11 sebagai usulan, termasuk pertanyaan letak atribut skema dan jadwal, pemetaan tanggal jatuh tempo invoice, perlakuan status `ditolak`, dan penjagaan perubahan setelah pengajuan.

**Rancangan yang diusulkan.**

- PT-01: tanggal jatuh tempo diinput Admin saat transaksi dibuat dan disimpan pada `transaksi_pengadaan`; ditampilkan dalam kontrak; menjadi sumber tanggal jatuh tempo invoice.
- PT-02: invoice tidak menyimpan atribut tanggal jatuh tempo; membaca jadwal dari transaksi.
- PT-03: `skema_pembayaran`, `persentase_dp`, `tanggal_jatuh_tempo_dp`, `tanggal_jatuh_tempo_pelunasan` pada `transaksi_pengadaan`; `lunas` satu tanggal; `dp_lunas` persentase dan dua tanggal; 0% < DP < 100%; pembulatan rupiah; sisa dari DP aktual; invoice 100%.
- PT-04: `GFM/TRX/{TAHUN}/{URUT}`, tahun dari `created_at` `Asia/Jakarta`; `created_at` otomatis dan tidak diubah; tanpa `updated_at`; nomor backend, unik, aman terhadap konkurensi, dengan retry.
- PT-05: `file_bukti_pembayaran` VARCHAR(255) pada `pembayaran`; path privat; satu bukti per pencatatan; terpisah dari kuitansi.
- PT-06: bukti wajib; PDF/JPG/PNG; maksimal 5 MB; privat; penggantian hanya pada pencatatan yang sama; bukti DP dan pelunasan terpisah; berkas lama dihapus setelah berkas baru tersimpan dan database diperbarui.
- PT-07: vendor hanya barang; `jenis_vendor` dihapus; ketergantungan aplikasi dihilangkan; migration baru; migration lama tidak diubah; penawaran tetap berfungsi; migration tidak dijalankan sebelum revisi desain dan persetujuan implementasi; rollback tidak memulihkan data.
- PT-08: status tetap `Ditolak/Revisi` selama revisi; hak edit sama dengan penyusunan awal; tanpa mengubah ke Draft; ajukan ulang dari status itu; setelah diajukan terkunci kembali.
- PT-09: transaksi Draft dan Ditolak/Revisi dapat diedit; Diajukan, Disetujui, Valid terkunci; ditegakkan backend; berlaku lagi setelah pengajuan ulang.
- PT-10: nilai kontrak dihitung dari detail transaksi terbaru yang sah; berubah saat Draft/Revisi; terkunci saat diajukan ke atas; invoice memakai `total_harga_jual` transaksi.
- PT-11: `lunas` satu kali pembayaran dengan satu tanggal jatuh tempo; `dp_lunas` DP lebih dahulu, lalu pelunasan; tanggal jatuh tempo DP lebih awal daripada pelunasan.

**Alasan.** Sebelas keputusan ini saling bergantung; membiarkannya sebagai usulan membuat proposal memuat kontradiksi tentang letak data dan alur revisi.

**Status keputusan.** `Ditetapkan` untuk seluruh PT-01–PT-11.

**Dokumen terdampak.** `docs/PRD.md`, `reference.md`, `docs/IMPLEMENTATION_PLAN.md`, `docs/PHASE_6_SPECIFICATION.md`.

**Tautan proposal.** 12.2.

**Catatan.** PT-08 sampai PT-11 versi 2.0 memiliki arti berbeda (perlakuan `LOCKED_STATUSES`, penjagaan perubahan jadwal, teks tombol, urutan tanggal). Arti lama digantikan oleh PT-08 sampai PT-11 pada entri ini; rujukan lama tidak boleh dipakai lagi.

---

### DC-15 Struktur kolom dan detail teknis D-01–D-06

**Identitas.** Menetapkan enam keputusan teknis yang melengkapi PT-01–PT-11: struktur kolom, data lama bukti, penomoran, penyimpanan bukti, strategi migration, dan komponen UI pembayaran.

**Rancangan awal.** Versi 2.1 mencatat D-01–D-06 sebagai detail perancangan yang belum ditetapkan, termasuk tipe SQL, nullability, mekanisme penomoran, penyimpanan berkas, urutan migration, dan bentuk komponen pembayaran.

**Rancangan yang diusulkan.**

- D-01: `transaksi_pengadaan` menerima `skema_pembayaran` VARCHAR(20) NOT NULL, `persentase_dp` DECIMAL(5,2) NULL, `tanggal_jatuh_tempo_dp` DATE NULL, `tanggal_jatuh_tempo_pelunasan` DATE NOT NULL, dan `created_at` DATETIME NOT NULL. Persentase dan tanggal DP hanya untuk `dp_lunas`; tanggal pelunasan wajib kedua skema; `created_at` diisi backend, `Asia/Jakarta`, tidak diedit; tanpa `updated_at`.
- D-02: `file_bukti_pembayaran` VARCHAR(255) NULL. Pencatatan baru wajib berisi bukti; record lama tanpa bukti tidak diberi berkas palsu dan ditampilkan dengan keterangan; nullability hanya untuk data lama.
- D-03: penomoran dengan database locking, unique constraint, pemeriksaan nomor terakhir, dan retry otomatis; tanpa tabel penghitung; format dan tahun tetap; jaminan tidak melebihi mekanisme yang dipilih.
- D-04: private local storage; tidak dapat diakses langsung dari publik; nama berkas unik; akses melalui route ber-autentikasi dan ber-otorisasi; penggantian hanya pada record yang sama; simpan berkas baru, perbarui database, hapus berkas lama; tanpa layanan eksternal.
- D-05: migration baru; migration lama tidak diubah; mencakup atribut transaksi, `file_bukti_pembayaran`, penghapusan `jenis_vendor`, penghapusan `tanggal_jatuh_tempo` invoice; boleh terpisah; urutan mempertimbangkan ketergantungan kode dan kompatibilitas database; belum dijalankan sebelum revisi desain dan persetujuan implementasi.
- D-06: layout, komponen, tipografi, warna, dan panduan UI dipertahankan; pilihan skema memakai komponen form yang ada; `lunas` satu tanggal, `dp_lunas` persentase dan dua tanggal; form pembayaran menyediakan unggahan wajib; riwayat menampilkan bukti tiap pencatatan; tombol unduh kuitansi terlihat tetapi nonaktif dengan keterangan; tanpa redesign.

**Alasan.** Tanpa keputusan ini, tipe kolom, penanganan data lama, mekanisme penomoran, penyimpanan berkas, dan urutan migration masih ambigu meskipun aturan bisnisnya sudah final.

**Status keputusan.** `Ditetapkan` untuk seluruh D-01–D-06.

**Dokumen terdampak.** `reference.md`, `docs/PRD.md`, `docs/IMPLEMENTATION_PLAN.md`, `docs/PHASE_6_SPECIFICATION.md`, `docs/UI_GUIDELINES.md`, `docs/PENDING_TASKS.md`.

**Tautan proposal.** 12.3 dan 12.4.

**Catatan.** D-01–D-06 tidak mengubah keputusan bisnis A–I maupun PT-01–PT-11. Detail implementasi yang bergantung pada kode dan kemampuan database dicatat sebagai IM-01–IM-08.

---

## 4. Penutupan keputusan terbuka versi 1.0

| Kode | Ketetapan | Status |
|---|---|---|
| OD-01 | `created_at` ditambahkan; tanpa `updated_at` | Selesai (DC-01a) |
| OD-02 | tidak relevan, belum ada data | Ditutup (DC-09) |
| OD-03 | nomor tidak dapat diubah Admin | Selesai (DC-01) |
| OD-04 | 48 jam dicabut, jadwal dari transaksi | Selesai (DC-08, DC-11) |
| OD-05 | DP 100% tidak diperbolehkan | Selesai (DC-02) |
| OD-06 | pembulatan ke rupiah terdekat | Selesai (DC-02) |
| OD-07 | bebas saat draft dan revisi, terkunci setelah diajukan | Selesai (DC-12) |
| OD-08 | Direktur melihat seluruh informasi termasuk pembayaran | Selesai (DC-13) |
| OD-09 | unggah ulang menimpa pada pencatatan yang sama | Selesai (DC-10) |
| OD-10 | bukti wajib untuk semua pencatatan | Selesai (DC-04) |
| OD-11 | tombol tampil nonaktif dengan keterangan | Selesai (DC-07) |
| OD-12 | migration khusus setelah persetujuan implementasi | Selesai (DC-03) |

Tidak ada keputusan bisnis terbuka yang tersisa.

## 5. Keputusan teknis final PT-01–PT-11

| Kode | Keputusan | Status |
|---|---|---|
| PT-01 | Tanggal jatuh tempo diinput Admin saat membuat transaksi dan disimpan pada `transaksi_pengadaan`; ditampilkan dalam kontrak; menjadi sumber tanggal jatuh tempo invoice | `Ditetapkan` |
| PT-02 | Invoice tidak menyimpan atribut tanggal jatuh tempo; membaca dan menampilkan jadwal dari transaksi terhubung | `Ditetapkan` |
| PT-03 | Empat atribut pembayaran pada `transaksi_pengadaan`; `lunas` satu tanggal, `dp_lunas` persentase dan dua tanggal; 0% < DP < 100%; pembulatan rupiah; sisa dari DP aktual; invoice 100% | `Ditetapkan` |
| PT-04 | Format dan tahun nomor transaksi; `created_at` otomatis dan tidak diubah; tanpa `updated_at`; backend, unik, aman terhadap konkurensi, dengan retry | `Ditetapkan` |
| PT-05 | `file_bukti_pembayaran` VARCHAR(255) pada `pembayaran`; path privat; satu bukti per pencatatan; terpisah dari kuitansi | `Ditetapkan` |
| PT-06 | Bukti wajib, format dan ukuran, privat; penggantian pada pencatatan yang sama; bukti DP dan pelunasan terpisah; urutan simpan dan hapus | `Ditetapkan` |
| PT-07 | Vendor hanya barang; kolom dihapus; ketergantungan aplikasi dihilangkan; migration baru; migration lama utuh; penawaran tetap berfungsi; rollback tidak memulihkan data | `Ditetapkan` |
| PT-08 | Status tetap `Ditolak/Revisi`; hak edit sama dengan penyusunan awal; tanpa Draft; ajukan ulang; terkunci lagi setelah diajukan | `Ditetapkan` |
| PT-09 | Transaksi Draft dan Ditolak/Revisi dapat diedit; Diajukan, Disetujui, Valid terkunci; ditegakkan backend | `Ditetapkan` |
| PT-10 | Nilai kontrak dari detail transaksi terbaru; bukan salinan terpisah; terkunci saat diajukan ke atas; invoice memakai `total_harga_jual` | `Ditetapkan` |
| PT-11 | `lunas` satu pembayaran satu tanggal; `dp_lunas` DP lalu pelunasan; tanggal DP lebih awal | `Ditetapkan` |

## 6. Keputusan teknis final D-01–D-06

| Kode | Keputusan | Status |
|---|---|---|
| D-01 | Tipe dan nullability lima kolom `transaksi_pengadaan`; persentase dan tanggal DP hanya `dp_lunas`; tanggal pelunasan wajib kedua skema; `created_at` backend, tidak diedit; tanpa `updated_at` | `Ditetapkan` |
| D-02 | `file_bukti_pembayaran` VARCHAR(255) NULL; data baru wajib berisi; data lama tanpa berkas diberi keterangan; nullability hanya untuk data lama | `Ditetapkan` |
| D-03 | Locking, unique, cek nomor terakhir, retry, tanpa tabel penghitung; format dan tahun tetap; tanpa klaim jaminan berlebih | `Ditetapkan` |
| D-04 | Private local storage, nama unik, akses route ber-otorisasi, penggantian pada record yang sama, urutan simpan–update–hapus, tanpa layanan eksternal | `Ditetapkan` |
| D-05 | Migration baru; migration lama tidak diubah; empat perubahan struktur; boleh terpisah; urutan mempertimbangkan kode dan database; belum dijalankan sebelum persetujuan | `Ditetapkan` |
| D-06 | Layout dan panduan UI dipertahankan; perilaku form skema, bukti wajib, riwayat terpisah, tombol unduh nonaktif; tanpa redesign | `Ditetapkan` |

## 7. Detail implementasi yang masih memerlukan pemeriksaan

| Kode | Detail |
|---|---|
| IM-01 | Objek yang dikunci, cara cek nomor terakhir, jumlah retry, dan penanganan kegagalan penomoran |
| IM-02 | Nama berkas migration, urutan persis, dan pemisahan tiap perubahan |
| IM-03 | Nama route unduh dan unggah ulang, middleware, dan pola direktori penyimpanan |
| IM-04 | Sintaks validasi kondisional dan pesan kesalahan |
| IM-05 | Tampilan baris lama tanpa bukti dan teks keterangannya |
| IM-06 | Penanganan nilai lama `invoice.tanggal_jatuh_tempo` saat kolom dihapus |
| IM-07 | Teks, atribut aksesibilitas, dan gaya tombol unduh nonaktif |
| IM-08 | Berkas uji yang berubah dan cakupan uji konkurensi nomor |

Tidak ada item di atas yang mengubah keputusan bisnis atau teknis; seluruhnya detail pelaksanaan yang harus diperiksa saat implementasi.

## 8. Yang sengaja tidak diusulkan

| Hal | Alasan |
|---|---|
| Tabel counter penomoran | ditolak rancangan yang berlaku (`docs/PHASE_6_SPECIFICATION.md:70`, `:340`) dan D-03 |
| Memecah invoice menjadi DP dan pelunasan | bertentangan dengan BR-16 dan keputusan invoice 100% |
| Status “menunggu pelunasan” atau “terlambat” | tidak ada di ERD; menambah nilai enum berarti aturan baru |
| Denda keterlambatan | tidak ada di PRD |
| Payment gateway | di luar ruang lingkup |
| Implementasi PDF | tetap tertunda (`docs/PENDING_TASKS.md:23-47`) |
| Penghapusan `kuitansi.file_kuitansi` | dibiarkan; hanya tidak diisi |
| Audit trail finansial | tidak ada di ERD |
| Salinan data kontrak yang terpisah | PT-08 dan PT-10 menetapkan transaksi sebagai sumber data; salinan akan menciptakan dua kebenaran |
| Alur revisi baru di luar transaksi | revisi dilakukan pada transaksi yang menjadi dasar kontrak |
| Mengubah migration lama | D-05 mewajibkan migration baru |
| Layanan penyimpanan eksternal | D-04 memakai private local storage |

## 9. Riwayat versi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 5 Desember 2026 | DC-01 sampai DC-10; enam keputusan (A-F); dua belas pertanyaan terbuka. |
| 2.0 | 6 Desember 2026 | Keputusan A-I; DC-11 sampai DC-13 ditambahkan; DC-01a dan DC-04 menjadi final; DC-08 dicabut; DC-09 ditutup; DC-10 ditetapkan; seluruh OD selesai kecuali OD-02 yang ditutup. |
| 2.1 | 6 Desember 2026 | DC-14 ditambahkan; PT-01–PT-11 menjadi final; letak skema dan jadwal pindah ke `transaksi_pengadaan`; invoice tanpa atribut jatuh tempo; revisi tanpa Draft; DC-02, DC-04, DC-08, DC-10, DC-11, DC-12, DC-13 diperbarui. |
| 2.2 | 6 Desember 2026 | DC-15 ditambahkan; D-01–D-06 menjadi final (tipe dan nullability kolom, data lama bukti, penomoran, penyimpanan bukti, migration, komponen UI); DC-01, DC-01a, DC-02, DC-03, DC-04, DC-07, DC-08, DC-10, DC-11, DC-13 diperbarui; detail implementasi dicatat sebagai IM-01–IM-08. |

---

**Akhir dokumen.** Entri `Ditetapkan` tetap bukan izin implementasi; dokumen asli harus direvisi lebih dulu.
