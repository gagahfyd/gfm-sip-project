# Pekerjaan Tertunda: GFM SIP

**Dokumen:** Daftar pekerjaan proyek yang belum dikerjakan  
**Versi:** 1.1  
**Tanggal:** 5 Desember 2026  
**Acuan:** `docs/PHASE_6_SPECIFICATION.md` versi 1.3, keputusan O-06 dan D-02  
**Sifat:** daftar pekerjaan nyata yang belum selesai. Pencatatan di sini bukan bukti bahwa pekerjaan sudah dikerjakan.

## Ruang lingkup

File ini untuk saat ini hanya mencatat pekerjaan tertunda terkait perancangan dan implementasi PDF invoice serta kuitansi. Tidak ada fitur atau pekerjaan spekulatif di luar itu.

Revisi spesifikasi 1.3 menetapkan token idempotensi pembayaran dan klarifikasi teknis Phase 6. Pekerjaan tersebut bukan pekerjaan PDF dan tidak menambah item di file ini. Baseline MySQL juga bukan pekerjaan PDF; perbaikan database memerlukan keputusan dan persetujuan terpisah.

## Status

| Status | Arti |
|---|---|
| `Belum Dikerjakan` | Pekerjaan belum dimulai. |
| `Menunggu Tinjauan` | Hasil kerja sudah diajukan dan menunggu tinjauan pengguna. |
| `Menunggu Persetujuan` | Pekerjaan bergantung pada keputusan atau persetujuan pengguna. |

## 1. Perancangan PDF Invoice

| ID | Pekerjaan | Status | Ketergantungan |
|---|---|---|---|
| INV-PDF-01 | Menentukan isi dan informasi yang ditampilkan pada PDF invoice. | `Belum Dikerjakan` | - |
| INV-PDF-02 | Menentukan susunan dan hierarki informasi PDF invoice. | `Belum Dikerjakan` | INV-PDF-01 |
| INV-PDF-03 | Membuat rancangan visual PDF invoice. | `Belum Dikerjakan` | INV-PDF-02 |
| INV-PDF-04 | Mengajukan rancangan PDF invoice kepada pengguna untuk ditinjau dan disetujui. | `Belum Dikerjakan` | INV-PDF-03 |

## 2. Perancangan PDF Kuitansi

| ID | Pekerjaan | Status | Ketergantungan |
|---|---|---|---|
| KWT-PDF-01 | Menentukan isi dan informasi yang ditampilkan pada PDF kuitansi. | `Belum Dikerjakan` | - |
| KWT-PDF-02 | Menentukan susunan dan hierarki informasi PDF kuitansi. | `Belum Dikerjakan` | KWT-PDF-01 |
| KWT-PDF-03 | Membuat rancangan visual PDF kuitansi. | `Belum Dikerjakan` | KWT-PDF-02 |
| KWT-PDF-04 | Mengajukan rancangan PDF kuitansi kepada pengguna untuk ditinjau dan disetujui. | `Belum Dikerjakan` | KWT-PDF-03 |

## 3. Implementasi PDF

| ID | Pekerjaan | Status | Ketergantungan |
|---|---|---|---|
| IMP-PDF-01 | Menyiapkan Dompdf yang sudah disetujui untuk implementasi. | `Menunggu Persetujuan` | Rancangan PDF invoice dan kuitansi disetujui. |
| IMP-PDF-02 | Menghasilkan PDF invoice sesuai rancangan final. | `Menunggu Persetujuan` | IMP-PDF-01 dan INV-PDF-04 |
| IMP-PDF-03 | Menghasilkan PDF kuitansi sesuai rancangan final. | `Menunggu Persetujuan` | IMP-PDF-01 dan KWT-PDF-04 |

## Catatan

- Implementasi PDF belum dimulai.
- Dompdf belum terpasang.
- Tidak ada desain final yang disetujui.
- Pekerjaan pada file ini tidak boleh dianggap selesai sampai statusnya diperbarui dan hasilnya diverifikasi.
- File ini tidak mengubah PRD, ERD, kode, migration, database, atau dependency.
- Revisi 1.1 hanya memperbarui acuan ke spesifikasi 1.3 dan mencatat bahwa D-02 serta baseline MySQL bukan pekerjaan PDF.

---

**Akhir dokumen.**
