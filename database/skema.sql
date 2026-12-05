-- Skema MenfessHub. Nama kolom sama dengan atribut pada Class Diagram (CD-01).
CREATE TABLE IF NOT EXISTS pengguna (
  idPengguna      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  peran           ENUM('Anggota','Admin') NOT NULL DEFAULT 'Anggota',
  nim             VARCHAR(20)  NOT NULL UNIQUE,                 -- BR-02
  namaLengkap     VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL,
  kataSandiHash   VARCHAR(255) NOT NULL,                        -- NFR-05
  fotoProfil      VARCHAR(80)  NULL,
  fotoKtm         VARCHAR(80)  NULL,                            -- dikosongkan setelah verifikasi (BR-03)
  tanggalBergabung DATETIME    NOT NULL,
  statusAkun      ENUM('MenungguVerifikasi','Terverifikasi','Ditolak','Suspend','Nonaktif') NOT NULL,
  alasanPenolakan VARCHAR(500) NULL,
  poinPelanggaran INT UNSIGNED NOT NULL DEFAULT 0,
  suspendSampai   DATETIME     NULL,
  wajibGantiSandi TINYINT(1)   NOT NULL DEFAULT 0,
  -- Kolom implementasi untuk NFR-20 (kata sandi sementara berupa hash dan punya masa berlaku)
  sandiSementaraHash          VARCHAR(255) NULL,
  sandiSementaraBerlakuSampai DATETIME     NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS postingan (
  idPostingan  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idPembuat    INT UNSIGNED NOT NULL,
  teks         VARCHAR(1000) NOT NULL,                          -- FR-13
  kategori     ENUM('Kehilangan','InfoKampus') NULL,            -- opsional (BR-05)
  foto         VARCHAR(80) NULL,
  anonim       TINYINT(1) NOT NULL DEFAULT 0,
  waktuDibuat  DATETIME NOT NULL,
  diedit       TINYINT(1) NOT NULL DEFAULT 0,
  ditakedown   TINYINT(1) NOT NULL DEFAULT 0,
  alasanTakedown VARCHAR(255) NULL,
  FOREIGN KEY (idPembuat) REFERENCES pengguna(idPengguna),
  INDEX (ditakedown, kategori, idPostingan),
  INDEX (idPembuat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS komentar (
  idKomentar   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idPostingan  INT UNSIGNED NOT NULL,
  idPenulis    INT UNSIGNED NOT NULL,
  isi          VARCHAR(500) NOT NULL,                           -- FR-20
  anonim       TINYINT(1) NOT NULL DEFAULT 0,
  waktuDibuat  DATETIME NOT NULL,
  diedit       TINYINT(1) NOT NULL DEFAULT 0,
  idInduk      INT UNSIGNED NULL,                               -- komentar utama tempat balasan dikelompokkan
  idDibalas    INT UNSIGNED NULL,                               -- balasan yang dituju (penanda @nama)
  ditakedown   TINYINT(1) NOT NULL DEFAULT 0,                  -- disembunyikan Admin dari pengguna lain
  alasanTakedown VARCHAR(255) NULL,
  FOREIGN KEY (idPostingan) REFERENCES postingan(idPostingan) ON DELETE CASCADE,
  FOREIGN KEY (idPenulis) REFERENCES pengguna(idPengguna),
  CONSTRAINT fk_komentar_induk FOREIGN KEY (idInduk) REFERENCES komentar(idKomentar) ON DELETE CASCADE,
  INDEX (idDibalas),                                            -- tanpa foreign key; dikosongkan aplikasi saat sasarannya dihapus
  INDEX (idPostingan, waktuDibuat),
  INDEX (idPenulis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS laporan (
  idLaporan      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idPostingan    INT UNSIGNED NOT NULL,
  idPelapor      INT UNSIGNED NOT NULL,
  alasan         ENUM('SARA','Hoaks','Spam','Pelecehan','Lainnya') NOT NULL,
  keterangan     VARCHAR(500) NULL,
  waktuDilapor   DATETIME NOT NULL,
  status         ENUM('BelumDitinjau','SudahDiputuskan') NOT NULL DEFAULT 'BelumDitinjau',
  keputusan      ENUM('Takedown','Tolak') NULL,
  waktuKeputusan DATETIME NULL,
  idAdmin        INT UNSIGNED NULL,
  UNIQUE (idPelapor, idPostingan),                              -- FR-25, BR-09
  FOREIGN KEY (idPostingan) REFERENCES postingan(idPostingan) ON DELETE CASCADE,
  FOREIGN KEY (idPelapor) REFERENCES pengguna(idPengguna),
  FOREIGN KEY (idAdmin) REFERENCES pengguna(idPengguna),
  INDEX (status, idPostingan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sanksi (
  idSanksi          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idAkun            INT UNSIGNED NOT NULL,
  idAdmin           INT UNSIGNED NOT NULL,
  jenis             ENUM('Peringatan','PeringatanAkhir','Suspend','NonaktifPermanen') NOT NULL,
  poinSaatDiberikan INT UNSIGNED NULL,
  jumlahHari        INT UNSIGNED NULL,
  alasan            VARCHAR(500) NOT NULL,
  waktuMulai        DATETIME NOT NULL,
  waktuBerakhir     DATETIME NULL,
  dipulihkan        TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (idAkun) REFERENCES pengguna(idPengguna),
  FOREIGN KEY (idAdmin) REFERENCES pengguna(idPengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Hanya SELECT dan INSERT yang diberikan kepada akun aplikasi (NFR-11).
CREATE TABLE IF NOT EXISTS log_akses (
  idLog      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idAdmin    INT UNSIGNED NOT NULL,
  jenisAksi  ENUM('LihatIdentitasAnonim','KeputusanLaporan','Takedown','TambahPoin','SanksiLangsung','PulihkanAkun','BatalTakedown') NOT NULL,
  waktu      DATETIME NOT NULL,
  objekJenis VARCHAR(30) NOT NULL,
  objekId    INT UNSIGNED NOT NULL,
  keterangan VARCHAR(500) NULL,
  bukti      VARCHAR(1000) NULL,                                -- salinan teks komentar saat di-takedown; tidak ditampilkan
  FOREIGN KEY (idAdmin) REFERENCES pengguna(idPengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pembatasan percobaan login dan reset kata sandi (NFR-20)
CREATE TABLE IF NOT EXISTS percobaan_login (
  id     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  jenis  ENUM('login','reset') NOT NULL,
  nim    VARCHAR(20) NOT NULL,
  ip     VARCHAR(45) NOT NULL,
  waktu  DATETIME NOT NULL,
  INDEX (jenis, nim, waktu),
  INDEX (jenis, ip, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Notifikasi dalam aplikasi. Untuk jenis KomentarBaru, nama dan cuplikan disusun saat ditampilkan agar anonimitas selalu mengikuti komentarnya.
CREATE TABLE IF NOT EXISTS notifikasi (
  idNotifikasi INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  idPenerima   INT UNSIGNED NOT NULL,
  jenis        ENUM('KomentarBaru','HasilVerifikasi','Sanksi','Takedown','KeputusanLaporan') NOT NULL,
  pesan        VARCHAR(800) NULL,
  idPostingan  INT UNSIGNED NULL,
  idKomentar   INT UNSIGNED NULL,
  waktuDibuat  DATETIME NOT NULL,
  sudahDibaca  TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (idPenerima) REFERENCES pengguna(idPengguna),
  FOREIGN KEY (idPostingan) REFERENCES postingan(idPostingan) ON DELETE SET NULL,
  FOREIGN KEY (idKomentar) REFERENCES komentar(idKomentar) ON DELETE CASCADE,
  INDEX (idPenerima, sudahDibaca),
  INDEX (idPenerima, idNotifikasi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pengguna yang sudah membuka detail postingan, satu baris per pengguna. Hanya jumlahnya yang ditampilkan.
CREATE TABLE IF NOT EXISTS dilihat (
  idPostingan  INT UNSIGNED NOT NULL,
  idPengguna   INT UNSIGNED NOT NULL,
  waktuDilihat DATETIME NOT NULL,
  PRIMARY KEY (idPostingan, idPengguna),
  FOREIGN KEY (idPostingan) REFERENCES postingan(idPostingan) ON DELETE CASCADE,
  FOREIGN KEY (idPengguna) REFERENCES pengguna(idPengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Satu reaksi per pengguna per postingan.
CREATE TABLE IF NOT EXISTS reaksi (
  idPostingan  INT UNSIGNED NOT NULL,
  idPengguna   INT UNSIGNED NOT NULL,
  jenis        ENUM('Suka','Tawa','Sedih','Kaget','Marah','Cinta','Terpesona','Api','TepukTangan','Doa','Mikir','Pesta') NOT NULL,
  waktuDibuat  DATETIME NOT NULL,
  PRIMARY KEY (idPostingan, idPengguna),
  FOREIGN KEY (idPostingan) REFERENCES postingan(idPostingan) ON DELETE CASCADE,
  FOREIGN KEY (idPengguna) REFERENCES pengguna(idPengguna)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
