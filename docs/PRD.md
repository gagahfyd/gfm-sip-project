

## PRODUCT REQUIREMENTS
## DOCUMENT (PRD)
GFM SIP — Sistem Informasi Pengadaan
Barang dan Jasa
Studi Kasus: PT Golden Fortune Makmur, Sragen

## 1. Informasi Dokumen
## Informasi Keterangan
Nama Produk GFM SIP
Kepanjangan Sistem Informasi Pengadaan Barang dan Jasa
Organisasi PT Golden Fortune Makmur
## Jenis Produk Sistem Informasi Berbasis Web
## Versi Dokumen 1.3
## Status Draft – Acuan Pengembangan
## Metode Pengembangan Waterfall
## Tanggal Pembaruan 6 Desember 2026

## 2. Deskripsi Produk
## 2.1 Latar Belakang
PT Golden Fortune Makmur merupakan perusahaan yang menjalankan kegiatan pengadaan
barang dan jasa untuk memenuhi kebutuhan klien. Proses pengadaan melibatkan berbagai
aktivitas, mulai dari pencatatan kebutuhan klien, pencarian vendor, pengumpulan penawaran
harga, pemilihan vendor, perhitungan harga jual, pembuatan kontrak, pencatatan pembayaran,
penerbitan Purchase Order (PO), penerimaan barang, hingga pengelolaan tenaga kerja untuk
pengadaan jasa.
Proses tersebut membutuhkan pencatatan yang terstruktur agar informasi transaksi, dokumen,
harga, vendor, pembayaran, dan status pekerjaan dapat dikelola secara terintegrasi.
GFM SIP dikembangkan untuk membantu mengelola proses pengadaan barang dan jasa
dalam satu sistem berbasis web, meningkatkan efisiensi administrasi, mempermudah
pemantauan proses pengadaan, serta meminimalkan kesalahan pencatatan dan kehilangan
informasi.
## 2.2 Tujuan Produk

GFM SIP memiliki tujuan:
- Mengintegrasikan proses pengadaan barang dan jasa ke dalam satu sistem.
- Mempermudah pengelolaan data klien, vendor, dan tenaga kerja.
- Mempermudah pencatatan kebutuhan pengadaan dan penawaran vendor.
- Mendukung pemilihan vendor dan perhitungan harga jual serta margin.
- Mengelola proses kontrak dan persetujuan direktur.
- Mengelola invoice, pembayaran, bukti pembayaran, dan receipt.
- Mengelola Purchase Order dan penerimaan barang.
- Memfasilitasi pencatatan ketidaksesuaian barang serta tindak lanjutnya.
- Mengelola kontrak kerja dan penempatan tenaga kerja pada pengadaan jasa.
- Menyediakan informasi transaksi dan status proses pengadaan sesuai hak akses
pengguna.
## 2.3 Target Pengguna
Sistem digunakan oleh pengguna internal PT Golden Fortune Makmur, yaitu:
## • Staf Administrasi
## • Direktur
## • Staf Penerima Lapangan

## 3. Ruang Lingkup Produk
3.1 In-Scope
Fitur yang termasuk dalam ruang lingkup pengembangan:
- Autentikasi dan pengelolaan hak akses pengguna.
- Dashboard sesuai peran pengguna.
- Pengelolaan data klien.
- Pengelolaan data vendor barang.
- Pengelolaan data tenaga kerja.
- Pengelolaan transaksi pengadaan barang dan jasa.
- Penomoran transaksi pengadaan otomatis.
- Pengelolaan skema pembayaran dan jadwal jatuh tempo.
- Pengelolaan detail kebutuhan pengadaan.
- Pencatatan penawaran vendor.
- Pemilihan penawaran vendor.
- Perhitungan harga beli, harga jual, dan margin.
- Pengelolaan kontrak.
- Persetujuan dan penolakan kontrak oleh direktur.
- Pengunggahan kontrak yang telah ditandatangani klien.
- Pengelolaan invoice.
- Pencatatan pembayaran.
- Pengunggahan bukti pembayaran.
- Penerbitan receipt pembayaran.
## • Penerbitan Purchase Order.
- Pencatatan penerimaan dan pemeriksaan barang.
- Pencatatan ketidaksesuaian barang.

- Pengelolaan tindak lanjut ketidaksesuaian.
- Pengelolaan PKS tenaga kerja.
- Pengelolaan penempatan tenaga kerja.
- Pemantauan status proses pengadaan.
3.2 Out-of-Scope
Fitur yang tidak termasuk dalam pengembangan:
- Pengadaan kebutuhan internal perusahaan.
- Pelaksanaan pekerjaan konstruksi.
- Sistem penggajian tenaga kerja.
- Integrasi payment gateway atau sistem perbankan.
- Notifikasi otomatis melalui WhatsApp, email, atau SMS.
- Portal khusus klien.
- Portal khusus vendor.
- Portal khusus tenaga kerja.
- Pembatalan kontrak yang sudah berstatus Valid melalui sistem.
- Pengelolaan proses logistik retur barang secara fisik.
- Pengelolaan biaya operasional perusahaan.
- Laporan keuangan perusahaan secara menyeluruh.
- Persetujuan PO oleh direktur.

- Pengguna dan Hak Akses
## 4.1 Staf Administrasi
Staf Administrasi merupakan pengguna utama sistem yang bertanggung jawab mengelola
proses pengadaan barang dan jasa.
Hak akses:
- Mengakses dashboard administrasi.
- Mengelola data klien.
- Mengelola data vendor.
- Mengelola data tenaga kerja.
- Membuat dan mengelola transaksi pengadaan.
- Mengelola detail kebutuhan barang dan jasa.
- Mencatat penawaran vendor.
- Memilih penawaran vendor.
- Mengelola perhitungan harga jual dan margin.
- Membuat dan mengajukan kontrak.
- Melakukan revisi transaksi pengadaan dan kontrak yang ditolak.
- Mengunggah kontrak yang telah ditandatangani klien.
- Mengelola invoice.
- Mencatat pembayaran beserta bukti pembayaran.
- Melihat receipt pembayaran yang terhubung dengan pembayaran.

## • Membuat Purchase Order.
- Mengelola tindak lanjut ketidaksesuaian barang.
- Membuat dan mengelola PKS.
- Mengelola penempatan tenaga kerja.
- Melihat informasi harga beli, harga jual, dan margin.
- Melihat seluruh data pengadaan sesuai kebutuhan administrasi.
## 4.2 Direktur
Direktur bertanggung jawab melakukan persetujuan kontrak dan memantau aktivitas
pengadaan.
Hak akses:
- Mengakses dashboard direktur.
- Melihat data transaksi pengadaan.
- Melihat informasi kontrak.
- Melihat nilai transaksi dan informasi keuangan yang relevan, termasuk skema pembayaran dan jadwal jatuh tempo.
- Melihat dokumen kontrak.
- Menyetujui kontrak.
- Menolak kontrak dengan memberikan alasan penolakan.
- Memantau status pengadaan.
Direktur tidak memiliki kewenangan untuk menyetujui atau menolak Purchase Order melalui
sistem.
## 4.3 Staf Penerima Lapangan
Staf Penerima Lapangan bertanggung jawab melakukan pemeriksaan barang yang diterima
dari vendor.
Hak akses:
- Mengakses dashboard penerimaan barang.
- Melihat PO yang perlu dilakukan penerimaan.
- Melihat informasi barang pada PO.
- Mencatat jumlah barang yang diterima.
- Melakukan pemeriksaan kondisi dan spesifikasi barang.
- Mencatat ketidaksesuaian barang.
- Mengunggah dokumentasi penerimaan jika diperlukan.
- Melihat status tindak lanjut ketidaksesuaian.
Staf Penerima Lapangan tidak boleh mengakses:
- Harga beli barang.
- Harga jual barang.
- Persentase markup.
- Nilai margin.
- Informasi keuntungan perusahaan.


## 5. Alur Bisnis
## 5.1 Pengadaan Barang
- Staf Administrasi membuat transaksi pengadaan barang berdasarkan kebutuhan klien, termasuk skema pembayaran Lunas atau DP + Lunas dan jadwal jatuh tempo.
- Sistem membuat nomor transaksi otomatis.
- Staf Administrasi mencatat detail kebutuhan barang.
- Staf Administrasi melakukan pencarian vendor.
- Staf Administrasi mencatat penawaran harga dari vendor.
- Staf Administrasi memilih satu penawaran vendor untuk setiap detail kebutuhan
barang.
- Sistem menggunakan penawaran terpilih sebagai dasar harga beli.
- Staf Administrasi menentukan markup untuk setiap detail kebutuhan; nilai awal 10% dan dapat berbeda antar detail.
- Sistem menghitung harga jual per unit dan margin dari total transaksi.
- Setelah seluruh kebutuhan memiliki penawaran terpilih, Staf Administrasi membuat
kontrak.
- Kontrak memuat skema pembayaran dan jadwal jatuh tempo dari transaksi pengadaan.
- Kontrak diajukan kepada Direktur.
- Direktur menyetujui atau menolak kontrak.
- Jika ditolak, kontrak tetap berstatus Ditolak/Revisi; Staf Administrasi memperbaiki transaksi pengadaan yang menjadi dasarnya lalu mengajukan ulang.
- Jika disetujui, Staf Administrasi mengunggah kontrak yang telah ditandatangani klien.
- Sistem mengubah status kontrak menjadi Valid.
- Sistem menyediakan invoice untuk transaksi tersebut; invoice menampilkan jadwal jatuh tempo dari transaksi pengadaan.
- Staf Administrasi mencatat pembayaran klien beserta bukti pembayaran.
- Sistem memperbarui status pembayaran invoice.
- Staf Administrasi dapat menerbitkan PO setelah kontrak Valid.
- PO diterbitkan kepada vendor terpilih.
- Vendor mengirimkan barang beserta dokumen pengiriman.
- Staf Penerima Lapangan melakukan penerimaan dan pemeriksaan barang.
- Jika barang sesuai, penerimaan dicatat sebagai Sesuai.
- Jika ditemukan ketidaksesuaian, penerimaan dicatat sebagai Terdapat
## Ketidaksesuaian.
- Staf Administrasi mengelola tindak lanjut ketidaksesuaian.
- Proses pengadaan barang dipantau melalui status transaksi dan dokumen terkait.
Ketentuan penerimaan barang: Penerimaan barang untuk setiap PO dilakukan dalam satu
kali proses penerimaan, bukan bertahap atau parsial. Barang yang diterima dapat memiliki
ketidaksesuaian jumlah, kondisi, atau spesifikasi, tetapi seluruh proses penerimaan tetap
dicatat dalam satu record penerimaan untuk PO tersebut.
## 5.2 Pengadaan Jasa
- Staf Administrasi membuat transaksi pengadaan jasa berdasarkan kebutuhan klien, termasuk skema pembayaran Lunas atau DP + Lunas dan jadwal jatuh tempo.
- Sistem membuat nomor transaksi otomatis.
- Staf Administrasi mencatat detail kebutuhan jasa.
- Staf Administrasi mencatat kebutuhan posisi atau tenaga kerja.
- Staf Administrasi mencatat jumlah tenaga kerja yang dibutuhkan.
- Staf Administrasi mencatat biaya yang berkaitan dengan pengadaan jasa.
- Staf Administrasi menentukan markup untuk setiap detail kebutuhan; nilai awal 10% dan dapat berbeda antar detail.
- Sistem menghitung harga jual per unit dan margin dari total transaksi.

- Staf Administrasi membuat kontrak.
- Kontrak memuat skema pembayaran dan jadwal jatuh tempo dari transaksi pengadaan.
- Kontrak diajukan kepada Direktur.
- Direktur menyetujui atau menolak kontrak.
- Jika ditolak, kontrak tetap berstatus Ditolak/Revisi; Staf Administrasi memperbaiki transaksi pengadaan yang menjadi dasarnya lalu mengajukan kembali.
- Jika disetujui, Staf Administrasi mengunggah kontrak yang telah ditandatangani klien.
- Sistem mengubah status kontrak menjadi Valid.
- Sistem menyediakan invoice; invoice menampilkan jadwal jatuh tempo dari transaksi pengadaan.
- Staf Administrasi mencatat pembayaran klien beserta bukti pembayaran.
- Staf Administrasi membuat PKS untuk setiap tenaga kerja.
- PKS ditandatangani secara manual oleh pihak terkait.
- Staf Administrasi mengunggah PKS yang telah ditandatangani.
- Staf Administrasi mengelola penempatan tenaga kerja.
- Staf Administrasi memantau status penempatan tenaga kerja.

## 6. Functional Requirements
FR-01 — Autentikasi Pengguna
Sistem harus menyediakan fitur login untuk pengguna yang telah terdaftar.
Sistem harus membatasi akses berdasarkan role pengguna.
FR-02 — Dashboard
Sistem harus menyediakan dashboard yang menampilkan informasi relevan berdasarkan role
pengguna.
Dashboard Staf Administrasi dapat menampilkan informasi transaksi, kontrak, pembayaran,
PO, penerimaan barang, dan aktivitas pengadaan.
Dashboard Direktur dapat menampilkan ringkasan transaksi, kontrak yang menunggu
persetujuan, dan informasi pemantauan pengadaan.
Dashboard Staf Penerima Lapangan dapat menampilkan PO yang perlu diterima, penerimaan
barang, serta ketidaksesuaian barang.
FR-03 — Pengelolaan Data Master
Sistem harus menyediakan pengelolaan data:
## • Klien.
## • Vendor.
- Tenaga kerja.
- Pengguna sistem.
Data master dapat ditambah, dilihat, diubah, dan dikelola sesuai hak akses.

FR-04 — Pengelolaan Transaksi Pengadaan
Sistem harus menyediakan fitur pembuatan dan pengelolaan transaksi pengadaan.
Setiap transaksi memiliki identitas transaksi dan terhubung dengan klien.
Nomor transaksi dibuat otomatis oleh sistem dengan format GFM/TRX/{TAHUN}/{NOMOR_URUT}, berurutan per tahun, dan tidak dapat diubah oleh Staf Administrasi.
Setiap transaksi mencatat skema pembayaran Lunas atau DP + Lunas beserta jadwal jatuh tempo.
Transaksi memiliki jenis pengadaan Barang atau Jasa. Jenis transaksi tidak dapat diubah
setelah transaksi memiliki detail kebutuhan.
FR-05 — Pengelolaan Detail Kebutuhan
Sistem harus menyediakan pencatatan detail kebutuhan pengadaan.
Untuk pengadaan barang, detail kebutuhan mencakup informasi barang dan jumlah yang
dibutuhkan.
Untuk pengadaan jasa, detail kebutuhan mencakup informasi jasa, posisi atau kebutuhan
tenaga kerja, jumlah tenaga kerja, dan informasi terkait lainnya. Setiap detail jasa wajib
mencatat satu posisi atau kebutuhan tenaga kerja (maksimal 100 karakter); transaksi barang
menyimpan kolom ini sebagai kosong.
FR-06 — Pengelolaan Penawaran Vendor
Sistem harus menyediakan fitur pencatatan penawaran vendor untuk kebutuhan pengadaan
barang. Vendor yang digunakan adalah vendor barang; tidak ada klasifikasi jenis vendor.
Penawaran mencakup vendor, harga penawaran, informasi barang, dan data relevan lainnya.
Sistem harus memungkinkan beberapa penawaran untuk satu detail kebutuhan.
FR-07 — Pemilihan Vendor
Sistem harus menyediakan fitur pemilihan penawaran vendor.
Setiap detail kebutuhan barang harus memiliki tepat satu penawaran yang dipilih sebagai
dasar perhitungan harga beli.
Penawaran yang dipilih menjadi dasar perhitungan harga jual dan margin.
FR-08 — Perhitungan Harga
Sistem harus menyediakan perhitungan harga beli, harga jual, markup, dan margin.
Sistem harus menghitung harga jual berdasarkan harga beli dan persentase markup.
Sistem harus menampilkan informasi perhitungan yang relevan kepada Staf Administrasi.
FR-09 — Pengelolaan Kontrak
Sistem harus menyediakan pembuatan kontrak berdasarkan transaksi pengadaan.
Kontrak dapat diajukan kepada Direktur untuk mendapatkan persetujuan.

Sistem harus menyediakan fitur revisi transaksi pengadaan yang menjadi dasar kontrak apabila kontrak ditolak. Selama revisi, kontrak tetap berstatus Ditolak/Revisi dan tidak kembali menjadi Draft.
Hak pengeditan selama revisi sama dengan penyusunan awal.
Kontrak menampilkan skema pembayaran, persentase dan nominal DP bila berlaku, sisa pelunasan, serta jadwal jatuh tempo dari transaksi pengadaan.
Nilai kontrak bersumber dari transaksi pengadaan yang menjadi dasarnya.
Sistem harus menyediakan pengunggahan dokumen kontrak yang telah ditandatangani klien.
FR-10 — Persetujuan Kontrak
Sistem harus menyediakan fitur persetujuan dan penolakan kontrak oleh Direktur.
Direktur harus dapat memberikan alasan penolakan kontrak.
Direktur memeriksa seluruh isi kontrak, termasuk skema pembayaran, persentase dan nominal DP bila berlaku, sisa pelunasan, serta jadwal jatuh tempo.
Sistem harus mencatat status kontrak dan informasi proses persetujuan.
FR-11 — Pengelolaan Invoice
Sistem harus menyediakan invoice yang berkaitan dengan kontrak pengadaan.
Invoice memiliki informasi nilai tagihan dan status pembayaran.
Invoice menagih 100% nilai kontrak.
Invoice tidak memiliki tanggal jatuh tempo tersendiri; jadwal jatuh tempo dibaca dari transaksi pengadaan.
Invoice dapat dipantau oleh Staf Administrasi dan Direktur sesuai hak akses.
FR-12 — Pengelolaan Pembayaran
Sistem harus menyediakan pencatatan pembayaran klien.
Sistem harus memungkinkan satu invoice memiliki beberapa pembayaran.
Jumlah tahap pembayaran pada skema tidak membatasi jumlah pencatatan pembayaran. Satu tahap dapat terdiri atas satu atau beberapa pencatatan pembayaran.
Pada skema Lunas, seluruh tagihan memiliki satu jadwal jatuh tempo dan dibayar dalam satu tahap. Pada skema DP + Lunas, pembayaran DP dilakukan lebih dahulu, kemudian pelunasan.
Setiap pencatatan pembayaran baru wajib menyertakan bukti pembayaran.
Sistem harus memperbarui status pembayaran invoice berdasarkan pembayaran yang tercatat.
FR-13 — Bukti Pembayaran dan Receipt
Sistem harus menyediakan receipt atas setiap pembayaran yang dicatat, terpisah dari bukti pembayaran yang diunggah.
Receipt harus terhubung dengan transaksi pembayaran terkait. Setiap pencatatan pembayaran menghasilkan satu receipt (kuitansi) tersendiri.
Sistem harus menyediakan unggahan bukti pembayaran untuk setiap pencatatan pembayaran baru. Bukti pembayaran wajib diunggah, satu berkas per pencatatan, berformat PDF, JPG, atau PNG, dengan ukuran maksimal 5 MB, dan disimpan secara privat.
Setiap pencatatan pembayaran memiliki satu bukti pembayaran tersendiri. Penggantian bukti hanya berlaku pada pencatatan yang sama dan tidak memengaruhi pencatatan pembayaran lain.
Pencatatan lama yang belum memiliki bukti ditampilkan dengan keterangan bahwa bukti belum tersedia.
Sistem harus menampilkan tombol unduh kuitansi. Selama fungsi PDF belum tersedia, tombol terlihat tetapi nonaktif dengan keterangan bahwa unduhan belum tersedia.
FR-14 — Purchase Order
Sistem harus menyediakan pembuatan PO untuk pengadaan barang.
PO dapat diterbitkan setelah kontrak berstatus Valid.
Penerbitan PO tidak harus menunggu pembayaran klien.
Setiap PO hanya ditujukan kepada satu vendor.
Satu transaksi pengadaan dapat memiliki beberapa PO.
FR-15 — Penerimaan dan Pemeriksaan Barang
Sistem harus menyediakan pencatatan penerimaan barang berdasarkan PO.

Staf Penerima Lapangan dapat mencatat jumlah barang diterima serta hasil pemeriksaan.
Setiap PO memiliki satu catatan penerimaan barang.
Penerimaan barang dilakukan dalam satu kali proses dan tidak mendukung penerimaan
parsial.
Sistem harus menyediakan status penerimaan:
## • Sesuai.
## • Terdapat Ketidaksesuaian.
FR-16 — Ketidaksesuaian dan Tindak Lanjut
Sistem harus menyediakan pencatatan ketidaksesuaian barang.
Jenis ketidaksesuaian dapat berupa:
## • Rusak.
## • Kurang Jumlah.
## • Tidak Sesuai Spesifikasi.
## • Lainnya.
Sistem harus menyediakan pencatatan tindak lanjut ketidaksesuaian.
Jenis tindak lanjut dapat berupa:
## • Retur.
## • Penggantian Barang.
## • Pengiriman Kekurangan.
## • Lainnya.
Sistem harus menyediakan status tindak lanjut:
## • Dalam Proses.
## • Selesai.
FR-17 — Pengelolaan PKS
Sistem harus menyediakan pembuatan PKS untuk tenaga kerja pada pengadaan jasa.
PKS dibuat untuk setiap tenaga kerja terkait.
Sistem harus menyediakan pengelolaan status PKS dan pengunggahan dokumen PKS yang
telah ditandatangani.
FR-18 — Pengelolaan Penempatan Tenaga Kerja
Sistem harus menyediakan pencatatan penempatan tenaga kerja pada pengadaan jasa.

Sistem harus menampilkan informasi tenaga kerja, transaksi, lokasi penempatan, serta status
penempatan.
Sistem harus menyediakan pemantauan status penempatan tenaga kerja.

## 7. Business Rules
BR-01 — Pengguna Sistem
Setiap pengguna harus memiliki akun yang terdaftar dan role yang ditentukan.
BR-02 — Hak Akses
Pengguna hanya dapat mengakses fitur dan informasi sesuai role masing-masing.
BR-03 — Privasi Informasi Keuangan
Staf Penerima Lapangan tidak boleh mengakses harga beli, harga jual, markup, atau margin.
BR-04 — Jenis Transaksi
Transaksi pengadaan memiliki jenis Barang atau Jasa.
BR-05 — Detail Transaksi
Setiap transaksi dapat memiliki beberapa detail kebutuhan pengadaan.
BR-06 — Penawaran Vendor
Satu detail kebutuhan barang dapat memiliki beberapa penawaran vendor.
BR-07 — Penawaran Terpilih
Setiap detail kebutuhan barang harus memiliki tepat satu penawaran terpilih sebagai dasar
harga beli.
BR-08 — Perhitungan Harga Jual
Setiap detail kebutuhan memiliki persentase markup sendiri. Nilai awal 10% dan perubahan
pada satu detail tidak mengubah detail lain. Harga beli dan harga jual dicatat per unit,
lalu dihitung di backend.
## Formula:
Harga Jual per Unit = Harga Beli per Unit
+ (Harga Beli per Unit × Persentase Markup / 100)
Total baris = Jumlah × harga per unit. Total transaksi = jumlah seluruh total baris.
BR-09 — Perhitungan Margin

Margin nominal dihitung dari selisih total harga jual dan total harga beli transaksi.
## Formula:
## Margin = Total Harga Jual − Total Harga Beli
BR-10 — Pengajuan Kontrak
Kontrak hanya dapat diajukan setelah kebutuhan pengadaan memiliki data yang diperlukan
untuk perhitungan dan penyusunan kontrak, serta transaksi pengadaan memiliki skema
pembayaran dan jadwal jatuh tempo.
BR-11 — Persetujuan Kontrak
Kontrak harus melalui persetujuan Direktur sebelum dapat menjadi kontrak Valid.
BR-12 — Penolakan Kontrak
Kontrak yang ditolak harus memiliki alasan penolakan.
Kontrak tetap berstatus Ditolak/Revisi selama Staf Administrasi memperbaiki transaksi
pengadaan yang menjadi dasarnya. Kontrak tidak kembali menjadi Draft.
Hak pengeditan selama revisi sama dengan penyusunan awal. Setelah revisi selesai,
kontrak diajukan kembali kepada Direktur.
BR-13 — Kontrak Ditandatangani Klien
Kontrak yang telah disetujui Direktur belum berstatus Valid sampai dokumen kontrak yang
telah ditandatangani klien diunggah.
BR-14 — Status Valid
Kontrak berubah menjadi Valid setelah dokumen kontrak yang telah ditandatangani klien
berhasil diunggah.
BR-15 — Pembatalan Kontrak
Kontrak yang telah berstatus Valid tidak dapat dibatalkan melalui sistem.
BR-16 — Invoice
Setiap kontrak memiliki satu invoice.
Invoice menagih 100% nilai kontrak.
Invoice tidak memiliki tanggal jatuh tempo tersendiri; jadwal jatuh tempo mengikuti
transaksi pengadaan.
BR-17 — Pembayaran Invoice
Satu invoice dapat memiliki beberapa pencatatan pembayaran.
Jumlah tahap pembayaran pada skema tidak membatasi jumlah pencatatan pembayaran; satu
tahap dapat terdiri atas satu atau beberapa pencatatan.
Pada skema Lunas, seluruh tagihan memiliki satu jadwal jatuh tempo dan dibayar dalam
satu tahap. Pada skema DP + Lunas, pembayaran DP dilakukan lebih dahulu, kemudian
pelunasan.
Setiap pencatatan pembayaran mengikuti skema, nominal, dan sisa kewajiban yang berlaku.
BR-18 — Status Pembayaran
Status invoice:
## • Belum Dibayar.
## • Dibayar Sebagian.

## • Lunas.
Status ditentukan berdasarkan jumlah pembayaran yang tercatat terhadap nilai invoice.
BR-19 — Receipt dan Bukti Pembayaran
Setiap pencatatan pembayaran menghasilkan satu receipt (kuitansi) yang terhubung dengan pembayaran tersebut.
Setiap pencatatan pembayaran baru wajib memiliki satu bukti pembayaran yang diunggah.
Bukti pembayaran berbeda dari receipt, disimpan secara privat, dan hanya dapat diakses
oleh pengguna yang berhak.
Bukti pembayaran terpisah untuk setiap pencatatan; penggantian bukti pada satu
pencatatan tidak mengubah bukti pencatatan lain.
BR-20 — Purchase Order
PO hanya dapat diterbitkan untuk kontrak yang berstatus Valid.
PO tidak harus menunggu pembayaran klien.
BR-21 — Vendor PO
Setiap PO hanya memiliki satu vendor.
BR-22 — Jumlah PO
Satu transaksi pengadaan dapat memiliki beberapa PO.
BR-23 — Jenis PO
PO hanya digunakan untuk pengadaan barang, bukan pengadaan jasa.
BR-24 — Penerimaan Barang
Setiap PO memiliki satu catatan penerimaan barang.
Penerimaan barang dilakukan dalam satu kali proses, bukan secara bertahap atau parsial.
BR-25 — Pemeriksaan Barang
Penerimaan barang harus mencatat hasil pemeriksaan kesesuaian barang.
BR-26 — Ketidaksesuaian Barang
Ketidaksesuaian barang harus memiliki jenis ketidaksesuaian yang tercatat.
BR-27 — Tindak Lanjut
Ketidaksesuaian barang dapat memiliki tindak lanjut yang dikelola oleh Staf Administrasi.
## BR-28 — PKS
PKS hanya digunakan pada pengadaan jasa.

BR-29 — Satu PKS per Tenaga Kerja
Setiap PKS berkaitan dengan satu tenaga kerja pada penempatan tertentu.
BR-30 — Riwayat PKS
Satu tenaga kerja dapat memiliki beberapa PKS dalam riwayat penempatan yang berbeda.
BR-31 — Penempatan Tenaga Kerja
Tenaga kerja hanya dapat memiliki satu penempatan aktif pada waktu yang sama.
BR-32 — Penguncian Data Kontrak
Seluruh data transaksi pengadaan yang memengaruhi kontrak, termasuk detail kebutuhan,
harga beli, markup, harga jual, skema pembayaran, persentase dan nominal DP, serta
jadwal jatuh tempo, hanya dapat diubah sebelum kontrak diajukan, selama kontrak berstatus
Draft, atau saat kontrak berstatus Ditolak/Revisi.
Perubahan dikunci sejak kontrak diajukan, dan tetap terkunci setelah disetujui atau Valid.
Kontrak yang ditolak tetap berstatus Ditolak/Revisi selama revisi. Data dapat diedit
kembali dengan hak yang sama seperti penyusunan awal, lalu kontrak diajukan ulang dan
kembali terkunci. Persetujuan kontrak tidak mengubah harga jual secara otomatis.
Input harga beli dan persentase markup maksimal 2 angka desimal; harga jual dihitung
di backend dari nilai yang benar-benar disimpan.

BR-33 — Skema Pembayaran
Transaksi pengadaan memiliki skema pembayaran Lunas atau DP + Lunas.
Pada skema Lunas, seluruh tagihan memiliki satu jadwal jatuh tempo pelunasan dan dibayar
dalam satu tahap.
Pada skema DP + Lunas, pembayaran terdiri atas dua tahap: DP dilakukan lebih dahulu,
kemudian pelunasan. Persentase DP hanya diisi pada skema tersebut, default 30%,
maksimal 2 angka desimal, dan harus lebih besar dari 0% serta kurang dari 100%.
Nominal DP dihitung dari persentase dikali total nilai kontrak dan dibulatkan ke
rupiah terdekat. Sisa pelunasan dihitung dari
total kontrak dikurangi nominal DP aktual setelah pembulatan.
Kedua skema wajib memiliki tanggal jatuh tempo pelunasan. Tanggal jatuh tempo DP harus
lebih awal daripada tanggal jatuh tempo pelunasan.

BR-34 — Bukti Pembayaran
Setiap pencatatan pembayaran baru wajib memiliki satu bukti pembayaran.
Bukti pembayaran disimpan secara privat dan hanya dapat diakses oleh pengguna yang berhak.
Bukti pembayaran terpisah untuk setiap pencatatan pembayaran; penggantian bukti pada
satu pencatatan tidak mengubah bukti pencatatan lain.
Bukti pembayaran berbeda dari receipt yang diterbitkan sistem.

BR-35 — Vendor Barang
Vendor hanya digunakan untuk pengadaan barang. Data vendor tidak memiliki klasifikasi
jenis vendor.

- Status dalam Sistem
## 8.1 Status Kontrak
## Status Keterangan
Draft Kontrak sedang disusun
Diajukan Kontrak menunggu persetujuan Direktur
Ditolak Kontrak ditolak Direktur dan memerlukan revisi
Disetujui Kontrak telah disetujui Direktur
Valid Kontrak telah disetujui dan dokumen bertanda tangan klien telah diunggah
Dibatalkan Kontrak dibatalkan sebelum menjadi Valid sesuai ketentuan sistem

Data transaksi pengadaan yang memengaruhi kontrak hanya dapat diubah sebelum kontrak
diajukan, selama Draft, atau saat Ditolak/Revisi. Status Diajukan, Disetujui, dan Valid
mengunci perubahan. Selama
Ditolak/Revisi, data dapat diedit dengan hak yang sama seperti penyusunan awal, lalu
terkunci kembali setelah kontrak diajukan ulang.
## 8.2 Status Invoice
## Status Keterangan
Belum Dibayar Belum ada pembayaran tercatat
Dibayar Sebagian Pembayaran telah dilakukan, tetapi belum mencapai nilai invoice
Lunas Pembayaran telah mencapai nilai invoice

Status invoice tidak berubah karena skema pembayaran; status ditentukan dari jumlah
pembayaran yang tercatat.
8.3 Status PO
## Status Keterangan
Diterbitkan PO telah diterbitkan kepada vendor
Diterima Barang dari PO telah melalui proses penerimaan
## 8.4 Status Penerimaan Barang
## Status Keterangan
Sesuai Barang diterima dan sesuai kebutuhan
Terdapat Ketidaksesuaian Barang memiliki ketidaksesuaian

## 8.5 Status Tindak Lanjut
## Status Keterangan
Dalam Proses Tindak lanjut ketidaksesuaian belum selesai
Selesai Tindak lanjut ketidaksesuaian telah selesai
8.6 Status PKS
## Status Keterangan
Draft PKS sedang disusun
Menunggu Tanda Tangan PKS menunggu penandatanganan
Ditandatangani PKS telah ditandatangani dan dokumennya diunggah
## 8.7 Status Penempatan Tenaga Kerja
## Status Keterangan
Direncanakan Penempatan belum dimulai
Berlangsung Tenaga kerja sedang ditempatkan
Selesai Penempatan telah selesai

## 9. Data Requirements
Sistem menggunakan data berikut sebagai entitas utama.
## No. Entitas Deskripsi
1 User Data pengguna sistem dan role
2 Client Data klien
3 Vendor Data vendor barang
4 Worker Data tenaga kerja
5 Procurement Transaction Data transaksi pengadaan, termasuk nomor otomatis, skema pembayaran, dan jadwal jatuh tempo
6 Procurement Detail Detail kebutuhan pengadaan
7 Vendor Offer Data penawaran vendor
8 Contract Data kontrak pengadaan; nilai bersumber dari transaksi
9 Invoice Data tagihan klien; tanpa tanggal jatuh tempo tersendiri
10 Payment Data pembayaran, termasuk bukti pembayaran
11 Receipt Dokumen receipt pembayaran
12 Purchase Order Data PO
13 PO Detail Detail barang pada PO
14 Goods Receiving Data penerimaan barang
15 Receiving Detail Detail barang yang diterima
16 Discrepancy Data ketidaksesuaian barang

17 Follow-up Data tindak lanjut ketidaksesuaian
18 PKS Perjanjian Kerja Sama tenaga kerja
19 Workforce Placement Data penempatan tenaga kerja
## 9.1 Relasi Data Utama
- Client memiliki banyak Procurement Transaction.
- Procurement Transaction memiliki banyak Procurement Detail.
- Procurement Detail dapat memiliki banyak Vendor Offer.
- Procurement Detail memiliki satu Vendor Offer terpilih.
- Procurement Transaction memiliki satu Contract.
- Procurement Transaction menyimpan skema pembayaran dan jadwal jatuh tempo yang digunakan Contract dan Invoice.
- Contract memiliki satu Invoice.
- Invoice memiliki banyak Payment.
- Payment memiliki satu Receipt.
- Payment memiliki satu bukti pembayaran; pencatatan lama dapat belum memiliki bukti.
- Procurement Transaction dapat memiliki banyak Purchase Order.
- Purchase Order memiliki satu Vendor.
- Purchase Order memiliki banyak PO Detail.
- Purchase Order memiliki satu Goods Receiving.
- Goods Receiving memiliki banyak Receiving Detail.
- Receiving Detail dapat memiliki Discrepancy.
- Discrepancy dapat memiliki Follow-up.
- Procurement Transaction jasa memiliki data PKS.
- PKS berkaitan dengan satu Worker.
- Worker dapat memiliki banyak riwayat PKS.
- Worker dapat memiliki riwayat Workforce Placement.
- Worker hanya dapat memiliki satu Workforce Placement berstatus aktif pada waktu
yang sama.

- Non-Functional Requirements
NFR-01 — Keamanan
Sistem harus menerapkan autentikasi pengguna dan pembatasan hak akses.
Sistem harus mencegah pengguna mengakses informasi atau fitur di luar kewenangannya.
NFR-02 — Integritas Data
Sistem harus menjaga konsistensi data transaksi, detail kebutuhan, vendor, kontrak, invoice,
pembayaran, PO, penerimaan barang, dan penempatan tenaga kerja.
NFR-03 — Usability
Sistem harus memiliki antarmuka yang mudah dipahami oleh pengguna internal perusahaan.
Navigasi, formulir, tabel, status, dan informasi transaksi harus ditampilkan secara konsisten.

NFR-04 — Maintainability
Sistem harus dikembangkan dengan struktur kode yang terorganisasi dan mudah dipelihara.
Pengembangan harus mengikuti konvensi framework yang digunakan.
NFR-05 — Reliability
Sistem harus mampu menyimpan dan menampilkan data secara konsisten serta memberikan
umpan balik ketika proses berhasil atau gagal.
NFR-06 — Responsive Interface
Antarmuka sistem harus dapat digunakan pada perangkat desktop, tablet, dan perangkat
mobile dengan penyesuaian layout yang sesuai.

## 11. Acceptance Criteria
Sistem dianggap memenuhi kebutuhan dasar apabila:
- Pengguna dapat login sesuai akun yang terdaftar.
- Hak akses pengguna berjalan sesuai role.
- Staf Administrasi dapat mengelola data master.
- Staf Administrasi dapat membuat transaksi pengadaan Barang maupun Jasa.
- Transaksi dapat memiliki beberapa detail kebutuhan.
- Penawaran vendor dapat dicatat untuk kebutuhan barang.
- Satu penawaran dapat dipilih untuk setiap detail kebutuhan barang.
- Sistem dapat menghitung harga jual dan margin berdasarkan harga beli dan markup.
- Kontrak dapat dibuat dan diajukan kepada Direktur.
- Direktur dapat menyetujui atau menolak kontrak.
- Kontrak yang ditolak tetap berstatus Ditolak/Revisi selama transaksi pengadaan diperbaiki, lalu dapat diajukan kembali.
- Kontrak dapat menjadi Valid setelah dokumen yang telah ditandatangani klien
diunggah.
- Invoice dapat dibuat dan dihubungkan dengan kontrak.
- Pembayaran dapat dicatat dalam satu atau beberapa pencatatan sesuai pembayaran aktual; jumlah tahap skema tidak membatasi jumlah pencatatan.
- Setiap pembayaran dicatat sesuai skema, nominal, dan sisa kewajiban yang berlaku.
- Setiap pencatatan pembayaran memiliki bukti pembayaran dan menghasilkan satu receipt (kuitansi) tersendiri.
- Nomor transaksi pengadaan dibuat otomatis dengan format GFM/TRX/{TAHUN}/{NOMOR_URUT}.
- Skema pembayaran dan jadwal jatuh tempo tercatat pada transaksi pengadaan.
- Kontrak menampilkan skema pembayaran, DP bila berlaku, sisa pelunasan, dan jadwal jatuh tempo dari transaksi.
- Invoice menampilkan jadwal jatuh tempo dari transaksi pengadaan.
- Pembayaran baru tidak dapat dicatat tanpa bukti pembayaran.
- Bukti pembayaran tersimpan privat dan penggantiannya tidak memengaruhi pencatatan lain.
- Vendor tidak memiliki klasifikasi jenis vendor.
- PO dapat diterbitkan setelah kontrak Valid.
- PO dapat dibuat untuk vendor tertentu.
- Satu transaksi dapat memiliki beberapa PO.
- Penerimaan barang dapat dicatat satu kali untuk setiap PO.
- Sistem tidak menyediakan penerimaan barang secara parsial.
- Staf Penerima Lapangan dapat mencatat kesesuaian atau ketidaksesuaian barang.
- Ketidaksesuaian barang dapat dicatat dan ditindaklanjuti.
- PKS dapat dikelola untuk pengadaan jasa.
- Penempatan tenaga kerja dapat dicatat dan dipantau.
- Data transaksi pengadaan terkunci setelah kontrak diajukan dan dapat diedit kembali saat Ditolak/Revisi.
- Tombol unduh kuitansi terlihat tetapi nonaktif selama fungsi PDF belum tersedia.
- Staf Penerima Lapangan tidak dapat mengakses data harga beli, harga jual, markup,
atau margin.

- Sistem dapat menampilkan status transaksi dan proses pengadaan secara konsisten.

## 12. Metode Pengembangan
Pengembangan GFM SIP menggunakan metode Waterfall, dengan tahapan:
- Requirements Analysis — Mengidentifikasi kebutuhan sistem, proses bisnis,
pengguna, dan aturan bisnis.
- System Design — Menyusun desain arsitektur, database, ERD, antarmuka, serta alur
sistem.
- Implementation — Mengembangkan sistem berdasarkan kebutuhan dan desain yang
telah ditetapkan.
- Testing — Melakukan pengujian fungsi, validasi data, hak akses, dan integrasi
proses.
- Deployment — Menyiapkan sistem untuk digunakan pada lingkungan implementasi.
- Maintenance — Melakukan perbaikan dan pemeliharaan sistem setelah
implementasi.

- Teknologi yang Digunakan
## Komponen Teknologi
## Backend Framework Laravel
Bahasa Pemrograman Backend PHP
Database MySQL
Frontend HTML, CSS, JavaScript
## Development Environment Laragon
Database Management phpMyAdmin
## Browser Google Chrome
Versi teknologi mengikuti versi yang digunakan pada lingkungan pengembangan dan
ditetapkan pada tahap implementasi.

- Catatan dan Batasan Implementasi
- Sistem digunakan oleh pengguna internal perusahaan.
- Pengadaan barang dan jasa memiliki alur bisnis yang berbeda.
- Pengadaan barang melibatkan vendor dan Purchase Order.
- Pengadaan jasa melibatkan tenaga kerja dan PKS.
- Harga beli, harga jual, markup, dan margin merupakan informasi yang dibatasi
berdasarkan role.
- PO dapat diterbitkan setelah kontrak Valid, tanpa menunggu pembayaran klien.

- Penerimaan barang dilakukan satu kali per PO dan tidak mendukung penerimaan
parsial.
- Ketidaksesuaian barang tetap dapat dicatat meskipun penerimaan dilakukan satu kali.
- Kontrak yang telah Valid tidak dapat dibatalkan melalui sistem.
- Sistem tidak melakukan integrasi pembayaran otomatis.
- Dokumen kontrak dan PKS yang telah ditandatangani dilakukan melalui proses
manual dan diunggah ke sistem.
- Sistem tidak mengelola proses retur fisik secara menyeluruh.

## 15. Dokumen Pendukung
Dokumen pendukung pengembangan GFM SIP:
- REFERENCES.md — Referensi desain antarmuka.
- UI_GUIDELINES.md — Pedoman desain dan implementasi UI.
- IMPLEMENTATION_PLAN.md — Rencana tahapan pengembangan.
- AGENTS.md — Pedoman untuk AI coding agent.
- ERD — Entity Relationship Diagram.
- Desain UI — Rancangan antarmuka sistem.

## 16. Riwayat Perubahan
## Versi Tanggal Perubahan
1.0 - Penyusunan PRD awal
1.1 - Penyesuaian kebutuhan dan aturan bisnis
## 1.2
## 30
## November
## 2026
Penyusunan ulang PRD, perapian struktur dan penomoran, penegasan
penerimaan barang satu kali (tidak parsial), serta konsolidasi
requirement, business rules, data requirements, dan acceptance criteria
## 1.3
## 6
## Desember
## 2026
Penyesuaian PRD dengan keputusan PT-01–PT-11 dan D-01–D-06: penomoran transaksi
otomatis, skema pembayaran dan jadwal jatuh tempo pada transaksi, invoice tanpa
tanggal jatuh tempo tersendiri, bukti pembayaran wajib dan privat, revisi tanpa
kembali ke Draft, penguncian data transaksi, serta vendor tanpa jenis vendor

Dokumen ini menjadi acuan utama pengembangan GFM SIP. Implementasi sistem
harus mengikuti kebutuhan dan aturan bisnis yang tercantum di dalam PRD. Jika
ditemukan kebutuhan yang belum didefinisikan, keputusan harus diklarifikasi sebelum
implementasi dilakukan.
