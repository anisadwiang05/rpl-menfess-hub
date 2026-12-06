/**
 * Menyusun dokumen test case (.docx) dari hasil pengujian di pengujian/hasil/.
 * Memerlukan paket npm "docx". Jalankan: node pengujian/buat-dokumen.js
 * Bila paket dipasang di folder lain: DOCX_MODULE=/jalur/node_modules/docx node pengujian/buat-dokumen.js
 */
const fs = require('fs');
const path = require('path');
const d = require(process.env.DOCX_MODULE || 'docx');

const dir = __dirname;
const baca = (n) => JSON.parse(fs.readFileSync(path.join(dir, 'hasil', n), 'utf8'));
const bb = baca('blackbox.json');
const ant = baca('antarmuka.json');
const wb = baca('whitebox.json');

const LEBAR = 14838; // A4 mendatar, margin 1000 DXA
const FONT = 'Calibri';

// ───────────────────────── pembantu ─────────────────────────
const teks = (t, o = {}) => new d.TextRun({ text: String(t), ...o });
const p = (t, o = {}) => new d.Paragraph({ children: [teks(t, o.run || {})], spacing: { after: 100 }, ...o });
const h1 = (t, o = {}) => new d.Paragraph({ heading: d.HeadingLevel.HEADING_1, children: [teks(t)], ...o });
const h2 = (t, o = {}) => new d.Paragraph({ heading: d.HeadingLevel.HEADING_2, children: [teks(t)], ...o });
const butir = (t) => new d.Paragraph({ numbering: { reference: 'butir', level: 0 }, children: [teks(t)] });

const garis = { style: d.BorderStyle.SINGLE, size: 4, color: '999999' };
const batas = { top: garis, bottom: garis, left: garis, right: garis };
const nihil = { style: d.BorderStyle.NONE, size: 0, color: 'FFFFFF' };

function sel(isi, lebar, o = {}) {
  const baris = Array.isArray(isi) ? isi : [isi];
  return new d.TableCell({
    width: { size: lebar, type: d.WidthType.DXA },
    borders: batas,
    margins: { top: 40, bottom: 40, left: 70, right: 70 },
    shading: o.warna ? { fill: o.warna, type: d.ShadingType.CLEAR, color: 'auto' } : undefined,
    children: baris.map((b) => new d.Paragraph({
      alignment: o.tengah ? d.AlignmentType.CENTER : d.AlignmentType.LEFT,
      children: [teks(b, { size: o.ukuran || 16, bold: o.tebal, font: o.font })],
    })),
  });
}

/** kepala: daftar judul; baris: daftar daftar sel (string, atau {t, warna, tebal, tengah}). */
function tabel(lebar, kepala, baris, ukuran = 16) {
  const total = lebar.reduce((a, b) => a + b, 0);
  return new d.Table({
    width: { size: total, type: d.WidthType.DXA },
    columnWidths: lebar,
    rows: [
      new d.TableRow({ tableHeader: true, cantSplit: true, children: kepala.map((k, i) => sel(k, lebar[i], { warna: 'D9E2F3', tebal: true, ukuran })) }),
      ...baris.map((r) => new d.TableRow({
        cantSplit: true,
        children: r.map((c, i) => {
          const o = c !== null && typeof c === 'object' && !Array.isArray(c) ? c : { t: c };
          return sel(o.t, lebar[i], { ...o, ukuran });
        }),
      })),
    ],
  });
}

const status = (s) => ({ t: s, tebal: true, tengah: true, warna: s === 'Lulus' ? 'E2EFDA' : 'F8CBAD' });
const jeda = () => new d.Paragraph({ children: [], spacing: { after: 80 } });
const halamanBaru = () => new d.Paragraph({ children: [new d.PageBreak()] });

function sampul(judul, sub) {
  const tengah = (t, o, sebelum = 0) => new d.Paragraph({ alignment: d.AlignmentType.CENTER, spacing: { before: sebelum, after: 160 }, children: [teks(t, o)] });
  return [
    tengah(judul, { size: 44, bold: true }, 2400),
    tengah(sub, { size: 28 }),
    tengah('MenfessHub: Aplikasi Web Feed Kampus', { size: 28 }, 600),
    tengah('Universitas Indraprasta PGRI (UNINDRA)', { size: 24 }),
    tengah('Versi 1.1, 6 Desember 2026', { size: 22 }, 600),
    tengah('Rujukan: SRS MenfessHub versi 1.8 dan Skenario Use Case versi 1.8', { size: 20 }),
    halamanBaru(),
  ];
}

function dokumen(judul, isi, berkas) {
  const gaya = (size, before, after, extra = {}) => ({ run: { font: FONT, size, bold: true, color: '1F3864' }, paragraph: { spacing: { before, after }, keepNext: true, ...extra } });
  const doc = new d.Document({
    title: judul,
    creator: 'MenfessHub',
    styles: { default: { document: { run: { font: FONT, size: 20 } }, heading1: gaya(28, 240, 140), heading2: gaya(23, 180, 100) } },
    numbering: { config: [{ reference: 'butir', levels: [{ level: 0, format: d.LevelFormat.BULLET, text: '•', alignment: d.AlignmentType.LEFT, style: { paragraph: { indent: { left: 720, hanging: 360 } } } }] }] },
    sections: [{
      properties: { titlePage: true, page: { size: { width: 11906, height: 16838, orientation: d.PageOrientation.LANDSCAPE }, margin: { top: 1000, bottom: 1000, left: 1000, right: 1000 } } },
      footers: {
        default: new d.Footer({ children: [new d.Paragraph({ alignment: d.AlignmentType.RIGHT, children: [new d.TextRun({ size: 16, children: [judul + ' · Halaman ', d.PageNumber.CURRENT] })] })] }),
        first: new d.Footer({ children: [new d.Paragraph('')] }),
      },
      children: isi,
    }],
  });
  return d.Packer.toBuffer(doc).then((b) => { fs.writeFileSync(path.join(dir, berkas), b); console.log(berkas, b.length, 'byte'); });
}

// ───────────────────────── black box ─────────────────────────
const UC = {
  REG: [[24, 'UC-01'], [27, 'UC-02']], VER: [[99, 'UC-03']],
  LOG: [[17, 'UC-04'], [18, 'UC-05'], [19, 'UC-04, UC-05'], [99, 'UC-04']], RST: [[99, 'UC-06']],
  FED: [[1, 'UC-07'], [5, 'UC-08'], [99, 'UC-07']],
  POS: [[21, 'UC-09'], [24, 'UC-10'], [25, 'UC-10, UC-11'], [99, 'UC-11']],
  KOM: [[2, 'UC-12'], [8, 'UC-13'], [10, 'UC-14'], [11, 'UC-14, UC-15'], [99, 'UC-16']],
  BLS: [[8, 'UC-28'], [11, 'UC-28, UC-12'], [99, 'UC-15']],
  REA: [[2, 'UC-12'], [3, 'UC-29, UC-30'], [7, 'UC-29'], [99, 'UC-12, UC-29']],
  LAP: [[12, 'UC-17'], [99, 'UC-18']],
  TKD: [[8, 'UC-19'], [12, 'UC-18'], [16, 'UC-19'], [17, 'UC-31'], [18, 'UC-19'], [19, 'UC-31'], [20, 'UC-19, UC-31'], [27, 'UC-19'], [28, 'UC-31'], [29, 'UC-11, UC-19'], [99, 'UC-19']],
  IDN: [[99, 'UC-20']], SKS: [[10, 'UC-21'], [19, 'UC-22'], [99, 'UC-21, UC-22']],
  PRF: [[3, 'UC-23'], [99, 'UC-24']],
  NTF: [[4, 'UC-25'], [5, 'UC-25, UC-26'], [7, 'UC-26'], [8, 'UC-27'], [10, 'UC-25'], [11, 'UC-26'], [99, 'UC-25']],
  SMT: [[99, '']], KMN: [[99, '']],
};
const kelompok = [...bb.kelompok, ant.kelompok];
const semua = new Map();
for (const g of kelompok) {
  for (const c of g.kasus) {
    const uc = c.uc !== undefined ? (c.uc === '-' ? '' : c.uc) : UC[g.kode].find(([n]) => Number(c.id.slice(-2)) <= n)[1];
    c.kebLengkap = uc ? [c.keb, uc] : [c.keb];
    semua.set(c.id, c);
  }
}
const total = semua.size;
const gagal = [...semua.values()].filter((c) => c.status === 'Gagal');
const lulus = [...semua.values()].filter((c) => c.status === 'Lulus').length;
if (lulus + gagal.length !== total) throw new Error('Ada status selain Lulus/Gagal');

/** "REG-05..08, LOG-17" -> daftar ID lengkap; galat bila ID tidak ada. */
function ids(s) {
  if (!s) return [];
  return s.split(/,\s*/).flatMap((bagian) => {
    const [, kode, a, b] = bagian.match(/^([A-Z]{3})-(\d\d)(?:\.\.(\d\d))?$/);
    const hasil = [];
    for (let i = +a; i <= +(b || a); i++) {
      const id = `BB-${kode}-${String(i).padStart(2, '0')}`;
      if (!semua.has(id)) throw new Error('ID tidak ada: ' + id);
      hasil.push(id);
    }
    return hasil;
  });
}
function hasilRujukan(...daftar) {
  const g = daftar.flatMap(ids).filter((i) => semua.get(i).status !== 'Lulus');
  return g.length ? { t: 'Gagal: ' + g.join(', '), warna: 'F8CBAD', tebal: true } : { t: 'Lulus', warna: 'E2EFDA', tebal: true };
}

const EP = [
  ['NIM saat mendaftar', 'Angka dan belum terdaftar', 'REG-01', 'Kosong; mengandung huruf; sudah terdaftar', 'REG-02..04'],
  ['Email', 'Berformat email', 'REG-01', 'Kosong; format salah', 'REG-12..13'],
  ['Foto KTM', 'Gambar PNG atau JPG', 'REG-01, REG-19', 'Tidak ada; GIF; bukan gambar', 'REG-18, REG-20..21'],
  ['NIM dan kata sandi saat login', 'Pasangan yang benar', 'LOG-01..02', 'Salah, tidak terdaftar, kosong, injeksi SQL', 'LOG-03..07'],
  ['Status akun saat login', 'Terverifikasi', 'LOG-01..02', 'Menunggu verifikasi, Ditolak, Suspend, Nonaktif', 'LOG-08..12'],
  ['Teks postingan', 'Terisi', 'POS-02', 'Kosong; hanya spasi', 'POS-01, POS-05'],
  ['Kategori postingan', 'Tanpa kategori, Kehilangan, Info Kampus', 'POS-07..09', 'Nilai di luar pilihan', 'POS-10'],
  ['Filter kategori feed', 'Semua, Kehilangan, Info Kampus', 'FED-02..04', 'Nilai tidak dikenal', 'FED-05'],
  ['Foto postingan', 'PNG atau JPG', 'POS-11..12', 'GIF; bukan gambar', 'POS-13..14'],
  ['Foto profil', 'PNG atau JPG', 'PRF-04..05', 'GIF; bukan gambar', 'PRF-06..07'],
  ['Sasaran balasan', 'Komentar atau balasan pada postingan yang sama', 'BLS-05..06', 'Komentar postingan lain; tidak ada', 'BLS-07..08'],
  ['Jenis reaksi', 'Salah satu dari 12 jenis', 'REA-03..04', 'Di luar pilihan; kosong', 'REA-05..06'],
  ['Alasan laporan', 'SARA, Hoaks, Spam, Pelecehan, Lainnya', 'LAP-01..05', 'Tidak dipilih; di luar pilihan', 'LAP-06..07'],
  ['Pelapor', 'Anggota lain yang belum pernah melapor', 'LAP-01', 'Pelapor ganda; pembuat sendiri; Admin', 'LAP-10..12'],
  ['Alasan takedown', 'Teks bermakna', 'TKD-03..04', 'Hanya spasi', 'TKD-06'],
  ['Pengamat konten yang di-takedown', 'Pembuat dan Admin melihat isinya', 'TKD-13, TKD-15, TKD-26', 'Anggota lain tidak melihat isinya', 'TKD-14, TKD-25'],
  ['Jumlah hari suspend', 'Bilangan bulat 1 sampai 365', 'SKS-12..13', 'Di luar rentang; bukan bilangan bulat', 'SKS-11, SKS-14..16'],
  ['Jenis sanksi langsung', 'Suspend, Nonaktif permanen', 'SKS-12, SKS-17', 'Di luar pilihan', 'SKS-18'],
  ['Peran untuk fitur Admin', 'Admin', 'VER-03, TKD-10, IDN-01', 'Anggota', 'VER-02, LAP-14, TKD-20, IDN-04, SKS-22'],
  ['Token CSRF', 'Token benar', 'POS-02', 'Tanpa token; token salah; lewat GET', 'KMN-01..03'],
  ['Konfigurasi SMTP', 'Terkonfigurasi dan terjangkau', 'SMT-02', 'Kosong; server tidak terjangkau', 'SMT-01, SMT-03'],
];
const BVA = [
  ['NIM saat mendaftar (angka)', '6 sampai 20 (aturan aplikasi)', '5, 6, 20, 21', 'REG-05..08'],
  ['NIM saat login dan reset kata sandi', 'Harus sama persis', 'NIM 20 angka ditambah 1 karakter', 'LOG-17, RST-11'],
  ['Nama lengkap', '1 sampai 100 (aturan aplikasi)', '0, 100, 101', 'REG-09..11'],
  ['Kata sandi saat mendaftar', '8 sampai 72', '7, 8, 72, 73', 'REG-14..17'],
  ['Kata sandi baru', 'Minimal 8', '7, 8', 'RST-06..07'],
  ['Ukuran foto KTM', 'Maksimal 2 MB', '2 MB; 2 MB + 1 byte', 'REG-22..23'],
  ['Ukuran foto postingan', 'Maksimal 2 MB', '2 MB; 2 MB + 1 byte; 9 MB; 11 MB', 'POS-15..18'],
  ['Ukuran foto profil', 'Maksimal 2 MB', '2 MB; 2 MB + 1 byte', 'PRF-08..09'],
  ['Teks postingan', '1 sampai 1.000', '0, 1, 1.000, 1.001', 'POS-01..04, POS-23..24'],
  ['Komentar', '1 sampai 500', '0, 1, 500, 501', 'KOM-03..06, KOM-10'],
  ['Balasan', '1 sampai 500', '0, 1, 500, 501', 'BLS-01..04'],
  ['Alasan penolakan verifikasi', '1 sampai 500', '0, 1, 500, 501', 'VER-04, VER-06..08'],
  ['Keterangan laporan', '0 sampai 500', '500, 501', 'LAP-08..09'],
  ['Alasan takedown postingan', '5 sampai 255', '0, 4, 5, 255, 256', 'TKD-01..05, TKD-07..09'],
  ['Alasan takedown komentar', '5 sampai 255', '4, 5, 255, 256', 'TKD-21..24'],
  ['Alasan poin pelanggaran', '1 sampai 500', '0, 1, 500, 501', 'SKS-07..10'],
  ['Poin pelanggaran dan sanksi', 'Tabel 1 SRS', 'Poin menjadi 1 sampai 6', 'SKS-01..06'],
  ['Hari suspend langsung', '1 sampai 365', '0, 1, 365, 366', 'SKS-11..14'],
  ['Percobaan login per NIM', '5 per 15 menit (aturan aplikasi)', 'Ke-5, ke-6', 'LOG-14..15'],
  ['Percobaan login per alamat IP', '20 per 15 menit (aturan aplikasi)', 'Ke-21', 'LOG-16'],
  ['Permintaan reset per NIM', '3 per 15 menit (aturan aplikasi)', 'Ke-4', 'RST-04'],
  ['Masa diam sesi', '30 menit', '1.790 detik, 1.810 detik', 'LOG-20..21'],
  ['Masa berlaku suspend dan sandi sementara', 'Berakhir pada waktunya', 'Baru saja terlewat', 'LOG-13, RST-10'],
  ['Muatan feed', '20 postingan', '20, 21', 'FED-08..09'],
  ['Balasan yang ditampilkan', '2 (BALASAN_TAMPIL)', '2, 3, 5', 'BLS-09..11, ANT-05'],
  ['Daftar notifikasi', 'Maksimal 50', '50, 51', 'NTF-09..10'],
  ['Lebar tampilan', 'Minimal 360 piksel', '360', 'ANT-09'],
];

// Cacat yang ditemukan pada pengujian pertama (commit e5b9ca5) beserta perbaikannya.
const temuan = [
  ['T-01', 'BB-REA-08', 'FR-59', 'Ringkasan reaksi tidak diurutkan dari jumlah terbanyak: 1 Suka dan 2 Tawa tampil sebagai Suka lalu Tawa.', 'Sedang', 'Ringkasan diurutkan berdasarkan jumlah secara menurun; bila sama, mengikuti urutan pemilih (src/views/bagian/reaksi.php).'],
  ['T-02', 'BB-SKS-15, BB-SKS-16', 'FR-32, NFR-04', 'Jumlah hari suspend "7abc" diterima sebagai 7 hari dan "3.9" sebagai 3 hari (hanya lewat permintaan yang dibuat sendiri oleh Admin).', 'Rendah', 'Hanya bilangan bulat yang diterima; nilai lain ditolak oleh validasi 1 sampai 365 (src/Controller/AdminController.php).'],
  ['T-03', 'BB-LOG-17, BB-RST-11', 'FR-06, FR-08', 'Login dengan NIM 21 karakter berhasil untuk akun ber-NIM 20 angka karena masukan dipotong. Pemotongan yang sama membuat permintaan reset memicu sandi sementara untuk akun tersebut.', 'Rendah', 'NIM tidak lagi dipotong pada login dan reset kata sandi (src/Controller/AuthController.php).'],
];
for (const t of temuan) for (const id of t[1].split(', ')) if (semua.get(id)?.status !== 'Lulus') throw new Error('Kasus temuan belum lulus: ' + id);
if (gagal.length) throw new Error('Masih ada kasus gagal, perbarui bagian temuan: ' + gagal.map((c) => c.id));

/** Matriks keterlacakan: kode kebutuhan -> ID test case. */
function matriks(awalan, banyak) {
  const baris = [];
  for (let i = 1; i <= banyak; i++) {
    const kode = `${awalan}-${String(i).padStart(2, '0')}`;
    const hitam = [...semua.values()].filter((c) => c.keb.split(/,\s*/).includes(kode)).map((c) => c.id.slice(3));
    const putih = Object.entries(wb.fungsi).filter(([, f]) => new RegExp(kode + '\\b').test(JSON.stringify(f.kebutuhan))).map(([k]) => k);
    baris.push([kode, hitam.join(', ') || '-', putih.join(', ') || '-']);
  }
  return baris;
}

const rekap = kelompok.map((g) => [g.kode, g.nama, String(g.kasus.length), String(g.kasus.filter((c) => c.status === 'Lulus').length), String(g.kasus.filter((c) => c.status === 'Gagal').length)]);
rekap.push([{ t: 'Total', tebal: true }, '', { t: String(total), tebal: true }, { t: String(lulus), tebal: true }, { t: String(gagal.length), tebal: true }]);
const persen = (100 * lulus / total).toFixed(1).replace('.', ',');

const isiBB = [
  ...sampul('Dokumen Test Case Black Box', 'Equivalence Partitioning dan Boundary Value Analysis'),
  h1('1. Pendahuluan'),
  p('Dokumen ini memuat rancangan dan hasil pengujian black box aplikasi web MenfessHub. Teknik yang dipakai adalah equivalence partitioning (EP), yaitu pembagian masukan ke dalam kelas valid dan tidak valid, serta boundary value analysis (BVA), yaitu pengujian pada dan di sekitar nilai batas. Hasil yang diharapkan diturunkan dari SRS MenfessHub versi 1.8. Beberapa batas yang belum tertulis di SRS ditandai sebagai "aturan aplikasi".'),
  h2('1.1 Lingkungan Pengujian'),
  tabel([3600, 11238], ['Komponen', 'Keterangan'], [
    ['Waktu pengujian', `${bb.waktu} (otomatis lewat HTTP); ${ant.waktu} (peramban)`],
    ['Versi aplikasi', `Commit ${bb.commit}`],
    ['Server', `PHP ${bb.php} (server bawaan) dan MySQL ${bb.mysql} pada komputer lokal`],
    ['Basis data', 'Basis data uji terpisah (menfesshub_uji) dengan akun contoh; basis data utama tidak disentuh'],
    ['Email', 'Tidak ada email sungguhan yang dikirim; isi email dibaca dari berkas tampungan atau server SMTP tiruan lokal'],
    ['Cara uji', `${bb.total} kasus dijalankan oleh skrip pengujian/blackbox.php terhadap aplikasi yang berjalan; ${ant.kelompok.kasus.length} kasus antarmuka (BB-ANT) diuji langsung di peramban: ${ant.alat}. ${ant.catatan}`],
  ], 18),
  h2('1.2 Kriteria Status'),
  p('Lulus: hasil aktual yang teramati dari respons, tampilan, atau isi basis data sesuai dengan hasil yang diharapkan. Gagal: hasil aktual berbeda dari hasil yang diharapkan. Hasil aktual ditulis apa adanya.'),
  h1('2. Rekapitulasi Hasil', { pageBreakBefore: true }),
  p(`Dari ${total} test case, ${lulus} Lulus dan ${gagal.length} Gagal (tingkat kelulusan ${persen}%).`),
  tabel([1100, 9138, 1500, 1500, 1600], ['Kode', 'Modul', 'Jumlah', 'Lulus', 'Gagal'], rekap, 17),
  h1('3. Temuan dan Perbaikan', { pageBreakBefore: true }),
  p('Pengujian pertama pada commit e5b9ca5 menjalankan 249 test case: 245 Lulus dan 4 Gagal (BB-REA-08, BB-SKS-15, BB-SKS-16, BB-LOG-17). Tiga cacat penyebabnya diperbaiki pada commit 2445957, lalu seluruh test case otomatis dijalankan ulang. Satu test case ditambahkan untuk reset kata sandi (BB-RST-11; gagal sebelum perbaikan) dan satu untuk pembaruan urutan reaksi di peramban (BB-ANT-11). Rekapitulasi dan tabel test case memuat hasil uji ulang.'),
  tabel([700, 1700, 1300, 4838, 900, 4300, 1100], ['No.', 'Test Case', 'Kebutuhan', 'Cacat yang Ditemukan', 'Dampak', 'Perbaikan', 'Uji Ulang'], temuan.map((t) => [...t, status('Lulus')]), 17),
  h2('3.1 Catatan Pengamatan (Bukan Kegagalan)'),
  butir('Unggahan 11 MB (BB-POS-18) ditolak dengan HTTP 419 berjudul "Formulir kedaluwarsa". Pesannya menyebut batas 2 MB, tetapi judulnya dapat membingungkan pengguna.'),
  butir('Aturan berikut diterapkan aplikasi tetapi belum tertulis di SRS: NIM 6 sampai 20 angka, kata sandi maksimal 72 karakter, nama maksimal 100 karakter, email maksimal 150 karakter, batas login 5 kali per NIM dan 20 kali per alamat IP dalam 15 menit, serta batas reset 3 kali per NIM.'),
  butir('Admin tidak memiliki aksi Laporkan. Hal ini sesuai dengan FR-24 yang aktornya hanya Anggota.'),
  h1('4. Rancangan Equivalence Partitioning', { pageBreakBefore: true }),
  tabel([2700, 3000, 1900, 3200, 2038, 2000], ['Masukan', 'Kelas Valid', 'Test Case (BB-)', 'Kelas Tidak Valid', 'Test Case (BB-)', 'Hasil'],
    EP.map((e) => [...e, hasilRujukan(e[2], e[4])]), 16),
  h1('5. Rancangan Boundary Value Analysis', { pageBreakBefore: true }),
  tabel([3300, 3300, 3400, 2700, 2138], ['Masukan', 'Batas', 'Nilai Uji', 'Test Case (BB-)', 'Hasil'],
    BVA.map((e) => [...e, hasilRujukan(e[3])]), 16),
  h1('6. Test Case dan Hasil Pengujian', { pageBreakBefore: true }),
];
const kolom = [1150, 1350, 2100, 2000, 2150, 2350, 2800, 938];
kelompok.forEach((g, i) => {
  isiBB.push(h2(`6.${i + 1} ${g.nama} (${g.kode})`));
  isiBB.push(tabel(kolom, ['ID', 'Kebutuhan Terkait', 'Skenario (Teknik)', 'Data Uji', 'Langkah', 'Hasil yang Diharapkan', 'Hasil Aktual', 'Status'],
    g.kasus.map((c) => [{ t: c.id, tebal: true }, c.kebLengkap, [c.skenario, `(${c.teknik})`], c.data, c.langkah, c.harapan, c.aktual, status(c.status)]), 15));
});
isiBB.push(
  h1('7. Matriks Keterlacakan Kebutuhan', { pageBreakBefore: true }),
  p('Tanda "-" berarti tidak ada test case yang merujuk kode tersebut secara langsung. Awalan BB- dihilangkan agar ringkas.'),
  h2('7.1 Kebutuhan Fungsional'),
  tabel([1200, 11138, 2500], ['Kode', 'Test Case Black Box', 'White Box'], matriks('FR', 68), 15),
  h2('7.2 Kebutuhan Non-Fungsional'),
  tabel([1200, 11138, 2500], ['Kode', 'Test Case Black Box', 'White Box'], matriks('NFR', 28), 15),
  h2('7.3 Aturan Bisnis'),
  tabel([1200, 11138, 2500], ['Kode', 'Test Case Black Box', 'White Box'], matriks('BR', 23), 15),
  h1('8. Bagian yang Belum Diuji'),
  butir('NFR-01 dan NFR-28 pada koneksi seluler 4G: pengujian dilakukan di komputer lokal, sehingga batas waktu pada jaringan 4G belum dibuktikan.'),
  butir('NFR-02 (200 pengguna bersamaan): uji beban belum dilakukan.'),
  butir('NFR-03 (pencadangan harian dan pemulihan) dan NFR-14 (ketersediaan 95% per bulan): memerlukan server produksi.'),
  butir('NFR-15 (dua versi terbaru Chrome, Firefox, Edge, dan Safari pada berbagai sistem operasi): hanya diuji pada peramban berbasis Chromium.'),
  butir('NFR-16 (keterawatan) dan NFR-17 (kebakuan bahasa): memerlukan tinjauan manual, bukan test case black box.'),
  butir('Pengalihan HTTPS dan header HSTS: server lokal berjalan pada HTTP.'),
  butir('BR-03, BR-04, dan BR-19 tidak dirujuk langsung; perilakunya diuji lewat kebutuhan fungsional yang terkait (FR-03, FR-15, FR-58).'),
);

// ───────────────────────── white box ─────────────────────────
const fungsi = Object.entries(wb.fungsi);
const wbGagal = wb.total - wb.lulus;
const isiWB = [
  ...sampul('Dokumen Test Case White Box', 'Basis Path Testing dan Cyclomatic Complexity'),
  h1('1. Pendahuluan'),
  p('Dokumen ini memuat pengujian white box terhadap fungsi kunci MenfessHub dengan teknik basis path. Untuk setiap fungsi disajikan kode sumber, tabel simpul, flow graph, perhitungan cyclomatic complexity, jalur independen, serta test case untuk setiap jalur.'),
  h2('1.1 Metode'),
  butir('Setiap kondisi tunggal (termasuk tiap bagian dari operator || dan &&) digambar sebagai satu simpul predikat berwarna kuning. Label Y berarti kondisi benar dan T berarti kondisi salah.'),
  butir('Cyclomatic complexity dihitung dengan V(G) = E - N + 2 dan diperiksa silang dengan V(G) = P + 1, dengan E jumlah sisi, N jumlah simpul, dan P jumlah simpul predikat.'),
  butir('Kemandirian jalur diperiksa dengan menghitung peringkat matriks jalur terhadap sisi.'),
  butir(`Setiap jalur dijalankan pada proses phpdbg tersendiri dengan basis data uji. Baris yang benar-benar dieksekusi dicocokkan dengan simpul pada jalur. Baris penanda adalah baris yang hanya dijalankan bila simpul tertentu dilewati. Status Lulus berarti hasil sesuai harapan dan eksekusi sesuai jalur.`),
  p(`Lingkungan: ${wb.waktu}, PHP ${wb.php}, commit ${wb.commit}.`),
  h1('2. Rekapitulasi Hasil'),
  tabel([900, 6338, 600, 600, 600, 800, 1500, 1100, 1200, 1200], ['Kode', 'Fungsi', 'N', 'E', 'P', 'V(G)', 'Jalur Diuji', 'Test Case', 'Lulus', 'Gagal'], [
    ...fungsi.map(([k, f]) => [k, f.judul, String(f.N), String(f.E), String(f.P), String(f.V), String(f.peringkat), String(f.kasus.length), String(f.kasus.filter((c) => c.status === 'Lulus').length), String(f.kasus.filter((c) => c.status !== 'Lulus').length)]),
    [{ t: 'Total', tebal: true }, '', '', '', '', '', '', { t: String(wb.total), tebal: true }, { t: String(wb.lulus), tebal: true }, { t: String(wbGagal), tebal: true }],
  ], 17),
  jeda(),
  p(`Dari ${wb.total} test case jalur, ${wb.lulus} Lulus dan ${wbGagal} Gagal. Seluruh fungsi memiliki V(G) tidak lebih dari 12. Menurut klasifikasi McCabe, nilai 1 sampai 10 tergolong sederhana dan 11 sampai 20 tergolong cukup kompleks; hanya WB-01 (validasi login) yang masuk golongan kedua.`),
  p('Pengujian white box memeriksa struktur enam fungsi ini. Cacat yang ditemukan pengujian black box tidak seluruhnya berada pada fungsi tersebut. Pemotongan NIM (temuan T-03 pada dokumen black box) berada pada WB-01, tetapi merupakan pemrosesan masukan tanpa percabangan sehingga tidak terungkap oleh pengujian jalur. Setelah perbaikan, seluruh jalur dijalankan ulang; flow graph dan nilai V(G) tidak berubah.'),
];

/** Penanda yang diperiksa dipilah menjadi yang harus tereksekusi (ada pada jalur) dan yang tidak. */
function uraiJejak(c) {
  const m = c.jejak.match(/^Sesuai \(penanda baris simpul ([\d, ]+)\)$/);
  if (!m) return c.jejak;
  const pada = c.jalur.split('-');
  const periksa = m[1].split(', ');
  const kena = periksa.filter((x) => pada.includes(x));
  const luput = periksa.filter((x) => !pada.includes(x));
  return ['Sesuai jalur.', `Penanda tereksekusi: ${kena.join(', ') || 'tidak ada'}.`, `Penanda tidak tereksekusi: ${luput.join(', ') || 'tidak ada'}.`];
}

function ukuranPng(f) {
  const b = fs.readFileSync(f);
  return { b, w: b.readUInt32BE(16), h: b.readUInt32BE(20) };
}

fungsi.forEach(([kode, f], i) => {
  const n = 3 + i;
  isiWB.push(h1(`${n}. ${kode}: ${f.judul}`, { pageBreakBefore: true }));
  isiWB.push(p(`Berkas: ${f.berkas}, baris ${f.dari} sampai ${f.sampai}. Kebutuhan terkait: ${[].concat(f.kebutuhan).join(', ')}.`));
  isiWB.push(h2(`${n}.1 Kode Sumber`));
  isiWB.push(...f.sumber.map((s) => new d.Paragraph({
    spacing: { after: 0, line: 200 },
    shading: { fill: 'F2F2F2', type: d.ShadingType.CLEAR, color: 'auto' },
    children: [teks(s ? `${String(s[0]).padStart(4)}  ${s[1]}` : '      ...', { font: 'Courier New', size: 14 })],
  })));

  isiWB.push(h2(`${n}.2 Flow Graph dan Daftar Simpul`, { pageBreakBefore: true }));
  const g = ukuranPng(path.join(dir, 'hasil', `graf-${kode}.png`));
  const skala = Math.min(540 / g.h, 400 / g.w);
  const gambar = new d.Paragraph({ alignment: d.AlignmentType.CENTER, children: [new d.ImageRun({ type: 'png', data: g.b, transformation: { width: Math.round(g.w * skala), height: Math.round(g.h * skala) }, altText: { name: `Flow graph ${kode}`, title: `Flow graph ${kode}`, description: `Flow graph ${f.judul}` } })] });
  const pred = new Set();
  const keluar = {};
  for (const s of f.sisi) keluar[s[0]] = (keluar[s[0]] || 0) + 1;
  Object.entries(keluar).forEach(([k, v]) => v === 2 && pred.add(k));
  const simpul = tabel([700, 5700, 1400], ['Simpul', 'Keterangan', 'Baris'],
    Object.entries(f.simpul).map(([no, s]) => [{ t: no, tengah: true, warna: pred.has(no) ? 'FFE699' : undefined }, s[2], String(s[3])]), 15);
  const kosong = { top: nihil, bottom: nihil, left: nihil, right: nihil };
  isiWB.push(new d.Table({
    width: { size: LEBAR, type: d.WidthType.DXA },
    columnWidths: [6738, 8100],
    borders: { ...kosong, insideHorizontal: nihil, insideVertical: nihil },
    rows: [new d.TableRow({ children: [
      new d.TableCell({ width: { size: 6738, type: d.WidthType.DXA }, borders: kosong, children: [gambar] }),
      new d.TableCell({ width: { size: 8100, type: d.WidthType.DXA }, borders: kosong, margins: { left: 200 }, children: [simpul, new d.Paragraph('')] }),
    ] })],
  }));

  isiWB.push(h2(`${n}.3 Cyclomatic Complexity`, { pageBreakBefore: true }));
  isiWB.push(p(`Sisi (E = ${f.E}): ${f.sisi.map((s) => `${s[0]}→${s[1]}${s[2] ? ' (' + s[2] + ')' : ''}`).join(', ')}.`));
  isiWB.push(tabel([4000, 7000], ['Ukuran', 'Nilai'], [
    ['Jumlah simpul (N)', String(f.N)],
    ['Jumlah sisi (E)', String(f.E)],
    ['Jumlah simpul predikat (P)', `${f.P} (simpul ${[...pred].join(', ')})`],
    ['V(G) = E - N + 2', `${f.E} - ${f.N} + 2 = ${f.V}`],
    ['V(G) = P + 1', `${f.P} + 1 = ${f.P + 1}`],
    ['Jalur independen yang dapat dieksekusi', `${f.peringkat} (peringkat matriks jalur)`],
  ], 17));
  if (f.catatan) isiWB.push(jeda(), p('Catatan: ' + f.catatan));
  isiWB.push(h2(`${n}.4 Jalur Independen`));
  isiWB.push(tabel([1300, 8000, 5538], ['Jalur', 'Urutan Simpul', 'Skenario'],
    f.kasus.map((c, j) => [`Jalur ${j + 1}`, c.jalur.split('-').join(' → '), c.skenario]), 16));
  isiWB.push(h2(`${n}.5 Test Case`));
  const nama = (f.judul.match(/\(([^ )]+)/) || [])[1] || f.judul;
  isiWB.push(tabel([950, 1450, 1900, 1950, 1900, 1950, 2000, 1850, 888],
    ['ID', 'Kebutuhan Terkait', 'Skenario', 'Data Uji', 'Langkah', 'Hasil yang Diharapkan', 'Hasil Aktual', 'Jejak Eksekusi', 'Status'],
    f.kasus.map((c, j) => [{ t: c.id, tebal: true }, [].concat(f.kebutuhan).join('; ').split('; '), `${c.skenario} (jalur ${j + 1})`, c.data,
      c.jejak.startsWith('Diverifikasi lewat HTTP')
        ? 'Kirim formulir buat postingan beserta foto lewat HTTP, lalu periksa data tersimpan.'
        : `Siapkan data uji, jalankan ${nama} pada phpdbg, periksa keluaran dan baris yang dieksekusi.`,
      c.harapan, c.aktual, uraiJejak(c), status(c.status)]), 14));
});

Promise.all([
  dokumen('Test Case Black Box MenfessHub', isiBB, 'Test-Case-Black-Box-MenfessHub.docx'),
  dokumen('Test Case White Box MenfessHub', isiWB, 'Test-Case-White-Box-MenfessHub.docx'),
]).then(() => console.log(`BB ${total} kasus: ${lulus} lulus, ${gagal.length} gagal. WB ${wb.total}: ${wb.lulus} lulus, ${wbGagal} gagal.`))
  .catch((e) => { console.error(e); process.exit(1); });
