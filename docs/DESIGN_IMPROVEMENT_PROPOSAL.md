# Proposal Improvisasi Rancangan GFM-SIP

| Identitas | Keterangan |
|---|---|
| Dokumen | `docs/DESIGN_IMPROVEMENT_PROPOSAL.md` |
| Versi | 2.2 |
| Tanggal | 6 Desember 2026 |
| Menggantikan | Versi 2.1 (6 Desember 2026) |
| Konsolidasi | Keputusan teknis PT-01–PT-11 dan D-01–D-06 (lihat 12.2 dan 12.3) |
| Sifat | Proposal. **Bukan izin implementasi.** Tidak mengubah PRD, ERD, kode, atau database. |
| Acuan | `docs/PRD.md`, `reference.md`, `docs/IMPLEMENTATION_PLAN.md`, `docs/PHASE_6_SPECIFICATION.md`, `docs/PENDING_TASKS.md`, `docs/UI_GUIDELINES.md`, `docs/ERD_ALIGNMENT_AUDIT.md` |
| Pasangan | `docs/DESIGN_CHANGELOG.md` (catatan perubahan per keputusan) |

## 0. Cara membaca dokumen ini

| Label | Arti | Konsekuensi |
|---|---|---|
| `[FINAL]` | Keputusan bisnis atau teknis yang sudah ditetapkan pemilik proyek. | Menjadi dasar revisi rancangan, belum menjadi kode. |
| `[USULAN]` | Detail perancangan dari audit ini, belum disetujui. | Tidak boleh dijalankan dan tidak boleh dibaca sebagai aturan. |
| `[DICABUT]` | Aturan lama yang sudah tidak berlaku. | Tidak boleh dipakai sebagai acuan. |

Yang sudah ditetapkan adalah aturan, nama atribut, lokasi data, tipe kolom, dan nullability sesuai 8.1 dan 8.3. Nama route, pola nama berkas, isi pesan, dan urutan berkas migration tetap ditentukan saat implementasi.

Tidak ada keputusan bisnis maupun teknis yang terbuka: PT-01–PT-11 dan D-01–D-06 sudah ditetapkan. Detail implementasi yang masih perlu diperiksa terhadap kode dan kemampuan database dikumpulkan pada 12.4.

---

## 1. Latar belakang dan tujuan

Phase 1-6 sudah diimplementasikan dan diuji. Pengujian manual Phase 6 menghasilkan tujuh temuan. Audit read-only menyimpulkan tidak ada pelanggaran terhadap rancangan asli, tetapi beberapa kebutuhan tidak dapat ditampung rancangan yang berlaku.

Versi 1.0 mencatat enam keputusan (A-F) dan dua belas pertanyaan terbuka. Versi 2.0 menutup seluruh pertanyaan itu dan menambah tiga keputusan (jadwal jatuh tempo, penguncian, pemeriksaan Direktur). Versi 2.1 mengonsolidasikan sebelas keputusan teknis (PT-01–PT-11) yang menetapkan lokasi data dan alur revisi. Versi 2.2 menetapkan enam keputusan teknis (D-01–D-06) yang melengkapi struktur kolom, penanganan data lama, penomoran, penyimpanan bukti, strategi migration, dan komponen UI pembayaran.

Tujuan:

1. Mencatat aturan final tanpa sisa pertanyaan bisnis atau teknis.
2. Menetapkan lokasi data, struktur kolom, dan sumber nilai kontrak.
3. Memisahkan tegas keputusan yang sudah disetujui dari detail implementasi yang masih harus diperiksa.
4. Mencatat selisih antara keputusan baru dan perilaku implementasi saat ini, tanpa menyelesaikannya sendiri.

### 1.1 Ringkasan sembilan keputusan

| Kode | Keputusan | Status | Ringkas | Rujukan teknis |
|---|---|---|---|---|
| A | Nomor transaksi otomatis | `[FINAL]` | `GFM/TRX/{TAHUN}/{URUT}`, tahun dari `created_at` zona `Asia/Jakarta`, tidak dapat diubah Admin | PT-04, D-03 |
| B | Skema pembayaran | `[FINAL]` | `lunas` atau `dp_lunas`; DP default 30%, harus >0% dan <100%; invoice tetap 100% nilai kontrak | PT-03, PT-11, D-01 |
| C | Jadwal jatuh tempo | `[FINAL]` | diinput Admin saat membuat transaksi, disimpan pada transaksi; satu atau dua tanggal; tercantum dalam kontrak | PT-01, PT-02, PT-11, D-01 |
| D | Penguncian dan revisi kontrak | `[FINAL]` | bebas saat draft dan revisi; terkunci saat diajukan, disetujui, valid; revisi tanpa kembali ke Draft | PT-08, PT-09, PT-10 |
| E | Pemeriksaan Direktur | `[FINAL]` | memeriksa seluruh kontrak termasuk informasi pembayaran | PT-01, PT-02, D-06 |
| F | Bukti pembayaran | `[FINAL]` | wajib pada setiap pencatatan; satu berkas per pencatatan; unggah ulang menimpa berkas pada pencatatan yang sama | PT-05, PT-06, D-02, D-04 |
| G | Vendor | `[FINAL]` | hanya untuk barang; `jenis_vendor` dihapus | PT-07, D-05 |
| H | Tombol unduh kuitansi | `[FINAL]` | tampil nonaktif dengan keterangan; aktif setelah PDF benar-benar ada | D-06 |
| I | Navigasi dan empty state | `[FINAL]` | tambah Klien dari form transaksi, tambah Vendor dari form penawaran | - |

### 1.2 Perubahan dari versi 1.0

| Hal | Versi 1.0 | Versi 2.2 |
|---|---|---|
| `created_at` | usulan | `[FINAL]` DATETIME NOT NULL, diisi backend; `updated_at` tidak diperlukan untuk penomoran |
| Batas DP | maksimal 100% | harus lebih besar dari 0% dan kurang dari 100% |
| Jatuh tempo | 48 jam, belum diputuskan | dicabut; jadwal kesepakatan pada `transaksi_pengadaan` |
| Letak skema dan jadwal | di kontrak (usulan) | `[FINAL]` pada `transaksi_pengadaan` |
| Tanggal jatuh tempo invoice | kolom sendiri pada invoice | dibaca dari transaksi; kolom invoice dihapus melalui migration baru |
| Penguncian | hanya harga dan atribut tertentu | seluruh isi kontrak dan data transaksi yang memengaruhi kontrak |
| Revisi kontrak | harus kembali ke Draft | tetap `Ditolak/Revisi`; ruang lingkup sama dengan penyusunan awal |
| Nilai kontrak | berpotensi salinan terpisah | dihitung dari detail transaksi terbaru |
| Bukti pembayaran | opsional | wajib, satu berkas per pencatatan |
| Penggantian bukti | belum diputuskan | ditimpa pada pencatatan yang sama; berkas lama dihapus setelah pengganti tersimpan |
| Struktur kolom transaksi | belum ditetapkan | `[FINAL]` D-01: tipe dan nullability lima kolom |
| Data lama tanpa bukti | belum diatur | D-02: `NULL` hanya untuk data lama; tanpa berkas palsu; tampilkan keterangan |
| Mekanisme penomoran | belum ditetapkan | D-03: locking, unique, cek nomor terakhir, retry; tanpa tabel penghitung |
| Penyimpanan bukti | usulan | D-04: private local storage, nama unik, route ber-otorisasi |
| Strategi migration | usulan | D-05: migration baru; migration lama tidak diubah |
| Komponen UI pembayaran | usulan | D-06: komponen dan panduan UI yang ada; tanpa redesign |
| Nomor transaksi lama | perlu kebijakan migrasi | tidak relevan, belum ada data |
| Pertanyaan terbuka | 12 | 0 keputusan bisnis; 0 keputusan teknis |

---

## 2. Rancangan asli sebagai baseline

Bagian ini mencatat kondisi **sebelum** revisi. Kolom yang bertanda `[DICABUT]` tidak boleh dipakai lagi.

### 2.1 Entitas yang terdampak

| Tabel | Kolom aktual | Sumber |
|---|---|---|
| `transaksi_pengadaan` | `id_transaksi`, `id_klien`, `id_pengguna`, `nomor_transaksi` VARCHAR(30) NOT NULL, `tanggal_transaksi`, `nama_proyek`, `jenis_pengadaan` ENUM(`barang`,`jasa`), `deskripsi`, `persentase_markup` DECIMAL(5,2), `status_transaksi`, `total_harga_beli`, `total_harga_jual`. **Tanpa `created_at`; tanpa skema dan jadwal pembayaran** | `database/migrations/2026_11_30_193000_create_transaksi_pengadaan_table.php:14-33`; `app/Models/TransaksiPengadaan.php:17` |
| `vendor` | `id_vendor`, `nama_vendor`, `alamat`, `nama_kontak`, `nomor_telepon`, `email`, `jenis_vendor` ENUM(`barang`,`jasa`,`keduanya`) NOT NULL | `database/migrations/2026_11_30_192500_create_vendor_table.php:14-23`; `reference.md:75-83` |
| `kontrak` | `id_kontrak`, `id_transaksi` UNIQUE, `id_pengguna` NULL, `nomor_kontrak` UNIQUE, tiga tanggal, `status_kontrak` ENUM(6), `file_kontrak` NULL, `catatan_penolakan`. Tanpa skema, jadwal, atau nilai tersimpan | `database/migrations/2026_11_30_210200_create_kontrak_table.php:11-35` |
| `invoice` | `id_invoice`, `id_kontrak` UNIQUE, `nomor_invoice` UNIQUE, `tanggal_terbit`, `tanggal_jatuh_tempo` NULL, `total_tagihan`, `total_terbayar`, `status_invoice` ENUM(3) | `database/migrations/2026_11_30_210400_create_invoice_table.php:11-27` |
| `pembayaran` | `id_pembayaran`, `id_invoice`, `tanggal_pembayaran`, `jumlah_pembayaran`, `metode_pembayaran` VARCHAR(50), `keterangan` NULL. **Tanpa atribut berkas** | `database/migrations/2026_11_30_210600_create_pembayaran_table.php:11-25` |
| `kuitansi` | `id_kuitansi`, `id_pembayaran` UNIQUE, `nomor_kuitansi` UNIQUE, `tanggal_terbit`, `jumlah_pembayaran`, `file_kuitansi` NULL (tidak pernah diisi) | `reference.md:182-191` |

### 2.2 Penomoran yang berlaku

| Dokumen | Format | Tahun dari | Mekanisme |
|---|---|---|---|
| Invoice | `GFM/INV/{TAHUN}/{URUT}` | `issuedAt` | maksimum per prefix + 1, kunci baris kontrak, unique + retry 5x |
| Kuitansi | `GFM/KWT/{TAHUN}/{URUT}` | `receiptCreatedAt` | maksimum per prefix + 1, kunci baris invoice |
| Kontrak | `GFM/KTR/{1\|2}/{TAHUN}/{URUT}` | `now()->year` | maksimum per prefix + 1, kunci baris transaksi |
| Transaksi pengadaan | tidak ada aturan | - | input manual, validasi unik |

Sumber: `docs/PHASE_6_SPECIFICATION.md:306-353`; `app/Http/Controllers/Administrasi/KontrakController.php:87-129`, `:297-325`; `reference.md:103`, `:430`, `:558`. Tidak ada tabel counter (`docs/PHASE_6_SPECIFICATION.md:70`, `:340`).

### 2.3 Alur finansial saat ini

```
Kontrak valid
   |  InvoiceIssuanceService::issue
   v
Invoice: total_tagihan = total_harga_jual penuh
         tanggal_terbit  = issuedAt
         jatuh_tempo     = issuedAt + 48 jam        [DICABUT]
         status          = belum_dibayar
   |  PaymentService::createPayment (1..n kali)
   v
Pembayaran -> Kuitansi otomatis
   |
   v
total_terbayar dan status_invoice dihitung dari SUM(pembayaran)
```

`tanggal_jatuh_tempo` berasal dari `app/Services/Finance/InvoiceIssuanceService.php:99`. Aturan 48 jam **dicabut** dan tidak digantikan kolom invoice; lihat 5.3.

### 2.4 Hak akses finansial

| Tindakan | Admin | Direktur | Penerima Lapangan |
|---|---|---|---|
| Terbitkan invoice | Ya | Tidak | Tidak |
| Lihat invoice, pembayaran, kuitansi | Ya | Ya | Tidak |
| Catat pembayaran | Ya | Tidak | Tidak |
| Ubah atau hapus data finansial | Tidak | Tidak | Tidak |

Sumber: `routes/web.php:84-101`; `docs/PHASE_6_SPECIFICATION.md:516-527`.

### 2.5 Yang sudah ditunda

PDF invoice dan kuitansi: `INV-PDF-01..04` dan `KWT-PDF-01..04` berstatus `Belum Dikerjakan`, `IMP-PDF-01..03` berstatus `Menunggu Persetujuan` (`docs/PENDING_TASKS.md:23-47`). `composer.json` tidak memuat pustaka PDF. `kuitansi.file_kuitansi` tidak diisi (`docs/PHASE_6_SPECIFICATION.md:224`), dan `:633` melarang PDF disimpan ke kolom itu.

---

## 3. Temuan pengujian manual

### 3.1 Tidak ada navigasi tambah Klien dari form transaksi

- **Kondisi aktual.** Form hanya berisi dropdown klien (`resources/views/administrasi/transaksi-pengadaan/_form.blade.php:26-44`); tidak ada tautan dan tidak ada empty state.
- **Dasar dokumen.** FR-03 (`docs/PRD.md:228-234`) menempatkan klien sebagai data master; FR-04 (`:236-239`) menyatakan transaksi terhubung dengan klien.
- **Analisis.** Bukan pelanggaran; hambatan alur. Tanpa empty state, dropdown kosong tidak menjelaskan apa pun.
- **Keputusan pengguna.** `[FINAL]` tambah navigasi ke pembuatan Klien dan empty state.
- **Konsekuensi.** Murni UI; tidak ada perubahan skema.

### 3.2 Nomor transaksi masih diinput manual

- **Kondisi aktual.** Input teks bebas (`_form.blade.php:2-13`), wajib, maks 30, unik (`StoreTransaksiPengadaanRequest.php:29`), dan masih dapat diubah saat edit (`UpdateTransaksiPengadaanRequest.php:33-38`).
- **Dasar dokumen.** ERD hanya menetapkan `VARCHAR(30)` dan keunikan (`reference.md:103`, `:430`, `:558`). Tidak ada format di PRD, ERD, implementation plan, maupun spesifikasi mana pun.
- **Analisis.** Aturannya tidak pernah ada, bukan implementasi yang salah. `created_at` juga belum ada, padahal keputusan A memerlukannya.
- **Keputusan pengguna.** `[FINAL]` nomor otomatis, tahun dari `created_at` zona `Asia/Jakarta`, urut per tahun, tidak dapat diubah Admin. Belum ada data transaksi lama.
- **Konsekuensi.** Aturan bisnis baru: PRD, `created_at`, generator, dua Form Request, dua view, dan 19 berkas uji.

### 3.3 Tidak ada navigasi tambah Vendor dari form penawaran

- **Kondisi aktual.** Dropdown vendor dari `eligibleVendors()` (`PenawaranVendorController.php:200-206`), tanpa tautan dan tanpa empty state (`.../penawaran-vendor/_form.blade.php:2-16`).
- **Dasar dokumen.** FR-03 (`docs/PRD.md:228-234`); FR-06 (`:249-253`) membatasi penawaran vendor pada pengadaan barang.
- **Analisis.** Kasus terburuk: tanpa vendor layak, form tidak dapat dikirim tanpa penjelasan.
- **Keputusan pengguna.** `[FINAL]` tambah navigasi dan empty state.
- **Konsekuensi.** Murni UI.

### 3.4 Form Vendor memiliki pilihan jenis Vendor

- **Kondisi aktual.** Tiga opsi `barang`/`jasa`/`keduanya` (`vendor/_form.blade.php:14-26`), divalidasi (`VendorRequest.php:24`), dipakai menyaring penawaran (`PenawaranVendorController.php:203`), difilter di daftar (`VendorController.php:18-26`), dan tampil sebagai badge (`vendor/index.blade.php:66-79`, `vendor/show.blade.php:16`).
- **Dasar dokumen.** ERD menetapkan ENUM tiga nilai (`reference.md:83`, `:407`, `:533-538`). `docs/ERD_ALIGNMENT_AUDIT.md:90` mencatat kolom ini pernah MISSING lalu ditambahkan.
- **Analisis.** Sesuai rancangan, tetapi tidak pernah terpakai penuh: pengadaan jasa memakai tenaga kerja (`docs/PRD.md:192-214`), sehingga vendor `jasa` tidak pernah bisa dipakai.
- **Keputusan pengguna.** `[FINAL]` hapus `jenis_vendor`; semua vendor adalah vendor barang.
- **Konsekuensi.** Perubahan ERD dan penghapusan kolom; 12 berkas dan 33 rujukan.

### 3.5 Belum ada skema pembayaran dan jadwal jatuh tempo dalam kontrak

- **Kondisi aktual.** `kontrak` tidak memiliki skema, persentase DP, atau tanggal jatuh tempo. Invoice menerbitkan tagihan penuh dan menghitung `issuedAt + 48 jam` (`InvoiceIssuanceService.php:99`).
- **Dasar dokumen.** BR-16 satu kontrak satu invoice (`docs/PRD.md:373-374`); BR-17 banyak pembayaran (`:375-376`); `P6-PAY-03` pembayaran bertahap (`docs/PHASE_6_SPECIFICATION.md:202`). Tidak ada konsep DP, termin, atau jadwal di PRD maupun ERD.
- **Analisis.** DP sebagian terlayani sebagai pencatatan pembayaran, tetapi kesepakatan DP dan tenggatnya tidak tertampung dan tidak terlihat Direktur.
- **Keputusan pengguna.** `[FINAL]` skema `lunas`/`dp_lunas`, DP default 30%, 0% < DP < 100%, pembulatan rupiah, invoice 100%, jadwal jatuh tempo yang diinput saat transaksi dibuat dan disimpan pada transaksi.
- **Konsekuensi.** Perubahan ERD `transaksi_pengadaan` dan `invoice`, perubahan alur penerbitan invoice, pencabutan aturan 48 jam.

### 3.6 Belum ada unggah bukti pembayaran

- **Kondisi aktual.** Form pembayaran hanya memuat tanggal, jumlah, metode, keterangan (`keuangan/pembayaran/create.blade.php:28-86`). Tidak ada rule berkas (`StorePembayaranRequest.php:16-25`) dan tidak ada penyimpanan berkas.
- **Dasar dokumen.** ERD `pembayaran` tanpa atribut berkas (`reference.md:171-180`). FR-13 dan BR-19 menyebut bukti pembayaran sebagai receipt terbitan sistem (`docs/PRD.md:281-283`, `:384-386`). `kuitansi.file_kuitansi` sengaja tidak diisi, dan `docs/PHASE_6_SPECIFICATION.md:633` melarang PDF disimpan di sana.
- **Analisis.** Kuitansi dan bukti pembayaran adalah dua artefak berbeda. Tidak ada kolom sah untuk dokumen eksternal.
- **Keputusan pengguna.** `[FINAL]` bukti **wajib** pada setiap pencatatan, satu berkas per pencatatan, PDF/JPG/PNG, maks 5 MB, privat, terpisah dari kuitansi.
- **Konsekuensi.** Perubahan ERD `pembayaran`, validasi wajib, route berkas, aturan penggantian, konsistensi database dengan penyimpanan.

### 3.7 Belum ada tombol unduh Kuitansi

- **Kondisi aktual.** Halaman kuitansi hanya punya Daftar Kuitansi dan Lihat Invoice (`keuangan/kuitansi/show.blade.php:9-13`); route hanya `index` dan `show` (`routes/web.php:90-91`).
- **Dasar dokumen.** FR-13 mewajibkan receipt terhubung, bukan berkas unduhan (`docs/PRD.md:281-283`). PDF ditunda (`docs/PENDING_TASKS.md:23-47`).
- **Analisis.** Tidak ada tombol karena tidak ada berkas. Tombol tanpa fungsi juga bertentangan dengan `docs/UI_GUIDELINES.md:149-151`.
- **Keputusan pengguna.** `[FINAL]` tombol disiapkan, nonaktif, dengan keterangan bahwa unduhan belum tersedia; aktif setelah PDF diimplementasikan.
- **Konsekuensi.** Pengecualian tertulis terhadap pedoman UI; tanpa route atau fungsi palsu.

---

## 4. Analisis kesenjangan

| Aspek | Rancangan asli | Implementasi aktual | Kesenjangan | Jenis |
|---|---|---|---|---|
| Nomor transaksi | unik, VARCHAR(30) | manual | aturan penomoran tidak ada | aturan baru `[FINAL]` |
| `created_at` transaksi | tidak ada | tidak ada | dasar tahun tidak tersedia | skema `[FINAL]` |
| Skema pembayaran | tidak ada | tidak ada | konsep baru | aturan + skema `[FINAL]` |
| Jadwal jatuh tempo | 48 jam dari invoice | 48 jam | jadwal kesepakatan tidak ada | aturan + skema `[FINAL]` |
| Nilai kontrak | dihitung saat tampil | dihitung saat tampil | sumber data belum dinyatakan | aturan `[FINAL]` |
| Penguncian kontrak | terkunci saat diajukan ke atas | terkunci juga saat `ditolak` | revisi dipaksa ke Draft | konflik, lihat 11 |
| Bukti pembayaran | kuitansi sistem | hanya kuitansi | dokumen eksternal tidak tertampung | aturan + skema `[FINAL]` |
| `jenis_vendor` | ENUM 3 nilai | dipakai menyaring | akan dihapus | skema `[FINAL]` |
| Navigasi master data | terpisah | tanpa tautan | alur kerja | UI `[FINAL]` |
| Unduh kuitansi | tampil di aplikasi | tanpa berkas | PDF tertunda | UI `[FINAL]` |

---

## 5. Usulan per fitur

### 5.1 Nomor transaksi otomatis (A)

**Aturan final.**

- Format `GFM/TRX/{TAHUN}/{NOMOR_URUT}`, urut mulai 001, terpisah per tahun.
- Tahun diambil dari `created_at` dalam zona waktu `Asia/Jakarta`.
- Nomor dibuat backend; Admin tidak dapat mengubahnya.
- `nomor_transaksi` tetap unik.
- Belum ada data transaksi lama; tidak ada kebijakan migrasi nomor.

**Keputusan teknis (PT-04, D-03).** Nomor dibuat backend dengan database locking untuk mengendalikan pembuatan nomor pada tahun yang sama, unique constraint pada `nomor_transaksi`, pemeriksaan nomor terakhir sebelum menghasilkan nomor baru, dan retry otomatis saat terjadi konflik. Tidak ada tabel penghitung baru. `created_at` bertipe DATETIME NOT NULL (D-01), diisi otomatis backend, tidak dapat diedit; `updated_at` tidak ditambahkan hanya untuk penomoran.

**Batas jaminan.** Dokumen ini tidak mengklaim jaminan konkurensi melebihi mekanisme yang dipilih. Objek yang dikunci, cara pemeriksaan nomor terakhir, dan jumlah retry ditentukan saat implementasi sesuai kemampuan MySQL dan Laravel yang dipakai, lalu diverifikasi dengan uji; detailnya tercatat pada 12.4.

**Analisis.** `created_at` belum ada (`TransaksiPengadaan.php:17`, migrasi tanpa timestamps), sehingga kolom itu wajib ditambahkan. Tanpa tabel counter (`docs/PHASE_6_SPECIFICATION.md:70`), jaring pengaman angka ganda adalah unique index `transaksi_pengadaan_nomor_transaksi_unique` yang sudah ada. Transaksi tidak punya baris induk untuk dikunci, sehingga pola kunci baris milik invoice/kontrak tidak dapat dipakai langsung.

**Konsekuensi.** Dua Form Request berhenti menerima nomor; field edit menjadi read-only; generator bertambah; 19 berkas uji menyesuaikan.

### 5.2 Skema pembayaran (B)

**Aturan final.**

- Dua pilihan: `lunas` dan `dp_lunas`.
- `dp_lunas`: persentase DP default 30%, harus lebih besar dari 0% dan kurang dari 100%.
- DP 100% tidak diperbolehkan; pembayaran sekaligus memakai `lunas`.
- Nominal DP = persentase × total nilai kontrak, dibulatkan ke rupiah terdekat.
- Sisa pelunasan = total kontrak − nominal DP aktual setelah pembulatan.
- Invoice tetap 100% nilai kontrak.
- Pembayaran dapat dicatat lebih dari satu kali.

**Keputusan teknis (PT-01, PT-03, D-01).** `skema_pembayaran` VARCHAR(20) NOT NULL, `persentase_dp` DECIMAL(5,2) NULL, `tanggal_jatuh_tempo_dp` DATE NULL, dan `tanggal_jatuh_tempo_pelunasan` DATE NOT NULL disimpan pada `transaksi_pengadaan`. Kontrak dan invoice membaca nilai itu dari transaksi; kontrak tidak menyimpan salinannya. Rincian tipe dan ketentuan per skema pada 8.1.

**Contoh pembulatan.** Total kontrak Rp33.333.333; DP 30% = Rp9.999.999,90 → **Rp10.000.000**; sisa pelunasan Rp23.333.333. Sisa dihitung dari nominal DP **setelah** pembulatan agar DP + pelunasan selalu sama dengan total kontrak.

**Analisis.** Larangan DP 100% menghapus kasus pelunasan nol. Invoice penuh berarti skema adalah acuan kesepakatan, bukan pemecahan tagihan; status invoice tetap dari uang yang benar-benar tercatat.

**Batas default.** D-01 menetapkan nullability, bukan default level database. Angka 30% adalah default bisnis; bila nilai tidak diisi pada `dp_lunas`, validasi menolak, bukan mengisi otomatis.

### 5.3 Jadwal jatuh tempo (C)

**Aturan final.**

- Admin menginput jadwal pembayaran saat membuat transaksi pengadaan; jadwal disimpan pada `transaksi_pengadaan` (PT-01).
- `lunas`: satu tanggal jatuh tempo pelunasan.
- `dp_lunas`: tanggal jatuh tempo DP dan tanggal jatuh tempo pelunasan; pembayaran DP dilakukan lebih dahulu, kemudian pelunasan.
- Tanggal jatuh tempo DP harus lebih awal daripada tanggal jatuh tempo pelunasan (PT-11).
- Jadwal tercantum dalam kontrak.
- Invoice tidak menyimpan atribut tanggal jatuh tempo sendiri; invoice membaca dan menampilkan jadwal dari transaksi yang terhubung (PT-02).
- Jadwal dapat disesuaikan selama kontrak masih dalam penyusunan atau revisi.
- Aturan `issuedAt + 48 jam` **dicabut** dan tidak dipakai lagi.

**Struktur kolom (D-01).** `tanggal_jatuh_tempo_pelunasan` DATE NOT NULL pada kedua skema; `tanggal_jatuh_tempo_dp` DATE NULL hanya untuk `dp_lunas`. `persentase_dp` DECIMAL(5,2) NULL hanya untuk `dp_lunas`.

**Analisis.**

1. Aturan 48 jam adalah satu-satunya tenggat yang ada (`InvoiceIssuanceService.php:99`) dan tidak punya status terlambat, sehingga selama ini hanya informatif. Menggantinya dengan jadwal kesepakatan membuat tenggat berasal dari kontrak, bukan dari jam penerbitan.
2. Karena invoice tidak lagi menyimpan tenggat, `invoice.tanggal_jatuh_tempo` dihapus melalui migration baru (D-05), bukan pada tugas dokumentasi ini. Kolom itu kini terisi nilai lama; penghapusannya menghilangkan nilai tersebut.
3. Selama kolom lama masih ada, layar yang membacanya harus dialihkan ke jadwal transaksi. Contoh: `resources/views/direktur/kontrak/show.blade.php:87` masih menampilkan `$kontrak->invoice->tanggal_jatuh_tempo`; `app/Services/Finance/InvoiceIssuanceService.php:99` masih menulis `+48 jam`.
4. Jumlah tanggal mengikuti skema: `lunas` satu, `dp_lunas` dua. Urutan DP sebelum pelunasan adalah aturan final; larangan tanggal lampau tidak diatur.

### 5.4 Penguncian, revisi, dan sumber nilai kontrak (D)

**Aturan final.**

| Kondisi | Hak perubahan Admin |
|---|---|
| Draft / penyusunan awal | seluruh isi kontrak dapat diubah |
| Ditolak/Revisi | seluruh isi kontrak dapat diubah, dengan ruang lingkup yang sama seperti penyusunan awal |
| Diajukan | seluruh isi terkunci |
| Disetujui / Valid | seluruh isi terkunci |

Yang termasuk “seluruh isi kontrak”: detail kebutuhan dan spesifikasi, nilai transaksi dan komponen komersial, skema pembayaran, persentase dan nominal DP, tanggal jatuh tempo, serta informasi lain yang menjadi bagian kontrak. Tidak boleh ada pembatasan khusus yang hanya berlaku pada atribut pembayaran.

**Prinsip revisi (PT-08).** Transaksi pengadaan adalah sumber data kontrak. Revisi dilakukan pada transaksi pengadaan yang menjadi dasar kontrak; kontrak menampilkan data terbaru dari transaksi tersebut. Status tetap `Ditolak/Revisi` selama Admin mengerjakan revisi, tanpa diubah menjadi Draft. Setelah revisi selesai, Admin mengajukan ulang dari status itu, dan seluruh isi kembali terkunci. Tidak ada salinan data kontrak yang terpisah dan tidak ada alur revisi baru.

**Penguncian transaksi (PT-09).** Aturan yang sama berlaku pada `transaksi_pengadaan` karena transaksi adalah dasar penyusunan kontrak:

| Kondisi transaksi | Data yang memengaruhi kontrak |
|---|---|
| Draft | dapat diedit |
| Ditolak/Revisi | dapat diedit dengan ruang lingkup yang sama seperti penyusunan awal |
| Diajukan, Disetujui, Valid | terkunci |

Penguncian wajib ditegakkan di backend, bukan hanya dengan menyembunyikan atau menonaktifkan elemen UI. Setelah pengajuan ulang, penguncian berlaku kembali.

**Sumber nilai kontrak (PT-10).** Nilai kontrak dihitung dari detail transaksi terbaru yang sah, bukan dari salinan nilai terpisah yang dapat diedit pada kontrak. Saat transaksi Draft atau Ditolak/Revisi, perubahan detail memperbarui perhitungan nilai kontrak. Saat kontrak diajukan, disetujui, atau valid, sumber data terkunci sehingga nilai kontrak tidak berubah. Invoice tetap mengambil `total_harga_jual` transaksi.

**Kondisi implementasi saat ini (belum sesuai).**

- `Kontrak::LOCKED_STATUSES` memuat `ditolak`, `diajukan`, `disetujui`, `valid` (`app/Models/Kontrak.php:12`), dan `isLocked()` juga mengunci permanen bila `tanggal_persetujuan` atau `tanggal_validasi` terisi (`:38-50`).
- `KontrakController::revisi()` hanya menerima status `ditolak` lalu mengembalikannya ke `draft` (`:202-225`). Ini bertentangan dengan PT-08; status seharusnya tetap `Ditolak/Revisi`.
- Kunci ditegakkan pada detail (`DetailPengadaanController.php:175-187`) dan penawaran (`PenawaranVendorController.php:232-247`), bukan pada form transaksi; `TransaksiPengadaanController::update` (`:82-89`) belum memeriksa kunci.
- `DetailPengadaanController::ensurePricingFieldsEditable()` menolak perubahan `harga_beli` dan `jumlah` bila sudah ada penawaran terpilih, bahkan saat draft (`:198-223`). Ini bukan pelanggaran PT-10: harga memang diubah melalui penawaran terpilih agar nilai kontrak tetap berasal dari detail yang sah.

**Konsekuensi.** Perubahan kode diperlukan pada model, dua controller, dan form; seluruhnya menunggu persetujuan implementasi.

### 5.5 Pemeriksaan Direktur (E)

**Aturan final.** Direktur memeriksa seluruh isi kontrak yang memuat seluruh detail transaksi, termasuk skema pembayaran, persentase dan nominal DP, sisa pelunasan, serta tanggal jatuh tempo DP dan/atau pelunasan. Tidak boleh ada tampilan pemeriksaan yang hanya memuat sebagian informasi.

**Kondisi implementasi saat ini.** Halaman Direktur memakai komponen ringkasan bersama (`resources/views/direktur/kontrak/show.blade.php:17`) yang sudah menampilkan informasi kontrak, rincian kebutuhan, harga, dan total (`resources/views/components/kontrak-summary.blade.php:11-160`). Blok informasi pembayaran belum ada; halaman itu hanya menampilkan tanggal terbit dan jatuh tempo invoice (`direktur/kontrak/show.blade.php:87`), yang setelah PT-02 harus dibaca dari jadwal transaksi.

**Keputusan teknis (D-06).** Blok informasi pembayaran memakai komponen, tipografi, warna, dan tata letak yang sudah ada. Tidak ada redesign halaman. Isi blok: skema, persentase DP, nominal DP, sisa pelunasan, dan tanggal jatuh tempo; data dibaca dari transaksi. Teks label mengikuti istilah yang sudah dipakai aplikasi.

### 5.6 Bukti pembayaran wajib (F)

**Aturan final.**

- Wajib diunggah pada **setiap** pencatatan pembayaran, tanpa melihat metode.
- Setiap pencatatan memiliki tepat satu berkas bukti.
- Bukti DP dan bukti pelunasan tersimpan terpisah; pembayaran `lunas` juga memiliki buktinya sendiri.
- Unggah ulang pada pencatatan yang sama menimpa berkas sebelumnya.
- Unggah bukti untuk pencatatan lain tidak boleh menimpa bukti pencatatan berbeda.
- Format PDF, JPG, PNG; maksimal 5 MB; disimpan privat.
- Terpisah dari kuitansi; `kuitansi.file_kuitansi` tidak dipakai.

**Keputusan teknis (PT-05, PT-06, D-02).** `file_bukti_pembayaran` VARCHAR(255) NULL pada `pembayaran`, menyimpan path berkas privat. Nullability hanya untuk kompatibilitas data lama: semua pencatatan baru wajib memiliki bukti, record lama tanpa bukti tidak diberi berkas palsu, dan UI menampilkan keterangan bahwa bukti belum tersedia. Berkas lama baru dihapus setelah berkas pengganti berhasil disimpan dan database berhasil diperbarui.

**Penyimpanan (D-04).** Private local storage Laravel, tidak dapat diakses langsung dari direktori publik, nama berkas unik, akses melalui route yang memeriksa autentikasi dan hak akses, tanpa layanan penyimpanan eksternal.

**Analisis.**

1. Karena wajib, validasi harus `required`, bukan `nullable`. Pembayaran tidak dapat dicatat tanpa berkas. Nullability kolom tidak melonggarkan validasi.
2. Validasi berjalan sebelum token idempotensi diklaim (`PembayaranController::store` memvalidasi lebih dulu), sehingga unggahan yang gagal tidak menghabiskan token. Namun berkas harus dipilih ulang karena input file tidak dapat diisi ulang saat validasi gagal.
3. Satu berkas per pencatatan menuntut penamaan unik yang terikat pada `id_pembayaran`. Penamaan acak bebas dapat menghasilkan dua berkas untuk satu pencatatan atau menimpa pencatatan lain.
4. Urutan simpan berkas baru, perbarui database, lalu hapus berkas lama mencegah kehilangan bukti bila salah satu langkah gagal.

### 5.7 Vendor (G)

**Aturan final.** Vendor hanya untuk pengadaan barang; `jenis_vendor` dihapus dari rancangan, form, validasi, filter, dan logika aplikasi. Keputusan ini menggantikan rekomendasi audit ERD sebelumnya yang menyarankan penambahan `jenis_vendor`.

**Keputusan teknis (PT-07, D-05).** Hilangkan seluruh ketergantungan aplikasi terhadap atribut tersebut, lalu gunakan migration baru untuk menghapus kolom. Migration lama yang sudah dijalankan tidak diubah. Penawaran Vendor harus tetap berfungsi setelah kolom hilang. Migration tidak dijalankan sebelum revisi desain dan persetujuan implementasi. Rollback tidak otomatis memulihkan data kolom yang dihapus.

**Analisis.** Kolom pernah MISSING lalu ditambahkan demi keselarasan ERD (`docs/ERD_ALIGNMENT_AUDIT.md:90`), sehingga audit itu harus diperbarui. Pengadaan jasa tidak terpengaruh karena memakai tenaga kerja. Semua vendor menjadi layak pada penawaran barang, sehingga penyaringan `['barang','keduanya']` hilang.

**Strategi migration (D-05).** Migration baru, terpisah bila perlu; urutan pelaksanaan mempertimbangkan ketergantungan kode dan kompatibilitas database. Rincian pada 8.4 dan 12.4.

### 5.8 Tombol unduh kuitansi (H)

**Aturan final.** Tombol tetap disiapkan pada UI, nonaktif selama PDF belum ada, dengan keterangan bahwa fitur unduh belum tersedia. Tombol diaktifkan setelah PDF benar-benar diimplementasikan. Tidak boleh ada route atau fungsi unduh palsu.

**Analisis.** Tombol nonaktif bertabrakan dengan `docs/UI_GUIDELINES.md:149-151`; konflik diselesaikan dengan pengecualian tertulis, bukan dengan membuat tombol yang berpura-pura berfungsi.

**Keputusan teknis (D-06).** Tombol tetap terlihat, nonaktif, dengan keterangan jelas; memakai komponen tombol yang sudah ada. Teks dan atribut aksesibilitas ditentukan saat implementasi tanpa mengubah panduan UI.

### 5.9 Navigasi dan empty state (I)

**Aturan final.** Form transaksi menyediakan navigasi menambah Klien; form penawaran vendor menyediakan navigasi menambah Vendor; keduanya menyediakan empty state ketika data belum ada.

**Usulan `[USULAN]`.** Tautan sekunder ke halaman pembuatan, dibuka di tab baru agar isian tidak hilang, memakai komponen `x-empty-state` yang sudah ada. Tidak menambah modal baru.

---

## 6. Perbandingan sebelum dan sesudah

| Objek | Sebelum | Sesudah | Status |
|---|---|---|---|
| `nomor_transaksi` | input manual, dapat diubah | dibuat backend, `GFM/TRX/{TAHUN}/{URUT}`, tidak dapat diubah | `[FINAL]` |
| `transaksi_pengadaan.created_at` | tidak ada | DATETIME NOT NULL, diisi backend, tidak diubah | `[FINAL]` D-01 |
| Struktur kolom transaksi | tidak ada skema dan jadwal | lima kolom sesuai 8.1 | `[FINAL]` D-01 |
| Letak skema dan jadwal | tidak ada | `transaksi_pengadaan` | `[FINAL]` |
| Jadwal jatuh tempo | `issuedAt + 48 jam` | satu atau dua tanggal dari transaksi, ditampilkan kontrak | `[FINAL]` |
| Tanggal jatuh tempo invoice | kolom sendiri | dibaca dari transaksi; kolom dihapus melalui migration baru | `[FINAL]` D-05 |
| Skema pembayaran | tidak ada | `lunas` atau `dp_lunas` | `[FINAL]` |
| Batas DP | - | 0% < DP < 100%, default bisnis 30% | `[FINAL]` |
| Pembulatan DP | - | ke rupiah terdekat; sisa dari DP aktual | `[FINAL]` |
| Invoice | 100% nilai kontrak | tetap 100% | `[FINAL]` |
| Nilai kontrak | dihitung saat tampil | dihitung dari detail transaksi; tanpa salinan terpisah | `[FINAL]` |
| Revisi kontrak | kembali ke Draft | tetap `Ditolak/Revisi`, lingkup sama dengan penyusunan awal | `[FINAL]` |
| Penguncian | kunci harga dan sebagian isi | seluruh isi kontrak dan data transaksi, ditegakkan backend | `[FINAL]` |
| Pemeriksaan Direktur | ringkasan + rincian | ditambah informasi pembayaran | `[FINAL]` |
| Bukti pembayaran | tidak ada | wajib, satu berkas per pencatatan | `[FINAL]` |
| `file_bukti_pembayaran` | tidak ada | VARCHAR(255) NULL; wajib untuk data baru, NULL hanya data lama | `[FINAL]` D-02 |
| `vendor.jenis_vendor` | ENUM tiga nilai | dihapus | `[FINAL]` |
| Strategi migration | belum diatur | migration baru; migration lama tidak diubah | `[FINAL]` D-05 |
| Komponen UI pembayaran | form sederhana | perilaku D-06 tanpa redesign | `[FINAL]` |
| Tombol unduh kuitansi | tidak ada | nonaktif dengan keterangan | `[FINAL]` |
| Navigasi master data | tidak ada | tautan + empty state | `[FINAL]` |

---

## 7. Perubahan proses bisnis

### 7.1 Pembuatan transaksi

```
SEBELUM
Admin mengetik nomor -> isi data -> simpan

SESUDAH
Admin isi data transaksi (klien, proyek, jenis, deskripsi)
Admin pilih skema pembayaran dan isi jadwal jatuh tempo
   - lunas    : 1 tanggal pelunasan
   - dp_lunas : tanggal DP (lebih awal) + tanggal pelunasan
Simpan
Backend mengisi created_at (Asia/Jakarta) dan nomor GFM/TRX/{TAHUN}/{URUT}
```

Nomor tidak lagi menjadi input. Skema dan jadwal menjadi bagian data transaksi, ditampilkan pada kontrak, dan dibaca invoice.

### 7.2 Siklus kontrak dan revisi

```
draft  --ajukan-->  diajukan  --setujui-->  disetujui  --unggah dokumen-->  valid
  ^                    |
  |                    +--tolak-->  ditolak/revisi
  |                                   |
  |                                   | Admin revisi transaksi (status tetap)
  |                                   |
  +---------- ajukan ulang <----------+

Bebas ubah : draft, ditolak/revisi (lingkup sama dengan penyusunan awal)
Terkunci   : diajukan, disetujui, valid
```

Tidak ada langkah “kembalikan ke Draft” pada revisi. Kontrak menampilkan data terbaru dari transaksi; status bertahan `Ditolak/Revisi` sampai diajukan ulang. Implementasi saat ini masih memakai `revisi()` yang mengubah status ke `draft` (`KontrakController.php:202-225`) dan masih mengunci `ditolak` (`Kontrak.php:12`); keduanya perlu disesuaikan saat implementasi.

### 7.3 Pencatatan pembayaran

```
SEBELUM                          SESUDAH
isi tanggal, jumlah,             isi tanggal, jumlah, metode, keterangan
metode, keterangan               unggah bukti pembayaran (WAJIB, 1 berkas)
simpan                           simpan
                                 berkas disimpan privat, terikat id_pembayaran
                                 kuitansi tetap terbit otomatis

Unggah ulang bukti pada pencatatan yang sama:
   simpan berkas baru -> perbarui database -> hapus berkas lama
Unggah bukti pada pencatatan lain: berkas lain, tidak saling menimpa.
```

### 7.4 Vendor

Semua vendor setara. Penyaringan berdasarkan jenis dihapus dari daftar, form, validasi, dan pemilihan penawaran. Alur penawaran tidak berubah urutannya, dan penawaran harus tetap berfungsi setelah kolom dihapus.

---

## 8. Usulan perubahan ERD

> Nama atribut, lokasi tabel, tipe, dan nullability pada 8.1 dan 8.3 `[FINAL]` (PT-01, PT-02, PT-03, PT-05, D-01, D-02). Detail lain tetap ditentukan saat implementasi.

### 8.1 `transaksi_pengadaan`

| Atribut | Tipe | Null | Ketentuan |
|---|---|---|---|
| `nomor_transaksi` | VARCHAR(30) | NOT NULL (sudah berlaku) | `GFM/TRX/{TAHUN}/{URUT}`, dibuat backend, unik, tidak dapat diubah Admin |
| `created_at` | DATETIME | NOT NULL | diisi otomatis backend, zona `Asia/Jakarta`, tidak dapat diedit |
| `skema_pembayaran` | VARCHAR(20) | NOT NULL | `lunas` atau `dp_lunas` |
| `persentase_dp` | DECIMAL(5,2) | NULL | hanya untuk `dp_lunas`; 0 < nilai < 100; default bisnis 30% |
| `tanggal_jatuh_tempo_dp` | DATE | NULL | hanya untuk `dp_lunas`; harus lebih awal daripada tanggal pelunasan |
| `tanggal_jatuh_tempo_pelunasan` | DATE | NOT NULL | wajib untuk `lunas` dan `dp_lunas` |

Ketentuan:

- `persentase_dp` dan `tanggal_jatuh_tempo_dp` tidak digunakan pada skema `lunas`.
- `tanggal_jatuh_tempo_pelunasan` wajib pada kedua skema.
- `created_at` tidak dapat diedit setelah dibuat; `updated_at` tidak ditambahkan hanya untuk penomoran.
- Nullability kolom tidak menggantikan validasi: nilai yang wajib per skema tetap divalidasi di backend.
- Nominal DP dan sisa pelunasan tidak disimpan karena keduanya turunan dari total dan persentase.
- Relasi tidak berubah.

### 8.2 `kontrak`

Kontrak tidak menerima atribut skema, persentase, jadwal, atau nilai tersimpan. Seluruh data itu dibaca dari `transaksi_pengadaan` melalui relasi 1:1 yang sudah ada (`id_transaksi` UNIQUE).

| Hal | Ketentuan | Status |
|---|---|---|
| Atribut baru | tidak ada | `[FINAL]` |
| Nilai kontrak | dihitung dari detail transaksi terbaru; bukan salinan yang dapat diedit | `[FINAL]` |
| Tampilan | menampilkan skema, DP, sisa, dan jadwal dari transaksi | `[FINAL]` |

### 8.3 `pembayaran`

| Atribut | Tipe | Null | Catatan | Status |
|---|---|---|---|---|
| `file_bukti_pembayaran` | VARCHAR(255) | NULL | path berkas privat; satu berkas per pencatatan | `[FINAL]` D-02 |

Ketentuan:

- Semua pencatatan pembayaran baru wajib memiliki bukti.
- Record lama yang belum memiliki bukti tidak boleh diberi berkas palsu.
- Record lama tanpa bukti ditampilkan dengan keterangan bahwa bukti belum tersedia.
- Nullability hanya untuk kompatibilitas data lama, bukan untuk melonggarkan validasi pembayaran baru.

### 8.4 `vendor`

| Atribut | Perlakuan | Status |
|---|---|---|
| `jenis_vendor` | dihapus melalui migration baru; migration lama tidak diubah | `[FINAL]` D-05 |

Tidak ada atribut pengganti. Rollback tidak memulihkan data kolom yang dihapus.

### 8.5 `invoice`

| Atribut | Perlakuan | Status |
|---|---|---|
| `tanggal_jatuh_tempo` | dihapus melalui migration baru (D-05); invoice menampilkan jadwal dari transaksi | `[FINAL]` |

`invoice` tetap menyimpan `total_tagihan` = `total_harga_jual` transaksi (100%), `total_terbayar`, dan `status_invoice`. `tanggal_terbit` tidak berubah. Penghapusan kolom menghilangkan nilai tenggat lama; belum ada data produksi.

### 8.6 Dampak pada `reference.md`

| Lokasi | Isi saat ini | Perlu diperbaiki |
|---|---|---|
| `:96-111` | transaksi tanpa `created_at`, skema, dan jadwal | tambah `created_at` DATETIME NOT NULL, `skema_pembayaran` VARCHAR(20) NOT NULL, `persentase_dp` DECIMAL(5,2) NULL, dua tanggal DATE |
| `:143-156` | kontrak tanpa atribut pembayaran | tegaskan kontrak tidak menyimpan skema/nilai; data dibaca dari transaksi |
| `:158-169` | invoice memiliki `tanggal_jatuh_tempo` | hapus atribut; tampilkan jadwal dari transaksi |
| `:171-180` | pembayaran tanpa berkas | tambah `file_bukti_pembayaran` VARCHAR(255) NULL |
| `:75-83`, `:407`, `:533-538` | `jenis_vendor` tiga nilai | dihapus |
| `:430` | aturan unik nomor transaksi | tambah aturan format, pembuatan otomatis, dan retry |

---

## 9. Dampak teknis

### 9.1 Backend

| Area | Dampak | Status |
|---|---|---|
| `TransaksiPengadaanController::store` | membuat `created_at` dan nomor, menyimpan skema dan jadwal | Belum diimplementasikan |
| `TransaksiPengadaanController::update` | menolak perubahan data yang memengaruhi kontrak saat terkunci | Belum diimplementasikan |
| `DocumentNumberGenerator` | metode nomor transaksi: locking, cek nomor terakhir, unique, retry | `[FINAL]` D-03, detail IM-01 |
| `KontrakController` | tidak menyimpan skema/nilai; revisi tanpa mengubah status ke Draft | Belum diimplementasikan |
| `DetailPengadaanController`, `PenawaranVendorController` | perilaku kunci diselaraskan dengan PT-08/PT-09 | Belum diimplementasikan |
| `InvoiceIssuanceService` | tidak lagi menulis `tanggal_jatuh_tempo` | Belum diimplementasikan |
| `PaymentService::createPayment` | menerima dan menyimpan path bukti wajib | Belum diimplementasikan |
| Route berkas bukti | unduh dengan otorisasi; unggah ulang terbatas pada pencatatan yang sama | `[FINAL]` D-04 |
| `VendorController`, `PenawaranVendorController` | hapus filter dan syarat jenis | Belum diimplementasikan |
| Migration baru | empat perubahan struktur sesuai D-05 | `[FINAL]` strategi, detail IM-02 |

### 9.2 Frontend

| Halaman | Dampak |
|---|---|
| Form transaksi | nomor hilang; tambah skema dan jadwal dengan komponen form yang ada; tautan Klien; empty state |
| Form penawaran | tautan Vendor; empty state |
| Form dan detail kontrak | tampilkan skema, persentase, nominal DP, sisa, jadwal dari transaksi |
| Halaman Direktur | blok informasi pembayaran; jadwal dari transaksi |
| Form pembayaran | input berkas wajib |
| Detail pembayaran dan riwayat | setiap pencatatan dan buktinya terpisah; baris lama tanpa bukti diberi keterangan |
| Invoice | tampilkan jadwal dari transaksi, bukan kolom invoice |
| Detail kuitansi | tombol unduh terlihat tetapi nonaktif |
| Master vendor | hapus pilihan, filter, dan badge jenis |

### 9.3 Validasi

| Aturan | Ketentuan | Status |
|---|---|---|
| `nomor_transaksi` | tidak diterima dari input | `[FINAL]` |
| `skema_pembayaran` | wajib; `lunas` atau `dp_lunas` | `[FINAL]` |
| `persentase_dp` | wajib bila `dp_lunas`; lebih besar dari 0 dan kurang dari 100 | `[FINAL]` |
| `tanggal_jatuh_tempo_dp` | wajib bila `dp_lunas`; lebih awal daripada tanggal pelunasan | `[FINAL]` |
| `tanggal_jatuh_tempo_pelunasan` | wajib untuk kedua skema | `[FINAL]` |
| `file_bukti_pembayaran` | wajib untuk pencatatan baru; PDF/JPG/PNG; maksimal 5 MB | `[FINAL]` |
| `jenis_vendor` | dihapus | `[FINAL]` |

Larangan tanggal lampau tidak diatur karena tidak disebut dalam keputusan. Sintaks rule dan pesan kesalahan ditentukan saat implementasi. Record lama tanpa bukti tidak divalidasi ulang dan tidak menghalangi tampilan.

### 9.4 Keamanan

| Aspek | Ketentuan |
|---|---|
| Lokasi berkas | private local storage Laravel, bukan direktori publik (`config/filesystems.php:33-39`) |
| Akses | route yang memeriksa autentikasi dan hak akses; hanya Admin dan Direktur; Penerima Lapangan tidak memiliki route |
| Nama berkas | unik, tidak memakai nama asli pengguna |
| Validasi | mime dan ukuran diperiksa di backend; jangan mengandalkan ekstensi |
| Mass assignment | kolom baru masuk `$fillable` secara eksplisit |
| URL | tidak ada URL publik permanen; unduhan melalui controller |
| Penguncian | ditegakkan backend, bukan hanya UI |

### 9.5 Penyimpanan dan konsistensi

| Risiko | Mitigasi |
|---|---|
| Berkas yatim | tulis di dalam transaksi, hapus saat rollback (pola `KontrakController.php:232-261`) |
| Baris tanpa berkas | hanya data lama; tampilkan keterangan; tidak ada backfill dan tidak ada berkas palsu |
| Berkas tertimpa antar pencatatan | nama unik yang terikat pada `id_pembayaran` |
| Berkas hilang saat penggantian | simpan berkas baru, perbarui database, lalu hapus berkas lama |
| Berkas hilang dari disk | unduhan mengembalikan 404 yang jelas, bukan halaman rusak |

---

## 10. Dampak terhadap Phase 1-6

| Phase | Dampak | Uji yang perlu disesuaikan |
|---|---|---|
| 1 | tombol nonaktif menyentuh pedoman UI | ringan |
| 2 | vendor tanpa `jenis_vendor` | `MasterDataVendorTest`, `MasterDataTest`, `SchemaAlignmentTest` |
| 3 | nomor otomatis, `created_at`, skema, jadwal, kunci transaksi, tautan Klien | `TransaksiPengadaanTest`, `PenawaranVendor*`, factory |
| 4 | tidak berubah | tidak |
| 5 | revisi tanpa Draft, kunci transaksi, nilai kontrak dari transaksi, tampilan Direktur | `KontrakTest`, `KontrakWorkflowTest`, `KontrakUiTest`, `KontrakAuthorizationTest` |
| 6 | bukti wajib, invoice tanpa kolom jatuh tempo, jadwal dari transaksi, unduh nonaktif | `InvoiceIssuanceTest`, `PaymentReceiptTest`, `PembayaranTest`, `KuitansiTest`, `FinanceAuthorizationTest` |
| 7 | belum dimulai | tidak sekarang |

Baseline uji terakhir: 310 lulus, 1850 assertion, 0 gagal. 19 berkas uji menyentuh `nomor_transaksi`; 12 berkas menyentuh `jenis_vendor`.

---

## 11. Risiko, konflik, dan mitigasi

### 11.1 Konflik yang ditemukan

| Kode | Konflik | Bukti | Penyelesaian | Status |
|---|---|---|---|---|
| K-01 | Keputusan D menyebut `ditolak` dapat diubah, tetapi kode mengunci `ditolak` dan `revisi()` mengembalikan ke Draft | `app/Models/Kontrak.php:12`, `:38-50`; `KontrakController.php:202-225` | PT-08: status tetap `Ditolak/Revisi`, revisi pada transaksi, kunci dibuka sesuai lingkup penyusunan awal | Selesai secara keputusan; kode belum diubah |
| K-02 | “Seluruh isi kontrak dapat diubah” saat draft, tetapi `harga_beli`/`jumlah` tidak dapat diubah manual bila ada penawaran terpilih | `DetailPengadaanController.php:198-223` | Bukan konflik: harga diubah melalui penawaran terpilih; PT-10 menegaskan nilai kontrak berasal dari detail transaksi terbaru | Selesai |
| K-03 | Form transaksi tidak memeriksa kunci, sehingga data dapat berubah setelah kontrak diajukan | `TransaksiPengadaanController.php:82-89` | PT-09: penguncian transaksi wajib di backend | Selesai secara keputusan; kode belum diubah |
| K-04 | `invoice.tanggal_jatuh_tempo` tidak punya sumber tunggal setelah jadwal menjadi dua tanggal | `InvoiceIssuanceService.php:99`; `direktur/kontrak/show.blade.php:87` | PT-02: invoice tidak menyimpan atribut; tampilkan jadwal dari transaksi; kolom dihapus melalui D-05 | Selesai secara keputusan; kode belum diubah |
| K-05 | Bukti wajib dan dapat ditimpa bersinggungan dengan prinsip pembayaran tidak dapat diubah | `docs/PHASE_6_SPECIFICATION.md:208` | PT-06, D-02, D-04: jalur unggah ulang khusus berkas; tanpa route edit pembayaran | Selesai secara keputusan |
| K-06 | Tombol nonaktif melanggar pedoman UI | `docs/UI_GUIDELINES.md:149-151` | Pengecualian tertulis; aktif setelah PDF tersedia | Diterima |

### 11.2 Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| `created_at` hanya ada setelah migrasi | nomor transaksi tidak dapat dibuat untuk data lama | belum ada data; urutan migration harus benar (D-05) |
| DP mendekati 100% | sisa pelunasan sangat kecil | validasi < 100% mencegah nol; sisa minimum tidak diatur |
| Bukti wajib membuat pencatatan gagal bila unggahan gagal | Admin tidak dapat mencatat pembayaran | pesan kesalahan jelas; berkas dipilih ulang |
| Penghapusan `jenis_vendor` destruktif | nilai lama hilang; rollback tidak memulihkannya | migration baru setelah persetujuan implementasi |
| Penghapusan `invoice.tanggal_jatuh_tempo` | nilai tenggat lama hilang | belum ada data produksi; pastikan tampilan sudah membaca jadwal transaksi |
| Urutan migration dan kode tidak sinkron | kolom hilang sebelum kode siap, atau kode membaca kolom yang sudah dihapus | urutan pelaksanaan diperiksa saat implementasi (IM-02) |
| Data lama tanpa bukti | tampilan atau validasi bisa keliru menuntut berkas | keterangan “bukti belum tersedia”; validasi hanya untuk pencatatan baru |
| Dokumen kontrak yang diunggah tidak otomatis mengikuti revisi | berkas bisa lebih lama daripada data transaksi | Admin perlu mengunggah ulang; tidak ada pembaruan otomatis |
| Dua sumber tampilan pembayaran (kontrak dan invoice) | data tidak konsisten di UI | satu komponen ringkasan bersama |

---

## 12. Keputusan dan pekerjaan tertunda

### 12.1 Keputusan bisnis

Tidak ada keputusan bisnis yang terbuka. Seluruh pertanyaan versi 1.0 sudah dijawab:

| Kode | Pertanyaan versi 1.0 | Ketetapan | Status |
|---|---|---|---|
| OD-01 | perlukah `created_at`? | perlu; hanya `created_at`, tanpa `updated_at` | Selesai |
| OD-02 | perlakuan nomor transaksi lama | tidak relevan; belum ada data | Ditutup |
| OD-03 | boleh koreksi nomor? | tidak; Admin tidak dapat mengubah nomor | Selesai |
| OD-04 | apakah 48 jam tetap berlaku? | tidak; diganti jadwal dari transaksi | Selesai |
| OD-05 | apakah DP 100% diizinkan? | tidak | Selesai |
| OD-06 | aturan pembulatan | ke rupiah terdekat; sisa dari DP aktual | Selesai |
| OD-07 | kapan kontrak terkunci? | draft dan revisi bebas; diajukan ke atas terkunci | Selesai |
| OD-08 | apakah Direktur melihat informasi pembayaran? | ya, seluruhnya | Selesai |
| OD-09 | boleh ganti bukti? | ya, menimpa pada pencatatan yang sama | Selesai |
| OD-10 | apakah bukti wajib untuk semua metode? | ya, wajib | Selesai |
| OD-11 | tombol tampil atau disembunyikan? | tampil nonaktif dengan keterangan | Selesai |
| OD-12 | cara menghapus `jenis_vendor` | migration baru setelah revisi desain dan persetujuan implementasi | Selesai |

### 12.2 Keputusan teknis PT-01–PT-11

| Kode | Keputusan | Status |
|---|---|---|
| PT-01 | Tanggal jatuh tempo ditentukan Admin saat membuat transaksi dan disimpan pada `transaksi_pengadaan`; ditampilkan dalam kontrak dan menjadi sumber tanggal jatuh tempo invoice | `[FINAL]` |
| PT-02 | Invoice tidak menyimpan atribut tanggal jatuh tempo; invoice membaca dan menampilkan jadwal dari transaksi terhubung | `[FINAL]` |
| PT-03 | `transaksi_pengadaan` memiliki `skema_pembayaran`, `persentase_dp`, `tanggal_jatuh_tempo_dp`, `tanggal_jatuh_tempo_pelunasan`; `lunas` satu tanggal, `dp_lunas` persentase dan dua tanggal; DP 0–100% eksklusif; pembulatan rupiah; sisa dari DP aktual; invoice 100% | `[FINAL]` |
| PT-04 | Format `GFM/TRX/{TAHUN}/{URUT}`, tahun dari `created_at` `Asia/Jakarta`; `created_at` ditambahkan, otomatis, tidak diubah; tanpa `updated_at`; nomor backend, unik, aman terhadap konkurensi, dengan retry | `[FINAL]` |
| PT-05 | `pembayaran` memiliki `file_bukti_pembayaran` VARCHAR(255) berisi path privat; satu bukti per pencatatan; terpisah dari kuitansi | `[FINAL]` |
| PT-06 | Bukti wajib, PDF/JPG/PNG, maksimal 5 MB, privat; penggantian hanya pada pencatatan yang sama; bukti DP dan pelunasan terpisah; berkas lama dihapus setelah berkas baru tersimpan dan database diperbarui | `[FINAL]` |
| PT-07 | Vendor hanya untuk barang; `jenis_vendor` dihapus; hilangkan ketergantungan aplikasi; migration baru, migration lama tidak diubah; penawaran tetap berfungsi; migration tidak dijalankan sebelum revisi desain dan persetujuan; rollback tidak memulihkan data | `[FINAL]` |
| PT-08 | Status tetap `Ditolak/Revisi` selama revisi; hak edit sama dengan penyusunan awal; tanpa mengubah ke Draft; ajukan ulang dari status itu; setelah diajukan terkunci kembali | `[FINAL]` |
| PT-09 | Penguncian transaksi: Draft dan Ditolak/Revisi dapat diedit; Diajukan, Disetujui, Valid terkunci; ditegakkan backend; berlaku lagi setelah pengajuan ulang | `[FINAL]` |
| PT-10 | Nilai kontrak dihitung dari detail transaksi terbaru yang sah, bukan salinan terpisah; berubah saat Draft/Revisi, terkunci saat diajukan ke atas; invoice memakai `total_harga_jual` transaksi | `[FINAL]` |
| PT-11 | `lunas`: satu kali pembayaran dengan satu tanggal jatuh tempo; `dp_lunas`: DP lebih dahulu, lalu pelunasan; tanggal jatuh tempo DP lebih awal daripada pelunasan | `[FINAL]` |

### 12.3 Keputusan teknis D-01–D-06

| Kode | Keputusan | Status |
|---|---|---|
| D-01 | `skema_pembayaran` VARCHAR(20) NOT NULL; `persentase_dp` DECIMAL(5,2) NULL; `tanggal_jatuh_tempo_dp` DATE NULL; `tanggal_jatuh_tempo_pelunasan` DATE NOT NULL; `created_at` DATETIME NOT NULL; persentase dan tanggal DP hanya untuk `dp_lunas`; tanggal pelunasan wajib kedua skema; `created_at` diisi backend, `Asia/Jakarta`, tidak diedit; tanpa `updated_at` | `[FINAL]` |
| D-02 | `file_bukti_pembayaran` VARCHAR(255) NULL; pencatatan baru wajib berisi bukti; record lama tanpa bukti tidak diberi berkas palsu dan ditampilkan dengan keterangan; nullability hanya untuk data lama | `[FINAL]` |
| D-03 | Penomoran dengan database locking, unique constraint, pemeriksaan nomor terakhir, dan retry otomatis; tanpa tabel penghitung; format dan tahun tetap; jaminan tidak melebihi mekanisme yang dipilih | `[FINAL]` |
| D-04 | Private local storage; tidak dapat diakses langsung dari publik; nama berkas unik; akses melalui route ber-autentikasi dan ber-otorisasi; penggantian hanya pada record yang sama; simpan berkas baru, perbarui database, hapus berkas lama; tanpa layanan eksternal | `[FINAL]` |
| D-05 | Migration baru; migration lama tidak diubah; mencakup penambahan atribut transaksi, `file_bukti_pembayaran`, penghapusan `jenis_vendor`, penghapusan `tanggal_jatuh_tempo` invoice; boleh terpisah; urutan mempertimbangkan ketergantungan kode dan kompatibilitas database; belum dijalankan sebelum revisi desain dan persetujuan implementasi | `[FINAL]` |
| D-06 | Layout, komponen, tipografi, warna, dan panduan UI dipertahankan; pilihan skema memakai komponen form yang ada; `lunas` satu tanggal, `dp_lunas` persentase dan dua tanggal; form pembayaran menyediakan unggahan wajib; riwayat menampilkan bukti tiap pencatatan; tombol unduh kuitansi terlihat tetapi nonaktif dengan keterangan; tanpa redesign | `[FINAL]` |

### 12.4 Detail implementasi yang masih perlu diperiksa

| Kode | Detail | Mengapa belum ditetapkan di sini |
|---|---|---|
| IM-01 | Objek yang dikunci, cara cek nomor terakhir, jumlah retry, dan penanganan kegagalan | bergantung kemampuan MySQL dan Laravel; harus diverifikasi saat implementasi |
| IM-02 | Nama berkas migration, urutan persis, dan apakah tiap perubahan dipisah | D-05 menetapkan pendekatan, bukan nama berkas; urutan harus mempertimbangkan kode |
| IM-03 | Nama route unduh dan unggah ulang, middleware, dan pola direktori penyimpanan | belum ditetapkan; mengikuti pola route yang ada |
| IM-04 | Sintaks validasi kondisional dan pesan kesalahan | aturan sudah final, bentuk teknis belum |
| IM-05 | Tampilan baris lama tanpa bukti dan teks keterangannya | D-02 menetapkan perilaku, bukan teks |
| IM-06 | Penanganan nilai lama `invoice.tanggal_jatuh_tempo` saat kolom dihapus | di luar keputusan dokumentasi; belum ada data produksi |
| IM-07 | Teks, atribut aksesibilitas, dan gaya tombol unduh nonaktif | D-06 menetapkan perilaku, bukan copy |
| IM-08 | Berkas uji yang berubah dan cakupan uji konkurensi nomor | ditentukan saat implementasi |

Tidak ada item di atas yang mengubah keputusan bisnis atau teknis. Seluruhnya detail pelaksanaan.

---

## 13. Dokumen asli yang perlu diperbaiki

| Dokumen | Bagian | Dasar |
|---|---|---|
| `docs/PRD.md` | FR-04: nomor otomatis dan `created_at`; skema dan jadwal pada FR-09/FR-11/FR-12; FR-13 dan BR-19: bukti unggahan wajib berbeda dari receipt; alur revisi tanpa Draft | A, B, C, D, F, PT-08, D-01, D-02 |
| `docs/PRD.md` | FR-03 dan FR-06: vendor hanya untuk barang | G, PT-07 |
| `reference.md` | `transaksi_pengadaan`: `created_at` DATETIME NOT NULL, skema VARCHAR(20) NOT NULL, persentase DECIMAL(5,2) NULL, dua tanggal DATE; `kontrak`: tanpa atribut pembayaran; `invoice`: hapus `tanggal_jatuh_tempo`; `pembayaran`: `file_bukti_pembayaran` VARCHAR(255) NULL; `vendor`: hapus `jenis_vendor`; aturan nomor | A, B, C, F, G, PT-01–PT-07, D-01, D-02, D-05 |
| `docs/IMPLEMENTATION_PLAN.md` | cakupan Phase 2, 3, 5, 6; revisi tanpa Draft; migration baru | A, B, C, D, F, G, PT-08–PT-10, D-05 |
| `docs/PHASE_6_SPECIFICATION.md` | cabut jatuh tempo 48 jam dan kolom invoice; bukti wajib dan penggantiannya; jadwal dari transaksi; tampilan Direktur; tombol unduh nonaktif | C, E, F, H, PT-01, PT-02, PT-06, D-02, D-04, D-06 |
| `docs/PENDING_TASKS.md` | tombol unduh sudah disiapkan, PDF tetap tertunda; butir bukti pembayaran | F, H, D-06 |
| `docs/UI_GUIDELINES.md` | pengecualian tombol nonaktif; komponen pembayaran memakai pola yang ada | H, D-06 |
| `docs/ERD_ALIGNMENT_AUDIT.md` | catat pembalikan keputusan `jenis_vendor` | G, PT-07 |

---

## 14. Urutan revisi yang disarankan

1. Perbarui `reference.md`: tipe kolom transaksi, hapus `tanggal_jatuh_tempo` invoice, tambah bukti pembayaran, hapus `jenis_vendor`, aturan nomor transaksi.
2. Perbarui `docs/PRD.md` untuk aturan bisnis A, B, C, D, F, G dan alur revisi tanpa Draft.
3. Perbarui `docs/PHASE_6_SPECIFICATION.md`: cabut 48 jam dan kolom invoice, tambahkan bukti wajib, penggantian, jadwal dari transaksi, tampilan Direktur, tombol unduh.
4. Perbarui `docs/IMPLEMENTATION_PLAN.md` agar penguncian transaksi, sumber nilai kontrak, dan migration baru masuk cakupan.
5. Selesaikan IM-01 sampai IM-08 sebagai bagian perencanaan implementasi, dengan memeriksa kode dan kemampuan database.
6. Implementasi bertahap: navigasi master data (I), nomor transaksi (A, PT-04, D-03), `jenis_vendor` (G, PT-07, D-05), skema dan jadwal (B, C, PT-01–PT-03, PT-11, D-01), penguncian dan revisi (D, PT-08–PT-10), pemeriksaan Direktur (E, D-06), bukti pembayaran (F, PT-05, PT-06, D-02, D-04), tombol unduh (H, D-06).
7. Terapkan migration baru sesuai D-05 setelah revisi desain dan persetujuan implementasi; urutan dan waktu eksekusi diperiksa terhadap ketergantungan kode.
8. Perbarui uji bersamaan setiap langkah.
9. Phase 7 tetap ditahan sampai revisi dan implementasi di atas selesai.

---

## Lampiran A. Indeks bukti

| Topik | Berkas | Baris |
|---|---|---|
| Nomor transaksi tidak diatur | `reference.md` | 103, 430, 558 |
| Transaksi tanpa timestamps | `database/migrations/2026_11_30_193000_create_transaksi_pengadaan_table.php` | 14-33 |
| Model tanpa timestamps | `app/Models/TransaksiPengadaan.php` | 17 |
| Nomor manual divalidasi | `app/Http/Requests/Administrasi/StoreTransaksiPengadaanRequest.php` | 29 |
| Nomor dapat diedit | `app/Http/Requests/Administrasi/UpdateTransaksiPengadaanRequest.php` | 33-38 |
| Generator nomor | `app/Services/Finance/DocumentNumberGenerator.php` | 10-45 |
| Pola konkurensi | `docs/PHASE_6_SPECIFICATION.md` | 306-353 |
| Jatuh tempo 48 jam | `app/Services/Finance/InvoiceIssuanceService.php` | 99 |
| Invoice menyimpan tenggat | `app/Models/Invoice.php` | 33, 41 |
| Tampilan Direktur memakai tenggat invoice | `resources/views/direktur/kontrak/show.blade.php` | 87 |
| Status invoice dari pembayaran | `app/Services/Finance/PaymentService.php` | 110-127 |
| Kunci kontrak | `app/Models/Kontrak.php` | 12, 38-50 |
| Kunci detail dan penawaran | `app/Http/Controllers/Administrasi/DetailPengadaanController.php`, `PenawaranVendorController.php` | 175-187; 232-247 |
| Aksi revisi mengubah ke Draft | `app/Http/Controllers/Administrasi/KontrakController.php` | 202-225 |
| Harga tidak dapat diubah saat ada penawaran | `app/Http/Controllers/Administrasi/DetailPengadaanController.php` | 198-223 |
| Ringkasan kontrak | `resources/views/components/kontrak-summary.blade.php` | 11-160 |
| `jenis_vendor` ERD | `reference.md` | 83, 407, 533-538 |
| `jenis_vendor` pernah MISSING | `docs/ERD_ALIGNMENT_AUDIT.md` | 90 |
| Penyaringan vendor | `app/Http/Controllers/Administrasi/PenawaranVendorController.php` | 200-206 |
| Penyimpanan privat | `app/Http/Controllers/Administrasi/KontrakController.php` | 232-261 |
| Unduhan ber-otorisasi | `app/Http/Controllers/Administrasi/KontrakController.php` | 272-282 |
| Disk lokal | `config/filesystems.php` | 33-39 |
| Hak akses finansial | `routes/web.php` | 84-101 |
| PDF ditunda | `docs/PENDING_TASKS.md` | 23-47 |
| Larangan simpan PDF di `file_kuitansi` | `docs/PHASE_6_SPECIFICATION.md` | 633 |
| Aturan tombol berfungsi | `docs/UI_GUIDELINES.md` | 149-151 |

---

**Akhir dokumen.** Versi 2.2 hanya bahan revisi rancangan; tidak ada implementasi yang disetujui oleh dokumen ini.
