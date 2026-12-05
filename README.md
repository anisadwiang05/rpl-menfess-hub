# MenfessHub

Aplikasi web *feed* kampus Universitas Indraprasta PGRI (UNINDRA). Dibangun dengan PHP native (tanpa *framework*) dan MySQL, mengacu pada SRS dan diagram UML versi 1.1 serta desain Figma final.

## Kebutuhan

- PHP 8.2 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, dan `curl` (untuk skrip uji). Dikembangkan dengan PHP 8.5.
- MySQL yang berjalan di `127.0.0.1:3306`.

MySQL dipilih karena sudah terpasang dan berjalan sebagai layanan di komputer pengembangan, umum tersedia pada *hosting* PHP, dan hak akses per tabelnya dapat dipakai untuk membuat log akses hanya dapat ditambah.

## Menjalankan

```bash
php bin/siapkan.php --demo
```

```bash
sh bin/jalankan.sh
```

Buka <http://localhost:8000>. Perintah pertama cukup sekali. Skrip itu membuat database `menfesshub`, akun database khusus aplikasi, `config/lokal.php`, dan data contoh. Jika akun `root` MySQL memakai kata sandi, isi variabel lingkungan `MYSQL_ADMIN_PASSWORD`.

Mengembalikan data contoh ke keadaan awal (menghapus database `menfesshub` saja):

```bash
php bin/siapkan.php --demo --ulang
```

## Akun contoh

Kata sandi semua akun contoh tercantum di `database/akun-contoh.php`.

| NIM | Nama | Peran | Keadaan |
|---|---|---|---|
| 201911001 | Nadia Pratama | Admin | Terverifikasi |
| 202112345 | Budi Santoso | Anggota | Terverifikasi |
| 202113002 | Rina Putri | Anggota | Terverifikasi |
| 202114003 | Dimas Aditya | Anggota | Terverifikasi |
| 202115004 | Sari Dewi | Anggota | Terverifikasi |
| 202112888 | Ahmad Fauzi | Anggota | Menunggu verifikasi |
| 202213001 | Siti Aisyah | Anggota | Menunggu verifikasi |
| 202314220 | Maya Lestari | Anggota | Ditolak |
| 202011455 | Rizky Pratama | Anggota | Suspend |
| 202010777 | Fajar Nugroho | Anggota | Nonaktif |

Akun Admin tambahan dibuat pengelola sistem (BR-12): `php bin/buat-admin.php <NIM> "<Nama>" <email>`.

## Email

Selama SMTP belum diisi atau belum lengkap, tidak ada email yang dikirim ke internet. Setiap email (hasil verifikasi, kata sandi sementara, pemberitahuan sanksi) ditulis sebagai berkas di `storage/surel/` dan dapat dibaca dengan:

```bash
php bin/surel.php
```

### Mengaktifkan SMTP

1. Buka `config/smtp.php` (dibuat oleh `bin/siapkan.php`; contohnya `config/smtp.contoh.php`). Berkas ini berada di luar folder publik dan tidak masuk Git.
2. Isi `host`, `port`, `enkripsi`, `pengguna`, `sandi`, dan bila perlu `dari_email`.
3. Uji dengan `php bin/tes-email.php alamat-anda@domain.com`.

Untuk Gmail: aktifkan Verifikasi 2 Langkah, buat *App Password*, lalu isi `host` `smtp.gmail.com`, `port` `587`, `enkripsi` `tls`, `pengguna` alamat Gmail, dan `sandi` berupa *App Password*.

Alamat berdomain `.test`, `.example`, `.invalid`, dan `.localhost` (termasuk semua akun contoh) selalu disimulasikan. Untuk menerima email sungguhan, daftarkan akun baru dengan alamat email asli. Bila SMTP sudah diisi tetapi pengiriman gagal, email tidak ditulis ke berkas; Admin atau pengguna diberi tahu dan penyebabnya dicatat di log server.

## Balasan komentar

Setiap komentar, termasuk balasan, dapat dibalas. Tampilannya tetap dua tingkat: semua balasan dikelompokkan di bawah komentar utama, dan balasan atas sebuah balasan diawali penanda `@nama` (`@Anonim` bila yang dibalas anonim). Dua balasan pertama langsung tampil, sisanya dibuka lewat "Lihat N balasan lainnya" dan ditutup lewat "Sembunyikan". Balasan dapat dikirim anonim, serta diedit dan dihapus pemiliknya. Menghapus komentar utama ikut menghapus semua balasan di grupnya, termasuk milik pengguna lain; menghapus sebuah balasan tidak menghapus balasan lain, hanya penanda `@nama` yang menunjuknya hilang. Notifikasi dikirim ke pemilik postingan, pemilik komentar utama, dan pemilik balasan yang dibalas, masing-masing satu kali. Laporan tetap hanya untuk postingan.

Pada basis data, `komentar.idInduk` menunjuk komentar utama dan `komentar.idDibalas` menunjuk balasan yang dituju (kosong bila yang dibalas komentar utama). `idDibalas` tidak memakai *foreign key* karena MySQL menolak dua relasi berantai ke tabel yang sama, sehingga aplikasi yang mengosongkannya.

## Takedown oleh Admin

Takedown menyembunyikan, tidak menghapus. Berlaku untuk postingan, komentar, dan balasan, dan Admin wajib menulis alasan (5 sampai 255 karakter). Untuk postingan dipakai tombol Takedown di detail postingan atau detail laporan; untuk komentar dan balasan dipakai menu titik tiga yang hanya terlihat Admin, berisi "Lihat Pembuat" (komentar anonim, aksesnya dicatat) atau "Lihat @Nama" (ke profil), dan "Takedown Komentar". Admin dapat membatalkan takedown dari tempat yang sama.

| Pengguna | Postingan yang di-takedown | Komentar yang di-takedown |
|---|---|---|
| Pembuatnya | Tetap tampil penuh dengan catatan dan alasan | Tetap tampil penuh dengan catatan dan alasan |
| Admin | Tampil penuh dengan catatan dan alasan | Tampil penuh dengan catatan dan alasan |
| Pengguna lain | Tidak tampil | Tanda "Komentar ini telah di-takedown oleh admin." tanpa nama, isi, dan alasan; balasan lain tetap tampil |

Selama di-takedown, isinya dibekukan: tidak dapat diedit atau dihapus pembuatnya. Postingan itu tidak menerima komentar, reaksi, atau laporan baru, dan komentarnya tidak dapat dibalas atau dihitung. Pembuat diberi notifikasi saat di-takedown (beserta alasan) dan saat dibatalkan. Semua tindakan dicatat pada log. Membatalkan takedown tidak membuka kembali laporan yang sudah diputuskan.

Penghapusan oleh pemilik tetap permanen. Bila pemilik postingan menghapus postingannya, atau pemilik komentar utama menghapus komentarnya, komentar milik orang lain yang sedang di-takedown di bawahnya ikut terhapus. Salinan teksnya tetap tersimpan di `log_akses.bukti`.

### Laporan

Satu-satunya keputusan atas laporan adalah takedown; tidak ada opsi menolak laporan. Laporan yang tidak ditindak tetap berstatus "Belum ditinjau" di Laporan Masuk sampai postingannya di-takedown atau dihapus pemiliknya, dan pelapornya tidak mendapat notifikasi. Laporan yang pernah ditolak sebelum perubahan ini tetap tersimpan sebagai riwayat.

## Jumlah dilihat dan reaksi

Ikon mata pada tiap postingan menunjukkan berapa pengguna yang sudah membuka halaman detailnya. Satu pengguna dihitung sekali, pembuatnya tidak dihitung, dan tampil di feed saja belum dihitung. Setiap pengguna dapat memberi satu reaksi per postingan, dipilih dari 12 emoji (👍 ❤️ 😂 😍 😮 😢 😡 🤔 🔥 👏 🙏 🎉), menggantinya, atau mencabutnya dengan memilih reaksi yang sama. Yang tampil hanya jumlah per jenis: tidak ada daftar siapa yang melihat atau bereaksi, juga bagi Admin, dan reaksi tidak mengirim notifikasi. Postingan yang di-*takedown* tidak menerima reaksi. Datanya disimpan di tabel `dilihat` dan `reaksi`.

## Notifikasi

Menu Notifikasi memberi tahu pengguna tentang komentar orang lain pada postingannya, hasil verifikasi akun, sanksi, takedown (atau pembatalannya) atas postingan dan komentarnya, dan keputusan atas laporannya. Notifikasi komentar anonim menampilkan "Anonim" (juga bagi Admin), dan notifikasi untuk pelapor tidak memuat identitas pembuat postingan. Halaman menampilkan 50 notifikasi terbaru.

Setelah memperbarui kode, jalankan `php bin/siapkan.php` sekali untuk menambahkan tabel dan kolom baru tanpa menghapus data.

## Struktur

| Folder | Isi |
|---|---|
| `public/` | Satu-satunya folder yang dilayani web: *front controller*, CSS, JavaScript |
| `src/Model/` | Kelas sesuai Class Diagram (Pengguna, Anggota, Admin, Postingan, Komentar, Laporan, Sanksi, LogAkses, Notifikasi, Reaksi, dan enumerasi) |
| `src/Controller/`, `src/views/` | Pengendali halaman dan tampilan |
| `src/Core/` | Keamanan, sesi, CSRF, unggahan, database, email simulasi |
| `database/` | Skema dan data contoh |
| `storage/` | Foto, foto KTM, sesi, email simulasi (di luar folder publik, tidak masuk Git) |

## Keamanan

- Kata sandi disimpan sebagai *hash* Argon2id.
- Semua kueri memakai PDO *prepared statement*.
- Keluaran di-*escape*; CSP melarang skrip dan gaya sebaris.
- Semua permintaan POST memakai token CSRF.
- Cookie sesi `HttpOnly`, `SameSite=Lax`, `Secure`; sesi berakhir setelah 30 menit diam. Satu pengecualian: pada `http://localhost` dengan Safari, atribut `Secure` dilepas karena Safari menolaknya.
- Percobaan masuk dan permintaan reset kata sandi dibatasi.
- Peran dan kepemilikan diperiksa di server.
- Identitas pembuat konten anonim tidak dikirim ke halaman umum. Admin melihatnya lewat tindakan khusus yang lebih dulu dicatat di `log_akses`; akun database aplikasi tidak dapat mengubah atau menghapus log.
- Unggahan diperiksa (ukuran, tipe lewat `finfo`), digambar ulang, diberi nama acak, dan disimpan di luar folder publik. Foto KTM dihapus setelah verifikasi.

## Perbedaan dan tambahan terhadap dokumen

Notifikasi dan SMTP mengikuti SRS v1.2. Balasan komentar berawal dari SRS v1.3 (FR-48 sampai FR-52), lalu diperluas atas permintaan pemilik proyek: balasan dapat dibalas lagi dan daftar balasan dapat diperluas, sehingga aturan satu tingkat di SRS v1.3 perlu direvisi. Class Diagram perlu memuat `Komentar.idInduk`, `Komentar.idDibalas`, dan parameter opsional `dibalas` pada `Anggota.tambahKomentar()`.

Jumlah dilihat dan reaksi mengikuti SRS v1.6 (12 pilihan reaksi pada `JenisReaksi`). Class Diagram dan Figma masih perlu menyusul untuk 7 pilihan tambahan.

Takedown mengikuti SRS v1.7 (FR-62 sampai FR-68, BR-21 sampai BR-23) dan penghapusan opsi Tolak Laporan mengikuti SRS v1.8. Diagram dan Figma masih perlu menyusul: `alasanTakedown` pada Postingan dan Komentar, `Komentar.ditakedown`, `LogAkses.bukti`, `JenisAksi.BatalTakedown`, serta operasi takedown dan pembatalannya pada Admin.

Menunggu keputusan pemilik proyek sebelum dokumen diselaraskan.

- Tabel `pengguna` memiliki kolom `sandiSementaraHash` dan `sandiSementaraBerlakuSampai` (NFR-20) yang belum ada di Class Diagram.
- Halaman Ringkasan Panel Admin menampilkan daftar log akses (hanya baca) yang tidak ada di desain Figma.
- NIM divalidasi berupa 6 sampai 20 digit.
- Formulir Ajukan Ulang menyediakan kata sandi baru secara opsional.
- Admin tidak memakai tombol Laporkan, mengikuti FR-24.
- Hapus postingan oleh pemiliknya bersifat permanen beserta komentar dan laporannya, mengikuti relasi komposisi di Class Diagram. Postingan yang sedang di-takedown tidak dapat dihapus pemiliknya.

## Belum tersedia di lingkungan lokal

- HTTPS (EI-05). Pengiriman email sungguhan memerlukan pengaturan SMTP di atas.
- Penjadwalan cadangan harian (NFR-03). Skripnya tersedia: `sh bin/cadangkan.sh`.
- Huruf Inter tidak disertakan; dipakai huruf sistem bila Inter tidak terpasang.

## Uji alur otomatis

```bash
php tests/uji-alur.php
```

Memakai database terpisah `menfesshub_uji`. Tabel *test case* *black box* dan *white box* dikerjakan pada tahap Pengujian.
