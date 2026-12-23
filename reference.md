# Reference ERD GFM SIP
**Versi:** 1.1  
**Tanggal:** 6 Desember 2026  
**Proyek:** Rancang Bangun Sistem Informasi Pengadaan Barang dan Jasa (GFM SIP)  
**Studi kasus:** PT Golden Fortune Makmur, Sragen

Dokumen ini menjadi referensi rancangan basis data GFM SIP, mencakup entitas, atribut, tipe data, Primary Key (PK), Foreign Key (FK), relasi, kardinalitas, serta aturan bisnis.

---

## 1. Konvensi

- `PK`: Primary Key, identitas unik setiap record.
- `FK`: Foreign Key, referensi ke entitas/tabel lain.
- Kardinalitas ditulis `1:1` (One-to-One), `1:N` (One-to-Many), atau `N:M` (Many-to-Many).
- Tipe data menggunakan konvensi MySQL.
- `BIGINT` digunakan untuk ID; `DECIMAL(15,2)` untuk nilai uang; `DATE` untuk tanggal; `TEXT` untuk teks panjang.
- Nama tabel/entitas menggunakan bentuk snake_case.
- `id_pengguna` digunakan sebagai FK untuk mereferensikan pengguna, termasuk ketika pengguna tersebut berperan sebagai Direktur, Admin, atau Staf Penerima Lapangan.
- Tidak ada entitas master barang. Kebutuhan barang dicatat sesuai transaksi/proyek.
- Klien, vendor, dan tenaga kerja bukan akun pengguna aplikasi.

## 2. Daftar Entitas

Rancangan terdiri dari **19 entitas**:

1. pengguna
2. klien
3. vendor
4. tenaga_kerja
5. transaksi_pengadaan
6. detail_pengadaan
7. penawaran_vendor
8. kontrak
9. invoice
10. pembayaran
11. kuitansi
12. purchase_order
13. detail_purchase_order
14. penerimaan_barang
15. detail_penerimaan
16. ketidaksesuaian
17. tindak_lanjut
18. pks
19. penempatan_sdm

---

## 3. Entitas, Atribut, PK, FK, dan Tipe Data

### 3.1 pengguna

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_pengguna | BIGINT | PK | ID pengguna |
| nama | VARCHAR(100) | | Nama lengkap |
| username | VARCHAR(50) | | Nama login |
| password | VARCHAR(255) | | Password hash |
| role | ENUM('admin','direktur','penerima_lapangan') | | Peran pengguna |
| status | BOOLEAN | | Status akun aktif/nonaktif |

### 3.2 klien

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_klien | BIGINT | PK | ID klien |
| nama_perusahaan | VARCHAR(150) | | Nama perusahaan/klien |
| alamat | TEXT | | Alamat klien |
| nama_kontak | VARCHAR(100) | | Nama PIC |
| nomor_telepon | VARCHAR(20) | | Nomor telepon |
| email | VARCHAR(100) | | Email |

### 3.3 vendor

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_vendor | BIGINT | PK | ID vendor |
| nama_vendor | VARCHAR(150) | | Nama vendor |
| alamat | TEXT | | Alamat vendor |
| nama_kontak | VARCHAR(100) | | Nama PIC |
| nomor_telepon | VARCHAR(20) | | Nomor telepon |
| email | VARCHAR(100) | | Email |

Vendor hanya digunakan untuk pengadaan barang. Tidak ada klasifikasi jenis vendor.

### 3.4 tenaga_kerja

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_tenaga_kerja | BIGINT | PK | ID tenaga kerja |
| nama | VARCHAR(100) | | Nama |
| alamat | TEXT | | Alamat |
| nomor_telepon | VARCHAR(20) | | Nomor telepon |
| keahlian | VARCHAR(150) | | Keahlian |
| status | ENUM('tersedia','ditempatkan','tidak_aktif') | | Status ketersediaan |

### 3.5 transaksi_pengadaan

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_transaksi | BIGINT | PK | ID transaksi |
| id_klien | BIGINT | FK → klien.id_klien | Klien pemilik permintaan |
| id_pengguna | BIGINT | FK → pengguna.id_pengguna | Pengguna pembuat transaksi |
| nomor_transaksi | VARCHAR(30) | UNIQUE | Nomor otomatis `GFM/TRX/{TAHUN}/{NOMOR_URUT}`; tahun dari `created_at`; urut per tahun; padding minimal tiga digit; `1000` ditulis empat digit; tidak di-reset atau dipotong setelah `999`; dibuat backend; tidak dapat diubah |
| created_at | DATETIME | | Diisi backend; zona `Asia/Jakarta`; tidak dapat diedit; tanpa `updated_at` |
| tanggal_transaksi | DATE | | Tanggal transaksi |
| nama_proyek | VARCHAR(150) | | Nama proyek |
| jenis_pengadaan | ENUM('barang','jasa') | | Jenis pengadaan |
| deskripsi | TEXT | | Deskripsi kebutuhan |
| persentase_markup | DECIMAL(5,2) | | Kolom legacy; bukan markup global; tidak dipakai untuk perhitungan, validasi, atau UI; perhitungan memakai markup per detail |
| skema_pembayaran | VARCHAR(20) | | `lunas` atau `dp_lunas`; wajib |
| persentase_dp | DECIMAL(5,2) | | Hanya untuk `dp_lunas`; 0 < nilai < 100; maksimal 2 desimal; default bisnis 30% |
| tanggal_jatuh_tempo_dp | DATE | | Hanya untuk `dp_lunas`; wajib secara validasi; harus lebih awal daripada tanggal pelunasan |
| tanggal_jatuh_tempo_pelunasan | DATE | | Wajib untuk `lunas` dan `dp_lunas` |
| status_transaksi | ENUM | | Status transaksi; nilai tidak diubah dalam revisi ini |
| total_harga_beli | DECIMAL(15,2) | | Total nilai beli |
| total_harga_jual | DECIMAL(15,2) | | Total nilai jual |

`created_at` diisi backend dan bukan pengganti `tanggal_transaksi`. `nominal_dp` dan `sisa_pelunasan` tidak disimpan karena merupakan nilai turunan.

### 3.6 detail_pengadaan

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_detail_pengadaan | BIGINT | PK | ID detail kebutuhan |
| id_transaksi | BIGINT | FK → transaksi_pengadaan.id_transaksi | Transaksi induk |
| nama_kebutuhan | VARCHAR(150) | | Nama barang/kebutuhan jasa |
| posisi_tenaga_kerja | VARCHAR(100) | | Posisi/kebutuhan tenaga kerja; wajib untuk jasa, NULL untuk barang |
| spesifikasi | TEXT | | Spesifikasi kebutuhan |
| jumlah | INT | | Kuantitas kebutuhan |
| satuan | VARCHAR(30) | | Satuan |
| harga_beli | DECIMAL(15,2) | | Harga beli per unit |
| persentase_markup | DECIMAL(5,2) | | Markup khusus detail; default 10% |
| harga_jual | DECIMAL(15,2) | | Harga jual per unit; dihitung backend |
| keterangan | TEXT | | Catatan detail |

### 3.7 penawaran_vendor

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_penawaran | BIGINT | PK | ID penawaran |
| id_detail_pengadaan | BIGINT | FK → detail_pengadaan.id_detail_pengadaan | Detail kebutuhan yang ditawarkan |
| id_vendor | BIGINT | FK → vendor.id_vendor | Vendor pemberi penawaran |
| tanggal_penawaran | DATE | | Tanggal penawaran |
| harga_penawaran | DECIMAL(15,2) | | Harga penawaran |
| jumlah_ditawarkan | INT | | Jumlah yang ditawarkan |
| estimasi_pengiriman | VARCHAR(100) | | Estimasi pengiriman |
| keterangan | TEXT | | Catatan penawaran |
| status_pemilihan | ENUM('dipilih','tidak_dipilih') | | Status seleksi penawaran |

### 3.8 kontrak

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_kontrak | BIGINT | PK | ID kontrak |
| id_transaksi | BIGINT | FK → transaksi_pengadaan.id_transaksi (UNIQUE) | Transaksi terkait; satu kontrak per transaksi |
| id_pengguna | BIGINT | FK → pengguna.id_pengguna | Direktur yang menyetujui (nullable sebelum persetujuan) |
| nomor_kontrak | VARCHAR(50) | | Nomor kontrak |
| tanggal_pengajuan | DATE | | Tanggal pengajuan |
| tanggal_persetujuan | DATE | | Tanggal persetujuan Direktur |
| tanggal_validasi | DATE | | Tanggal kontrak menjadi Valid |
| status_kontrak | ENUM('draft','diajukan','ditolak','disetujui','valid','dibatalkan') | | Status kontrak; diajukan/disetujui/valid mengunci seluruh data transaksi yang memengaruhi kontrak |
| file_kontrak | VARCHAR(255) | | File kontrak/dokumen yang diunggah |
| catatan_penolakan | TEXT | | Catatan penolakan Direktur |

### 3.9 invoice

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_invoice | BIGINT | PK | ID invoice |
| id_kontrak | BIGINT | FK → kontrak.id_kontrak (UNIQUE) | Kontrak terkait; satu invoice per kontrak |
| nomor_invoice | VARCHAR(50) | | Nomor invoice |
| tanggal_terbit | DATE | | Tanggal terbit |
| total_tagihan | DECIMAL(15,2) | | 100% nilai jual transaksi; DP tidak mengurangi nilai tagihan |
| total_terbayar | DECIMAL(15,2) | | Akumulasi pembayaran |
| status_invoice | ENUM('belum_dibayar','dibayar_sebagian','lunas') | | Status pembayaran invoice |

Jadwal jatuh tempo dibaca melalui `invoice.id_kontrak → kontrak.id_transaksi → transaksi_pengadaan`. Invoice tidak memiliki tanggal jatuh tempo sendiri.

### 3.10 pembayaran

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_pembayaran | BIGINT | PK | ID pembayaran |
| id_invoice | BIGINT | FK → invoice.id_invoice | Invoice yang dibayar |
| tanggal_pembayaran | DATE | | Tanggal pembayaran diterima |
| jumlah_pembayaran | DECIMAL(15,2) | | Nilai pembayaran |
| metode_pembayaran | ENUM | | Metode pembayaran; nilai tidak diubah dalam revisi ini |
| keterangan | TEXT | | Catatan pembayaran |
| file_bukti_pembayaran | VARCHAR(255) | | Path privat berkas bukti; wajib untuk pencatatan baru; NULL hanya untuk data lama |

Setiap record pembayaran baru memiliki tepat satu bukti pembayaran; record lama dapat `NULL`. Bukti pembayaran terpisah dari `kuitansi.file_kuitansi`.

### 3.11 kuitansi

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_kuitansi | BIGINT | PK | ID kuitansi |
| id_pembayaran | BIGINT | FK → pembayaran.id_pembayaran (UNIQUE) | Pembayaran yang kuitansinya dibuat |
| nomor_kuitansi | VARCHAR(50) | | Nomor kuitansi |
| tanggal_terbit | DATE | | Tanggal kuitansi |
| jumlah_pembayaran | DECIMAL(15,2) | | Nilai pada kuitansi |
| file_kuitansi | VARCHAR(255) | | File kuitansi jika disimpan |

`file_kuitansi` adalah berkas kuitansi, bukan bukti pembayaran.

### 3.12 purchase_order

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_po | BIGINT | PK | ID Purchase Order |
| id_transaksi | BIGINT | FK → transaksi_pengadaan.id_transaksi | Transaksi terkait |
| id_vendor | BIGINT | FK → vendor.id_vendor | Vendor tujuan PO |
| id_pengguna | BIGINT | FK → pengguna.id_pengguna | Admin pembuat PO |
| nomor_po | VARCHAR(50) | | Nomor PO |
| tanggal_po | DATE | | Tanggal PO |
| status_po | ENUM('diterbitkan','diterima') | | Status PO |

### 3.13 detail_purchase_order

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_detail_po | BIGINT | PK | ID detail PO |
| id_po | BIGINT | FK → purchase_order.id_po | PO induk |
| id_detail_pengadaan | BIGINT | FK → detail_pengadaan.id_detail_pengadaan | Detail kebutuhan yang dipenuhi |
| nama_barang | VARCHAR(150) | | Nama barang pada PO |
| spesifikasi | TEXT | | Spesifikasi |
| jumlah_pesan | INT | | Jumlah yang dipesan |
| satuan | VARCHAR(30) | | Satuan |
| harga_beli | DECIMAL(15,2) | | Harga beli satuan |

### 3.14 penerimaan_barang

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_penerimaan | BIGINT | PK | ID penerimaan |
| id_po | BIGINT | FK → purchase_order.id_po (UNIQUE) | PO yang diterima |
| id_pengguna | BIGINT | FK → pengguna.id_pengguna | Petugas penerima lapangan |
| nomor_surat_jalan | VARCHAR(50) | | Nomor surat jalan |
| tanggal_terima | DATE | | Tanggal penerimaan |
| catatan_pemeriksaan | TEXT | | Catatan pemeriksaan |
| status_penerimaan | ENUM('sesuai','terdapat_ketidaksesuaian') | | Status pemeriksaan |

### 3.15 detail_penerimaan

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_detail_penerimaan | BIGINT | PK | ID detail penerimaan |
| id_penerimaan | BIGINT | FK → penerimaan_barang.id_penerimaan | Penerimaan induk |
| id_detail_po | BIGINT | FK → detail_purchase_order.id_detail_po (UNIQUE) | Detail PO yang diperiksa |
| jumlah_diterima | INT | | Jumlah barang diterima |
| kondisi_barang | VARCHAR(100) | | Kondisi barang |
| hasil_pemeriksaan | ENUM('sesuai','tidak_sesuai') | | Hasil pemeriksaan |
| catatan | TEXT | | Catatan detail |

### 3.16 ketidaksesuaian

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_ketidaksesuaian | BIGINT | PK | ID ketidaksesuaian |
| id_detail_penerimaan | BIGINT | FK → detail_penerimaan.id_detail_penerimaan | Detail yang bermasalah |
| id_pengguna | BIGINT | FK → pengguna.id_pengguna | Pengguna pencatat (penerima lapangan) |
| jenis_ketidaksesuaian | ENUM('rusak','kurang_jumlah','tidak_sesuai_spesifikasi','lainnya') | | Jenis masalah |
| jumlah_bermasalah | INT | | Jumlah barang bermasalah |
| deskripsi | TEXT | | Deskripsi masalah |
| tanggal_catat | DATE | | Tanggal pencatatan |
| status | ENUM('belum_ditindaklanjuti','dalam_proses','selesai') | | Status penanganan |

### 3.17 tindak_lanjut

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_tindak_lanjut | BIGINT | PK | ID tindak lanjut |
| id_ketidaksesuaian | BIGINT | FK → ketidaksesuaian.id_ketidaksesuaian | Ketidaksesuaian terkait |
| id_pengguna | BIGINT | FK → pengguna.id_pengguna | Admin pencatat tindak lanjut |
| jenis_tindak_lanjut | ENUM('retur','penggantian_barang','pengiriman_kekurangan','lainnya') | | Jenis tindak lanjut |
| tanggal_tindak_lanjut | DATE | | Tanggal tindak lanjut |
| hasil_tindak_lanjut | TEXT | | Hasil tindakan |
| status | ENUM('dalam_proses','selesai') | | Status tindak lanjut |
| keterangan | TEXT | | Catatan |

### 3.18 pks

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_pks | BIGINT | PK | ID PKS |
| id_transaksi | BIGINT | FK → transaksi_pengadaan.id_transaksi | Transaksi jasa terkait |
| id_tenaga_kerja | BIGINT | FK → tenaga_kerja.id_tenaga_kerja | Tenaga kerja terkait |
| nomor_pks | VARCHAR(50) | | Nomor PKS |
| tanggal_pembuatan | DATE | | Tanggal pembuatan |
| tanggal_penandatanganan | DATE | | Tanggal penandatanganan |
| status_pks | ENUM('draft','menunggu_tanda_tangan','ditandatangani') | | Status PKS |
| file_pks | VARCHAR(255) | | File PKS |

### 3.19 penempatan_sdm

| Atribut | Tipe Data | Key | Keterangan |
|---|---|---|---|
| id_penempatan | BIGINT | PK | ID penempatan |
| id_pks | BIGINT | FK → pks.id_pks (UNIQUE) | PKS dasar penempatan |
| posisi_pekerjaan | VARCHAR(100) | | Posisi pekerjaan |
| lokasi_proyek | VARCHAR(150) | | Lokasi proyek |
| tanggal_mulai | DATE | | Tanggal mulai |
| tanggal_selesai | DATE | | Tanggal selesai |
| status_penempatan | ENUM('direncanakan','berlangsung','selesai') | | Status penempatan |

---

## 4. Daftar Relasi dan Kardinalitas

| No. | Entitas 1 | Nama Relasi | Entitas 2 | Kardinalitas | Makna |
|---:|---|---|---|---|---|
| 1 | Klien | Melakukan | Transaksi Pengadaan | 1:N | Satu klien dapat melakukan banyak transaksi; satu transaksi milik satu klien. |
| 2 | Pengguna | Membuat | Transaksi Pengadaan | 1:N | Satu pengguna admin membuat banyak transaksi. |
| 3 | Transaksi Pengadaan | Memiliki | Detail Pengadaan | 1:N | Satu transaksi memiliki banyak detail kebutuhan. |
| 4 | Detail Pengadaan | Menerima | Penawaran Vendor | 1:N | Satu detail kebutuhan menerima banyak penawaran. |
| 5 | Vendor | Memberikan | Penawaran Vendor | 1:N | Satu vendor dapat memberikan banyak penawaran. |
| 6 | Transaksi Pengadaan | Memiliki | Kontrak | 1:1 | Satu transaksi memiliki satu kontrak. |
| 7 | Pengguna | Menyetujui | Kontrak | 1:N | Seorang Direktur dapat menyetujui banyak kontrak. |
| 8 | Kontrak | Menghasilkan | Invoice | 1:1 | Satu kontrak menghasilkan satu invoice. |
| 9 | Invoice | Menerima | Pembayaran | 1:N | Satu invoice dapat menerima beberapa pembayaran. |
| 10 | Pembayaran | Menghasilkan | Kuitansi | 1:1 | Setiap pembayaran menghasilkan satu kuitansi. |
| 11 | Transaksi Pengadaan | Memiliki | Purchase Order | 1:N | Transaksi barang dapat memiliki beberapa PO. |
| 12 | Vendor | Menerima | Purchase Order | 1:N | Satu vendor dapat menerima banyak PO; satu PO ditujukan ke satu vendor. |
| 13 | Pengguna | Membuat | Purchase Order | 1:N | Admin dapat membuat banyak PO. |
| 14 | Purchase Order | Memiliki | Detail Purchase Order | 1:N | Satu PO memiliki banyak detail barang. |
| 15 | Detail Pengadaan | Mengacu | Detail Purchase Order | 1:N | Satu detail kebutuhan dapat direalisasikan melalui beberapa detail PO. |
| 16 | Purchase Order | Menghasilkan | Penerimaan Barang | 1:1 | Satu PO memiliki satu catatan penerimaan. |
| 17 | Pengguna | Mencatat | Penerimaan Barang | 1:N | Petugas dapat mencatat banyak penerimaan. |
| 18 | Penerimaan Barang | Memiliki | Detail Penerimaan | 1:N | Satu penerimaan memiliki banyak detail pemeriksaan. |
| 19 | Detail Purchase Order | Diperiksa | Detail Penerimaan | 1:1 | Setiap detail PO diperiksa pada satu detail penerimaan. |
| 20 | Detail Penerimaan | Memiliki | Ketidaksesuaian | 1:N | Detail penerimaan dapat memiliki catatan ketidaksesuaian. |
| 21 | Pengguna | Mencatat | Ketidaksesuaian | 1:N | Petugas dapat mencatat banyak ketidaksesuaian. |
| 22 | Ketidaksesuaian | Memiliki | Tindak Lanjut | 1:N | Satu ketidaksesuaian dapat memiliki beberapa tindak lanjut. |
| 23 | Pengguna | Mencatat | Tindak Lanjut | 1:N | Admin dapat mencatat banyak tindak lanjut. |
| 24 | Transaksi Pengadaan | Memiliki | PKS | 1:N | Transaksi jasa dapat memiliki PKS untuk beberapa tenaga kerja. |
| 25 | Tenaga Kerja | Terikat | PKS | 1:N | Satu tenaga kerja dapat memiliki beberapa PKS sepanjang waktu. |
| 26 | PKS | Mendasari | Penempatan SDM | 1:1 | Satu PKS menjadi dasar satu penempatan. |

Penawaran vendor hanya berlaku untuk detail pengadaan barang. Jadwal pembayaran pada invoice dibaca melalui `kontrak.id_transaksi`; tidak ada relasi langsung tambahan antara invoice dan transaksi.

### Catatan kardinalitas

- `1:N` berarti satu record pada sisi pertama berhubungan dengan banyak record pada sisi kedua.
- Relasi `1:1` kontrak–transaksi, kontrak–invoice, pembayaran–kuitansi, PO–penerimaan, detail PO–detail penerimaan, dan PKS–penempatan menggunakan FK dengan constraint `UNIQUE` pada sisi FK untuk menjaga batasan satu-ke-satu.
- FK `kontrak.id_transaksi` bersifat `UNIQUE` untuk menjamin satu kontrak per transaksi.
- FK `invoice.id_kontrak` bersifat `UNIQUE` untuk menjamin satu invoice per kontrak.
- FK `kuitansi.id_pembayaran` bersifat `UNIQUE` untuk satu kuitansi per pembayaran.
- FK `penerimaan_barang.id_po` bersifat `UNIQUE` untuk satu penerimaan per PO.
- FK `detail_penerimaan.id_detail_po` bersifat `UNIQUE` untuk satu catatan pemeriksaan per detail PO.
- FK `penempatan_sdm.id_pks` bersifat `UNIQUE` untuk satu penempatan per PKS.

---

## 5. Aturan Bisnis yang Mempengaruhi ERD

### Transaksi dan detail kebutuhan
1. Satu transaksi terkait satu klien dan dibuat oleh satu pengguna.
2. Transaksi memiliki detail kebutuhan barang atau jasa.
3. Tidak menggunakan master barang; nama barang/kebutuhan disimpan pada detail transaksi.
4. Setiap detail kebutuhan barang dapat memiliki beberapa penawaran vendor. Vendor hanya digunakan untuk pengadaan barang dan tidak memiliki klasifikasi jenis vendor; penawaran untuk detail jasa tidak diperbolehkan.
5. Sebelum kontrak diajukan, **setiap detail pengadaan barang harus memiliki tepat satu penawaran yang dipilih**. Penawaran lain tetap tersimpan sebagai histori. Detail pengadaan jasa tidak memakai penawaran vendor.

### Kontrak
6. Satu transaksi hanya memiliki satu kontrak.
7. Direktur menyetujui atau menolak kontrak.
8. Jika ditolak, Admin memperbaiki transaksi pengadaan yang menjadi dasar kontrak. Kontrak tetap berstatus `ditolak` (Ditolak/Revisi), tidak kembali ke `draft`, lalu diajukan ulang tanpa membuat kontrak baru. Nilai kontrak dihitung dari detail transaksi terbaru; kontrak tidak menyimpan salinan nilai.
9. Setelah Direktur menyetujui, Admin mengunggah kontrak yang telah ditandatangani klien.
10. Sistem secara otomatis mengubah status kontrak menjadi `valid` setelah dokumen kontrak yang ditandatangani klien diunggah dan proses validasi berhasil.
11. Kontrak hanya dapat dibatalkan sebelum status `valid`.

### Invoice dan pembayaran
12. Invoice dibuat setelah kontrak `valid`. Nilai invoice selalu 100% dari `total_harga_jual` transaksi; DP tidak mengurangi nilai tagihan.
13. Satu kontrak memiliki satu invoice.
14. Satu invoice dapat memiliki satu atau beberapa pencatatan pembayaran sesuai pembayaran aktual yang diterima. Jumlah tahap pembayaran—`lunas` satu tahap, `dp_lunas` dua tahap—tidak membatasi jumlah record pembayaran. Setiap record mengikuti skema, nominal, dan sisa kewajiban yang berlaku. Setiap record baru wajib memiliki tepat satu bukti pembayaran, dan setiap record menghasilkan tepat satu kuitansi.
15. Setiap pembayaran menghasilkan satu kuitansi.
16. Pencatatan pembayaran dilakukan manual; tidak ada payment gateway atau integrasi bank.

### Purchase Order dan penerimaan barang
17. PO hanya digunakan pada transaksi pengadaan barang.
18. Satu PO ditujukan kepada satu vendor; satu transaksi dapat memiliki beberapa PO.
19. PO dapat diterbitkan setelah kontrak `valid` dan **tidak perlu menunggu pembayaran klien**.
20. Direktur tidak melakukan approval PO.
21. Satu PO memiliki satu catatan penerimaan barang; penerimaan parsial/multi-pengiriman tidak dimodelkan.
22. Penerimaan dan pemeriksaan dicatat oleh Staf Penerima Lapangan.
23. Penerima lapangan tidak dapat mengakses harga beli, harga jual, markup, atau margin.
24. Ketidaksesuaian dapat memiliki tindak lanjut. Pengiriman retur/penggantian fisik tidak dikelola sistem.

### PKS dan penempatan SDM
25. PKS hanya digunakan pada transaksi jasa.
26. Satu PKS terkait satu tenaga kerja.
27. Satu tenaga kerja dapat memiliki beberapa PKS pada waktu/proyek berbeda.
28. Satu PKS menjadi dasar satu penempatan SDM.
29. Satu tenaga kerja hanya boleh memiliki satu penempatan dengan status `berlangsung` pada satu waktu. Setelah penempatan sebelumnya selesai, tenaga kerja dapat ditempatkan pada proyek lain.
30. Sistem tidak mengelola payroll atau perhitungan gaji tenaga kerja.

### Harga dan margin
31. Margin transaksi dihitung sebagai `total_harga_jual - total_harga_beli`; total dihitung
dari `jumlah × harga per unit` setiap detail.
32. Margin tersebut bukan laba bersih perusahaan; tidak mencakup biaya operasional dan biaya
lain di luar harga beli.
33. Setiap detail memiliki markup sendiri dengan default 10%. Harga jual per unit =
`harga_beli + (harga_beli × persentase_markup / 100)`. Perubahan markup satu detail
tidak mengubah detail lain.
34. Seluruh data transaksi yang memengaruhi kontrak—detail dan spesifikasi, harga dan markup,
komponen komersial, skema pembayaran, persentase dan nominal DP, serta jadwal jatuh tempo—dapat
diubah sebelum kontrak diajukan, saat `draft`, atau saat `ditolak` (Ditolak/Revisi). Status
`diajukan`, `disetujui`, dan `valid` mengunci seluruh data tersebut. Hak edit saat revisi sama
dengan penyusunan awal. Setelah diajukan ulang, data terkunci kembali.
35. Penguncian mengikuti status kontrak, bukan keberadaan timestamp. `tanggal_persetujuan` dan
`tanggal_validasi` tetap menjadi bukti persetujuan/validasi, tetapi tidak boleh mengunci data
saat kontrak berstatus `ditolak` atau dalam proses revisi.
36. Input `harga_beli` dan `persentase_markup` maksimal 2 angka desimal. Nilai dinormalisasi
sebelum perhitungan; `harga_jual` dihitung backend dari nilai yang disimpan dan dibulatkan
ke 2 angka desimal.

### Penomoran transaksi
37. Nomor transaksi dibuat backend dengan format `GFM/TRX/{TAHUN}/{NOMOR_URUT}`. Tahun diambil
dari `created_at` zona `Asia/Jakarta`; urutan terpisah per tahun; nomor unik dan tidak dapat
diubah Admin. `{NOMOR_URUT}` memakai padding minimal tiga digit (`001`, `002`, dan seterusnya);
angka `1000` ditulis empat digit (`1000`); angka berikutnya mengikuti panjang digit alami tanpa
reset atau pemotongan. Pembuatan nomor menggunakan penguncian database, pemeriksaan nomor
terakhir, unique index, dan retry; tidak ada tabel counter baru.

---

## 6. Status/Enum yang Sudah Disepakati

| Entitas | Atribut status | Nilai |
|---|---|---|
| pengguna | role | admin, direktur, penerima_lapangan |
| tenaga_kerja | status | tersedia, ditempatkan, tidak_aktif |
| transaksi_pengadaan | jenis_pengadaan | barang, jasa |
| penawaran_vendor | status_pemilihan | dipilih, tidak_dipilih |
| kontrak | status_kontrak | draft, diajukan, ditolak, disetujui, valid, dibatalkan |
| invoice | status_invoice | belum_dibayar, dibayar_sebagian, lunas |
| purchase_order | status_po | diterbitkan, diterima |
| penerimaan_barang | status_penerimaan | sesuai, terdapat_ketidaksesuaian |
| detail_penerimaan | hasil_pemeriksaan | sesuai, tidak_sesuai |
| ketidaksesuaian | jenis_ketidaksesuaian | rusak, kurang_jumlah, tidak_sesuai_spesifikasi, lainnya |
| ketidaksesuaian | status | belum_ditindaklanjuti, dalam_proses, selesai |
| tindak_lanjut | jenis_tindak_lanjut | retur, penggantian_barang, pengiriman_kekurangan, lainnya |
| tindak_lanjut | status | dalam_proses, selesai |
| pks | status_pks | draft, menunggu_tanda_tangan, ditandatangani |
| penempatan_sdm | status_penempatan | direncanakan, berlangsung, selesai |

**Catatan:** Beberapa atribut ENUM pada rancangan awal belum dirinci seluruh nilai finalnya, terutama `status_transaksi` dan `metode_pembayaran`. Nilai tersebut perlu dipastikan saat finalisasi skema database/implementasi.

`ditolak` tetap menjadi nilai `status_kontrak`; Ditolak/Revisi adalah label kondisi proses, bukan nilai enum baru. Nilai `status_transaksi` dan `metode_pembayaran` tidak diubah dalam revisi ini.

---

## 7. Constraints dan Validasi yang Penting

1. `username` pada pengguna harus unik.
2. `nomor_transaksi` harus unik, dibuat backend, dan tidak dapat diubah. Formatnya `GFM/TRX/{TAHUN}/{NOMOR_URUT}`; tahun berasal dari `created_at` zona `Asia/Jakarta`; urutan terpisah per tahun; padding minimal tiga digit; angka `1000` menjadi empat digit; tidak ada reset atau pemotongan setelah `999`.
3. `nomor_kontrak` harus unik.
4. `nomor_invoice` harus unik.
5. `nomor_kuitansi` harus unik.
6. `nomor_po` harus unik.
7. `nomor_pks` harus unik.
8. `kontrak.id_transaksi` harus unik.
9. `invoice.id_kontrak` harus unik.
10. `kuitansi.id_pembayaran` harus unik.
11. `penerimaan_barang.id_po` harus unik.
12. `detail_penerimaan.id_detail_po` harus unik.
13. `penempatan_sdm.id_pks` harus unik.
14. Setiap detail kebutuhan barang harus memiliki tepat satu penawaran terpilih sebelum kontrak diajukan; detail jasa tidak memakai penawaran vendor. Hal ini perlu divalidasi pada level aplikasi/transaksi database; constraint unik biasa belum cukup untuk memastikan satu penawaran terpilih per detail jika status pemilihan disimpan di setiap penawaran.
15. Validasi agar tenaga kerja tidak memiliki dua penempatan berstatus `berlangsung` secara bersamaan perlu dilakukan pada level aplikasi/database transaction.
16. Jumlah, harga, markup, dan pembayaran harus divalidasi agar tidak bernilai negatif; kuantitas kebutuhan dan pesanan harus positif.
17. Nilai pembayaran kumulatif tidak boleh melebihi total invoice, kecuali kebijakan bisnis kemudian mengizinkan kelebihan pembayaran.
18. `posisi_tenaga_kerja` wajib diisi untuk detail pada transaksi berjenis `jasa`, maksimal 100 karakter, dan disimpan `NULL` untuk transaksi `barang`.
19. `jenis_pengadaan` tidak boleh diubah jika transaksi sudah memiliki detail kebutuhan.
20. `skema_pembayaran` wajib berisi `lunas` atau `dp_lunas`. Pada `lunas`, `persentase_dp` dan `tanggal_jatuh_tempo_dp` harus `NULL`; pada `dp_lunas`, keduanya wajib, `0 < persentase_dp < 100`, dan tanggal DP lebih awal daripada tanggal pelunasan. `tanggal_jatuh_tempo_pelunasan` wajib pada kedua skema.
21. `invoice.total_tagihan` harus sama dengan 100% `transaksi_pengadaan.total_harga_jual`. Akumulasi pembayaran tidak boleh melebihi nilai tersebut.
22. `pembayaran.file_bukti_pembayaran` wajib untuk setiap record baru, satu berkas per record, dan disimpan sebagai path privat. `NULL` hanya untuk record lama; bukan izin mencatat pembayaran baru tanpa bukti.
23. `penawaran_vendor` hanya boleh merujuk detail dari transaksi berjenis `barang`. Ini validasi lintas tabel pada aplikasi karena tidak dapat dijamin oleh FK sederhana.
24. Penguncian seluruh data transaksi yang memengaruhi kontrak saat `diajukan`, `disetujui`, dan `valid` ditegakkan di backend. Saat `draft` atau `ditolak`/revisi, data dapat diubah dengan hak yang sama seperti penyusunan awal.

---

## 8. Batasan dan Catatan Finalisasi

- Rancangan ini merupakan referensi ERD konseptual/logis yang telah dibahas; bukan migration Laravel final.
- Beberapa tipe ENUM dan detail constraint masih dapat disempurnakan ketika database dirancang secara fisik.
- Perlu diputuskan pada implementasi apakah `file_kontrak` menyimpan file draft kontrak, kontrak hasil persetujuan, dan kontrak bertanda tangan klien sebagai file terpisah atau menggunakan riwayat/kolom file yang lebih spesifik.
- Perlu dipastikan apakah harga pada `detail_pengadaan` dan `detail_purchase_order` dimaksudkan sebagai harga satuan. Pada PO, `harga_beli` sebaiknya dinyatakan jelas sebagai harga satuan, sementara total baris dihitung dari `jumlah_pesan × harga_beli`.
- Penawaran vendor yang dipilih harus konsisten dengan vendor dan harga yang digunakan pada detail PO.
- Status transaksi dan metode pembayaran perlu ditetapkan lengkap sebelum implementasi final.

---

## 9. Ringkasan Alur Data Utama

### Pengadaan barang
`Klien → Transaksi Pengadaan → Detail Pengadaan → Penawaran Vendor → Kontrak → Invoice → Pembayaran → Kuitansi`

Alur pemenuhan barang:
`Transaksi Pengadaan → Purchase Order → Detail Purchase Order → Penerimaan Barang → Detail Penerimaan → Ketidaksesuaian → Tindak Lanjut`

### Pengadaan jasa/tenaga kerja
`Klien → Transaksi Pengadaan → Detail Pengadaan → Kontrak → Invoice → Pembayaran → Kuitansi`

Alur pengelolaan tenaga kerja:
`Transaksi Pengadaan → PKS → Tenaga Kerja → Penempatan SDM`

---

## 10. Checklist Saat Implementasi

- [ ] Membuat migration sesuai entitas dan FK di referensi ini.
- [ ] Menetapkan ENUM/status final yang masih belum lengkap.
- [ ] Memastikan semua constraint UNIQUE diterapkan.
- [ ] Memvalidasi satu penawaran terpilih per detail barang sebelum pengajuan kontrak; detail jasa tidak memakai penawaran vendor.
- [ ] Membuat perubahan status kontrak `disetujui` → `valid` secara otomatis setelah upload dokumen kontrak bertanda tangan klien tervalidasi.
- [ ] Mengizinkan penerbitan PO setelah kontrak valid tanpa syarat pembayaran.
- [ ] Memastikan akses harga/margin hanya bagi role yang berwenang.
- [ ] Memvalidasi satu penerimaan per PO dan satu pemeriksaan per detail PO.
- [ ] Mencegah tenaga kerja memiliki lebih dari satu penempatan aktif (`berlangsung`) pada saat yang sama.
- [ ] Menguji perhitungan total beli, total jual, margin, invoice, pembayaran, dan kuitansi.
- [ ] Menerapkan lima kolom baru `transaksi_pengadaan` dan `pembayaran.file_bukti_pembayaran`; menghapus `invoice.tanggal_jatuh_tempo` dan `vendor.jenis_vendor`.
- [ ] Menguji format nomor `GFM/TRX/{TAHUN}/{NOMOR_URUT}`, termasuk urutan `999 → 1000`, konkurensi, dan unique index.
- [ ] Memastikan invoice membaca jadwal dari transaksi, tetap 100% nilai transaksi, dan tidak memiliki tanggal jatuh tempo sendiri.
- [ ] Memastikan satu record pembayaran memiliki satu bukti privat dan satu kuitansi; bukti tidak disimpan di `kuitansi`.

---

## 11. Nullability (NOT NULL dan NULL)

Bagian ini menetapkan apakah atribut wajib memiliki nilai (`NOT NULL`) atau boleh belum memiliki nilai (`NULL`). Penentuan didasarkan pada kebutuhan proses bisnis dan tahap data tersedia.

**Konvensi:**
- **NOT NULL**: wajib terisi saat record dibuat atau saat record berada pada tahap proses yang mensyaratkan data tersebut.
- **NULL**: boleh belum tersedia, tidak berlaku, atau baru diisi pada tahap proses berikutnya.
- PK selalu `NOT NULL`.
- FK yang menunjuk relasi wajib ditetapkan `NOT NULL`, kecuali disebutkan `NULL`.
- Untuk data file, kolom path/filename dapat `NULL` sampai dokumen diunggah.

> Catatan: daftar di bawah merupakan usulan nullability untuk skema fisik. Beberapa field yang tersedia bertahap harus tetap diberi validasi pada tahap prosesnya, meskipun kolomnya nullable.

### 11.1 pengguna

| Atribut | Nullability | Alasan |
|---|---|---|
| id_pengguna | NOT NULL | PK |
| nama | NOT NULL | Identitas pengguna |
| username | NOT NULL | Kredensial login; harus unik |
| password | NOT NULL | Password hash |
| role | NOT NULL | Peran diperlukan untuk hak akses |
| status | NOT NULL | Status akun |

### 11.2 klien

| Atribut | Nullability | Alasan |
|---|---|---|
| id_klien | NOT NULL | PK |
| nama_perusahaan | NOT NULL | Identitas klien |
| alamat | NOT NULL | Data klien |
| nama_kontak | NULL | PIC dapat belum diketahui |
| nomor_telepon | NULL | Kontak dapat belum tersedia |
| email | NULL | Email dapat belum tersedia |

### 11.3 vendor

| Atribut | Nullability | Alasan |
|---|---|---|
| id_vendor | NOT NULL | PK |
| nama_vendor | NOT NULL | Identitas vendor |
| alamat | NOT NULL | Data vendor |
| nama_kontak | NULL | PIC dapat belum diketahui |
| nomor_telepon | NULL | Kontak dapat belum tersedia |
| email | NULL | Email dapat belum tersedia |

### 11.4 tenaga_kerja

| Atribut | Nullability | Alasan |
|---|---|---|
| id_tenaga_kerja | NOT NULL | PK |
| nama | NOT NULL | Identitas tenaga kerja |
| alamat | NULL | Dapat belum dicatat saat pendataan awal |
| nomor_telepon | NULL | Kontak dapat belum tersedia |
| keahlian | NOT NULL | Dasar pencocokan kebutuhan jasa |
| status | NOT NULL | Status ketersediaan |

### 11.5 transaksi_pengadaan

| Atribut | Nullability | Alasan |
|---|---|---|
| id_transaksi | NOT NULL | PK |
| id_klien | NOT NULL | Transaksi harus memiliki klien |
| id_pengguna | NOT NULL | Pencatat/pembuat transaksi |
| nomor_transaksi | NOT NULL | Identitas transaksi; unik; dibuat backend |
| created_at | NOT NULL | Dasar tahun penomoran; diisi backend; tidak diedit |
| tanggal_transaksi | NOT NULL | Tanggal pencatatan |
| nama_proyek | NOT NULL | Identitas proyek |
| jenis_pengadaan | NOT NULL | Barang atau jasa |
| deskripsi | NULL | Deskripsi tambahan |
| persentase_markup | NOT NULL | Kolom legacy; bukan markup global; default 10; tidak dipakai untuk perhitungan, validasi, atau UI |
| skema_pembayaran | NOT NULL | Wajib dipilih |
| persentase_dp | NULL | Hanya untuk `dp_lunas`; wajib secara validasi pada skema tersebut |
| tanggal_jatuh_tempo_dp | NULL | Hanya untuk `dp_lunas`; wajib secara validasi pada skema tersebut |
| tanggal_jatuh_tempo_pelunasan | NOT NULL | Wajib pada kedua skema |
| status_transaksi | NOT NULL | Status proses transaksi |
| total_harga_beli | NOT NULL | Total beli; dapat default 0 saat transaksi baru |
| total_harga_jual | NOT NULL | Total jual; dapat default 0 saat transaksi baru |

### 11.6 detail_pengadaan

| Atribut | Nullability | Alasan |
|---|---|---|
| id_detail_pengadaan | NOT NULL | PK |
| id_transaksi | NOT NULL | Detail harus terikat transaksi |
| nama_kebutuhan | NOT NULL | Identitas kebutuhan |
| spesifikasi | NULL | Spesifikasi dapat kosong/tidak diperlukan untuk kebutuhan tertentu |
| jumlah | NOT NULL | Kuantitas kebutuhan |
| satuan | NOT NULL | Satuan kuantitas |
| harga_beli | NOT NULL | Nilai beli; dapat default 0 sebelum penawaran dipilih |
| persentase_markup | NOT NULL | Markup khusus detail; default 10% |
| harga_jual | NOT NULL | Harga jual per unit; dapat default 0 sebelum dihitung |
| keterangan | NULL | Catatan tambahan |

### 11.7 penawaran_vendor

| Atribut | Nullability | Alasan |
|---|---|---|
| id_penawaran | NOT NULL | PK |
| id_detail_pengadaan | NOT NULL | Penawaran terkait satu detail kebutuhan |
| id_vendor | NOT NULL | Penawaran berasal dari satu vendor |
| tanggal_penawaran | NOT NULL | Tanggal penawaran |
| harga_penawaran | NOT NULL | Nilai harga yang ditawarkan |
| jumlah_ditawarkan | NOT NULL | Kuantitas yang ditawarkan |
| estimasi_pengiriman | NULL | Vendor dapat belum memberikan estimasi |
| keterangan | NULL | Catatan penawaran |
| status_pemilihan | NOT NULL | Status pemilihan; default `tidak_dipilih` saat dibuat |

### 11.8 kontrak

| Atribut | Nullability | Alasan |
|---|---|---|
| id_kontrak | NOT NULL | PK |
| id_transaksi | NOT NULL | Kontrak harus terkait transaksi; UNIQUE |
| id_pengguna | NULL | Direktur belum ditetapkan/menyetujui saat Draft atau Diajukan; diisi saat persetujuan |
| nomor_kontrak | NOT NULL | Identitas kontrak; ditetapkan saat pembuatan kontrak |
| tanggal_pengajuan | NULL | Belum tersedia saat Draft |
| tanggal_persetujuan | NULL | Belum tersedia sebelum persetujuan Direktur |
| tanggal_validasi | NULL | Belum tersedia sebelum dokumen tanda tangan klien diunggah dan tervalidasi |
| status_kontrak | NOT NULL | Status kontrak; default `draft` |
| file_kontrak | NULL | Dokumen dapat belum diunggah pada tahap Draft/pengajuan |
| catatan_penolakan | NULL | Hanya diisi jika kontrak ditolak |

### 11.9 invoice

| Atribut | Nullability | Alasan |
|---|---|---|
| id_invoice | NOT NULL | PK |
| id_kontrak | NOT NULL | Invoice harus terkait kontrak; UNIQUE |
| nomor_invoice | NOT NULL | Identitas invoice |
| tanggal_terbit | NOT NULL | Tanggal penerbitan |
| total_tagihan | NOT NULL | Nilai tagihan |
| total_terbayar | NOT NULL | Akumulasi; default 0 |
| status_invoice | NOT NULL | Status pembayaran; default `belum_dibayar` |

### 11.10 pembayaran

| Atribut | Nullability | Alasan |
|---|---|---|
| id_pembayaran | NOT NULL | PK |
| id_invoice | NOT NULL | Pembayaran harus terkait invoice |
| tanggal_pembayaran | NOT NULL | Tanggal pembayaran diterima |
| jumlah_pembayaran | NOT NULL | Nilai pembayaran |
| metode_pembayaran | NOT NULL | Metode pembayaran |
| keterangan | NULL | Catatan tambahan |
| file_bukti_pembayaran | NULL | Hanya untuk kompatibilitas record lama; wajib untuk pencatatan baru |

### 11.11 kuitansi

| Atribut | Nullability | Alasan |
|---|---|---|
| id_kuitansi | NOT NULL | PK |
| id_pembayaran | NOT NULL | Kuitansi terkait pembayaran; UNIQUE |
| nomor_kuitansi | NOT NULL | Identitas kuitansi |
| tanggal_terbit | NOT NULL | Tanggal terbit |
| jumlah_pembayaran | NOT NULL | Nilai pada kuitansi |
| file_kuitansi | NULL | File dapat dibuat/diunggah setelah data kuitansi dicatat; jika kuitansi selalu dihasilkan sistem, file dapat menjadi path hasil generate |

### 11.12 purchase_order

| Atribut | Nullability | Alasan |
|---|---|---|
| id_po | NOT NULL | PK |
| id_transaksi | NOT NULL | PO harus terkait transaksi |
| id_vendor | NOT NULL | PO ditujukan kepada vendor |
| id_pengguna | NOT NULL | Admin pembuat PO |
| nomor_po | NOT NULL | Identitas PO; unik |
| tanggal_po | NOT NULL | Tanggal PO |
| status_po | NOT NULL | Status PO; default `diterbitkan` |

### 11.13 detail_purchase_order

| Atribut | Nullability | Alasan |
|---|---|---|
| id_detail_po | NOT NULL | PK |
| id_po | NOT NULL | Detail harus terkait PO |
| id_detail_pengadaan | NOT NULL | Detail PO harus mengacu pada detail kebutuhan |
| nama_barang | NOT NULL | Nama barang yang dipesan |
| spesifikasi | NULL | Spesifikasi tambahan |
| jumlah_pesan | NOT NULL | Jumlah yang dipesan |
| satuan | NOT NULL | Satuan pemesanan |
| harga_beli | NOT NULL | Harga beli satuan |

### 11.14 penerimaan_barang

| Atribut | Nullability | Alasan |
|---|---|---|
| id_penerimaan | NOT NULL | PK |
| id_po | NOT NULL | Penerimaan harus terkait PO; UNIQUE |
| id_pengguna | NOT NULL | Petugas pencatat penerimaan |
| nomor_surat_jalan | NOT NULL | Identitas surat jalan |
| tanggal_terima | NOT NULL | Tanggal penerimaan |
| catatan_pemeriksaan | NULL | Catatan tambahan pemeriksaan |
| status_penerimaan | NOT NULL | Hasil pemeriksaan penerimaan |

### 11.15 detail_penerimaan

| Atribut | Nullability | Alasan |
|---|---|---|
| id_detail_penerimaan | NOT NULL | PK |
| id_penerimaan | NOT NULL | Detail harus terkait penerimaan |
| id_detail_po | NOT NULL | Detail pemeriksaan harus mengacu detail PO; UNIQUE |
| jumlah_diterima | NOT NULL | Kuantitas diterima, termasuk 0 jika tidak ada barang yang diterima |
| kondisi_barang | NOT NULL | Kondisi barang dicatat saat pemeriksaan |
| hasil_pemeriksaan | NOT NULL | Hasil pemeriksaan |
| catatan | NULL | Catatan tambahan |

### 11.16 ketidaksesuaian

| Atribut | Nullability | Alasan |
|---|---|---|
| id_ketidaksesuaian | NOT NULL | PK |
| id_detail_penerimaan | NOT NULL | Ketidaksesuaian harus terkait detail pemeriksaan |
| id_pengguna | NOT NULL | Pencatat ketidaksesuaian |
| jenis_ketidaksesuaian | NOT NULL | Kategori masalah |
| jumlah_bermasalah | NOT NULL | Kuantitas masalah; default/validasi sesuai jenis masalah |
| deskripsi | NOT NULL | Penjelasan masalah |
| tanggal_catat | NOT NULL | Tanggal pencatatan |
| status | NOT NULL | Status tindak lanjut; default `belum_ditindaklanjuti` |

### 11.17 tindak_lanjut

| Atribut | Nullability | Alasan |
|---|---|---|
| id_tindak_lanjut | NOT NULL | PK |
| id_ketidaksesuaian | NOT NULL | Tindak lanjut harus terkait ketidaksesuaian |
| id_pengguna | NOT NULL | Admin pencatat |
| jenis_tindak_lanjut | NOT NULL | Jenis tindakan |
| tanggal_tindak_lanjut | NOT NULL | Tanggal tindakan dicatat |
| hasil_tindak_lanjut | NULL | Hasil belum tersedia saat tindak lanjut baru dibuat |
| status | NOT NULL | Status tindak lanjut; default `dalam_proses` |
| keterangan | NULL | Catatan tambahan |

### 11.18 pks

| Atribut | Nullability | Alasan |
|---|---|---|
| id_pks | NOT NULL | PK |
| id_transaksi | NOT NULL | PKS harus terkait transaksi jasa |
| id_tenaga_kerja | NOT NULL | PKS terkait satu tenaga kerja |
| nomor_pks | NOT NULL | Identitas PKS |
| tanggal_pembuatan | NOT NULL | Tanggal dibuat |
| tanggal_penandatanganan | NULL | Belum tersedia sebelum PKS ditandatangani |
| status_pks | NOT NULL | Status PKS; default `draft` |
| file_pks | NULL | File signed dapat belum diunggah |

### 11.19 penempatan_sdm

| Atribut | Nullability | Alasan |
|---|---|---|
| id_penempatan | NOT NULL | PK |
| id_pks | NOT NULL | Penempatan harus memiliki PKS dasar; UNIQUE |
| posisi_pekerjaan | NOT NULL | Posisi penempatan |
| lokasi_proyek | NOT NULL | Lokasi kerja |
| tanggal_mulai | NOT NULL | Tanggal mulai penempatan |
| tanggal_selesai | NULL | Dapat belum diketahui ketika penempatan masih berlangsung |
| status_penempatan | NOT NULL | Status penempatan; default `direncanakan` |

---

## 12. Ringkasan Nullability

| Entitas | Atribut yang boleh NULL |
|---|---|
| pengguna | Tidak ada |
| klien | nama_kontak, nomor_telepon, email |
| vendor | nama_kontak, nomor_telepon, email |
| tenaga_kerja | alamat, nomor_telepon |
| transaksi_pengadaan | deskripsi, persentase_dp, tanggal_jatuh_tempo_dp |
| detail_pengadaan | spesifikasi, posisi_tenaga_kerja, keterangan |
| penawaran_vendor | estimasi_pengiriman, keterangan |
| kontrak | id_pengguna, tanggal_pengajuan, tanggal_persetujuan, tanggal_validasi, file_kontrak, catatan_penolakan |
| invoice | Tidak ada |
| pembayaran | keterangan, file_bukti_pembayaran |
| kuitansi | file_kuitansi |
| purchase_order | Tidak ada |
| detail_purchase_order | spesifikasi |
| penerimaan_barang | catatan_pemeriksaan |
| detail_penerimaan | catatan |
| ketidaksesuaian | Tidak ada |
| tindak_lanjut | hasil_tindak_lanjut, keterangan |
| pks | tanggal_penandatanganan, file_pks |
| penempatan_sdm | tanggal_selesai |

Atribut yang tidak tercantum pada tabel ringkasan tersebut ditetapkan `NOT NULL`.

`posisi_tenaga_kerja` tetap nullable di level database karena transaksi barang tidak memakainya; kewajiban pengisian untuk jasa ditegakkan pada validasi aplikasi.

## 13. Catatan Penting untuk Implementasi

- Untuk kolom `NOT NULL` yang perlu memiliki nilai awal sebelum proses selesai, gunakan default yang sesuai (contoh: total nilai `0`, status awal, atau status penawaran `tidak_dipilih`). Hindari default yang menyesatkan untuk data faktual seperti tanggal.
- Kolom nullable tidak berarti boleh dibiarkan kosong selamanya. Contoh: `tanggal_persetujuan` wajib terisi ketika kontrak disetujui; `tanggal_validasi` dan file kontrak bertanda tangan klien harus terisi saat status kontrak menjadi `valid`; `tanggal_penandatanganan` dan `file_pks` wajib tersedia ketika PKS berstatus `ditandatangani`.
- Untuk tanggal/field yang wajib pada status tertentu, gunakan validasi Laravel berdasarkan status/aksi, bukan hanya `nullable` atau `required` statis.
- Nullability pada dokumen ini perlu ditinjau bersama kebutuhan form dan flow proses sebelum migration final.
- `created_at` pada `transaksi_pengadaan` hanya untuk penomoran dan tidak digantikan `tanggal_transaksi`; `updated_at` tidak ditambahkan hanya untuk kebutuhan ini.
- `file_bukti_pembayaran` boleh `NULL` hanya untuk record lama; validasi pencatatan baru tetap `required`. Bukti disimpan privat dan terpisah dari `kuitansi.file_kuitansi`.
- Invoice tidak menyimpan jadwal; jadwal dan nilai kontrak dibaca dari transaksi. Kontrak tidak menyimpan salinan skema, DP, jadwal, atau nilai.
