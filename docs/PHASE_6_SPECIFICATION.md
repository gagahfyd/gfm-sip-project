# Spesifikasi Implementasi Phase 6: Invoice, Pembayaran, dan Kuitansi

**Proyek:** GFM SIP: Sistem Informasi Pengadaan Barang dan Jasa  
**Versi dokumen:** 1.3: klarifikasi implementasi dan keputusan D-02  
**Tanggal revisi:** 5 Desember 2026  
**Acuan produk:** `docs/PRD.md` versi 1.2  
**Acuan data:** `reference.md` versi 1.0  
**Acuan perencanaan:** `docs/IMPLEMENTATION_PLAN.md`  
**Acuan UI:** `docs/UI_GUIDELINES.md`  
**Sifat dokumen:** spesifikasi dan audit. Dokumen ini tidak mengubah kode, migration, model, controller, route, view, konfigurasi, test, database, maupun Git state.  
**Status:** aturan bisnis dan teknis Phase 6 sudah final, kecuali desain dan implementasi PDF yang secara eksplisit ditunda. Dokumen ini belum menjadi izin implementasi.

**Istilah:** **Admin** berarti pengguna dengan role `admin`, yaitu peran yang pada PRD dan UI Phase 5 disebut Staf Administrasi. **Direktur** berarti role `direktur`. **Staf Penerima Lapangan** berarti role `penerima_lapangan`. Tidak ada role baru.

## Notasi sumber keputusan

| Label | Arti |
|---|---|
| `[PRD]` | Ketentuan eksplisit atau turunan langsung dari `docs/PRD.md` versi 1.2. |
| `[ERD]` | Ketentuan eksplisit atau turunan langsung dari `reference.md` versi 1.0. |
| `[KEP]` | Keputusan pengguna yang sudah disetujui untuk Phase 6. |
| `[TEK]` | Detail teknis implementasi; tidak menambah aturan bisnis. |
| `[TUNDA]` | Pekerjaan yang disetujui untuk ditunda dan dicatat pada `docs/PENDING_TASKS.md`. |

## Riwayat revisi

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | Tidak tercatat dalam dokumen | Spesifikasi awal Phase 6. |
| 1.1 | 4 Desember 2026 | Audit terhadap PRD 1.2 dan ERD 1.0. Menghapus fitur pembatalan/penggantian, audit pelaku/waktu, dan tabel counter yang tidak memiliki dasar pada rancangan asli. Mengoreksi hak akses Direktur, status format nomor kuitansi, struktur data, alur penomoran, pengujian, dan urutan implementasi. |
| 1.2 | 5 Desember 2026 | Menetapkan O-01 sampai O-05 dan menunda desain serta implementasi PDF berdasarkan O-06. Menambahkan rujukan ke `docs/PENDING_TASKS.md`. |
| 1.3 | 5 Desember 2026 | Menetapkan D-02: token idempotensi pembayaran sekali pakai. Menegaskan retry seluruh transaksi, satu `issuedAt` pada zona waktu `Asia/Jakarta`, cakupan uji konkurensi/rollback/double-submit, payload eksplisit dan anti-mass-assignment, akses baca Admin/Direktur, serta batas `metode_pembayaran` `VARCHAR(50)`. Mencatat baseline MySQL sebagai prasyarat tanpa menjalankan atau mengubah database. |

---

## 1. Tujuan, ruang lingkup, dan batas

### 1.1 Tujuan

Phase 6 menyediakan pengelolaan keuangan transaksi pengadaan setelah kontrak berstatus `valid`, meliputi:

- penerbitan invoice oleh Admin;
- penampilan invoice di aplikasi;
- perhitungan tanggal jatuh tempo invoice;
- pencatatan pembayaran manual oleh Admin dengan token idempotensi sekali pakai;
- perhitungan total pembayaran dan status invoice;
- pembuatan kuitansi otomatis sebagai bagian dari pencatatan pembayaran;
- penampilan kuitansi di aplikasi;
- pemantauan invoice, pembayaran, dan kuitansi oleh Direktur secara read-only;
- pengecualian seluruh modul keuangan dari akses Staf Penerima Lapangan;
- desain dan implementasi PDF dicatat sebagai pekerjaan tertunda pada `docs/PENDING_TASKS.md`.

### 1.2 Ruang lingkup

| Area | Termasuk Phase 6 |
|---|---|
| Invoice | Penerbitan, daftar, detail. PDF ditunda. |
| Pembayaran | Pencatatan manual dengan token idempotensi, daftar riwayat, validasi batas tagihan. |
| Kuitansi | Penerbitan otomatis, daftar/detail. PDF ditunda. |
| Jatuh tempo | Dihitung otomatis 2 × 24 jam setelah invoice diterbitkan. |
| Status invoice | `belum_dibayar`, `dibayar_sebagian`, `lunas`. |
| Akses | Admin, Direktur read-only, dan pengecualian Staf Penerima Lapangan. |
| PDF | Desain dan implementasi ditunda; lihat `docs/PENDING_TASKS.md`. |

### 1.3 Di luar ruang lingkup

- Pembatalan, penggantian, edit, atau hapus pembayaran. Tidak ada kolom pembatalan, alasan, pelaku, atau relasi pengganti pada ERD.
- Pembatalan, edit, atau hapus invoice.
- Pencatatan pelaku dan waktu penerbitan/pencatatan. Tidak ada kolom audit pada ERD.
- Tabel counter nomor dokumen. Tidak ada tabel tersebut pada ERD.
- Payment gateway, integrasi bank, atau rekonsiliasi otomatis.
- Notifikasi otomatis, portal klien, dan portal vendor.
- Pembatalan kontrak yang sudah `valid`.
- Perhitungan keterlambatan, denda, atau pengingat jatuh tempo.
- Implementasi PDF invoice dan kuitansi sampai desain dan isinya disetujui; lihat `docs/PENDING_TASKS.md`.
- Penyimpanan file PDF permanen untuk invoice dan kuitansi.
- Purchase Order, penerimaan barang, ketidaksesuaian, tindak lanjut, PKS, dan penempatan tenaga kerja.

### 1.4 Batas rancangan

- PRD dan ERD adalah acuan utama. Spesifikasi ini tidak boleh mengubah struktur, relasi, kardinalitas, atau constraint database.
- Tidak ada tabel, kolom, relasi, index, atau constraint baru yang boleh ditambahkan berdasarkan dokumen ini.
- Jika suatu kebutuhan tidak dapat dipenuhi tanpa perubahan rancangan, kebutuhan itu dicatat sebagai keterbatasan, bukan ditambahkan diam-diam.
- Ketidaksempurnaan rancangan tidak menjadi alasan untuk mengubah rancangan secara diam-diam.

### 1.5 Kondisi awal yang relevan

| Aspek | Kondisi |
|---|---|
| Definisi tabel | File migration `invoice`, `pembayaran`, dan `kuitansi` sudah ada. Database MySQL aktual belum menjalankan migration domain; tabel `pengguna`, `kontrak`, `invoice`, `pembayaran`, dan `kuitansi` belum tersedia. Baseline MySQL adalah prasyarat sebelum implementasi; lihat §14.3. |
| Model dan relasi | Model `Invoice`, `Pembayaran`, `Kuitansi`, dan relasi kontrak sudah ada. |
| Controller/request/service/route/view finansial | Belum tersedia. |
| Menu finansial | Belum tersedia. |
| Library PDF | Dompdf disetujui, tetapi belum terpasang pada `composer.json`. |
| Test finansial | Test yang ada bersifat struktural; belum mencakup HTTP, PDF, otorisasi finansial, idempotensi, atau mass assignment. |
| Database test | SQLite `:memory:` dengan `RefreshDatabase`; bukan MySQL dan tidak membuktikan perilaku lock MySQL. |

**Konsekuensi:** spesifikasi ini mendefinisikan perilaku yang harus dibangun. Dokumen ini tidak mengklaim Phase 6 sudah berjalan, tidak memperbaiki baseline database, dan tidak memberi izin menjalankan migration atau mengubah database.

### 1.6 Ringkasan keputusan inti

| Area | Keputusan inti |
|---|---|
| Invoice | Hanya kontrak `valid`; satu invoice per kontrak; nilai dari `total_harga_jual`; total Rp0 ditolak; jatuh tempo 2 × 24 jam; tidak dapat diedit, dihapus, atau dibatalkan. |
| Nomor invoice | `GFM/INV/{TAHUN}/{NOMOR_URUT}`; otomatis; unik; tidak digunakan ulang dalam pemakaian aplikasi. |
| Pembayaran | Manual oleh Admin; banyak pembayaran per invoice; Cash atau Transfer Bank; akumulasi tidak melebihi tagihan; status diturunkan dari pembayaran. |
| Idempotensi pembayaran | Token server-side sekali pakai untuk mengurangi risiko pembayaran tercatat berulang akibat double-submit atau retry request; bukan jaminan exactly-once permanen; tanpa tabel, kolom, atau relasi baru. |
| Kuitansi | Otomatis; satu per pembayaran; nominal sama dengan pembayaran; nomor `GFM/KWT/{TAHUN}/{NOMOR_URUT}`; tanggal terbit saat kuitansi dibuat. |
| Akses | Admin mengelola dan melihat; Direktur melihat secara read-only; Staf Penerima Lapangan tidak memiliki akses. |
| PDF | Dompdf disetujui; desain dan implementasi ditunda ke `docs/PENDING_TASKS.md`; tidak ada file permanen. |

---

## 2. Acuan dan dasar keputusan

### 2.1 Acuan PRD

- FR-11: invoice berkaitan dengan kontrak dan memiliki nilai tagihan serta status pembayaran.
- FR-12: pencatatan pembayaran, banyak pembayaran per invoice, dan status diperbarui berdasarkan pembayaran.
- FR-13: receipt/bukti pembayaran terhubung dengan pembayaran.
- BR-16: setiap kontrak memiliki satu invoice.
- BR-17: satu invoice dapat memiliki beberapa pembayaran.
- BR-18: status invoice ditentukan dari jumlah pembayaran terhadap nilai invoice.
- BR-19: setiap pembayaran memiliki receipt yang terhubung.
- PRD §4.1, §4.2, §4.3: kewenangan Admin, Direktur, dan Staf Penerima Lapangan.
- PRD §8.2: status invoice `belum_dibayar`, `dibayar_sebagian`, `lunas`.

### 2.2 Acuan ERD

- `invoice.id_kontrak` unik, sehingga satu kontrak hanya dapat memiliki satu invoice.
- `invoice.nomor_invoice` unik.
- `kuitansi.id_pembayaran` unik, sehingga satu pembayaran hanya dapat memiliki satu kuitansi.
- `kuitansi.nomor_kuitansi` unik.
- Relasi: kontrak 1:1 invoice; invoice 1:N pembayaran; pembayaran 1:1 kuitansi.
- Tidak ada kolom audit penerbit/pencatat, kolom pembatalan, relasi pembayaran pengganti, atau tabel counter.

### 2.3 Keputusan pengguna yang sudah disetujui

- Invoice hanya dari kontrak `valid`; satu kontrak satu invoice; nilai dari `total_harga_jual`; total Rp0 ditolak; nomor otomatis dengan format `GFM/INV/{TAHUN}/{NOMOR_URUT}`; nomor tidak digunakan ulang; `total_terbayar` mulai 0; status awal `belum_dibayar`; jatuh tempo 2 × 24 jam; invoice tidak dapat diedit/dihapus/dibatalkan; PDF ditunda.
- Pembayaran manual; banyak pembayaran; nominal lebih dari 0; akumulasi tidak melebihi tagihan; metode `cash` dan `transfer_bank`; status dari pembayaran; tidak ada pembatalan/penggantian.
- **D-02:** pencatatan pembayaran memakai token idempotensi server-side sekali pakai untuk mengurangi risiko double-submit atau retry request. Token tidak menambah tabel, kolom, atau relasi. Mekanisme ini mengurangi risiko, bukan jaminan exactly-once permanen pada tingkat database.
- Kuitansi otomatis; satu per pembayaran; nominal sama; nomor otomatis dan unik dengan format `GFM/KWT/{TAHUN}/{NOMOR_URUT}`; `tanggal_terbit` memakai tanggal pembuatan; `file_kuitansi` dipertahankan.
- Admin mengelola dan melihat invoice, pembayaran, serta kuitansi; Direktur melihat informasi yang sama secara read-only; Staf Penerima Lapangan tidak boleh mengakses informasi keuangan.
- Dompdf disetujui; desain dan implementasi PDF ditunda; tidak ada penyimpanan permanen; pekerjaan PDF dicatat pada `docs/PENDING_TASKS.md`.

### 2.4 Detail teknis yang ditetapkan dokumen ini

Detail berikut bukan aturan bisnis baru:

- penomoran invoice menggunakan nilai maksimum nomor yang sudah ada per tahun, ditambah satu, dengan unique constraint dan retry; jika unique constraint dilanggar, seluruh transaksi di-rollback dan dimulai ulang, bukan hanya insert nomor yang diulang;
- token idempotensi diklaim dan divalidasi secara atomik di server melalui session atau cache yang sudah tersedia; token yang sudah diklaim tidak dapat dipakai ulang;
- satu `issuedAt` diambil setelah lock pada zona waktu `Asia/Jakarta`; nilai yang sama dipakai untuk `tanggal_terbit`, tahun nomor invoice, dan perhitungan jatuh tempo 48 jam;
- validasi metode pembayaran dilakukan di aplikasi karena kolom database tetap `VARCHAR(50)`;
- `tanggal_jatuh_tempo` dihitung dari `issuedAt` ditambah 48 jam, lalu disimpan sebagai tanggal kalender pada kolom `DATE`;
- payload pembayaran disusun eksplisit dari field input yang tervalidasi; field total, status, nomor, dan tanggal terbit tidak berasal dari request;
- `file_kuitansi` dipertahankan sebagai kolom nullable dan tidak diisi karena PDF tidak disimpan;
- status invoice dihitung ulang di backend dalam transaksi yang sama.

### 2.5 Keputusan final dan penundaan

O-01 sampai O-05 sudah ditetapkan. D-02 sudah ditetapkan. O-06 disetujui untuk ditunda; desain dan implementasi PDF dicatat pada `docs/PENDING_TASKS.md`. Tidak ada keputusan terbuka O-01 sampai O-06 atau D-02.

---

## 3. Aturan bisnis

### 3.1 Invoice

| ID | Aturan | Dasar |
|---|---|---|
| P6-INV-01 | Invoice hanya dapat diterbitkan untuk kontrak berstatus `valid`. | `[PRD]` BR-14; `[ERD]` aturan 12 |
| P6-INV-02 | Invoice diterbitkan oleh Admin melalui aksi **Terbitkan Invoice** pada detail kontrak `valid`. | `[KEP]` |
| P6-INV-03 | Satu kontrak maksimal memiliki satu invoice. | `[PRD]` BR-16; `[ERD]` unique `id_kontrak` |
| P6-INV-04 | `total_tagihan` disalin dari `transaksi_pengadaan.total_harga_jual` melalui kontrak terkait, bukan input pengguna dan bukan dihitung ulang. | `[KEP]` |
| P6-INV-05 | `total_terbayar` awal bernilai `0.00`. | `[KEP]` |
| P6-INV-06 | `status_invoice` awal bernilai `belum_dibayar`. | `[KEP]`; `[ERD]` default |
| P6-INV-07 | Invoice tidak dapat diedit, dihapus, atau dibatalkan melalui aplikasi setelah diterbitkan. | `[KEP]` |
| P6-INV-08 | Invoice dapat ditampilkan di aplikasi. Implementasi PDF ditunda sampai desain disetujui; lihat `docs/PENDING_TASKS.md`. | `[KEP]`; `[TUNDA]` |
| P6-INV-09 | Invoice tidak memiliki unggahan dokumen eksternal. Tidak ada kolom file invoice pada ERD. | `[ERD]` |
| P6-INV-10 | Penerbitan invoice ditolak jika `total_tagihan` dari `transaksi_pengadaan.total_harga_jual` bernilai 0. | `[KEP]` |
| P6-INV-11 | `tanggal_jatuh_tempo` dihitung dari `issuedAt` ditambah 48 jam, lalu tanggal kalender hasilnya disimpan pada kolom `DATE`. | `[KEP]`; `[TEK]` |
| P6-INV-12 | Penerbitan menetapkan satu `issuedAt` pada zona waktu `Asia/Jakarta`. Nilai yang sama dipakai untuk `tanggal_terbit`, tahun nomor invoice, dan perhitungan jatuh tempo. | `[TEK]` |

### 3.2 Nomor invoice

| ID | Aturan | Dasar |
|---|---|---|
| P6-INV-NUM-01 | Format: `GFM/INV/{TAHUN}/{NOMOR_URUT}`. | `[KEP]` |
| P6-INV-NUM-02 | Nomor dibuat otomatis saat invoice diterbitkan; pengguna tidak mengisi nomor. | `[KEP]` |
| P6-INV-NUM-03 | Tahun mengikuti `tanggal_terbit` invoice. | `[TEK]` |
| P6-INV-NUM-04 | Nomor urut minimal tiga digit, dimulai dari `001` pada tahun tersebut, dan tidak dibatasi sampai `999`. | `[TEK]` |
| P6-INV-NUM-05 | Nomor wajib unik dan tidak digunakan ulang dalam pemakaian aplikasi. | `[KEP]`; `[ERD]` unique |
| P6-INV-NUM-06 | Alokasi dilakukan tanpa tabel counter, menggunakan nomor maksimum yang sudah ada, unique constraint, dan retry. | `[TEK]` |
| P6-INV-NUM-07 | Jika unique constraint `nomor_invoice` dilanggar, seluruh transaksi di-rollback, dimulai ulang, dan kandidat dihitung ulang. Retry hanya pada insert nomor di dalam transaksi yang sama tidak diperbolehkan. | `[TEK]` |

### 3.3 Pembayaran

| ID | Aturan | Dasar |
|---|---|---|
| P6-PAY-01 | Pembayaran dicatat manual oleh Admin, tanpa payment gateway. | `[PRD]` FR-12; `[KEP]` |
| P6-PAY-02 | Satu invoice dapat memiliki banyak pembayaran. | `[PRD]` BR-17 |
| P6-PAY-03 | Pembayaran dapat dilakukan bertahap. | `[PRD]` BR-17; `[KEP]` |
| P6-PAY-04 | `tanggal_pembayaran` wajib diisi dan mencerminkan tanggal pembayaran diterima. | `[KEP]` |
| P6-PAY-05 | `jumlah_pembayaran` wajib numerik, lebih besar dari 0, dan maksimal dua angka desimal. | `[KEP]`; `[ERD]` DECIMAL(15,2) |
| P6-PAY-06 | Akumulasi pembayaran tidak boleh melebihi `total_tagihan`. | `[KEP]`; `[ERD]` validasi 17 |
| P6-PAY-07 | Metode pembayaran hanya `cash` dan `transfer_bank`. | `[KEP]` |
| P6-PAY-08 | `total_terbayar` dan `status_invoice` dihitung ulang dari seluruh pembayaran pada invoice. | `[PRD]` BR-18; `[KEP]` |
| P6-PAY-09 | Pembayaran tidak diedit, dihapus, dibatalkan, atau diganti melalui aplikasi Phase 6. | `[KEP]`; batas ERD |
| P6-PAY-10 | Status invoice tidak boleh berasal dari input pengguna. | `[PRD]` BR-18; `[KEP]` |
| P6-PAY-11 | Pencatatan pembayaran memakai token idempotensi server-side sekali pakai. Token divalidasi dan diklaim secara atomik sebelum transaksi; token yang sudah diklaim tidak dapat dipakai lagi. | `[KEP]` D-02 |
| P6-PAY-12 | Pembayaran disimpan dari payload eksplisit field input yang tervalidasi. `total_tagihan`, `total_terbayar`, `status_invoice`, nomor dokumen, dan tanggal terbit tidak boleh berasal dari request. | `[TEK]` |

### 3.4 Kuitansi

| ID | Aturan | Dasar |
|---|---|---|
| P6-KWT-01 | Setiap pembayaran menghasilkan tepat satu kuitansi. | `[PRD]` BR-19; `[ERD]` unique `id_pembayaran` |
| P6-KWT-02 | Kuitansi dibuat otomatis ketika pembayaran berhasil dicatat, dalam transaksi yang sama. | `[KEP]` |
| P6-KWT-03 | Kuitansi bukan proses manual terpisah; tidak ada form atau tombol buat kuitansi. | `[KEP]` |
| P6-KWT-04 | `jumlah_pembayaran` pada kuitansi sama dengan nominal pembayaran. | `[KEP]` |
| P6-KWT-05 | `nomor_kuitansi` dibuat otomatis, unik, dan tidak digunakan ulang selama catatan kuitansi masih tersimpan. | `[ERD]` unique; `[KEP]` |
| P6-KWT-06 | Format nomor: `GFM/KWT/{TAHUN}/{NOMOR_URUT}`; nomor urut berjalan per tahun. | `[KEP]` |
| P6-KWT-07 | `tanggal_terbit` diisi tanggal ketika kuitansi otomatis dibuat setelah pembayaran berhasil dicatat. | `[KEP]` |
| P6-KWT-08 | `file_kuitansi` dipertahankan sesuai ERD, nullable, dan tidak diisi karena PDF tidak disimpan permanen. | `[ERD]`; `[KEP]` |
| P6-KWT-09 | Kuitansi dapat ditampilkan di aplikasi. Implementasi PDF ditunda sampai desain disetujui; lihat `docs/PENDING_TASKS.md`. | `[KEP]`; `[TUNDA]` |
| P6-KWT-10 | Pembuatan kuitansi menetapkan satu `receiptCreatedAt` pada zona waktu `Asia/Jakarta`. Nilai yang sama dipakai untuk `tanggal_terbit` dan tahun nomor kuitansi. | `[TEK]` |

### 3.5 Status invoice

| Kondisi | Status |
|---|---|
| Belum ada pembayaran | `belum_dibayar` |
| Total pembayaran lebih dari 0 dan kurang dari `total_tagihan` | `dibayar_sebagian` |
| Total pembayaran sama dengan `total_tagihan` | `lunas` |
| Total pembayaran lebih dari `total_tagihan` | Tidak boleh terjadi; perlakukan sebagai data tidak konsisten dan tolak operasi baru. |

Status dihitung dari seluruh pembayaran yang tersimpan. Karena Phase 6 tidak memiliki pembatalan, tidak ada filter status pembayaran.

---

## 4. Struktur data

### 4.1 Invoice

| Atribut | Tipe | Nullability | Key/Constraint | Penggunaan Phase 6 |
|---|---|---|---|---|
| `id_invoice` | BIGINT UNSIGNED | NOT NULL | PK, auto increment | Identitas invoice. |
| `id_kontrak` | BIGINT UNSIGNED | NOT NULL | FK ke `kontrak.id_kontrak`, UNIQUE | Satu invoice per kontrak. |
| `nomor_invoice` | VARCHAR(50) | NOT NULL | UNIQUE | Nomor otomatis. |
| `tanggal_terbit` | DATE | NOT NULL | - | Tanggal penerbitan. |
| `tanggal_jatuh_tempo` | DATE | NULL | - | Diisi tanggal kalender dari waktu terbit + 48 jam. |
| `total_tagihan` | DECIMAL(15,2) | NOT NULL | - | Disalin dari `total_harga_jual`. |
| `total_terbayar` | DECIMAL(15,2) | NOT NULL | default 0 | Akumulasi pembayaran. |
| `status_invoice` | ENUM(`belum_dibayar`,`dibayar_sebagian`,`lunas`) | NOT NULL | default `belum_dibayar` | Status pembayaran. |

### 4.2 Pembayaran

| Atribut | Tipe | Nullability | Key/Constraint | Penggunaan Phase 6 |
|---|---|---|---|---|
| `id_pembayaran` | BIGINT UNSIGNED | NOT NULL | PK, auto increment | Identitas pembayaran. |
| `id_invoice` | BIGINT UNSIGNED | NOT NULL | FK ke `invoice.id_invoice` | Invoice yang dibayar. |
| `tanggal_pembayaran` | DATE | NOT NULL | - | Tanggal pembayaran diterima. |
| `jumlah_pembayaran` | DECIMAL(15,2) | NOT NULL | - | Nominal pembayaran. |
| `metode_pembayaran` | VARCHAR(50) | NOT NULL | - | `cash` atau `transfer_bank`, divalidasi aplikasi. |
| `keterangan` | TEXT | NULL | - | Catatan opsional. |

**Catatan tipe metode:** ERD menyebut `ENUM`, sedangkan migration Phase 5 memakai `VARCHAR(50)`. Nilai final Phase 6 adalah `cash` dan `transfer_bank`; Phase 6 tidak mengubah tipe kolom. Validasi aplikasi wajib membatasi nilai ke dua nilai tersebut, dan database tidak menegakkannya.

### 4.3 Kuitansi

| Atribut | Tipe | Nullability | Key/Constraint | Penggunaan Phase 6 |
|---|---|---|---|---|
| `id_kuitansi` | BIGINT UNSIGNED | NOT NULL | PK, auto increment | Identitas kuitansi. |
| `id_pembayaran` | BIGINT UNSIGNED | NOT NULL | FK ke `pembayaran.id_pembayaran`, UNIQUE | Satu kuitansi per pembayaran. |
| `nomor_kuitansi` | VARCHAR(50) | NOT NULL | UNIQUE | Nomor otomatis `GFM/KWT/{TAHUN}/{NOMOR_URUT}`. |
| `tanggal_terbit` | DATE | NOT NULL | - | Tanggal kuitansi otomatis dibuat. |
| `jumlah_pembayaran` | DECIMAL(15,2) | NOT NULL | - | Sama dengan nominal pembayaran. |
| `file_kuitansi` | VARCHAR(255) | NULL | - | Dipertahankan; tidak diisi karena PDF ditunda dan tidak disimpan. |

### 4.4 Relasi dan constraint

- `kontrak` 1:1 `invoice` melalui `invoice.id_kontrak` yang unik.
- `invoice` 1:N `pembayaran` melalui `pembayaran.id_invoice`.
- `pembayaran` 1:1 `kuitansi` melalui `kuitansi.id_pembayaran` yang unik.
- Seluruh foreign key memakai `onUpdate('cascade')` dan `onDelete('restrict')` sesuai migration yang ada.
- Tidak ada relasi pembayaran pengganti, kolom audit, atau tabel counter.

### 4.5 Perubahan skema

**Tidak ada perubahan skema pada Phase 6.**

| Kebutuhan lama | Status |
|---|---|
| Kolom audit penerbit invoice | Tidak tersedia di ERD; tidak diimplementasikan. |
| Kolom audit pencatat pembayaran | Tidak tersedia di ERD; tidak diimplementasikan. |
| Kolom pembatalan/alasan/pelaku pembatalan | Tidak tersedia di ERD; tidak diimplementasikan. |
| Kolom relasi pembayaran pengganti | Tidak tersedia di ERD; tidak diimplementasikan. |
| Tabel counter nomor dokumen | Tidak tersedia di ERD; tidak dibuat. |
| Perubahan `metode_pembayaran` menjadi ENUM/CHECK | Tidak dilakukan; validasi di aplikasi. |
| `tanggal_jatuh_tempo` | Kolom sudah ada; diisi hasil perhitungan 2 × 24 jam. |
| `file_kuitansi` | Kolom sudah ada dan nullable; tidak diisi. |
| Token idempotensi pembayaran | Tidak menambah tabel atau kolom; memakai session atau cache yang sudah tersedia. |

---

## 5. Penomoran dokumen

### 5.1 Invoice

Format final: `GFM/INV/{TAHUN}/{NOMOR_URUT}`.

Alokasi nomor dilakukan di dalam transaksi penerbitan:

1. Kunci baris kontrak dengan `lockForUpdate`.
2. Pastikan kontrak `valid`, `tanggal_validasi` terisi, dan belum memiliki invoice.
3. Tentukan tahun dari `issuedAt`, yaitu tanggal yang sama dengan `tanggal_terbit`.
4. Ambil nomor urut terbesar secara numerik untuk prefix `GFM/INV/{TAHUN}/` pada tabel `invoice`; jangan membandingkan seluruh nomor sebagai string dan jangan mengambil maksimum lintas tahun.
5. Kandidat nomor adalah nilai numerik terbesar ditambah satu; format dengan minimal tiga digit.
6. Simpan invoice dengan `nomor_invoice` kandidat dan `tanggal_terbit` dari `issuedAt`.
7. Jika unique constraint `nomor_invoice` dilanggar, rollback seluruh transaksi, mulai transaksi baru, kunci ulang kontrak, validasi ulang, baca ulang nilai maksimum, lalu coba kandidat berikutnya; maksimal lima percobaan. Jangan mengulang hanya insert nomor di dalam transaksi yang sama.
8. Jika percobaan habis, batalkan transaksi dan tampilkan pesan aman.

Lock kontrak mencegah dua penerbitan untuk kontrak yang sama. Untuk kontrak berbeda, unique constraint dan retry mencegah nomor ganda. Pada MySQL dengan REPEATABLE READ, retry di dalam transaksi yang sama dapat memakai snapshot lama; karena itu restart transaksi diperlukan.

### 5.2 Kuitansi

Format final: `GFM/KWT/{TAHUN}/{NOMOR_URUT}`. Nomor urut berjalan per tahun.

Alokasi nomor dilakukan di dalam transaksi pencatatan pembayaran:

1. Kunci baris invoice dengan `lockForUpdate`.
2. Pastikan pembayaran valid dan belum memiliki kuitansi.
3. Tentukan tahun dari `receiptCreatedAt`, yaitu tanggal yang sama dengan `tanggal_terbit` kuitansi.
4. Ambil nomor urut terbesar secara numerik untuk prefix `GFM/KWT/{TAHUN}/`; jangan membandingkan seluruh nomor sebagai string dan jangan mengambil maksimum lintas tahun.
5. Kandidat nomor adalah nilai numerik terbesar ditambah satu; format dengan minimal tiga digit.
6. Simpan kuitansi dengan `nomor_kuitansi` kandidat dan `tanggal_terbit` dari `receiptCreatedAt`.
7. Jika unique constraint `nomor_kuitansi` dilanggar, rollback seluruh transaksi pembayaran, mulai transaksi baru, kunci ulang invoice, validasi ulang, hitung ulang, baca ulang nilai maksimum, lalu coba kandidat berikutnya; maksimal lima percobaan. Jangan mengulang hanya insert kuitansi setelah pembayaran tersimpan.
8. Jika percobaan habis, batalkan transaksi dan tampilkan pesan aman.

Tidak ada tabel counter. Unique constraint dan retry mencegah nomor ganda. Retry yang hanya mengulang insert kuitansi tidak diperbolehkan karena dapat mempertahankan atau menggandakan pembayaran.

### 5.3 Batas jaminan nomor tidak digunakan ulang

Jaminan tidak digunakan ulang berlaku selama catatan invoice atau kuitansi tetap tersimpan dan aplikasi tidak menyediakan fitur penghapusan dokumen tersebut.

Yang menjaga jaminan ini:

- tidak ada route hapus invoice/kuitansi;
- foreign key `onDelete('restrict')` dipertahankan;
- nomor diambil dari maksimum catatan yang masih tersimpan;
- unique constraint menolak nomor ganda.

Jaminan ini **tidak mencakup** penghapusan langsung melalui database oleh pihak di luar aplikasi. Jika baris dengan nomor tertinggi dihapus langsung, nomor tersebut dapat terpilih kembali. Tidak ada tabel counter dan tidak ada perubahan rancangan; batas ini diterima berdasarkan O-05.

### 5.4 Konkurensi

Skenario yang harus aman:

- dua Admin menerbitkan invoice untuk kontrak yang sama;
- dua Admin menerbitkan invoice untuk kontrak berbeda pada tahun yang sama;
- dua Admin mencatat pembayaran bersamaan pada invoice yang sama;
- dua kuitansi dibuat untuk satu pembayaran;
- dua alokasi nomor invoice pada tahun yang sama;
- dua alokasi nomor kuitansi pada tahun yang sama.

Penjaga: unique constraint, lock baris kontrak/invoice, transaksi database, dan retry untuk nomor. Retry dilakukan setelah rollback penuh dan restart transaksi, bukan di dalam transaksi yang sudah gagal. Tidak ada counter dan tidak ada global lock.

---

## 6. Alur penerbitan invoice

### 6.1 Prasyarat

1. Pengguna terautentikasi dan memiliki role `admin`.
2. Kontrak ada dan dapat diakses.
3. `kontrak.status_kontrak` bernilai `valid`.
4. `kontrak.tanggal_validasi` terisi.
5. Kontrak belum memiliki invoice.
6. Transaksi terkait memiliki `total_harga_jual` yang dapat dibaca dan nilainya bukan 0.

### 6.2 Langkah

1. Admin membuka detail kontrak `valid`.
2. Sistem menampilkan aksi **Terbitkan Invoice** hanya jika invoice belum ada.
3. Pengguna mengonfirmasi tindakan.
4. Backend memulai transaksi database.
5. Backend mengunci baris kontrak dengan `lockForUpdate`.
6. Backend memeriksa ulang status `valid`, `tanggal_validasi`, dan belum adanya invoice.
7. Backend mengambil `total_harga_jual` dari transaksi terkait.
8. Jika `total_harga_jual` bernilai 0, backend menolak penerbitan dan membatalkan transaksi.
9. Backend menetapkan satu `issuedAt` pada zona waktu `Asia/Jakarta`. Nilai ini diambil setelah lock dan menjadi dasar `tanggal_terbit`, tahun nomor invoice, dan jatuh tempo.
10. Backend mengalokasikan nomor invoice sesuai §5.1 dengan tahun dari `issuedAt`.
11. Backend menghitung `issuedAt` ditambah 48 jam, lalu menyimpan tanggal kalender hasilnya pada `tanggal_jatuh_tempo`.
12. Backend menyimpan invoice dengan `id_kontrak`, `nomor_invoice`, `tanggal_terbit`, `tanggal_jatuh_tempo`, `total_tagihan` dari transaksi, `total_terbayar = 0`, dan `status_invoice = belum_dibayar`.
13. Transaksi di-commit.
14. Pengguna diarahkan ke detail invoice dengan pesan berhasil.

### 6.3 Kegagalan

| Kondisi | Perilaku |
|---|---|
| Kontrak bukan `valid` | Tolak; tidak ada invoice yang dibuat. |
| `tanggal_validasi` kosong pada kontrak `valid` | Tolak sebagai data tidak konsisten. |
| Invoice sudah ada | Tolak; arahkan ke invoice yang ada. |
| `total_harga_jual` bernilai 0 | Tolak; tidak ada invoice yang dibuat. |
| Nomor gagal dialokasikan setelah retry | Batalkan transaksi; jangan menyimpan invoice tanpa nomor. |
| Unique `id_kontrak` dilanggar | Batalkan transaksi dan tampilkan pesan aman; jangan membuat invoice kedua. |
| Unique `nomor_invoice` dilanggar | Rollback seluruh transaksi, restart, dan coba ulang maksimal lima kali; jika habis, tampilkan pesan aman. |

### 6.4 Pascakondisi

- Tepat satu invoice baru untuk kontrak.
- `total_tagihan` sama dengan `total_harga_jual` saat penerbitan.
- `total_terbayar` bernilai `0.00`.
- `status_invoice` bernilai `belum_dibayar`.
- `tanggal_terbit` berasal dari `issuedAt` dan tahun nomor invoice sama dengan tahun `issuedAt`.
- `tanggal_jatuh_tempo` berisi tanggal kalender hasil perhitungan 2 × 24 jam dari `issuedAt`.
- Invoice tidak dapat diubah, dihapus, atau dibatalkan.

---

## 7. Alur pencatatan pembayaran

### 7.1 Data masukan

| Field | Sumber | Aturan |
|---|---|---|
| `id_invoice` | Route/model | Invoice harus ada; tidak berasal dari input bebas. |
| `tanggal_pembayaran` | Input Admin | Wajib; valid secara format tanggal; berdasarkan tanggal pembayaran diterima. |
| `jumlah_pembayaran` | Input Admin | Wajib; numerik; lebih dari 0; maksimal dua angka desimal. |
| `metode_pembayaran` | Pilihan | Hanya `cash` atau `transfer_bank`. |
| `keterangan` | Input opsional | Nullable; tidak memuat data sensitif yang tidak diperlukan. |
| `token_idempotensi` | Form tersembunyi | Wajib; diterbitkan server; terikat pada session dan invoice; diklaim secara atomik; bukan data bisnis. |

`total_tagihan`, `total_terbayar`, `status_invoice`, nomor invoice, nomor kuitansi, dan tanggal terbit tidak boleh diterima dari request. Gunakan Form Request dan `validated()`, lalu susun payload eksplisit di service. Jangan memakai `$request->all()` atau mengisi model langsung dari seluruh input.

### 7.2 Langkah atomik

1. Admin membuka invoice dan memilih **Catat Pembayaran**. Server menerbitkan token idempotensi untuk form tersebut.
2. Backend memvalidasi input dan otorisasi.
3. Backend memvalidasi dan mengklaim token idempotensi secara atomik melalui session atau cache. Jika token tidak valid, sudah diklaim, atau kedaluwarsa, tolak request tanpa menyimpan pembayaran. Token yang sudah diklaim tidak dapat dipakai ulang.
4. Backend memulai transaksi database.
5. Backend mengunci baris invoice dengan `lockForUpdate`.
6. Backend menghitung jumlah seluruh pembayaran pada invoice dari database, bukan dari `total_terbayar` yang mungkin sudah usang.
7. Backend memeriksa `jumlah_tercatat + jumlah_baru <= total_tagihan`.
8. Jika melebihi, batalkan transaksi dan kembalikan pesan validasi. Token tetap dianggap sudah diklaim; form berikutnya harus memakai token baru.
9. Backend menyimpan pembayaran baru dari payload eksplisit yang dibangun server, bukan dari seluruh input request.
10. Backend membuat kuitansi dalam transaksi yang sama sesuai §8.
11. Backend menghitung ulang `total_terbayar` dan `status_invoice`.
12. Transaksi di-commit. Token dianggap sudah digunakan.
13. Pengguna diarahkan ke detail invoice atau kuitansi.

Jika pembuatan kuitansi gagal, seluruh transaksi pembayaran dibatalkan.

Token idempotensi mengurangi risiko pembayaran tercatat berulang akibat double-submit atau retry request dengan token yang sama. Mekanisme ini tidak memberikan jaminan exactly-once permanen pada tingkat database. Dua form dengan token berbeda, retry setelah token baru, atau kegagalan setelah commit sebelum respons dapat menghasilkan keadaan yang tidak diinginkan. Karena itu lock invoice, pengecekan akumulasi, dan transaksi atomik tetap wajib.

### 7.3 Aturan status

Status dihitung dari seluruh pembayaran yang tersimpan pada invoice. Tidak ada pembayaran yang dikecualikan.

| Total pembayaran | Status invoice |
|---|---|
| `0` | `belum_dibayar` |
| lebih dari `0` dan kurang dari `total_tagihan` | `dibayar_sebagian` |
| sama dengan `total_tagihan` | `lunas` |
| lebih dari `total_tagihan` | Tidak boleh terjadi; tolak operasi baru dan anggap data tidak konsisten. |

Perbandingan uang dilakukan pada presisi dua desimal dan tidak bergantung pada pembulatan floating point.

### 7.4 Pencegahan pembayaran berlebih

- Validasi utama dilakukan di backend di dalam transaksi.
- Baris invoice dikunci selama perhitungan dan penyimpanan.
- `total_terbayar` tidak dipercaya sebagai sumber tunggal; nilainya direkonsiliasi dari tabel pembayaran.
- Unique invoice per kontrak mencegah dua invoice untuk satu kontrak.
- Token idempotensi sekali pakai mengurangi risiko double-submit dan retry request, tetapi bukan pengganti lock atau pengecekan akumulasi.
- Menyembunyikan tombol di UI tidak cukup.

---

## 8. Alur penerbitan kuitansi otomatis

### 8.1 Prinsip

Kuitansi adalah bagian dari transaksi pencatatan pembayaran. Tidak ada alur manual terpisah dan tidak ada tombol tambah kuitansi.

### 8.2 Langkah

1. Pembayaran divalidasi dan disimpan dalam transaksi pembayaran.
2. Sistem menetapkan satu `receiptCreatedAt` pada zona waktu `Asia/Jakarta`.
3. Sistem memastikan pembayaran belum memiliki kuitansi.
4. Sistem mengalokasikan nomor kuitansi dengan format `GFM/KWT/{TAHUN}/{NOMOR_URUT}` sesuai §5.2, dengan tahun dari `receiptCreatedAt`.
5. Sistem mengisi `tanggal_terbit` dari `receiptCreatedAt`.
6. Sistem menyimpan kuitansi dengan `id_pembayaran` dan `jumlah_pembayaran` yang sama dengan pembayaran.
7. Sistem menyelesaikan transaksi pembayaran.
8. PDF kuitansi tidak dibuat atau disimpan pada tahap ini; desain dan implementasi PDF ditunda.

Jika alokasi nomor kuitansi mengalami collision, seluruh transaksi pembayaran di-rollback dan dimulai ulang. Retry hanya pada insert kuitansi setelah pembayaran tersimpan tidak diperbolehkan.

### 8.3 Konsistensi

- `kuitansi.id_pembayaran` unik: maksimal satu kuitansi per pembayaran.
- `kuitansi.jumlah_pembayaran` harus sama dengan `pembayaran.jumlah_pembayaran`.
- Kuitansi tidak boleh merujuk pembayaran yang tidak ada.
- Pembayaran tidak boleh disimpan tanpa kuitansi.
- Jika pembuatan kuitansi gagal, pencatatan pembayaran ikut dibatalkan.

### 8.4 Penanganan dokumen

Kuitansi ditampilkan di aplikasi dari data pembayaran dan kuitansi. Implementasi PDF ditunda sampai desain disetujui; tidak ada file PDF kuitansi yang disimpan permanen. Kolom `file_kuitansi` tidak diisi pada Phase 6.

---

## 9. Hak akses

### 9.1 Matriks akses

| Tindakan | Admin | Direktur | Staf Penerima Lapangan |
|---|---|---|---|
| Menerbitkan invoice | Ya | Tidak | Tidak |
| Melihat invoice | Ya | Ya | Tidak |
| Mencatat pembayaran | Ya | Tidak | Tidak |
| Melihat riwayat pembayaran | Ya | Ya | Tidak |
| Melihat kuitansi | Ya | Ya | Tidak |
| Mengubah/menghapus/membatalkan data finansial | Tidak | Tidak | Tidak |

Catatan: Admin dan Direktur sama-sama dapat mengakses halaman baca invoice, riwayat pembayaran, dan kuitansi. Direktur hanya melakukan aksi baca; tidak ada route mutasi untuk Direktur. Admin tidak memiliki route edit/delete/cancel invoice atau edit/delete/cancel pembayaran. PDF belum memiliki route atau aksi karena desain dan implementasinya ditunda; lihat `docs/PENDING_TASKS.md`.

### 9.2 Penegakan backend

- Gunakan middleware role yang sudah ada pada route, bukan hanya menyembunyikan menu.
- Route mutasi hanya untuk `role:admin`.
- Route baca dipakai bersama oleh Admin dan Direktur, misalnya `role:admin,direktur`, atau disediakan route terpisah untuk masing-masing. Keduanya harus dapat mengakses halaman baca invoice, pembayaran, dan kuitansi.
- Jangan menaruh `role:direktur` pada route baca yang juga dipakai Admin sehingga Admin kehilangan akses.
- Route finansial tidak boleh berada dalam grup yang dapat diakses `penerima_lapangan`.
- Form Request wajib menolak aktor yang tidak berhak, termasuk jika route ditebak.
- Jangan mengandalkan `disabled` atau `hidden` pada UI sebagai pengaman.
- Tidak ada route PDF pada Phase 6. Saat PDF diimplementasikan nanti, akses harus melalui controller dengan otorisasi dan tidak berada di URL publik permanen.
- Direktur tidak boleh mendapatkan route atau tombol mutasi.

### 9.3 Privasi field

- Staf Penerima Lapangan tidak boleh menerima harga beli, harga jual, markup, margin, invoice, pembayaran, atau kuitansi.
- Jika kelak modul keuangan dibuka untuk role tersebut, field harus difilter di backend, bukan hanya disembunyikan di Blade.
- Direktur tidak boleh mendapatkan tombol mutasi.

---

## 10. Spesifikasi UI

### 10.1 Admin

- Detail kontrak `valid`: aksi **Terbitkan Invoice** jika belum ada invoice.
- Jika invoice sudah ada, tampilkan tautan **Lihat Invoice**.
- Halaman daftar invoice: nomor, kontrak, klien, proyek, tanggal terbit, tanggal jatuh tempo, total tagihan, total terbayar, status.
- Detail invoice: informasi invoice, tanggal jatuh tempo, ringkasan pembayaran, riwayat pembayaran, status, dan tombol catat pembayaran.
- Form pembayaran: tanggal, jumlah, metode, keterangan, dan token idempotensi tersembunyi; tidak menampilkan input status/total/nomor. Tombol dinonaktifkan setelah submit dan form baru memakai token baru.
- Halaman kuitansi: nomor, pembayaran, tanggal, jumlah.
- Tidak ada tombol batal, koreksi, ganti, edit, atau hapus.
- Jika `sisa_tagihan` ditampilkan, nilainya adalah turunan `total_tagihan - total_terbayar`; tidak disimpan dan tidak menambah kolom.

### 10.2 Direktur

- Daftar dan detail invoice yang bersifat baca saja.
- Riwayat pembayaran dan kuitansi yang bersifat baca saja, memakai route baca yang sama atau setara dengan Admin.
- Informasi pembayaran, status, dan tanggal jatuh tempo.
- Tidak ada tombol terbit, catat, koreksi, ganti, hapus, atau PDF.

### 10.3 Staf Penerima Lapangan

- Tidak ada menu, tautan, atau route finansial.
- Tidak ada data harga beli, harga jual, markup, margin, invoice, pembayaran, atau kuitansi.

### 10.4 Komponen dan konsistensi

- Gunakan layout, `x-card`, `x-button`, `x-status-badge`, dan pola tabel yang sudah ada.
- Status badge invoice: `belum_dibayar` → warning, `dibayar_sebagian` → info, `lunas` → success.
- Gunakan format Rupiah dan tanggal Indonesia yang konsisten.
- Tabel harus memiliki overflow yang aman pada layar kecil.
- Tampilkan empty state, loading state, error state, dan pesan sukses.
- Jangan membuat chart, angka, atau tombol palsu.
- Tampilkan tanggal jatuh tempo. Jangan menampilkan field pembatalan atau audit.
- Jangan menampilkan tombol PDF sampai desain dan implementasi PDF disetujui.

---

## 11. PDF ditunda

### 11.1 Status

Desain dan implementasi PDF ditunda berdasarkan O-06. Pada Phase 6 ini tidak ada route PDF, tombol unduh, test PDF, atau instalasi dependency PDF. Dompdf sudah disetujui untuk dipakai pada implementasi nanti, tetapi belum terpasang.

### 11.2 Pekerjaan tertunda

Seluruh pekerjaan perancangan isi, susunan, tampilan visual, persetujuan, dan implementasi PDF dicatat pada `docs/PENDING_TASKS.md`. Dokumen tersebut adalah daftar kerja nyata yang belum selesai; pencatatan di sana bukan bukti pekerjaan sudah dikerjakan.

### 11.3 Batas Phase 6

- PDF tidak dibuat dan tidak disimpan pada Phase 6.
- `file_kuitansi` tetap tidak diisi.
- Tidak ada file PDF permanen.
- Isi dan desain final belum ditetapkan dan tidak boleh diasumsikan dari dokumen ini.
- Saat PDF diimplementasikan nanti, route harus diotorisasi dan tidak boleh berada di URL publik permanen.

---

## 12. Validasi dan keamanan transaksi

### 12.1 Validasi backend

| Area | Validasi wajib |
|---|---|
| Penerbitan invoice | Role admin; kontrak ada; status `valid`; `tanggal_validasi` ada; belum ada invoice; transaksi tersedia; total jual bukan 0; `issuedAt` memakai zona waktu `Asia/Jakarta`. |
| Nominal invoice | Tidak menerima input nominal; salin dari transaksi; gunakan presisi dua desimal. |
| Pembayaran | Invoice ada; role admin; `tanggal_pembayaran` wajib dan valid; nominal > 0; maksimal dua desimal; metode `cash` atau `transfer_bank`; total + nominal tidak melebihi tagihan; token idempotensi valid dan belum diklaim. |
| Payload | Hanya field input pengguna yang masuk Form Request; payload service disusun eksplisit; field server-controlled diabaikan jika dikirim. |
| Kuitansi | Dibuat oleh sistem; `id_pembayaran` unik; nominal sama dengan pembayaran; nomor unik dengan format `GFM/KWT/{TAHUN}/{NOMOR_URUT}`; `tanggal_terbit` dan tahun memakai `receiptCreatedAt` yang sama. |
| Akses | Role diperiksa di route dan request; Admin dan Direktur dapat membaca; mutasi hanya Admin; dokumen tidak dapat diakses tanpa otorisasi. |
| Jatuh tempo | Dihitung backend dari `issuedAt` + 48 jam pada zona waktu `Asia/Jakarta`; hasilnya disimpan sebagai tanggal kalender pada kolom DATE. |

### 12.2 Keamanan transaksi

- Gunakan `DB::transaction` untuk penerbitan invoice dan pencatatan pembayaran.
- Gunakan `lockForUpdate` pada kontrak/invoice yang menjadi titik serialisasi.
- Gunakan token idempotensi server-side sekali pakai yang acak, memiliki masa berlaku, terikat pada session dan invoice, serta diklaim secara atomik melalui session atau cache sebelum transaksi. Jangan menambah tabel atau kolom.
- Jangan mengklaim token sebagai jaminan exactly-once permanen. Token mengurangi risiko double-submit dan retry dengan token yang sama, bukan seluruh kemungkinan pengulangan.
- Jangan menghitung sisa tagihan dari data yang dikirim klien.
- Jangan menetapkan status, total, atau nomor dari input.
- Gunakan Form Request dan `validated()`, lalu susun payload eksplisit. Jangan memakai `$request->all()`.
- Tangani `UniqueConstraintViolationException` dengan aman; jangan menampilkan detail SQL.
- Gunakan unique constraint dan retry untuk nomor; retry dilakukan setelah rollback penuh dan restart transaksi, bukan hanya mengulang insert nomor. Tidak ada counter.
- Jika kuitansi gagal dibuat, batalkan pembayaran.
- Phase 6 tidak menghasilkan file PDF. Saat PDF diimplementasikan nanti, file tidak boleh disimpan ke URL publik, disk publik, atau `file_kuitansi`.
- Terapkan CSRF pada semua form mutasi. CSRF tidak menggantikan token idempotensi.
- Jangan mencatat data sensitif ke log.

### 12.3 Presisi uang

- Gunakan `decimal(15,2)` yang sudah ada.
- Cast tetap `decimal:2`.
- Perbandingan jumlah dilakukan pada dua desimal.
- Hindari penjumlahan float untuk keputusan `lunas` dan batas pembayaran.

### 12.4 Race condition

Skenario yang harus aman:

- dua Admin menerbitkan invoice untuk kontrak yang sama;
- dua Admin mencatat pembayaran bersamaan pada invoice yang sama;
- dua kuitansi untuk satu pembayaran;
- dua alokasi nomor invoice pada tahun yang sama;
- dua alokasi nomor kuitansi pada tahun yang sama;
- double-submit dengan token idempotensi yang sama;
- dua form pembayaran dengan token berbeda;
- collision nomor yang memaksa retry penuh;
- kegagalan kuitansi yang memaksa rollback pembayaran.

Unique constraint, lock, token idempotensi, dan retry harus menolak salah satu operasi, bukan menghasilkan data ganda, nomor ganda, atau overpayment. Pada MySQL dengan REPEATABLE READ, retry harus dimulai dari transaksi baru setelah rollback agar snapshot lama tidak dipakai kembali.

---

## 13. Skenario pengujian

### 13.1 Struktur dan constraint

1. Tabel dan kolom sesuai ERD; tidak ada kolom audit, pembatalan, atau tabel counter.
2. `invoice.id_kontrak` unik.
3. `invoice.nomor_invoice` unik.
4. `kuitansi.id_pembayaran` unik.
5. `kuitansi.nomor_kuitansi` unik.
6. Foreign key invalid ditolak.
7. Penghapusan kontrak/invoice/pembayaran yang masih dirujuk ditolak.
8. `file_kuitansi` tetap nullable dan tidak diisi.
9. `tanggal_jatuh_tempo` bertipe DATE dan dapat diisi hasil perhitungan 2 × 24 jam.

### 13.2 Penerbitan invoice

10. Invoice berhasil dari kontrak `valid`.
11. Invoice ditolak dari `draft`, `diajukan`, `ditolak`, `disetujui`, dan `dibatalkan`.
12. Invoice ditolak jika `tanggal_validasi` kosong.
13. Invoice ditolak jika kontrak sudah memiliki invoice.
14. `total_tagihan` sama dengan `total_harga_jual`.
15. `total_terbayar` awal `0.00`.
16. Status awal `belum_dibayar`.
17. Nomor pertama tahun berjalan `GFM/INV/{TAHUN}/001`.
18. Tahun berikutnya kembali ke `001`.
19. Nomor ke-1000 menjadi `GFM/INV/{TAHUN}/1000`, bukan ditolak.
20. Tidak ada route edit/update/delete/cancel invoice.
21. Tidak ada route PDF invoice pada Phase 6; PDF ditunda.
22. Invoice dengan `total_tagihan` Rp0 ditolak.

### 13.3 Pembayaran

23. Pembayaran pertama membuat status `dibayar_sebagian`.
24. Pembayaran berikutnya mengakumulasi total.
25. Pembayaran yang mencapai total membuat status `lunas`.
26. Pembayaran melebihi sisa ditolak.
27. Pembayaran negatif atau nol ditolak.
28. Nominal dengan lebih dari dua desimal ditolak.
29. Metode `cash` diterima.
30. Metode `transfer_bank` diterima.
31. Metode `tunai` atau nilai lain ditolak.
32. `tanggal_pembayaran` wajib dan tersimpan sesuai input.
33. `total_terbayar` selalu sama dengan jumlah seluruh pembayaran.
34. Tidak ada route edit/delete/cancel pembayaran.
35. Pembayaran untuk invoice yang tidak ada ditolak.

### 13.4 Kuitansi

36. Setiap pembayaran berhasil memiliki tepat satu kuitansi.
37. Nominal kuitansi sama dengan nominal pembayaran.
38. Nomor kuitansi unik.
39. Kuitansi tidak dapat dibuat manual.
40. Jika pembuatan kuitansi gagal, pembayaran tidak tersimpan.
41. `file_kuitansi` tidak diisi.
42. Tidak ada route PDF kuitansi pada Phase 6; PDF ditunda.
43. Nomor kuitansi mengikuti `GFM/KWT/{TAHUN}/{NOMOR_URUT}`; nomor urut berjalan per tahun dan tahun berikutnya kembali ke `001`; `tanggal_terbit` sama dengan tanggal pembuatan kuitansi.

### 13.5 Otorisasi

44. Guest diarahkan ke login.
45. Admin dapat menerbitkan invoice dan mencatat pembayaran.
46. Admin dapat melihat invoice.
47. Admin dapat melihat kuitansi.
48. Direktur dapat melihat invoice, pembayaran, dan kuitansi.
49. Direktur tidak memiliki route PDF pada Phase 6.
50. Direktur tidak dapat menerbitkan atau mencatat pembayaran.
51. Staf Penerima Lapangan mendapat 403 untuk seluruh route finansial.
52. Staf Penerima Lapangan tidak melihat menu finansial.
53. Akses langsung ke ID invoice/pembayaran/kuitansi tetap ditolak.
54. Tidak ada route PDF yang dapat diuji pada Phase 6.

### 13.6 Regresi Phase 5

55. Alur pengajuan, persetujuan, penolakan, revisi, dan unggah dokumen tetap berjalan.
56. Harga dan markup tetap terkunci setelah pengajuan.
57. Kontrak `valid` hanya tercapai setelah unggah dokumen bertanda tangan.
58. Invoice tidak dapat dibuat dari kontrak `disetujui`.
59. Perhitungan harga jual dan margin tidak berubah.
60. Perhitungan tanggal jatuh tempo tidak mengubah data Phase 5.

### 13.7 Konkurensi

61. Dua penerbitan invoice bersamaan menghasilkan satu invoice.
62. Dua alokasi nomor invoice bersamaan tidak menghasilkan nomor ganda.
63. Dua pembayaran bersamaan tidak melewati total tagihan.
64. Dua kuitansi untuk satu pembayaran tidak terbentuk.

### 13.8 Jatuh tempo

65. Invoice yang diterbitkan menghasilkan `tanggal_jatuh_tempo` berisi tanggal kalender dari `issuedAt` + 48 jam.
66. Perhitungan jatuh tempo tidak mengubah tipe atau struktur kolom `tanggal_jatuh_tempo`.

### 13.9 Idempotensi, retry, dan mass assignment

67. Dua POST dengan token idempotensi yang sama hanya menghasilkan satu pembayaran dan satu kuitansi; request kedua ditolak.
68. Token yang sudah berhasil digunakan ditolak pada POST berikutnya.
69. Token hilang, palsu, kedaluwarsa, atau milik invoice lain ditolak tanpa menyimpan pembayaran.
70. Dua token berbeda untuk dua pembayaran sah pada invoice yang sama tetap menghasilkan dua pembayaran; token tidak memblokir pembayaran berikutnya yang sah.
71. Collision nomor invoice yang dipaksa menyebabkan rollback penuh, restart transaksi, dan tidak menghasilkan invoice parsial.
72. Retry exhaustion nomor invoice menghasilkan pesan aman, tidak menyimpan invoice, dan tidak meninggalkan nomor terpakai.
73. Collision nomor kuitansi yang dipaksa menyebabkan rollback pembayaran dan kuitansi, restart transaksi, dan tidak menghasilkan data parsial.
74. Retry exhaustion nomor kuitansi menyebabkan pembayaran tidak tersimpan.
75. Kegagalan pembuatan kuitansi membatalkan pembayaran dan tidak menghasilkan kuitansi yatim.
76. Dua alokasi nomor kuitansi bersamaan pada tahun yang sama menghasilkan nomor yang berbeda.
77. POST dengan `total_tagihan`, `total_terbayar`, `status_invoice`, `nomor_invoice`, `nomor_kuitansi`, atau `tanggal_terbit` tambahan mengabaikan field tersebut.
78. Metode `tunai` ditolak melalui HTTP; `cash` dan `transfer_bank` diterima.
79. `issuedAt` pada 23:59:59 dan 00:00:00 menghasilkan tahun nomor, `tanggal_terbit`, dan jatuh tempo yang konsisten pada zona waktu `Asia/Jakarta`.
80. Nomor kuitansi ke-1000 menjadi `GFM/KWT/{TAHUN}/1000`, bukan ditolak.
81. `tanggal_pembayaran` dengan format tidak valid ditolak.

**Catatan pengujian:** SQLite `:memory:` tidak merepresentasikan seluruh perilaku lock dan constraint MySQL. Skenario konkurensi, token idempotensi, retry, rollback, dan constraint database spesifik harus diverifikasi pada MySQL sebelum Phase 6 dinyatakan selesai. Pengujian tidak boleh menguji pembatalan, penggantian, audit pelaku/waktu, atau tabel counter karena fitur tersebut tidak termasuk rancangan. PDF tidak diuji karena desain dan implementasinya ditunda ke `docs/PENDING_TASKS.md`.

---

## 14. Dependensi terhadap Phase 5

### 14.1 Dependensi yang sudah tersedia

- `Kontrak::invoice()` sudah tersedia.
- `invoice.id_kontrak` unik.
- Transaksi menyimpan `total_harga_jual` dan menghitungnya di backend.
- Alur persetujuan Direktur dan unggah dokumen bertanda tangan sudah ada.
- `tanggal_persetujuan` dan `tanggal_validasi` menjadi bukti penguncian permanen.
- `Kontrak::hasPermanentPricingLock()` tersedia.

### 14.2 Titik integrasi yang wajib dijaga

1. Invoice hanya boleh dibuat setelah `status_kontrak = valid` dan `tanggal_validasi` terisi.
2. Jangan menggunakan `status_transaksi` sebagai pengganti status kontrak.
3. Jangan mengubah alur kontrak Phase 5 untuk memenuhi Phase 6.
4. Jangan membuka kembali harga/markup kontrak `valid`.
5. Jangan mengubah total kontrak setelah invoice diterbitkan.
6. Gunakan transaksi dan lock yang sama disiplinnya dengan Phase 5.
7. Jangan mengubah `file_kontrak`, unggah dokumen, atau alur validasi Phase 5.

### 14.3 Kesiapan test dan database

Test finansial yang ada membuat kontrak `valid` langsung melalui model. Test HTTP Phase 6 harus membuat kontrak melalui alur nyata atau secara eksplisit memverifikasi gate `valid`.

Baseline MySQL adalah prasyarat sebelum implementasi. Sebelum coding, `php artisan migrate:status` harus menunjukkan migration domain sudah Ran, dan tabel `pengguna`, `kontrak`, `invoice`, `pembayaran`, serta `kuitansi` harus tersedia dengan foreign key yang sesuai.

Pemeriksaan baseline terbaru menunjukkan prasyarat tersebut sudah terpenuhi: 27 dari 27 migration berstatus `Ran` pada batch 1, tabel `pengguna`, `kontrak`, `invoice`, `pembayaran`, dan `kuitansi` tersedia, serta foreign key dan unique constraint yang disyaratkan sudah ada. Perubahan skema tidak diperlukan. Pekerjaan Phase 6 tidak menjalankan migration, tidak membuat migration korektif, dan tidak mengubah skema database.

---

## 15. Urutan implementasi

1. **Prasyarat baseline MySQL:** pastikan migration domain sudah Ran dan tabel `pengguna`, `kontrak`, `invoice`, `pembayaran`, serta `kuitansi` tersedia. Jangan menjalankan migration atau mengubah database sebagai bagian dari revisi dokumen ini; perbaikan baseline memerlukan persetujuan terpisah.
2. **Verifikasi keputusan final** O-01 sampai O-06 dan D-02 sudah tercermin pada dokumen ini.
3. **Verifikasi skema aktual** `invoice`, `pembayaran`, dan `kuitansi`; jangan membuat migration baru.
4. **Perbarui model dan scope** hanya jika diperlukan, tanpa kolom audit/pembatalan.
5. **Bangun service** untuk penerbitan invoice, penomoran, token idempotensi, pencatatan pembayaran, kuitansi otomatis, dan rekalkulasi. Gunakan satu `issuedAt` dan retry transaksi penuh. PDF tidak dibangun pada tahap ini.
6. **Bangun Form Request dan controller** untuk alur Admin dengan payload eksplisit.
7. **Bangun route baca Admin dan Direktur** tanpa route mutasi untuk Direktur atau route PDF.
8. **Bangun UI Admin dan Direktur** menggunakan komponen yang sudah ada, tanpa tombol PDF dan tanpa field status/total/nomor.
9. **Jangan membuat desain atau implementasi PDF**; pekerjaan itu ditunda ke `docs/PENDING_TASKS.md`.
10. **Tambahkan feature test HTTP, otorisasi, validasi, idempotensi, retry, rollback, mass assignment, dan regresi Phase 5**, tanpa test PDF.
11. **Verifikasi pada MySQL** setelah skema tersedia, termasuk constraint, lock, dan konkurensi.
12. **Jalankan seluruh test dan verifikasi manual**, lalu laporkan hasil aktual.

Tidak ada langkah yang boleh menambah tabel, kolom, relasi, atau constraint baru.

---

## 16. Pekerjaan tertunda dan status keputusan

### 16.1 Status keputusan O-01 sampai O-06 dan D-02

| ID | Keputusan | Status |
|---|---|---|
| O-01 | Format nomor kuitansi `GFM/KWT/{TAHUN}/{NOMOR_URUT}` | Disetujui. |
| O-02 | `kuitansi.tanggal_terbit` memakai tanggal saat kuitansi otomatis dibuat | Disetujui. |
| O-03 | Invoice ditolak jika total tagihan Rp0 | Disetujui. |
| O-04 | `invoice.tanggal_jatuh_tempo` dihitung 2 × 24 jam setelah penerbitan | Disetujui. |
| O-05 | Jaminan nomor tidak digunakan ulang selama catatan tersimpan; tanpa counter | Disetujui, dengan batas penghapusan langsung database di luar aplikasi. |
| O-06 | Desain dan implementasi PDF | Disetujui untuk ditunda. |
| D-02 | Token idempotensi pembayaran sekali pakai | Disetujui. Mengurangi risiko double-submit/retry; bukan jaminan exactly-once permanen; tanpa skema baru. |

Tidak ada keputusan terbuka O-01 sampai O-06 atau D-02.

### 16.2 Pekerjaan tertunda PDF

Daftar lengkap pekerjaan yang belum dikerjakan ada pada `docs/PENDING_TASKS.md`. File tersebut mencakup perancangan PDF invoice, perancangan PDF kuitansi, dan implementasi PDF setelah desain disetujui. Pencatatan pekerjaan di file tersebut bukan bukti bahwa pekerjaan sudah selesai.

Dompdf belum terpasang. Instalasi dan konfigurasi menjadi bagian dari implementasi PDF yang ditunda, bukan pekerjaan Phase 6 saat ini.

---

## 17. Hasil audit

### 17.1 Ringkasan temuan

| ID | Kategori | Bagian lama | Temuan dan dampak | Tindakan |
|---|---|---|---|---|
| A-01 | Tidak sesuai PRD | 1.1, 1.2, 2.4, 6 | Pembatalan dan penggantian pembayaran dijadikan keputusan final, padahal tidak ada di PRD dan ERD. Dampak: memerlukan kolom, relasi, UI, dan test baru. | Dihapus dari ruang lingkup dan aturan final. |
| A-02 | Tidak sesuai PRD | 2.4, 3, 4, 8 | Audit pelaku dan waktu penerbitan/pencatatan dijadikan final, padahal PRD tidak memintanya dan ERD tidak memiliki kolomnya. Dampak: perubahan skema. | Dihapus; tidak ada klaim audit. |
| A-03 | Tidak sesuai PRD | 7.1 | Matriks akses menyebut Direktur `Tidak diatur khusus` untuk informasi harga, bertentangan dengan hak Direktur melihat informasi keuangan yang relevan. | Dikoreksi menjadi akses baca read-only yang eksplisit. |
| A-04 | Tidak memiliki dasar | 2.1, 11.2 | Invoice Rp0 dijadikan larangan final sebelum ada keputusan eksplisit. | Disetujui melalui O-03; invoice Rp0 kini ditolak. |
| A-05 | Tidak memiliki dasar | 1.5, 2.6 | Format nomor kuitansi `GFM/KWT/...` dijadikan final sebelum ada keputusan eksplisit. | Disetujui melalui O-01; format kini final. |
| A-06 | Tidak sesuai ERD | 8.3 C, 8.5 | Tabel `nomor_dokumen_sequence` ditambahkan sebagai rekomendasi. Dampak: tabel baru dan perubahan rancangan. | Dihapus; diganti mekanisme nomor maksimum + unique + retry. |
| A-07 | Tidak sesuai ERD | 8.3 A, 8.3 B | Kolom audit `id_pengguna_penerbit`, `dibuat_pada`, `id_pengguna_pencatat`, `dicatat_pada` diusulkan. | Dihapus; skema tidak berubah. |
| A-08 | Tidak sesuai ERD | 8.3 B | Kolom pembatalan dan relasi `id_pembayaran_digantikan` diusulkan. | Dihapus; tidak ada fitur koreksi. |
| A-09 | Tidak sesuai ERD | 8.3 D | Enum/check database untuk metode pembayaran diusulkan. | Dihapus; validasi hanya di aplikasi karena kolom tetap `VARCHAR(50)`. |
| A-10 | Belum tercakup | 2.2, 5 | Penomoran tanpa tabel counter dan konkurensi belum dijelaskan. | Ditambahkan §5 dengan batas jaminan. |
| A-11 | Belum tercakup | 2.6, 5.4 | Tanggal `kuitansi.tanggal_terbit` belum ditetapkan. | Disetujui melalui O-02; memakai tanggal pembuatan kuitansi. |
| A-12 | Belum tercakup | 1.3, 8.3 G | `tanggal_jatuh_tempo` ada di ERD tetapi belum ada aturan pengisian. | Disetujui melalui O-04; dihitung 2 × 24 jam dan disimpan sebagai DATE. |
| A-13 | Tidak memiliki dasar | 13.3, 14 | Dokumen menyebut library PDF belum dipilih, padahal Dompdf sudah disetujui. | Diperbarui; instalasi tetap ditunda. |
| A-14 | Tidak sesuai PRD | 11.5, 11.8 | Test pembatalan, penggantian, audit, counter, dan nomor tidak digunakan ulang setelah hapus langsung menguji fitur di luar rancangan. | Dihapus atau diubah menjadi batas/konkurensi yang sesuai. |
| A-15 | Keterbatasan rancangan | 5, 8 | Tanpa counter, nomor dapat terpakai ulang jika baris nomor tertinggi dihapus langsung dari database. | Dicatat §5.3 dan O-05; tidak menambah tabel. |
| A-16 | Keterbatasan rancangan | 4 | Tidak ada kolom audit, pembatalan, atau status pembayaran. | Diakui; tidak ada audit/koreksi pada Phase 6. |
| A-17 | Keterbatasan rancangan | 4.2 | ERD menyebut ENUM, migration memakai VARCHAR(50). | Tidak mengubah tipe; validasi aplikasi. |
| A-18 | Sesuai | 2.1, 3, 4 | Invoice hanya dari kontrak valid, satu per kontrak, nilai dari `total_harga_jual`, status awal, dan larangan edit/hapus/batal. | Dipertahankan. |
| A-19 | Sesuai | 2.3, 4, 7 | Pembayaran manual, banyak per invoice, metode Cash/Transfer Bank, batas tagihan, dan status turunan. | Dipertahankan. |
| A-20 | Sesuai | 2.5, 5, 8 | Kuitansi otomatis, satu per pembayaran, dan nominal sama. | Dipertahankan; PDF ditunda melalui O-06. |
| A-21 | Sesuai | 1.1, 1.5, 11 | Dompdf disetujui dan PDF tidak disimpan permanen. | Desain dan implementasi PDF ditunda melalui O-06 ke `docs/PENDING_TASKS.md`. |
| A-22 | Sesuai | 7 | Staf Penerima Lapangan tidak memiliki akses finansial. | Dipertahankan. |

### 17.2 Temuan yang tidak dapat diselesaikan tanpa perubahan rancangan

- **Audit pelaku/waktu**: tidak ada kolom pada ERD. Tidak dapat dicatat tanpa perubahan skema.
- **Pembatalan/penggantian pembayaran**: tidak ada kolom pembatalan atau relasi pengganti. Tidak dapat diimplementasikan.
- **Jaminan nomor tidak digunakan ulang**: tidak ada counter. Jaminan berlaku selama catatan tersimpan dan aplikasi tidak menyediakan penghapusan; penghapusan langsung database di luar aplikasi tidak dicakup.
- **Metode pembayaran sebagai ENUM/CHECK**: migration memakai `VARCHAR(50)`. Database tidak menegakkan nilai; aplikasi yang menegakkan.
- **Desain dan implementasi PDF**: disetujui untuk ditunda; tidak ada desain, route, test, atau implementasi PDF pada Phase 6.

### 17.3 Bagian yang dipertahankan

- Tujuan dan ruang lingkup inti invoice, pembayaran, dan kuitansi.
- Gate kontrak `valid`, satu invoice per kontrak, sumber nilai `total_harga_jual`.
- Larangan edit/hapus/batal invoice.
- Pencatatan pembayaran manual, banyak pembayaran, batas tagihan, dan status.
- Kuitansi otomatis satu-ke-satu.
- Hak akses Admin, Direktur read-only, dan pengecualian Staf Penerima Lapangan.
- Dompdf disetujui; PDF ditunda tanpa file permanen.
- Dependensi Phase 5 dan titik integrasi.

### 17.4 Tindak lanjut audit 5 Desember 2026

| Temuan | Status | Tindakan dalam dokumen |
|---|---|---|
| F-01 | Belum selesai; prasyarat eksternal | Baseline MySQL dicatat pada §1.5 dan §14.3. Tidak ada migration, perbaikan database, atau migration korektif yang dijalankan. Implementasi menunggu keputusan dan persetujuan terpisah. |
| F-02 | Selesai di dokumen | D-02 ditetapkan pada §2.3, §3.3, §7.2, §12.2, dan diuji pada §13.9. Token sekali pakai memakai session/cache; tanpa skema baru; bukan jaminan exactly-once permanen. |
| F-03 | Selesai di dokumen | Retry penuh setelah rollback dan restart transaksi dijelaskan pada §3.2, §5.1, §5.2, §5.4, §7.2, §8.2, dan §12.2. Retry hanya insert nomor dilarang. |
| F-04 | Selesai di dokumen | Satu `issuedAt` pada zona waktu `Asia/Jakarta` ditetapkan pada §3.1, §5.1, §6.2, §6.4, dan §12.1. Nilai yang sama dipakai untuk tanggal terbit, tahun nomor, dan jatuh tempo. |
| F-05 | Selesai di dokumen | Skenario token, collision, retry exhaustion, rollback, double-submit, dan konkurensi ditambahkan pada §13.9 serta §12.4. Verifikasi MySQL tetap wajib. |
| F-06 | Selesai di dokumen | Payload eksplisit, Form Request, `validated()`, larangan `$request->all()`, dan test field server-controlled ditambahkan pada §7.1, §12.1, §12.2, dan §13.9. |
| F-07 | Selesai di dokumen | Admin dan Direktur sama-sama dapat membaca invoice, pembayaran, dan kuitansi; mutasi hanya Admin. Diatur pada §9.1, §9.2, §10.1, dan §10.2. |
| F-08 | Dipertahankan sebagai batasan | `metode_pembayaran` tetap `VARCHAR(50)` dengan validasi aplikasi `cash` dan `transfer_bank`; diatur pada §4.2, §4.5, §12.1, dan §13.9. Tidak ada perubahan tipe kolom. |

F-01 tetap terbuka karena perbaikannya memerlukan tindakan database di luar revisi dokumen ini. Temuan lain ditindaklanjuti tanpa menambah tabel, kolom, relasi, atribut, entitas, atau fitur baru.

---

## 18. Perubahan dari versi 1.0

| Area | Perubahan |
|---|---|
| Ruang lingkup | Pembatalan/penggantian dan audit dihapus dari Phase 6. |
| Aturan nomor | Format kuitansi `GFM/KWT/{TAHUN}/{NOMOR_URUT}` ditetapkan pada 1.2; mekanisme tanpa counter dijelaskan. |
| Struktur data | Rekomendasi kolom audit, kolom pembatalan, relasi pengganti, dan tabel counter dihapus. |
| Hak akses | Matriks Direktur dikoreksi; akses baca read-only, tanpa mutasi. |
| PDF | Dompdf disetujui; desain dan implementasi ditunda ke `docs/PENDING_TASKS.md`. |
| Pengujian awal | Test untuk fitur yang tidak ada dihapus; batas nomor dan status keputusan ditambahkan. |
| Urutan implementasi | Tidak ada langkah migration aditif; dimulai dengan prasyarat baseline MySQL, verifikasi skema, dan keputusan final. |
| Keputusan final | O-01 sampai O-05 ditetapkan; O-06 (PDF) ditunda ke `docs/PENDING_TASKS.md`. |
| Idempotensi pembayaran | D-02 menetapkan token server-side sekali pakai melalui session/cache; tanpa tabel atau kolom baru; bukan jaminan exactly-once permanen. |
| Retry penomoran | Retry mengulang seluruh transaksi setelah rollback dan restart; retry hanya insert nomor dilarang. |
| Waktu penerbitan | Satu `issuedAt` pada zona waktu `Asia/Jakarta` dipakai untuk `tanggal_terbit`, tahun nomor, dan jatuh tempo. |
| Keamanan input | Form Request, `validated()`, payload eksplisit, dan larangan `$request->all()` ditetapkan; field server-controlled tidak berasal dari request. |
| Akses baca | Admin dan Direktur sama-sama dapat membaca invoice, pembayaran, dan kuitansi; mutasi hanya Admin. |
| Pengujian | Skenario token, collision, retry exhaustion, rollback, double-submit, mass assignment, dan MySQL ditambahkan. |
| Baseline database | MySQL dinyatakan sebagai prasyarat; dokumen tidak menjalankan migration atau mengubah database. |
| Metode pembayaran | `VARCHAR(50)` dipertahankan; nilai `cash` dan `transfer_bank` divalidasi aplikasi. |

---

**Akhir dokumen.** Dokumen ini adalah spesifikasi dan audit. Revisi 1.3 hanya mengubah dokumen ini dan `docs/PENDING_TASKS.md`. Tidak ada kode, migration, model, controller, route, view, konfigurasi, test, database, atau Git state yang diubah. Tidak ada migration yang dijalankan dan tidak ada database yang diperbaiki.
