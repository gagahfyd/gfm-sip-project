# UI Design References — GFM SIP

## 1. Project Context

- **Product:** GFM SIP — Sistem Informasi Pengadaan Barang dan Jasa
- **Organization:** PT Golden Fortune Makmur
- **Platform:** Web application
- **Purpose:** Referensi visual untuk membantu merancang UI yang profesional, mudah dipahami, dan efisien bagi proses pengadaan barang dan jasa.

Referensi di bawah diberikan oleh pemilik proyek. Gunakan sebagai inspirasi layout, hierarki informasi, komponen, dan pola interaksi. Jangan menyalin identitas merek, logo, atau konten produk referensi.

---

## 2. Reference 01 — Skillset Dashboard

![Reference 01 — Skillset Dashboard](assets/references/reference-01-skillset-dashboard.jpg)

### Karakter visual
- Dashboard minimalis dan dominan grayscale.
- Sidebar putih di kiri dan area konten dengan latar abu-abu terang.
- White cards dengan rounded corners.
- Elemen utama menggunakan warna gelap untuk kontras.
- Grafik dan tabel menggunakan gaya sederhana serta mudah dibaca.
- Spacing antarkomponen cukup lega.

### Elemen yang ingin diadaptasi
- Sidebar navigation yang ringkas dan konsisten.
- Pemisahan sidebar dan main content dengan background berbeda.
- KPI cards pada bagian atas dashboard.
- Grafik dalam card dengan tampilan sederhana.
- Panel informasi tambahan seperti kalender atau ringkasan aktivitas.
- Data table di bagian bawah dashboard.
- Penggunaan border halus dan shadow minimal.

### Adaptasi untuk GFM SIP
- KPI dapat berisi jumlah transaksi, kontrak menunggu approval, pengadaan berjalan, invoice belum lunas, atau PO yang perlu ditindaklanjuti—sesuaikan dengan role dan data yang tersedia dalam PRD.
- Grafik dapat menampilkan tren transaksi atau ringkasan nilai pengadaan jika data tersebut memang tersedia.
- Tabel dapat menampilkan transaksi terbaru atau daftar pekerjaan yang membutuhkan tindakan.
- Kalender pada referensi tidak perlu ditiru jika tidak mendukung kebutuhan utama GFM SIP.

### Hindari
- Menyalin logo, nama produk, atau konten Skillset.
- Menambahkan kalender atau metrik yang tidak relevan hanya karena ada pada referensi.
- Membuat grafik dekoratif yang tidak menyampaikan informasi penting.

---

## 3. Reference 02 — LeaseFlow Dashboard

![Reference 02 — LeaseFlow Dashboard](assets/references/reference-02-leaseflow-dashboard.jpg)

### Karakter visual
- Modern SaaS dashboard dengan komposisi panel yang terstruktur.
- Sidebar menggunakan grouping menu berdasarkan kategori.
- Header memiliki greeting/page context, search, filter, dan aksi utama.
- KPI cards horizontal.
- Panel dashboard berisi informasi dengan fungsi berbeda.
- Rounded corners konsisten.
- Warna hitam digunakan untuk primary action dan selected state.
- Accent kuning digunakan secara selektif untuk highlight.
- Status ditampilkan dalam badge/pill.

### Elemen yang ingin diadaptasi
- Grouping menu sidebar berdasarkan modul.
- Active navigation state yang jelas.
- Search dan kontrol/filter di header.
- KPI cards yang ringkas.
- Panel informasi yang memiliki tujuan spesifik.
- Badge untuk status.
- Primary action yang mudah ditemukan.
- Layout multi-panel yang efisien, tanpa membuat halaman terlalu padat.

### Adaptasi untuk GFM SIP
- Sidebar dapat mengelompokkan menu menjadi Dashboard, Transaksi, Master Data, Pengadaan, Keuangan, Dokumen, dan Laporan—struktur final harus mengikuti scope PRD.
- Accent color dapat digunakan untuk menyoroti aksi penting, status tertentu, atau KPI prioritas.
- Panel dapat berisi approval yang perlu diproses, transaksi yang membutuhkan tindak lanjut, atau aktivitas terbaru.
- Gunakan istilah dan data bisnis GFM SIP, bukan istilah leasing/property.

### Hindari
- Menyalin identitas LeaseFlow, logo, atau layout secara persis.
- Menggunakan accent kuning pada terlalu banyak elemen.
- Menampilkan panel AI, leads, tours, atau fitur leasing yang tidak relevan dengan GFM SIP.

---

## 4. Reference Synthesis

### Prioritas referensi
- **Reference 01 menjadi basis visual utama:** grayscale/neutral, sederhana, bersih, card dan tabel mudah dibaca.
- **Reference 02 menjadi referensi struktur dan UX:** grouping sidebar, KPI horizontal, panel informasi, status badge, dan primary action.

### Prinsip gabungan
1. Gunakan layout dashboard enterprise yang familiar.
2. Utamakan keterbacaan dan hierarki informasi.
3. Gunakan warna netral sebagai fondasi.
4. Gunakan satu warna brand/accent secara selektif.
5. Status memakai warna semantik secara konsisten.
6. Rounded corners konsisten, tidak berlebihan.
7. Border halus dan shadow minimal.
8. Informasi dashboard harus actionable dan relevan dengan role.
9. Tabel harus mudah dipindai.
10. Jangan menambahkan fitur atau data yang tidak didukung PRD.

---

## 5. Design Decisions to Validate

Hal berikut merupakan rekomendasi awal dan perlu disetujui saat eksplorasi desain:

- Apakah sidebar dibuat fixed atau collapsible.
- Accent color brand final.
- Ukuran radius card dan button.
- Kepadatan tabel.
- Struktur dashboard untuk setiap role.
- Apakah dashboard menggunakan grafik, dan jenis grafik yang paling relevan.
- Breakpoint dan perilaku layout tablet/mobile.
