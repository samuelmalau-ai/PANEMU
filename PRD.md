# PRODUCT REQUIREMENTS DOCUMENT (PRD)

# PANEMU.id

**Project Name:** PANEMU
**Tagline:** Connecting Farmers to Better Markets.
**Document Version:** 1.0
**Document Status:** Working Draft
**Project Type:** Responsive Web Application
**Backend:** Laravel
**Database:** MySQL
**Primary Language:** Indonesian
**Last Updated:** 16 November 2026

---

# 1. PROJECT OVERVIEW

## 1.1 Project Description

PANEMU.id merupakan platform marketplace hasil pertanian yang menghubungkan petani secara langsung dengan pembeli, pengepul, pedagang, dan reseller.

Platform ini dirancang untuk membantu petani memasarkan hasil panen dengan jangkauan pasar yang lebih luas serta mempermudah pembeli menemukan produk pertanian berdasarkan jenis produk, harga, stok, dan lokasi.

PANEMU.id dikembangkan sebagai website responsif yang dapat digunakan melalui desktop, laptop, tablet, dan smartphone.

## 1.2 Background

Dalam proses pemasaran hasil pertanian, terdapat beberapa permasalahan:

1. Petani memiliki keterbatasan dalam menjangkau calon pembeli.
2. Petani masih bergantung pada perantara dalam memasarkan hasil panen.
3. Informasi harga hasil pertanian sulit dibandingkan secara langsung.
4. Pembeli kesulitan menemukan pemasok yang sesuai dengan kebutuhan.
5. Informasi ketersediaan stok dan kualitas produk belum terorganisasi dengan baik.
6. Komunikasi antara petani dan pembeli belum terintegrasi dalam satu platform.

PANEMU.id dikembangkan untuk membantu mengatasi permasalahan tersebut melalui platform digital.

## 1.3 Project Objectives

Tujuan PANEMU.id:

- Menghubungkan petani dengan calon pembeli secara langsung.
- Mempermudah pemasaran hasil pertanian.
- Memperluas jangkauan pasar petani.
- Mempermudah pencarian produk pertanian.
- Menyediakan informasi harga dan ketersediaan stok.
- Memfasilitasi pembelian dalam jumlah kecil maupun besar.
- Membantu pengguna membandingkan harga produk.
- Menyediakan sistem pengelolaan produk dan pesanan.
- Memanfaatkan AI untuk membantu pencarian calon pembeli dan memberikan informasi pertanian.

## 1.4 Product Vision

Menjadi platform digital yang membantu mempertemukan petani dan pasar secara lebih mudah, transparan, dan efisien.

---

# 2. TARGET USERS

PANEMU.id memiliki empat kategori pengguna utama.

## 2.1 Farmer (Petani)

Petani merupakan pengguna yang memasarkan hasil pertanian melalui platform.

Kebutuhan:

- Membuat profil petani.
- Mengunggah produk hasil panen.
- Mengelola informasi produk.
- Mengatur harga dan stok.
- Mengatur minimum pembelian.
- Menerima pesanan.
- Berkomunikasi dengan pembeli.
- Melihat riwayat penjualan.

## 2.2 Buyer (Pembeli)

Pembeli merupakan pengguna yang mencari dan membeli hasil pertanian.

Kebutuhan:

- Melihat katalog produk.
- Mencari produk berdasarkan nama.
- Memfilter produk.
- Membandingkan harga.
- Melihat informasi penjual.
- Melihat detail produk.
- Menambahkan produk ke keranjang.
- Membuat pesanan.
- Melihat status pesanan.

## 2.3 Reseller (Pedagang/Pengecer)

Reseller merupakan pengguna yang membeli produk pertanian untuk dijual kembali.

Kebutuhan:

- Mencari pemasok.
- Menemukan produk dalam jumlah besar.
- Membandingkan harga pemasok.
- Melihat minimum pemesanan.
- Berkomunikasi dengan petani.
- Mengelola aktivitas pembelian dan penjualan.

## 2.4 Administrator

Administrator merupakan pengguna yang bertanggung jawab mengelola dan mengawasi platform.

Kebutuhan:

- Mengelola pengguna.
- Mengelola kategori produk.
- Memantau produk.
- Menangani laporan pengguna.
- Mengelola informasi platform.
- Memantau aktivitas aplikasi.

## 2.5 Multi-Role Account System

**KEPUTUSAN PROYEK: SATU AKUN DAPAT MEMILIKI BEBERAPA PERAN SEKALIGUS.**

Contoh:

- Satu akun dapat berperan sebagai Farmer dan Buyer.
- Satu akun dapat berperan sebagai Farmer dan Reseller.
- Satu akun dapat berperan sebagai Farmer, Buyer, dan Reseller.

Ketentuan:

- Pengguna tidak perlu membuat akun berbeda untuk setiap peran.
- Data autentikasi tetap menggunakan satu akun.
- Peran pengguna dikelola melalui relasi akun dan role.
- Setiap fitur hanya dapat diakses sesuai hak akses.
- Administrator merupakan role khusus yang hanya dapat diberikan oleh pihak berwenang.
- Jangan menggunakan desain database yang membatasi satu akun hanya memiliki satu role.

---

# 3. PLATFORM AND TECHNOLOGY

## 3.1 Platform Requirements

PANEMU.id merupakan Responsive Web Application.

Platform harus mendukung:

- Desktop.
- Laptop.
- Tablet.
- Smartphone.

Website harus menyesuaikan ukuran layar dan tetap mudah digunakan pada setiap perangkat.

## 3.2 Technology Stack

Arah teknologi proyek:

| Component               | Technology         |
| ----------------------- | ------------------ |
| Backend                 | Laravel            |
| Programming Language    | PHP                |
| Frontend                | Laravel Blade      |
| Styling                 | Tailwind CSS       |
| Client-side Interaction | JavaScript         |
| Database                | MySQL              |
| Local Development       | XAMPP              |
| Code Editor             | Visual Studio Code |
| Version Control         | Git and GitHub     |
| AI Coding Assistant     | GitHub Copilot     |

Catatan:

- Periksa versi teknologi aktual dari proyek sebelum melakukan perubahan.
- Jangan mengasumsikan versi Laravel atau dependency tanpa memeriksa konfigurasi.
- Jangan mengganti teknologi utama tanpa persetujuan pemilik proyek.
- Jangan menambahkan framework baru tanpa alasan teknis yang jelas dan persetujuan.

---

# 4. CORE FEATURES

## 4.1 Authentication and Authorization

Fitur:

- Register.
- Login.
- Logout.
- Password hashing.
- Validasi input.
- Session management.
- Proteksi halaman privat.
- Pengelolaan profil pengguna.
- Role-based access control.

Acceptance Criteria:

- Pengguna dapat melakukan registrasi.
- Pengguna dapat login dengan kredensial yang valid.
- Pengguna yang belum login tidak dapat mengakses halaman privat.
- Password tidak disimpan dalam bentuk teks biasa.
- Pengguna hanya dapat mengakses fitur sesuai hak aksesnya.

## 4.2 User Profile Management

Fitur:

- Melihat profil.
- Mengedit informasi pribadi.
- Mengunggah foto profil.
- Mengelola informasi kontak.
- Mengelola peran yang dimiliki.

Profil petani dapat memiliki informasi tambahan:

- Nama petani atau usaha tani.
- Lokasi.
- Deskripsi.
- Informasi hasil pertanian.

Acceptance Criteria:

- Pengguna dapat mengelola profil miliknya.
- Pengguna tidak dapat mengubah profil pengguna lain tanpa izin.
- Informasi profil tersimpan di database.

## 4.3 Homepage

Homepage merupakan halaman utama PANEMU.id.

Komponen:

- Navigation bar.
- Logo dan identitas PANEMU.id.
- Hero section.
- Search bar.
- Kategori produk.
- Produk terbaru.
- Produk pilihan.
- Informasi keunggulan platform.
- Call-to-action.
- Footer.

Acceptance Criteria:

- Homepage dapat diakses tanpa login.
- Navigasi berfungsi.
- Produk ditampilkan berdasarkan data yang tersedia.
- Tampilan responsif pada desktop dan smartphone.

## 4.4 Marketplace

Marketplace merupakan halaman utama untuk menampilkan produk pertanian.

Fitur:

- Menampilkan produk aktif.
- Pencarian berdasarkan nama produk.
- Filter kategori.
- Filter harga.
- Filter lokasi.
- Sorting berdasarkan harga.
- Sorting berdasarkan produk terbaru.
- Menampilkan informasi stok.
- Menampilkan harga dan satuan.

Acceptance Criteria:

- Produk berasal dari database.
- Pencarian menampilkan hasil yang relevan.
- Filter bekerja berdasarkan kriteria yang dipilih.
- Produk expired atau tidak aktif tidak ditampilkan sebagai produk tersedia.

## 4.5 Product Management

Fitur untuk petani:

- Menambahkan produk.
- Mengunggah foto produk.
- Mengedit produk.
- Menghapus produk secara manual.
- Mengatur harga.
- Mengatur stok.
- Mengatur satuan.
- Mengatur minimum pembelian.
- Memilih kategori.
- Menambahkan deskripsi.
- Menambahkan lokasi.
- Mengatur tanggal panen.
- Mengelola status produk.

Informasi produk:

| Field         | Description           |
| ------------- | --------------------- |
| Product Name  | Nama produk pertanian |
| Category      | Kategori produk       |
| Description   | Deskripsi produk      |
| Image         | Foto produk           |
| Price         | Harga produk          |
| Unit          | Satuan produk         |
| Stock         | Jumlah stok           |
| Minimum Order | Minimum pembelian     |
| Location      | Lokasi produk         |
| Harvest Date  | Tanggal panen         |
| Published At  | Tanggal publikasi     |
| Status        | Status produk         |

Acceptance Criteria:

- Petani hanya dapat mengelola produk miliknya.
- Produk tersimpan di database.
- Data produk dapat diperbarui.
- Foto produk divalidasi sebelum disimpan.
- Stok tidak boleh bernilai negatif.
- Harga tidak boleh bernilai negatif.

## 4.6 Product Detail

Halaman detail produk menampilkan:

- Foto produk.
- Nama produk.
- Harga.
- Satuan.
- Deskripsi.
- Stok.
- Minimum pembelian.
- Lokasi.
- Informasi penjual.
- Tanggal panen.
- Status ketersediaan.
- Tombol pemesanan.

Acceptance Criteria:

- Informasi produk ditampilkan sesuai data database.
- Produk yang tidak tersedia tidak dapat dipesan.
- Informasi penjual ditampilkan sesuai aturan privasi.

## 4.7 Shopping Cart

Fitur:

- Menambahkan produk ke keranjang.
- Mengubah jumlah produk.
- Menghapus produk dari keranjang.
- Menghitung subtotal.
- Menghitung total pesanan.

Acceptance Criteria:

- Jumlah pesanan tidak boleh melebihi stok.
- Jumlah pesanan harus memenuhi minimum order.
- Perhitungan total dilakukan berdasarkan data harga yang valid.
- Keranjang menampilkan produk dan jumlah yang benar.

## 4.8 Order Management

Fitur:

- Membuat pesanan.
- Melihat daftar pesanan.
- Melihat detail pesanan.
- Melihat status pesanan.
- Petani melihat pesanan masuk.
- Pembeli melihat riwayat pesanan.

Status pesanan yang direncanakan:

1. Pending
2. Confirmed
3. Processing
4. Shipped
5. Completed
6. Cancelled

Acceptance Criteria:

- Setiap pesanan memiliki identitas unik.
- Pesanan terhubung dengan pembeli.
- Detail pesanan mencatat produk, jumlah, dan harga saat pemesanan.
- Perubahan status hanya dapat dilakukan pihak berwenang.
- Riwayat perubahan status dapat dilacak.

Catatan:
Payment gateway dan pembayaran online belum menjadi kebutuhan MVP yang disepakati.

## 4.9 Wholesale Order

Fitur:

- Pembelian dalam jumlah besar.
- Minimum pembelian.
- Informasi stok.
- Informasi harga.
- Komunikasi antara petani dan pembeli.

Ketentuan:

- Sistem harus menghormati minimum order.
- Jangan membuat diskon bertingkat atau harga otomatis tanpa persetujuan.

## 4.10 Price Comparison

Fitur:

- Membandingkan harga produk sejenis.
- Menampilkan harga dari beberapa penjual.
- Menampilkan satuan produk.
- Menampilkan lokasi penjual.

Acceptance Criteria:

- Perbandingan dilakukan pada produk dengan kategori dan satuan yang sesuai.
- Harga berasal dari data aktual.
- Jangan membuat harga fiktif.

## 4.11 Nearby Search

Fitur yang direncanakan:

- Menemukan produk berdasarkan lokasi.
- Menampilkan lokasi penjual.
- Mengurutkan produk berdasarkan jarak jika koordinat tersedia.

Catatan:
Integrasi peta dan layanan lokasi eksternal memerlukan keputusan teknis sebelum implementasi.

## 4.12 Reseller Mode

Fitur:

- Mengaktifkan peran reseller pada akun yang sesuai.
- Mencari pemasok.
- Melihat produk dalam jumlah besar.
- Melakukan pembelian.
- Mengelola aktivitas penjualan sesuai kebutuhan.

Catatan:
Sistem komisi, affiliate, dan perhitungan keuntungan otomatis belum termasuk kebutuhan MVP.

## 4.13 Chat and Negotiation

Fitur yang direncanakan:

- Komunikasi antara petani dan pembeli.
- Negosiasi harga.
- Diskusi jumlah pesanan.
- Diskusi ketersediaan produk.

Catatan:
Implementasi real-time messaging memerlukan evaluasi teknis dan persetujuan sebelum memilih layanan tambahan.

## 4.14 Product Expiration System

**ATURAN BISNIS WAJIB: MASA AKTIF PRODUK ADALAH 7 HARI.**

Ketentuan:

- Produk aktif selama 7 hari sejak dipublikasikan.
- Setelah melewati 7 hari, produk tidak lagi ditampilkan di marketplace aktif.
- Status produk berubah menjadi expired.
- Data produk tidak dihapus permanen secara otomatis.
- Petani dapat melihat produk yang sudah expired.
- Petani dapat mempublikasikan ulang produk jika masih tersedia dan informasinya valid.
- Publikasi ulang memulai kembali masa aktif 7 hari.

Implementasi:

- Gunakan mekanisme Laravel Scheduler untuk proses otomatisasi jika diperlukan.
- Periksa status produk di backend.
- Jangan hanya mengandalkan penyembunyian produk di frontend.

---

# 5. AI FEATURES

AI merupakan bagian dari arah pengembangan PANEMU.id.

AI tidak boleh menggantikan aturan bisnis utama atau memiliki akses langsung tanpa kontrol ke database.

## 5.1 AI Nearby Buyer Matching

Tujuan:
Membantu petani menemukan calon pembeli yang sesuai dan membantu pembeli menemukan pemasok berdasarkan kebutuhan.

Faktor pencocokan:

- Kesesuaian produk.
- Jarak lokasi.
- Kesesuaian harga.
- Jumlah pesanan.
- Kualitas produk.

Bobot awal yang direncanakan:

| Factor        | Weight |
| ------------- | -----: |
| Product Match |    30% |
| Distance      |    25% |
| Price         |    20% |
| Quantity      |    15% |
| Quality       |    10% |
| Total         |   100% |

Ketentuan:

- Sistem awal dapat menggunakan rule-based scoring.
- Hasil pencocokan harus berdasarkan data yang tersedia.
- Sistem dapat menjelaskan alasan kecocokan.
- Jangan mengklaim menggunakan machine learning jika belum diimplementasikan.
- Bobot dapat dievaluasi sebelum implementasi final.

## 5.2 AI Agricultural Assistant

Tujuan:
Menyediakan asisten percakapan yang membantu pengguna mendapatkan informasi pertanian dan panduan penggunaan PANEMU.id.

Kemampuan yang direncanakan:

- Menjawab pertanyaan umum tentang pertanian.
- Memberikan informasi dasar perawatan tanaman.
- Membantu pengguna memahami fitur platform.
- Memberikan panduan sesuai konteks pertanyaan.

Ketentuan:

- Integrasi AI dilakukan melalui backend.
- API key tidak boleh diletakkan di frontend.
- Jangan memberikan jawaban berisiko sebagai kepastian ilmiah.
- Jangan memberikan akses langsung AI ke seluruh database.
- Gunakan fungsi backend tervalidasi jika AI membutuhkan data aplikasi.

Catatan:
Gemini API merupakan kandidat layanan AI yang dapat dievaluasi sebelum implementasi.

---

# 6. USER INTERFACE AND DESIGN GUIDELINES

## 6.1 Design Direction

Arah desain:

- Premium.
- Modern.
- Minimalist.
- Professional.
- Agricultural marketplace.

## 6.2 Color Direction

Identitas visual:

- Green sebagai warna utama.
- White sebagai warna dasar.
- Neutral colors sebagai warna pendukung.

Warna final perlu mengikuti keputusan desain UI/UX proyek.

## 6.3 UI Principles

- Tampilan bersih dan terorganisasi.
- Navigasi mudah dipahami.
- Hierarki informasi jelas.
- Tombol memiliki fungsi nyata.
- Form mudah digunakan.
- Komponen konsisten.
- Tampilan responsif.
- Mengutamakan pengalaman pengguna.

## 6.4 Responsive Design

Website harus mendukung:

- Desktop.
- Tablet.
- Smartphone.

Jangan hanya mengecilkan desain desktop tanpa memperhatikan pengalaman pengguna mobile.

---

# 7. DATABASE REQUIREMENTS

Database menggunakan MySQL.

Entitas yang perlu dianalisis dalam perancangan:

1. users
2. roles
3. user_roles
4. farmer_profiles
5. buyer_profiles
6. categories
7. products
8. product_images
9. carts
10. cart_items
11. orders
12. order_items
13. order_status_histories
14. conversations
15. messages
16. reviews
17. notifications

Daftar di atas merupakan kandidat entitas, bukan perintah untuk langsung membuat seluruh tabel.

Ketentuan database:

- Gunakan relasi yang jelas.
- Hindari duplikasi data.
- Gunakan foreign key sesuai kebutuhan.
- Gunakan Laravel migrations.
- Terapkan validasi dan constraint.
- Perhatikan integritas data.
- Gunakan database transaction jika diperlukan.
- Jangan membuat tabel tanpa kebutuhan fitur yang jelas.

Sebelum mengubah database, AI wajib:

1. Memeriksa migration yang sudah ada.
2. Memeriksa struktur database aktual.
3. Memeriksa model dan relasi.
4. Membandingkan kebutuhan dengan implementasi.
5. Menjelaskan perubahan yang direncanakan.
6. Meminta persetujuan jika perubahan memengaruhi rancangan yang telah disepakati.

Jangan menghapus tabel atau data secara otomatis.

---

# 8. SECURITY REQUIREMENTS

Keamanan merupakan kebutuhan wajib.

- Gunakan Laravel validation.
- Gunakan password hashing.
- Terapkan authentication.
- Terapkan authorization.
- Gunakan middleware dan policies sesuai kebutuhan.
- Lindungi data pengguna.
- Validasi file upload.
- Hindari SQL injection.
- Hindari XSS.
- Terapkan CSRF protection.
- Jangan menampilkan credential.
- Simpan API key dalam environment variables.
- Validasi input pada backend.

Frontend validation tidak menggantikan backend validation.

---

# 9. MVP SCOPE

MVP merupakan versi awal PANEMU.id yang harus berfungsi sebelum pengembangan fitur lanjutan.

## 9.1 MVP Features

Prioritas pengembangan:

1. Homepage.
2. Register dan login.
3. Sistem akun multi-role.
4. Profil pengguna.
5. Marketplace.
6. Kategori produk.
7. Pencarian produk.
8. Filter dan sorting.
9. Detail produk.
10. Manajemen produk petani.
11. Upload foto produk.
12. Pengelolaan stok.
13. Product expiration.
14. Shopping cart.
15. Pembuatan pesanan dasar.
16. Pengelolaan pesanan dasar.
17. Riwayat pesanan.
18. Dashboard pengguna.
19. Dashboard administrator dasar.

## 9.2 Future Features

Fitur yang direncanakan untuk pengembangan berikutnya:

- AI Nearby Buyer Matching.
- AI Agricultural Assistant.
- Real-time chat.
- Integrasi peta.
- Price comparison lanjutan.
- Reseller mode lanjutan.
- Payment gateway.
- Advanced analytics.

Fitur tersebut tidak boleh dianggap sudah tersedia sebelum benar-benar diimplementasikan dan diuji.

## 9.3 Out of Scope

Jangan menambahkan fitur berikut tanpa persetujuan:

- Cryptocurrency.
- Blockchain.
- Investasi pertanian.
- Pinjaman otomatis.
- Lelang otomatis.
- Affiliate system.
- Komisi otomatis.
- Machine learning kompleks tanpa kebutuhan dan data yang jelas.

---

# 10. DEVELOPMENT ROADMAP

Pengembangan dilakukan bertahap.

## Phase 1 — Project Inspection

- Memeriksa struktur proyek.
- Memeriksa konfigurasi Laravel.
- Memeriksa dependency.
- Memeriksa database.
- Memeriksa fitur yang sudah ada.
- Membuat daftar pekerjaan.

## Phase 2 — UI Foundation

- Menentukan layout utama.
- Membuat navigation.
- Membuat footer.
- Membuat design system.
- Memastikan responsivitas.

## Phase 3 — Authentication and User Management

- Register.
- Login.
- Logout.
- Profil pengguna.
- Multi-role account.
- Authorization.

## Phase 4 — Marketplace

- Homepage.
- Kategori.
- Product listing.
- Search.
- Filter.
- Sorting.
- Product detail.

## Phase 5 — Product Management

- Create product.
- Edit product.
- Delete product.
- Upload image.
- Stock management.
- Product expiration.

## Phase 6 — Transaction

- Shopping cart.
- Order creation.
- Order management.
- Order history.

## Phase 7 — Additional Features

- Nearby search.
- Price comparison.
- Reseller mode.
- Chat and negotiation.

## Phase 8 — AI Integration

- AI Nearby Buyer Matching.
- AI Agricultural Assistant.

## Phase 9 — Testing and Deployment

- Functional testing.
- Security testing.
- Responsive testing.
- Bug fixing.
- Performance testing.
- Deployment preparation.

Jangan melompat ke fase berikutnya tanpa mengevaluasi penyelesaian fase sebelumnya.

---

# 11. ACCEPTANCE CRITERIA

Setiap fitur dinyatakan selesai jika:

1. Sesuai dengan kebutuhan PRD.
2. Memiliki fungsi yang benar.
3. Terhubung dengan backend jika membutuhkan penyimpanan data.
4. Data tersimpan dan diambil dengan benar.
5. Validasi berjalan.
6. Hak akses berjalan.
7. Tidak merusak fitur yang sudah selesai.
8. Dapat digunakan pada desktop dan smartphone.
9. Telah diuji sesuai kebutuhan.
10. Tidak memiliki error yang diketahui dan belum dilaporkan.

---

# 12. STRICT AI DEVELOPMENT RULES

Bagian ini menjadi batasan utama selama pengembangan PANEMU.id.

## 12.1 Follow the PRD

AI wajib:

- Membaca PRD.md sebelum implementasi.
- Mengikuti kebutuhan yang telah disepakati.
- Tidak mengubah tujuan aplikasi.
- Tidak mengubah target pengguna.
- Tidak mengubah aturan bisnis.
- Tidak menganggap ide tambahan sebagai kebutuhan wajib.

## 12.2 No Unapproved Features

Jika AI menemukan ide fitur baru:

1. Jangan langsung mengimplementasikannya.
2. Jelaskan manfaatnya.
3. Jelaskan kebutuhan teknisnya.
4. Jelaskan dampaknya.
5. Ajukan kepada pemilik proyek.
6. Tunggu persetujuan.

## 12.3 No Unapproved Architecture Changes

Jangan mengganti:

- Backend framework.
- Frontend framework.
- Database.
- Sistem autentikasi.
- Arsitektur aplikasi.
- Dependency utama.

Tanpa persetujuan eksplisit.

## 12.4 Database Protection

- Jangan menghapus tabel tanpa izin.
- Jangan menjalankan migrate\:fresh tanpa izin.
- Jangan menjalankan migrate\:refresh tanpa izin.
- Jangan menjalankan db\:wipe tanpa izin.
- Jangan menghapus data pengguna tanpa izin.
- Jangan mengubah migration lama sembarangan.
- Gunakan perubahan database yang aman dan bertahap.

## 12.5 Existing Project Protection

Sebelum mengubah kode:

1. Periksa struktur proyek.
2. Baca file yang berkaitan.
3. Pahami implementasi yang sudah ada.
4. Identifikasi dampak perubahan.
5. Pertahankan fitur yang sudah berjalan.
6. Jangan menimpa file tanpa memahami fungsinya.

## 12.6 No Fake Functionality

- Jangan membuat tombol tanpa fungsi.
- Jangan menggunakan data dummy seolah-olah data nyata.
- Jangan mengklaim backend selesai jika masih berupa simulasi.
- Jangan menampilkan transaksi palsu sebagai transaksi pengguna.
- Jangan membuat hasil AI palsu.
- Tandai data demo secara jelas.

## 12.7 Unclear Requirements

Jika kebutuhan belum jelas:

- Jangan menebak keputusan penting.
- Ajukan pertanyaan.
- Berikan alternatif jika diperlukan.
- Tunggu keputusan untuk perubahan besar yang memengaruhi database, keamanan, arsitektur, dan alur bisnis.

## 12.8 Explain Before Implementing

Untuk perubahan kompleks, jelaskan:

1. Tujuan perubahan.
2. Cara kerja.
3. File yang akan dibuat atau diubah.
4. Tabel database yang dibutuhkan.
5. Relasi database.
6. Risiko perubahan.
7. Cara pengujian.

Untuk perubahan kecil dan jelas, AI boleh langsung mengerjakan.

## 12.9 Communication

AI harus berkomunikasi dalam Bahasa Indonesia.

Pemilik proyek sedang mempelajari pengembangan aplikasi.

Karena itu:

- Jelaskan langkah secara bertahap.
- Gunakan bahasa yang jelas.
- Jelaskan fungsi kode penting.
- Sebutkan file yang dibuat atau diubah.
- Jelaskan cara menguji fitur.
- Hindari istilah teknis tanpa penjelasan.

---

# 13. DEFINITION OF DONE

MVP PANEMU.id dianggap selesai apabila:

- Pengguna dapat mendaftar dan login.
- Satu akun dapat memiliki beberapa peran.
- Pengguna dapat mengelola profil.
- Petani dapat mengelola produk.
- Pembeli dapat mencari produk.
- Pembeli dapat melihat detail produk.
- Produk memiliki masa aktif 7 hari.
- Pembeli dapat menambahkan produk ke keranjang.
- Pembeli dapat membuat pesanan dasar.
- Petani dapat mengelola pesanan masuk.
- Administrator dapat mengelola platform sesuai hak akses.
- Data tersimpan di MySQL.
- Website responsif.
- Validasi dan keamanan dasar diterapkan.
- Fitur utama telah diuji.

---

# 14. CHANGE MANAGEMENT

PRD ini merupakan pedoman utama pengembangan PANEMU.id.

Jika terdapat kebutuhan baru:

1. Identifikasi kebutuhan.
2. Jelaskan alasan perubahan.
3. Analisis dampaknya terhadap fitur lain.
4. Analisis dampaknya terhadap database.
5. Analisis dampaknya terhadap arsitektur.
6. Ajukan perubahan kepada pemilik proyek.
7. Tunggu persetujuan.
8. Perbarui PRD.md setelah perubahan disetujui.

AI tidak boleh mengubah PRD secara otomatis hanya karena menemukan ide baru.

---

# 15. PROJECT OWNER AUTHORITY

Pemilik proyek memiliki keputusan akhir terhadap:

- Tujuan aplikasi.
- Fitur aplikasi.
- Alur bisnis.
- Desain UI/UX.
- Struktur database.
- Arsitektur aplikasi.
- Pemilihan teknologi.
- Prioritas pengembangan.
- Penambahan dan penghapusan fitur.

AI bertugas sebagai asisten pengembangan dan implementasi, bukan sebagai pengambil keputusan produk.

---

# 16. FINAL PROJECT PRINCIPLES

BUILD WHAT IS SPECIFIED.

DO NOT INVENT UNAPPROVED FEATURES.

ASK BEFORE MAKING MAJOR DECISIONS.

PRESERVE EXISTING FUNCTIONALITY.

PROTECT EXISTING DATABASE AND DATA.

FOLLOW THE APPROVED DEVELOPMENT ROADMAP.

PANEMU.id MUST BE DEVELOPED ACCORDING TO THIS PRD AND THE APPROVED DECISIONS OF THE PROJECT OWNER.
