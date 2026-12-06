# Pengujian MenfessHub

| Berkas | Isi |
| --- | --- |
| `Test-Case-Black-Box-MenfessHub.docx` | Test case black box (EP dan BVA) beserta hasilnya |
| `Test-Case-White-Box-MenfessHub.docx` | Test case white box (basis path, cyclomatic complexity) beserta flow graph |
| `hasil/` | Hasil mentah (JSON) dan gambar flow graph |

## Menjalankan ulang

Semua skrip memakai basis data uji `menfesshub_uji`; basis data aplikasi tidak disentuh. Port 8765 harus kosong.

```bash
php pengujian/blackbox.php
php pengujian/whitebox.php
python3 pengujian/gambar-graf.py
node pengujian/buat-dokumen.js
```

`whitebox.php` memerlukan `phpdbg`, `gambar-graf.py` memerlukan Pillow, dan `buat-dokumen.js` memerlukan paket npm `docx`.

Berkas `hasil/antarmuka.json` memuat hasil uji antarmuka yang dilakukan langsung di peramban, sehingga tidak dibuat ulang oleh skrip.
