# DESIGN BRIEF — GFM SIP

## 1. Project Overview

- **Product name:** GFM SIP
- **Full name:** Sistem Informasi Pengadaan Barang dan Jasa
- **Organization:** PT Golden Fortune Makmur
- **Platform:** Web application
- **Technology context:** Laravel, PHP, MySQL (technology context; not a visual constraint)

GFM SIP membantu mengelola proses pengadaan barang dan jasa, dari transaksi klien, kebutuhan barang/jasa, penawaran vendor, pemilihan vendor, perhitungan harga, kontrak, invoice, pembayaran, Purchase Order, penerimaan barang, ketidaksesuaian, PKS, hingga penempatan tenaga kerja sesuai scope PRD.

## 2. Design Goals

UI harus:
- Membuat workflow pengadaan yang kompleks terasa terarah.
- Memudahkan pengguna menemukan data dan tindakan berikutnya.
- Menampilkan status transaksi secara jelas.
- Mendukung pekerjaan administrasi harian dengan efisien.
- Membantu Direktur meninjau kontrak dan memantau informasi yang relevan.
- Membantu Staf Penerima Lapangan mencatat penerimaan dan ketidaksesuaian dengan alur sederhana.
- Konsisten antarhalaman dan antar-modul.
- Mengurangi beban kognitif serta kesalahan input.

## 3. Target Users

### 3.1 Staf Administrasi
Aktivitas utama meliputi pengelolaan master data, transaksi pengadaan, detail kebutuhan, penawaran vendor, pemilihan vendor, harga dan markup, kontrak, invoice, pembayaran/kuitansi, PO, tindak lanjut ketidaksesuaian, PKS, dan penempatan SDM.

**Kebutuhan UI:** tabel yang mudah dipindai, pencarian/filter, form terstruktur, status workflow, detail transaksi, pengelolaan dokumen, dan shortcut untuk pekerjaan yang perlu ditindaklanjuti.

### 3.2 Direktur
Aktivitas utama meliputi review serta approve/reject kontrak dan monitoring transaksi serta informasi finansial yang menjadi kewenangannya.

**Kebutuhan UI:** dashboard ringkas, daftar approval, detail kontrak, informasi pendukung keputusan, dan aksi approve/reject yang jelas.

### 3.3 Staf Penerima Lapangan
Aktivitas utama meliputi melihat PO, mencatat penerimaan, memeriksa barang, dan mencatat ketidaksesuaian serta tindak lanjut.

**Kebutuhan UI:** workflow sederhana, informasi barang yang dibutuhkan untuk pemeriksaan, input jumlah/kondisi, upload dokumentasi jika termasuk requirement, dan tombol aksi yang mudah digunakan. Role ini tidak boleh melihat harga beli, harga jual, markup, atau margin.

## 4. Design Direction

**Direction:** Modern Enterprise SaaS — clean, professional, structured, understated, and practical.

### Keywords
- Clean
- Professional
- Neutral
- Structured
- Trustworthy
- Efficient
- Modern
- Readable

Gunakan referensi visual pada `REFERENCES.md`:
- Reference 01 sebagai basis visual (neutral/grayscale, cards, charts, tables, whitespace).
- Reference 02 sebagai inspirasi struktur (navigation grouping, KPI row, panels, badges, primary action).

Jangan menyalin branding atau identitas kedua produk.

## 5. Visual Style

- Light theme sebagai default.
- Latar utama neutral/light gray.
- Surface utama berupa white/off-white cards dan panel.
- Gunakan border tipis untuk pemisahan; shadow minimal.
- Rounded corners konsisten dan moderat.
- Hindari dekorasi yang tidak memiliki fungsi.
- Gunakan visual hierarchy yang jelas.
- Dashboard harus informatif, bukan sekadar kumpulan cards dekoratif.
- Gunakan data dummy yang realistis dalam Bahasa Indonesia.

## 6. Color Direction

Use a neutral enterprise color palette with #FFCE2E as the official GFM SIP brand accent.

### Neutral
- Main background: very light neutral gray.
- Cards/surfaces: white or off-white.
- Primary text: charcoal/dark gray.
- Secondary text: medium gray.
- Borders/dividers: light gray.

### Brand Accent
- Official accent color: #FFCE2E.
- Use yellow for primary actions, selected indicators, important highlights, and interactive emphasis where appropriate.
- Do not overuse yellow on large surfaces or every button.
- Maintain sufficient contrast between text, accent backgrounds, and surrounding elements.
- Use darker text on yellow backgrounds when necessary to ensure readability.

### Navigation
- Sidebar: neutral background.
- Active navigation: dark navy background with clear contrast.
- Inactive navigation: neutral text.
- Hover states: subtle background changes.

### Semantic status colors
- Success: green.
- Warning/pending: amber.
- Error/rejected/overdue: red.
- Information/active workflow: blue.

Status colors must remain consistent and include readable text labels. Never rely on color alone to communicate status.

## 7. Typography
Use Plus Jakarta Sans as the primary font family throughout the entire GFM SIP application.

### Font Family
- Primary: Plus Jakarta Sans
- Fallback: sans-serif
- Use consistently across login, dashboards, navigation, forms, tables, dialogs, and all application modules.
- Do not introduce additional font families without explicit approval.

### Font Weights
- Regular: 400
- Medium: 500
- Semibold: 600
- Bold: 700

### Typography Hierarchy
- Page title: 24px / Semibold (600)
- Section title: 18px / Semibold (600)
- Card title: 16px / Semibold (600)
- Body text: 14px / Regular (400)
- Table content: 14px / Regular (400)
- Labels and buttons: 14px / Medium (500)
- Supporting text: 12px / Regular (400)

### Implementation Direction
- Prefer locally managed font assets.
- Avoid relying on external Google Fonts requests at runtime.
- Define the font centrally so all components inherit it.
- Ensure the required font weights are available.
- Use tabular numerals where appropriate for currency, quantities, and document numbers.
- Maintain readable line heights and sufficient contrast.

Typography must remain consistent across all authenticated roles and application modules.

## 8. Layout and Navigation

### Application shell
Gunakan shell yang konsisten:
- Sidebar navigation.
- Header/top bar.
- Main content.
- Page title dan supporting description bila diperlukan.
- Breadcrumb pada halaman bertingkat.
- Action area.
- Content sections.

### Sidebar
Gunakan menu yang dikelompokkan berdasarkan fungsi. Struktur awal untuk eksplorasi:

- Dashboard
- Transaksi
  - Pengadaan Barang
  - Pengadaan Jasa
- Master Data
  - Klien
  - Vendor
  - Tenaga Kerja
- Pengadaan
  - Penawaran Vendor
  - Purchase Order
  - Penerimaan Barang
  - Ketidaksesuaian
- Keuangan
  - Invoice
  - Pembayaran
  - Kuitansi
- Dokumen
  - Kontrak
  - PKS
- Laporan

Menu final harus dicocokkan dengan PRD dan role permissions. Jangan tampilkan menu yang tidak relevan bagi role.

### Header
Pertimbangkan:
- Page title/context.
- Search jika berguna untuk halaman tersebut.
- Notifications hanya jika didukung scope.
- User profile/role.
- Filter periode atau konteks bila relevan.
- Primary action yang kontekstual.

## 9. Component Direction

Design reusable components and consistent states for:

### Navigation
- Sidebar
- Sidebar group
- Active menu item
- Top header
- Breadcrumb

### Data
- KPI/summary card
- Table
- Filter/search toolbar
- Pagination
- Status badge
- Timeline
- Detail information panel
- Empty state

### Forms
- Text/number inputs
- Select/searchable select
- Date input
- Textarea
- File upload
- Validation/error state
- Required-field indicator

### Actions
- Primary, secondary, tertiary, and destructive buttons
- Icon button
- Action menu
- Confirmation dialog

### Feedback
- Success/error messages
- Toast/alert
- Loading state
- Empty state
- Disabled state

## 10. UX Principles

1. **Clarity:** informasi dan tindakan mudah dipahami.
2. **Consistency:** pola komponen dan interaksi seragam.
3. **Efficiency:** minimalkan langkah yang tidak perlu.
4. **Feedback:** berikan feedback setelah tindakan.
5. **Error prevention:** validasi input dan konfirmasi tindakan berisiko.
6. **Workflow visibility:** status dan langkah berikutnya mudah diketahui.
7. **Role-based visibility:** tampilkan hanya informasi/aksi sesuai hak akses.
8. **Accessibility:** kontras memadai, label jelas, jangan mengandalkan warna saja.

## 11. Dashboard Guidance

Dashboard berbeda berdasarkan role.

### Staf Administrasi
Prioritaskan ringkasan transaksi dan daftar pekerjaan yang perlu ditindaklanjuti, misalnya kontrak yang menunggu approval, data penawaran yang belum lengkap, invoice, atau aktivitas terbaru. KPI final harus berdasarkan data dan proses yang benar-benar tersedia.

### Direktur
Prioritaskan approval yang menunggu, ringkasan transaksi, dan informasi finansial yang dapat diakses direktur.

### Staf Penerima Lapangan
Prioritaskan PO/penerimaan yang perlu diperiksa, pekerjaan penerimaan, dan ketidaksesuaian yang sedang ditindaklanjuti. Jangan tampilkan data finansial sensitif.

Dashboard jangan dipenuhi grafik yang tidak memberi insight. Setiap widget harus memiliki tujuan.

## 12. Tables, Forms, and Detail Pages

### Tables
- Search/filter diletakkan secara konsisten.
- Kolom penting mudah dibaca.
- Status menggunakan badge.
- Aksi per baris tidak mendominasi.
- Pagination dan jumlah data jelas.
- Pertimbangkan empty, loading, dan error states.

### Forms
- Kelompokkan field berdasarkan konteks.
- Label berada di atas field.
- Tandai required fields.
- Tampilkan validasi dekat field terkait.
- Gunakan section dan helper text seperlunya.
- Bedakan Save Draft dan Submit jika workflow mendukung.

### Detail pages
- Tampilkan ringkasan dan status di bagian atas.
- Susun informasi menjadi section.
- Dokumen, timeline, detail item, dan riwayat ditampilkan sesuai kebutuhan.
- Action tersedia sesuai role dan status.

## 13. Responsive Behavior

Target utama: desktop untuk pekerjaan administrasi.

Tetap pertimbangkan tablet dan layar lebih kecil:
- Sidebar dapat menjadi collapsed navigation.
- Cards menyesuaikan jumlah kolom.
- Form menjadi satu kolom jika diperlukan.
- Tabel dapat menggunakan horizontal scroll atau alternatif responsif yang sesuai.
- Jangan menghilangkan informasi atau tindakan penting.

## 14. Constraints

- PRD adalah sumber utama kebutuhan dan business rules.
- Jangan menambah business process/features tanpa dasar PRD atau persetujuan.
- Jangan menampilkan harga beli, harga jual, markup, atau margin kepada Staf Penerima Lapangan.
- Jangan mengubah status workflow atau aturan approval hanya demi tampilan.
- Jangan mengarang data KPI seolah data aktual; gunakan dummy data yang jelas untuk mockup.
- Jangan menyalin identitas visual referensi.
- Prioritaskan usability dan keterbacaan di atas dekorasi.

## 15. Initial Design Scope

Rancang dan review secara bertahap. Prioritas awal:
1. Login
2. Dashboard Staf Administrasi
3. Daftar transaksi pengadaan
4. Form transaksi
5. Detail transaksi
6. Review penawaran vendor
7. Approval kontrak Direktur
8. Invoice dan pembayaran
9. Purchase Order
10. Penerimaan barang
11. Ketidaksesuaian dan tindak lanjut
12. Master data
13. PKS dan penempatan tenaga kerja
14. Laporan

Mulai dari Dashboard dan Application Shell untuk menyepakati visual direction dan reusable components sebelum mendesain halaman lainnya.

## 16. Deliverables and Review

- Editable design file (.pen).
- Dashboard design.
- Application shell/sidebar/header.
- Reusable component patterns.
- Desain halaman utama per workflow.
- States yang relevan (empty, loading, validation, success, disabled).
- Review visual dan usability sebelum implementasi.

Setelah UI disetujui, dokumentasikan token, typography, colors, spacing, radius, dan komponen final pada design system.
