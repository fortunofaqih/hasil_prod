# PT. MCP — Sistem Pemantauan Ambil Hasil Produksi

Aplikasi internal PT. Mutiaracahaya Plastindo berbasis HTML, PHP 8 dan MySQL/MariaDB untuk memantau DO/SPK, barang kembalian, komplain mutu, tindak lanjut produksi, serta verifikasi Manager.

**Pembaruan dokumentasi: 3 Desember 2026.** Dokumentasi ini mengikuti revisi kode sampai Global Loading; pagination server-side masih dalam roadmap. Pengujian lokal yang telah dilakukan tidak menggantikan pengujian integrasi sebelum deployment production.

## Instalasi dan akses lokal

- Lokasi: `C:\xampp\htdocs\hasil_prod`
- URL: `http://localhost/hasil_prod/`
- Jalankan Apache dan MySQL pada XAMPP.
- Gunakan PHP 8, PDO MySQL, finfo, dan database `db_mcp_prod` (utf8mb4).
- Bootstrap 5.3.3, Bootstrap Icons dan Chart.js 4.4.4 menggunakan aset lokal, bukan CDN.
- Sesuaikan konfigurasi koneksi dan `BASE_URL` pada folder `config/`. Siapkan folder upload DO dan komplain dengan hak tulis yang sesuai.
- Untuk instalasi baru, gunakan schema dasar `db_mcp_prod.sql` dan migrasi yang belum tercakup di dalamnya (lihat bagian Database). Untuk instalasi existing, backup lalu jalankan hanya migrasi yang belum diterapkan. Jangan import ulang schema dasar ke database aktif.

## Role dan akun

| Username bawaan | Role            | Tanggung jawab                                             |
| --------------- | --------------- | ---------------------------------------------------------- |
| admin           | Administrator   | User, menu, hak akses, laporan sesuai otorisasi            |
| marketing       | Marketing       | Input DO, komplain, konfirmasi retur mandiri, Ket. Lainnya |
| ppic            | PPIC            | Rencana dan realisasi Roll/Potong                          |
| qc              | Quality Control | Verifikasi jumlah lolos                                    |
| gudang          | Gudang          | Ketersediaan, pelepasan barang, pemeriksaan retur          |
| manager         | Manager         | Verifikasi ambil barang, laporan, persetujuan Request Edit |
| satpam          | Satpam          | Pencatatan barang kembalian                                |
| produksi        | Admin Produksi  | Penyelesaian komplain/retur mutu dan BON                   |

Password awal tidak dicantumkan dalam README untuk repository. Gunakan akun yang dibuat pada instalasi lokal; ganti password bawaan sebelum penggunaan. User dapat mengganti password melalui tombol Ganti Password (ikon kunci) pada navbar.

## Alur Ambil Hasil Produksi

1. **Marketing** input DO: no. DO, upload DO (JPG/PNG/PDF maks. 5 MB), no. SPK, tanggal ambil, customer, category, ukuran, jumlah, satuan, kategori Kirim/Las. Status → `ppic`. Tersedia tombol **Edit** (perubahan DO ikut memperbarui detail DO dan produksi) dan **Delete** untuk data OPEN sesuai hak akses (menghapus seluruh alur + file upload).
2. **PPIC** melihat antrean, mengisi **Tanggal Order (mulai kerja produksi)**, memilih DO/SPK, menentukan Roll saja atau Roll + Potong. Jika Roll saja, field tanggal potong otomatis tersembunyi dan tidak dikirim. Isi rencana & realisasi. Status → `qc`.
3. **QC** verifikasi per SPK dan mengisi jumlah lolos. Jika semua lolos = 0, status → `gagal` dan **tidak diteruskan ke gudang**. Jika ada yang lolos → `gudang`.
4. **Gudang** mengonfirmasi ketersediaan dan mencatat jumlah siap diambil. Status → `manager`.
5. **Manager** melihat history lengkap (timeline per bagian), lalu memilih:
   - **Verifikasi & Setujui Ambil** → status `siap_ambil`; gudang baru boleh melepas barang.
   - **Kembalikan untuk Koreksi** → pilih Marketing / Produksi / QC / Gudang; status `koreksi`, catatan koreksi muncul di halaman bagian tersebut, lalu bagian itu mengirim ulang.
6. **Gudang** melepas barang hanya setelah status `siap_ambil` → status `selesai`, `released_at` tercatat.

Setiap form (marketing, PPIC, QC, gudang, manager) menampilkan kartu **Audit Data**: dibuat oleh/pada dan diubah oleh/pada. Nama petugas adalah tautan `mailto:` ke email di tabel `users`, jadi bisa langsung dihubungi. Form QC, gudang, dan manager juga menampilkan lampiran DO yang diunggah marketing.

## Modul Barang Kembalian dan Komplain Mutu

### Marketing — `komplain.php`

- No. SJ opsional (kosong disimpan `-`), customer, tanggal komplain, kategori (HD/HD POTONG/HD ROLL/PP/PP POTONG/PP ROLL/PE/PE POTONG/PE ROLL), tanggal kirim, No. MCP, bukti keluhan dan bukti penyelesaian opsional.
- Item dinamis: ukuran, Jumlah (KG), jumlah, satuan, keterangan keluhan.
- **Komplain Saja** (`komplain_saja`): barang tetap diterima customer; status awal OPEN. Produksi mengisi Tindakan Selanjutnya yang wajib, disimpan di `komplain_tindakan_header` dan `komplain_tindakan_detail`, kemudian menutup komplain.
- **Komplain + Retur** (`retur`): status awal OPEN. Barang fisik wajib dicatat Satpam, diperiksa Gudang, lalu diteruskan ke Produksi bila keluhan mutu.
- Tiga tab: Komplain Mutu, Konfirmasi Retur Satpam, Info Keluhan Mutu. Ringkasan item menampilkan jumlah per satuan. Badge OPEN/CLOSE dihitung dari dua tab pertama, bukan Info Keluhan Mutu.
- Kolom **Penyelesaian** mengambil `produksi_retur_header.jenis_selesai` untuk retur (Other memakai `jenis_selesai_lain`) atau `komplain_tindakan_detail.tindakan` untuk komplain tanpa retur. Jika belum tersedia, tampil `-`.
- Form menampilkan **Penyelesaian produksi (diisi oleh produksi)** secara otomatis dan readonly. Marketing tidak menimpa `keterangan_selesai` melalui update form.
- Retur mandiri Satpam dapat dikonfirmasi Yes/No; audit memakai `marketing_confirm`, `marketing_confirm_by`, `marketing_confirm_at`. Konfirmasi Yes tampil di Satpam beserta username dan waktu.

#### Ket. Lainnya

Kolom catatan bebas Marketing berada setelah Penyelesaian dan sebelum Aksi pada tab Komplain Mutu; pada Konfirmasi Retur Satpam berada sebelum Aksi. Contoh: "Barang sudah direvisi, siap kirim customer."

- Simpan catatan baru; Edit untuk mengubah catatan yang sudah ada, dengan tombol Simpan/Batal.
- Dapat diubah pada OPEN maupun CLOSE oleh Marketing/Admin tanpa persetujuan Manager; tidak mengubah status transaksi atau menghabiskan akses Request Edit.
- Teks panjang/multibaris disimpan dalam `ket_lainnya` (TEXT) pada `komplain_header` atau `retur_header`. Audit tersendiri: `ket_lainnya_by`, `ket_lainnya_at`.
- Catatan tampil di Laporan Marketing dan Rekap Retur Manager, setelah kolom User, termasuk cetak dan Excel.

### Satpam — `barang_kembalian.php`

- Input barang kembalian mandiri atau terkait komplain Marketing. No. SJ opsional, nopol, nama sopir, customer, tanggal kembali, **Jam Masuk Mobil** (wajib pada input baru/edit; manual), alasan dan item (ukuran, jumlah, satuan, keterangan).
- Alasan: belum terverifikasi, gagal kirim customer tutup, gagal kirim sisa sales, keluhan mutu, titipan, lainnya (teks bebas di `alasan_lain`).
- Tombol Catat dari komplain Marketing mengisi No. SJ, customer, alasan keluhan mutu dan item secara otomatis. Relasi menggunakan `retur_header.komplain_id`.
- Jam Masuk Mobil tersimpan sebagai TIME; data lama yang belum memiliki jam tetap dapat ditampilkan.
- Edit/Delete normal tersedia saat OPEN; data CLOSE hanya dapat dikoreksi lewat Request Edit, tidak dapat dihapus menggunakan izin edit.

### Gudang — `gudang_retur.php`

- Memproses seluruh barang kembalian, mencatat jumlah, satuan dan berat aktual KG, serta hasil cek (belum terverifikasi, gagal kirim, titipan, keluhan mutu, lainnya).
- Form menunjukkan data referensi Marketing/Satpam, BERAT KIRIM (KG) readonly, Keterangan Satpam, serta selisih berat otomatis (`Sama`/`Selisih x KG`).
- Selain keluhan mutu: isi Tindakan Selanjutnya bila diperlukan pada alur No Complain; data tindakan disimpan di `retur_tindakan_header`/`retur_tindakan_detail`; Gudang menutup retur.
- Keluhan mutu: klik **Proses ke Produksi**. Retur tetap OPEN; penerusan ditandai dengan `diteruskan_produksi_by` dan `diteruskan_produksi_at`. Produksi baru boleh memproses retur fisik setelah pencatatan Satpam dan penerusan Gudang.
- Daftar menampilkan audit input Marketing/Satpam, ringkasan item dan hasil penyelesaian Produksi (`jenis_selesai`, atau teks Other), bukan sekadar Keterangan STOKAN. View Bon tersedia untuk retur yang memiliki BON.
- Perhitungan badge global menggabungkan komplain terkait menjadi satu kasus, dengan prioritas OPEN bila masih ada bagian terkait yang belum selesai; retur mandiri dihitung terpisah.

### Produksi — `produksi_retur.php`

- Menangani komplain tanpa retur secara langsung dari Marketing dan retur fisik setelah diteruskan Gudang. Tiket dapat terkait `komplain_id` atau `retur_id` mandiri.
- Detail Produksi mendukung beberapa baris/shift dalam satu transaksi: tanggal produksi, shift, mesin, operator, mandor, kabag, QC, bruto, bobin, netto. Total berat dihitung dari seluruh shift dan dibandingkan dengan berat aktual Gudang sebagai informasi, bukan pemblokiran simpan.
- Jenis Penyelesaian: Revisi, Afal, Masuk Stok, Other (teks bebas). **Tindakan Perbaikan** berupa TEXT panjang pada header transaksi, bukan per shift. Keterangan STOKAN/lainnya tetap terpisah; Penyebab Retur dicatat per item.
- Simpan & Tutup (CLOSE) menutup transaksi dan retur/komplain terkait sesuai alur. Multi-shift tersimpan di `produksi_retur_shift`; header mempertahankan total dan metadata kompatibilitas untuk data lama. Tidak ada draft multi-shift terpisah.
- Satu transaksi fisik menghasilkan satu BON (`bon_retur.php`). BON menampilkan detail shift dan berat tanpa menggandakan total per item, serta total akhir. Judul mengikuti jenis penyelesaian (BON DI REVISI, BON DI AFAL, BON MASUK STOK, BON DI <teks Other>); kolom tanda tangan kosong untuk diisi petugas. BON Revisi: Gudang menyerahkan, Produksi menerima; jenis lain sebaliknya. Kembali mengikuti role (Gudang/Produksi/Manager).
- Data historis tanpa baris shift menggunakan detail produksi pada header sebagai fallback.
- Badge antrean tidak menghitung tabel Info Bersama sebagai kasus tambahan.

## Status OPEN/CLOSE dan Request Edit

Daftar transaksi menggunakan OPEN sebagai default. Helper `status_is_open()` menganggap `closed`, `close`, dan `selesai` sebagai CLOSE; status QC `gagal` tetap mengikuti definisi existing. Status transaksi berbeda dari status izin edit.

Data CLOSE secara default hanya Lihat; form readonly dan backend menolak update tanpa izin. Request Edit tersedia bagi role operasional sesuai portal. Manager mengelola permintaan melalui `akses.php`.

| Status request | Tampilan | Arti                                               |
| -------------- | -------- | -------------------------------------------------- |
| pending        | PENDING  | Menunggu persetujuan                               |
| approved       | OPEN     | Izin edit aktif (`is_active=1`)                    |
| closed         | CLOSE    | Selesai update atau ditutup manual (`is_active=0`) |
| rejected       | DITOLAK  | Permintaan ditolak                                 |

1. User membuka data CLOSE, klik Request Edit, isi alasan.
2. Manager klik Buka Akses atau Tolak; tombol Buka Menu sudah dihapus.
3. Izin terikat pada pemohon, portal, tabel target dan ID transaksi. Tombol Lihat berubah menjadi Edit hanya bagi pemohon yang disetujui.
4. Membuka form tidak menghabiskan izin. Update berhasil menutup izin dalam transaksi database yang sama (`akses_mulai_update` dan `akses_selesai_update`); jika gagal/rollback, izin tetap aktif.
5. Manager dapat menutup manual. Setelah ditutup, tombol kembali Lihat dan penyimpanan tanpa izin ditolak. Status transaksi tetap CLOSE; izin tidak memberikan hak Delete.

Portal terintegrasi: `marketing.php`, `ppic.php`, `qc.php`, `gudang.php`, `komplain.php`, `barang_kembalian.php`, `produksi_retur.php`, `gudang_retur.php`. Koreksi DO selesai tidak mengirim ulang alur; ID detail PPIC/QC/Gudang dipertahankan untuk menjaga relasi. Data detail yang relasinya tidak valid dapat menyebabkan update ditolak. Koreksi jumlah historis perlu dicek terhadap persetujuan lama karena persetujuan tidak otomatis diperbarui.

Tabel: `request_edit_header`, `request_edit_detail`, `akses_edit`. Untuk PPIC, QC dan Gudang DO, ID target mengikuti ID route existing (masing-masing ID DO, produksi, QC), bukan selalu primary key tabel label target. Ket. Lainnya menggunakan handler terpisah dan tidak membutuhkan izin ini.

## Laporan dan dashboard

| Halaman                 | Filter / isi                                           | Cetak                                    | Excel                  |
| ----------------------- | ------------------------------------------------------ | ---------------------------------------- | ---------------------- |
| `laporan_marketing.php` | Tanggal komplain / tanggal kembali (mandiri), 3 subtab | F4 landscape 330 × 210 mm, 8 pt          | Ya                     |
| `laporan_satpam.php`    | Tanggal kembali, Jam Masuk Mobil dan item              | A4 landscape, 9 pt                       | —                      |
| `laporan_produksi.php`  | Tanggal produksi (multi-shift), 24 kolom               | F4 landscape 330 × 210 mm, 9 pt          | Ya                     |
| `laporan_gudang.php`    | Tanggal kembali, hasil cek dan penyelesaian            | A4 landscape, 11 pt (status lebih kecil) | —                      |
| `rekap_retur.php`       | Marketing, Satpam, Produksi, Gudang; filter periode    | Sesuai departemen                        | Marketing dan Produksi |

### Laporan Marketing

Menu Cetak Laporan setelah Komplain Mutu. Tiga subtab: Komplain Dengan Retur, Komplain Saja, Retur Mandiri Satpam. Subtab mandiri hanya memuat retur tanpa `komplain_id`, sehingga tidak menggandakan retur terkait. Filter tanggal berdasarkan tanggal komplain untuk dua subtab pertama, tanggal kembali untuk mandiri.

Urutan 17 kolom: No, No SJ, Customer, No. MCP, Tgl Kirim, Kategori, Tgl Komplain, Item, Jml Retur, Jml (KG), Remark, Jenis Komplain, Jenis Penyelesaian, Penyebab Retur, Tindakan Perbaikan, User, Ket. Lainnya. Jenis penyelesaian dan tindakan perbaikan dari header Produksi; penyebab retur dicocokkan dengan ukuran item. Komplain tanpa retur memakai Tindakan Selanjutnya pada kolom Tindakan Perbaikan. Field yang tidak tersedia ditampilkan `-`. User adalah pembuat transaksi, bukan pengisi Ket. Lainnya.

### Laporan Satpam

Kolom: No, No SJ, Nopol, Sopir, Jam Masuk, Customer, Alasan, Item, Jumlah, Satuan, Keterangan. Kolom Tindakan Gudang tidak lagi ditampilkan.

### Laporan Produksi

Urutan 24 kolom: No, Customer, No SJ, Status, Tgl Produksi, Shift, No Mesin, Operator, Mandor, Kabag, QC, Bruto, Bobin, Netto, Tgl Tindakan, Jenis Penyelesaian, Tindakan Perbaikan, Keterangan, Kategori, Ukuran, Jumlah, Satuan, Penyebab Retur, User Created. Jika satu shift masuk periode, seluruh shift transaksi ikut tampil; data lama tanpa shift menggunakan tanggal header. Baris shift dan item tidak dikalikan; rowspan menjaga agar berat tidak terhitung berulang.

### Laporan Gudang

Kolom: No, No SJ, Customer, Dicatat Marketing, Dicatat Satpam, Alasan Satpam, Hasil Cek Gudang, Ket. Produksi (jenis penyelesaian), Tindakan Gudang, Item, Status, User Created.

### Manager

- Menu Verifikasi Ambil Barang (`manager.php`) menampilkan history/timeline, lampiran DO (buka/unduh/preview) dan Perbandingan Qty per SPK: Marketing, Produksi, QC Lolos, selisih, Catatan Gudang, serta total/peringatan.
- **Laporan Retur** (`laporan_retur.php`) memantau progres per departemen, dengan tab OPEN/CLOSE dan Remark pada OPEN. Tab Produksi menggunakan Jenis Penyelesaian. Badge global menghitung kasus unik dari komplain/retur, bukan penjumlahan catatan departemen. Jumlah per departemen dapat berbeda dari jumlah kasus unik.
- **Rekap Retur** (`rekap_retur.php`) setelah Laporan Retur, untuk Manager/Admin: laporan empat departemen berdasarkan periode; Marketing dan Produksi mengikuti revisi laporan masing-masing. Menu Akses untuk Manager mengelola Request Edit.
- Dashboard Manager: Distribusi Status DO (donat) dan Total Barang Retur CLOSE per Bulan (bar, pilihan tahun dan satuan KG/roll/bal/lembar), sesuai dokumentasi existing. KPI/grafik DO lain sengaja tidak ditampilkan. Dashboard Satpam fokus barang kembalian, Produksi fokus retur/komplain, Gudang tetap memiliki DO/SPK dan akses Retur Gudang.

Cetak/Excel Marketing mengikuti subtab aktif dan periode. Export menggunakan tabel HTML berformat `.xls` (Excel dapat memperingatkan perbedaan format). Cetak F4 gunakan ukuran custom 330 × 210 mm bila driver tidak menyediakan F4; nonaktifkan header/footer browser bila diperlukan.

## Administrasi

Halaman `admin.php` (hanya role admin):

- menambah user, mengaktifkan/menonaktifkan user;
- menambah menu (key, nama, route, ikon, urutan) dan mengaktifkan/menonaktifkannya;
- mengatur hak akses menu per role. Menu yang ditampilkan di navbar diambil dari database.

## Antarmuka, Global Loading dan performa

- `css/app.css`: mobile-first, breakpoint 768/992 px, border input kontras, sticky header dan area scroll tabel.
- `js/app.js`: konfirmasi aksi, auto-hide alert, toggle tanggal potong, tambah/hapus item, input Other/Lainnya, selisih berat, form readonly.
- Tabel `data-scalable` memiliki pencarian browser, default delapan baris terbaru dan tombol Tampilkan Semua. Ini **bukan server-side pagination**: data masih dimuat sebelum difilter/disembunyikan di browser.
- Global Loading menggunakan `js/global-loading.js` dan `css/global-loading.css`, dipasang melalui `header.php`/`footer.php`. Tidak mengganti logika `app.js` atau `app.css`.
- Overlay Memuat data... untuk navigasi normal dan Memproses data... untuk POST. Tidak digunakan untuk cetak, ekspor, tab lokal, tautan eksternal/tab baru, konfirmasi batal, atau form yang gagal validasi. `data-no-loading` mengecualikan aksi tertentu.
- Overlay disembunyikan saat pemulihan halaman Back/Forward; fallback 45 detik dan Esc untuk menutup tampilan. Menutup overlay tidak membatalkan proses server. Bukan pengukur progres SQL/AJAX.

## Struktur project

```text
hasil_prod/
├── index.php, login.php, logout.php, ganti_password.php
├── dashboard.php, admin.php, header.php, footer.php
├── marketing.php, ppic.php, qc.php, gudang.php, manager.php
├── komplain.php, barang_kembalian.php
├── produksi_retur.php, gudang_retur.php, bon_retur.php
├── laporan_marketing.php, laporan_satpam.php
├── laporan_produksi.php, laporan_gudang.php
├── laporan_retur.php, rekap_retur.php
├── akses.php, request_edit.php
├── config/             # config.php, koneksi.php, functions.php, report.php
├── css/                # app.css, global-loading.css
├── js/                 # app.js, global-loading.js
├── library/            # bootstrap, bootstrap-icons, chartjs
├── img/logo_mcp.png
├── uploads/do/         # file DO; eksekusi PHP diblokir
├── uploads/komplain/   # bukti; eksekusi PHP diblokir
├── sql/                # schema dasar dan migrasi (lokasi penataan disarankan)
└── README.md
```

## Database dan migrasi

Database aktif: `db_mcp_prod` (utf8mb4). Schema dasar yang diperiksa berisi 30 tabel; setelah penambahan `produksi_retur_shift` menjadi 31 tabel bila tidak ada perubahan tambahan pada database lokal. Tabel transaksi menggunakan pola header/detail dan audit `created_by`, `modified_by`, `created_at`, `modified_at` sesuai struktur masing-masing.

| Kelompok                     | Tabel                                                                                                                                                                                                |
| ---------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Administrasi                 | `users`, `menus`, `role_menus`                                                                                                                                                                       |
| DO                           | `do_header`, `do_detail`, `produksi_header`, `produksi_detail`, `qc_header`, `qc_detail`, `gudang_header`, `gudang_detail`, `manager_header`, `manager_detail`, `tracking_header`, `tracking_detail` |
| Komplain/retur               | `komplain_header`, `komplain_detail`, `retur_header`, `retur_detail`, `gudang_retur_header`, `gudang_retur_detail`, `produksi_retur_header`, `produksi_retur_detail`, `produksi_retur_shift`         |
| Tindakan tanpa retur/nonmutu | `komplain_tindakan_header`, `komplain_tindakan_detail`, `retur_tindakan_header`, `retur_tindakan_detail`                                                                                             |
| Akses edit                   | `request_edit_header`, `request_edit_detail`, `akses_edit`                                                                                                                                           |

### Urutan migrasi untuk schema dasar

| File migrasi                         | Perubahan                                                                                                              |
| ------------------------------------ | ---------------------------------------------------------------------------------------------------------------------- |
| `migration_jam_masuk_mobil.sql`      | `retur_header.jam_masuk_mobil` TIME NULL                                                                               |
| `migration_produksi_retur_shift.sql` | Tabel shift, FK ke `produksi_retur_header`, urutan unik per header                                                     |
| `migration_menu_rekap_retur.sql`     | Menu Rekap Retur setelah Laporan Retur dan akses Manager/Admin                                                         |
| `migration_tindakan_perbaikan.sql`   | `produksi_retur_header.tindakan_perbaikan` TEXT NULL                                                                   |
| `migration_akses_edit.sql`           | ENUM status request ditambah `closed`; rekonsiliasi grant lama yang tidak valid                                        |
| `migration_ket_lainnya.sql`          | `ket_lainnya` TEXT, `ket_lainnya_by` INT UNSIGNED, `ket_lainnya_at` DATETIME pada `komplain_header` dan `retur_header` |

Gunakan versi migrasi akses edit dari paket lengkap delapan portal. Migrasi yang sudah dijalankan tidak perlu diulang; beberapa ALTER TABLE tidak idempotent. Backup database dan file, hentikan transaksi saat migrasi, jalankan melalui phpMyAdmin pada database yang benar, lalu pasang kode terkait. DDL MySQL dapat melakukan implicit commit; backup tetap diperlukan. File SQL lama (`hasil_prod.sql`, `db_hasil_prod.sql`, `db_hasil_prod_lengkap.sql`, `migration_retur.sql`) merupakan artefak deployment terdahulu; jangan menganggapnya schema terbaru tanpa pemeriksaan. Kolom legacy `retur_detail.komplain_detail_id` dan `produksi_retur_header.keputusan` tidak digunakan dalam alur baru.

## Keamanan dan GitHub

- PDO prepared statement, token CSRF, password_hash(), validasi role dan validasi izin edit di backend.
- Upload JPG/PNG/PDF maks. 5 MB, validasi ekstensi/MIME (finfo), nama acak; pastikan folder upload tidak dapat mengeksekusi PHP.
- Gunakan repository private sesuai kebijakan perusahaan. Jangan commit password asli, konfigurasi koneksi berisi rahasia, dump transaksi/customer, atau file upload. Gunakan schema yang telah disanitasi dan konfigurasi contoh. Periksa juga riwayat Git jika rahasia pernah ter-commit.

## Pengujian sebelum deployment

- Alur DO sampai barang dilepas, termasuk QC nol dan koreksi Manager.
- Komplain tanpa retur, retur mutu via Satpam/Gudang/Produksi, retur nonmutu ditutup Gudang.
- Multi-shift, total berat, BON, data lama tanpa shift.
- Request Edit di delapan portal: approve/reject, satu kali update, rollback, tutup manual, pemohon lain ditolak, status transaksi tetap CLOSE dan Delete ditolak.
- Ket. Lainnya pada kedua tab, edit tanpa approval, audit, laporan dan Excel.
- Filter periode, jumlah badge, cetak A4/F4, export aktif, navigasi dan loading (termasuk pembatalan dan back/forward).

## Roadmap

- [x] Alur DO dan komplain/retur, multi-shift, BON, Request Edit, Rekap Retur, Ket. Lainnya, Global Loading (kode tersedia).
- [ ] Server-side pagination (target awal 25 transaksi per halaman; opsi 10/25/50/100).
- [ ] Server-side searching lintas halaman dan badge total tetap akurat.
- [ ] Integrasi bertahap ke portal retur, Manager, DO dan Akses Edit.
- [ ] Optimasi query/index dan pengujian data besar; cetak/Excel tetap memuat seluruh data sesuai filter, bukan hanya halaman pagination.
