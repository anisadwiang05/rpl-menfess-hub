'use strict';
// Peningkatan tampilan. Semua validasi dan hak akses tetap diperiksa di server.
const buka = (d) => { if (d && !d.open) d.showModal(); };
document.querySelectorAll('dialog[data-terbuka]').forEach(buka);

document.addEventListener('click', (ev) => {
  const t = ev.target.closest('[data-buka]');
  if (t) { t.closest('details')?.removeAttribute('open'); buka(document.getElementById(t.dataset.buka)); }
  if (ev.target.closest('[data-tutup]')) ev.target.closest('dialog').close();
  const intip = ev.target.closest('[data-intip]');
  if (intip) { ev.preventDefault(); const i = intip.parentElement.querySelector('input'); i.type = i.type === 'password' ? 'text' : 'password'; }
  const kembali = ev.target.closest('[data-kembali]');
  if (kembali && document.referrer.startsWith(location.origin) && history.length > 1) { ev.preventDefault(); history.back(); }
  document.querySelectorAll('details.menu[open], details.pilih-reaksi[open]').forEach((m) => { if (!m.contains(ev.target)) m.open = false; });
});

document.addEventListener('input', (ev) => {
  if (ev.target.matches('[data-hitung]')) ev.target.parentElement.querySelector('.hitung span').textContent = ev.target.value.length;
});

document.addEventListener('change', (ev) => {
  const el = ev.target;
  // Kategori opsional: paling banyak satu terpilih, boleh tidak sama sekali.
  if (el.matches('[data-tunggal]') && el.checked) el.closest('.pil').querySelectorAll('input').forEach((i) => { i.checked = i === el; });
  if (el.matches('[data-berkas]') && el.files[0]) {
    const label = el.closest('.zona').querySelector('[data-nama-berkas]');
    if (el.files[0].size > 2 * 1024 * 1024) { el.value = ''; label.textContent = 'Ukuran melebihi 2 MB, pilih foto lain'; return; }
    label.textContent = el.files[0].name;
  }
});

// Reaksi diperbarui di tempat agar posisi gulir feed tidak hilang. Tanpa JavaScript, formulir dikirim biasa.
async function kirimReaksi(form, tombol) {
  const data = new URLSearchParams(new FormData(form));
  data.set('jenis', tombol.value);
  data.set('parsial', '1');
  try {
    const r = await fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin', redirect: 'error' });
    if (!r.ok) throw new Error(String(r.status));
    const baru = new DOMParser().parseFromString(await r.text(), 'text/html').querySelector('form[data-reaksi]');
    form.replaceWith(baru);
  } catch {
    // Sesi berakhir atau postingan sudah tidak tersedia: muat ulang agar keadaan terbaru terlihat.
    location.reload();
  }
}

// Cegah kirim ganda
document.addEventListener('submit', (ev) => {
  if (ev.target.dataset.terkirim) { ev.preventDefault(); return; }
  ev.target.dataset.terkirim = '1';
  if (ev.target.matches('[data-reaksi]') && ev.submitter) { ev.preventDefault(); kirimReaksi(ev.target, ev.submitter); }
});
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-terkirim]').forEach((f) => delete f.dataset.terkirim));

const toast = document.querySelector('.toast');
if (toast) setTimeout(() => toast.classList.add('hilang'), 6000);

// Muat feed bertahap saat digulir (NFR-01)
const feed = document.getElementById('feed');
if (feed && 'IntersectionObserver' in window) {
  const pengamat = new IntersectionObserver((entri) => entri.forEach((x) => { if (x.isIntersecting) muat(x.target); }), { rootMargin: '300px' });
  const amati = () => { const m = feed.querySelector('[data-muat]'); if (m) pengamat.observe(m); };
  async function muat(penanda) {
    pengamat.unobserve(penanda);
    try {
      const url = penanda.dataset.muat + '&parsial=1';
      const r = await fetch(url, { credentials: 'same-origin', redirect: 'error' });
      if (!r.ok) throw new Error(String(r.status));
      const dok = new DOMParser().parseFromString(await r.text(), 'text/html');
      penanda.replaceWith(...dok.body.childNodes);
      amati();
    } catch {
      penanda.textContent = '';
      const p = document.createElement('p'); p.textContent = 'Gagal memuat postingan. Periksa koneksi Anda lalu coba lagi.';
      const b = document.createElement('button'); b.type = 'button'; b.className = 'tombol garis'; b.textContent = 'Muat ulang';
      b.addEventListener('click', () => muat(penanda));
      penanda.append(p, b);
    }
  }
  amati();
}
