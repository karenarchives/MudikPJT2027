const f = document.getElementById('daftar'), bag = f.querySelectorAll('fieldset'), terisi = JSON.parse(f.dataset.terisi);
let n = 0;
const jumlah = () => 1 + [...f.querySelectorAll('.agt')].filter(a => a.value.trim()).length;
const pilih = () => f.querySelectorAll('[name="kursi[]"]:checked');
function denahBaru() {
  const d = [];
  for (let i = 1; i <= bus.selectedOptions[0].dataset.n; i++) {
    const ada = (terisi[bus.value] || []).includes(i);
    d.push(`<label class="kursi"><input type="checkbox" name="kursi[]" value="${i}" ${ada ? 'disabled' : ''}><span>${i}</span></label>`);
  }
  denah.innerHTML = d.join(''); hitung();
}
function hitung() { info.textContent = `Pilih ${jumlah()} kursi. Terpilih ${pilih().length}.`; }
function tampil() {
  bag.forEach((el, i) => el.hidden = i !== n);
  [...tahap.children].forEach((li, i) => li.className = i === n ? 'kini' : i < n ? 'lewat' : '');
  maju.textContent = n === 0 ? 'Validasi dan lanjutkan' : 'Lanjutkan'; maju.hidden = n === 4; kirim.hidden = n !== 4; hitung();
  if (n === 4) ringkas.textContent = `${f.nama.value}, ${jumlah()} orang, ${f.kab_tujuan.value}, rute ${bus.selectedOptions[0].text.split(' (')[0]}, kursi ${[...pilih()].map(k => k.value).join(', ')}.`;
  scrollTo(0, 0);
}
mulai.onclick = () => { awal.hidden = true; f.hidden = false; tampil(); };
mundur.onclick = () => { if (n) { n--; tampil(); } else { awal.hidden = false; f.hidden = true; } };
maju.onclick = () => {
  if (![...bag[n].querySelectorAll('input,select')].every(el => el.reportValidity())) return;
  if (n === 0 && !namaSama(f.nama.value, pemilik.value)) return tolak();
  if (n === 3 && pilih().length !== jumlah()) { info.textContent = `Jumlah kursi harus ${jumlah()}.`; return; }
  n++; tampil();
};
f.onchange = e => {
  
  if (e.target.id === 'bus') denahBaru(); else hitung();
};
f.onkeydown = e => { if (e.key === 'Enter' && n < 4 && e.target.tagName === 'INPUT') { e.preventDefault(); maju.click(); } };
denahBaru();
const geser = document.querySelector('.geser'), wadah = document.querySelector('.titik-geser'), tenang = matchMedia('(prefers-reduced-motion: reduce)').matches;
let ke = 0;
const pindah = i => geser.scrollTo({ left: i * geser.clientWidth, behavior: tenang ? 'auto' : 'smooth' });
const titik = [...geser.children].map((x, i) => { const t = document.createElement('button'); t.type = 'button'; t.setAttribute('aria-label', 'Sponsor ' + (i + 1)); t.onclick = () => pindah(i); wadah.append(t); return t; });
const tandaiTitik = () => { ke = Math.round(geser.scrollLeft / (geser.clientWidth || 1)); titik.forEach((t, i) => t.setAttribute('aria-current', i === ke)); };
geser.addEventListener('scroll', tandaiTitik); tandaiTitik();
let jalan = true;
const jeda = document.createElement('button'); jeda.type = 'button'; jeda.className = 'sekunder tab'; jeda.textContent = 'Jeda';
wadah.after(jeda);
jeda.onclick = () => { jalan = !jalan; jeda.textContent = jalan ? 'Jeda' : 'Putar'; };
setInterval(() => { if (jalan && !awal.hidden && !document.hidden) pindah((ke + 1) % titik.length); }, 3000);
const lihat = new IntersectionObserver(l => l.forEach(x => { if (x.isIntersecting) { x.target.classList.add('tampak'); lihat.unobserve(x.target); } }));
if (!tenang) document.querySelectorAll('.grid > *, .fakta li').forEach(el => { el.classList.add('singkap'); lihat.observe(el); });
if (location.search.includes('mulai=1')) mulai.click();
f.addEventListener('input', () => {
  const v = k => f.elements[k].value.trim();
  gabung.value = [v('jalan'), v('rtrw') && 'RT/RW ' + v('rtrw'), v('kel'), v('kec'), v('kab')].filter(Boolean).join(', ');
});
// OCR berjalan di browser peserta; hasilnya hanya bantuan isi dan tetap harus diperiksa
let teksBjb = '';
const ringkasan = () => { for (const [id, k] of [['p-nama','nama'],['p-nik','nik'],['p-rek','no_rekening']]) document.getElementById(id).textContent = f.elements[k].value || '-'; };
f.addEventListener('input', ringkasan);
document.querySelectorAll('[data-pas]').forEach(t => t.onclick = () => {
  document.querySelectorAll('.pas').forEach((el, i) => el.hidden = i != t.dataset.pas);
  document.querySelectorAll('[data-pas]').forEach(x => x.classList.toggle('sekunder', x !== t));
});
// makin kecil nilainya makin buram; naikkan bila foto buram masih lolos
const BATAS_BURAM = 80;
async function ketajaman(file) {
  const gambar = await createImageBitmap(file);
  const l = 600, t = Math.round(gambar.height * l / gambar.width);
  const c = document.createElement('canvas'); c.width = l; c.height = t;
  const k = c.getContext('2d'); k.drawImage(gambar, 0, 0, l, t);
  const d = k.getImageData(0, 0, l, t).data, abu = new Float32Array(l * t);
  for (let i = 0; i < abu.length; i++) abu[i] = .299 * d[i*4] + .587 * d[i*4+1] + .114 * d[i*4+2];
  let jumlah = 0, kuadrat = 0, n = 0;
  for (let y = 1; y < t - 1; y++) for (let x = 1; x < l - 1; x++) {
    const i = y * l + x, v = abu[i-1] + abu[i+1] + abu[i-l] + abu[i+l] - 4 * abu[i];
    jumlah += v; kuadrat += v * v; n++;
  }
  return kuadrat / n - (jumlah / n) ** 2;
}
// perbesar, jadikan abu-abu, dan tegaskan kontras supaya tulisan kecil lebih terbaca
async function jelaskan(file, jenis, l = 1800) {
  const g = await createImageBitmap(file);
  const t = Math.round(g.height * l / g.width);
  const c = document.createElement('canvas'); c.width = l; c.height = t;
  const k = c.getContext('2d'); k.drawImage(g, 0, 0, l, t);
  const p = k.getImageData(0, 0, l, t), d = p.data, kanal = jenis === 'ktp' ? 2 : 1;
  for (let i = 0; i < d.length; i += 4) d[i] = d[i+1] = d[i+2] = d[i+kanal];
  k.putImageData(p, 0, 0);
  return c;
}
// huruf yang sering salah terbaca sebagai angka
const angka = s => s.replace(/[Oo]/g, '0').replace(/[Il|]/g, '1').replace(/\D/g, '');
function cariNomor(teks, panjang) {
  for (const baris of teks.split('\n'))
    for (const m of baris.match(/[\dOoIl|][\dOoIl| .\-]{8,}/g) || [])
      if (angka(m).length === panjang) return angka(m);
}
function bacaAlamat(teks) {
  const baris = teks.split('\n').map(x => x.trim()).filter(Boolean);
  const bersih = x => x?.replace(/^[\s:;=\-.>]+|[\s:;=\-.|]+$/g, '');
  const ambil = pola => bersih(teks.match(pola)?.[1]);
  // label sering salah baca, jadi urutan baris KTP dipakai: jenis kelamin, alamat, RT/RW
  const jk = baris.findIndex(x => /LAK|PEREMPUAN|kela/i.test(x));
  const alamat = jk < 0 ? '' : baris[jk + 1] || '';
  const rt = (jk < 0 ? '' : baris[jk + 2] || '').match(/(\d{3})\s*[\/|\\17]?\s*(\d{3})\s*$/) || teks.match(/(\d{3})\s*[\/|\\]\s*(\d{3})/);
  return {
    jalan: (ambil(/Alamat\s*[:;]?[ \t]*(.+)/i) || bersih(alamat.match(/\b((?:KP|JL|JLN|JALAN|GG|DUSUN|DSN|KOMP|PERUM|BLOK)\b.*)$/)?.[1]))?.slice(0, 90),
    rtrw: rt && rt[1] + '/' + rt[2],
    kel: ambil(/Ke[l1I]\s*\/?\s*De\w{1,3}\s*[:;]?[ \t]*(.+)/i),
    kec: ambil(/Keca\w+\s*[:;]?[ \t]*(.+)/i),
    kab: ambil(/\b((?:KOTA|KABUPATEN) [A-Z ]{3,})/),
  };
}
// buang tanda baca liar di awal/akhir dan sisa bingkai yang ikut terbaca
const rapi = x => x.toUpperCase().split(/\s[:;|=—–_]|[—–_|]{2,}/)[0]
  .replace(/[^A-Z0-9 .,'\/-]/g, '').replace(/^[^A-Z0-9]+|[^A-Z0-9.]+$/g, '').replace(/\s+/g, ' ');
// nilai yang paling sering muncul dari beberapa kali baca; kalau seri, yang terpendek
function suara(daftar) {
  const hitung = {};
  for (const v of daftar) if (v) hitung[v] = (hitung[v] || 0) + 1;
  return Object.keys(hitung).sort((a, b) => hitung[b] - hitung[a] || a.length - b.length)[0];
}
function gabungKtp(teks) {
  const semua = teks.map(t => ({ ...bacaAlamat(t), nama: [...t.matchAll(/Nama[ \t]*[:;>]?[ \t]*([A-Z][A-Z .']{2,})/g)].map(m => m[1])
    .find(x => !/^\W*(KP|JL|JLN|JALAN|GG|DUSUN|DSN|KOMP|PERUM|BLOK)\b/.test(x)) }));
  const hasil = {};
  for (const k of ['nama', 'jalan', 'rtrw', 'kel', 'kec', 'kab']) hasil[k] = suara(semua.map(x => x[k] && rapi(x[k])));
  // buang huruf tunggal sisa bingkai di akhir nama, dan jalan yang cuma potongan label
  hasil.nama = hasil.nama?.replace(/( [A-Z])+$/, '');
  if (hasil.jalan && (hasil.jalan.length < 4 || /^R[TW]/.test(hasil.jalan))) delete hasil.jalan;
  // tanggal lahir, bukan tanggal terbit: pemilik KTP minimal sekitar 17 tahun
  const batas = new Date().getFullYear() - 16;
  const tgl = suara(teks.flatMap(t => [...t.matchAll(/\b([0-3]\d)\s*-\s*([01]\d)\s*-\s*((?:19|20)\d\d)\b/g)]
    .filter(m => +m[3] <= batas).map(m => m.slice(1).join('-'))));
  const calon = teks.map(t => cariNomor(t, 16));
  // NIK digit 7-12 berisi tanggal lahir (perempuan: tanggal + 40), dipakai untuk mengecek
  const cocokTgl = n => tgl && n && (+n.slice(6, 8) % 40) === +tgl.slice(0, 2) && n.slice(8, 12) === tgl.slice(3, 5) + tgl.slice(8);
  hasil.nik = suara(calon.filter(cocokTgl)) || suara(calon);
  if (tgl) hasil.tanggal_lahir = tgl.split('-').reverse().join('-');
  hasil.perempuan = (hasil.nik && +hasil.nik.slice(6, 8) > 40) || teks.some(t => /PEREMPUAN/i.test(t));
  hasil.ragu = !!(hasil.nik && tgl && !cocokTgl(hasil.nik));
  // kalau keduanya bertentangan, lebih baik kosong daripada salah
  if (hasil.ragu) { delete hasil.nik; delete hasil.tanggal_lahir; }
  return hasil;
}
// nama pemilik tercetak tepat di bawah nomor rekening
function cariPemilik(teks) {
  const baris = teks.split('\n').map(x => x.trim()).filter(Boolean);
  const i = baris.findIndex(x => cariNomor(x.split(/[A-Za-z]{3}/)[0], 13));
  const nama = i < 0 ? '' : (baris[i + 1] || '').toUpperCase().split(/\d/)[0].replace(/[^A-Z .']/g, '').trim();
  return nama.length > 2 ? nama : '';
}
// kolom nama pemilik rekening (hanya untuk dicek, tidak disimpan)
const pemilik = document.createElement('input'), labelPemilik = document.createElement('label');
labelPemilik.append('Nama pemilik rekening (sesuai buku tabungan)', pemilik);
pemilik.name = 'nama_rekening'; pemilik.required = true; pemilik.maxLength = 100;
f.elements.no_rekening.closest('label').after(labelPemilik);
// tanda format NIK: 16 angka dengan tanggal dan bulan yang masuk akal
const tandaNik = document.createElement('small');
f.elements.nik.closest('label').after(tandaNik);
f.addEventListener('input', () => {
  const v = f.elements.nik.value, sah = /^\d{6}([04][1-9]|[1256]\d|[37][01])(0[1-9]|1[0-2])\d{6}$/.test(v);
  tandaNik.textContent = !v ? '' : sah ? '✓ Format NIK 16 digit benar (cocokkan angkanya dengan KTP)' : 'NIK belum sesuai format 16 digit';
});
const antrean = {}, otomatis = {};
async function baca(jenis, input) {
  const file = input.files[0], status = document.getElementById('s-' + jenis), nomor = antrean[jenis] = (antrean[jenis] || 0) + 1;
  const basi = () => nomor !== antrean[jenis];
  // hapus isian dari foto sebelumnya, ketikan peserta dibiarkan
  for (const k of jenis === 'ktp' ? ['nik', 'nama', 'jalan', 'rtrw', 'kel', 'kec', 'kab', 'tanggal_lahir'] : ['no_rekening'])
    if (otomatis[k] && f.elements[k].value === otomatis[k]) f.elements[k].value = '';
  if (jenis === 'bjb') { teksBjb = ''; pemilik.value = ''; }
  ringkasan();
  const gagal = pesan => { input.setCustomValidity(pesan); status.textContent = 'Gagal: ' + pesan; status.classList.add('buruk'); input.reportValidity(); };
  input.setCustomValidity(''); status.classList.remove('buruk');
  if (!file) { status.textContent = 'Belum diunggah'; return; }
  if (file.size > 10485760) return gagal('Ukuran foto maksimal 10 MB');
  input.setCustomValidity('Foto masih diperiksa, tunggu sebentar');
  status.textContent = 'Memeriksa ketajaman...';
  let nilai;
  try { nilai = await ketajaman(file); } catch { if (!basi()) gagal('File bukan foto yang bisa dibuka'); return; }
  if (basi()) return;
  if (nilai < BATAS_BURAM) return gagal('Foto buram, data tidak dibaca. Foto ulang');
  status.textContent = 'Sedang dibaca...';
  try {
    // KTP dibaca empat kali dengan ukuran berbeda, lalu hasilnya dibandingkan
    const cara = jenis === 'ktp' ? [[1200, '6'], [1600, '6'], [2200, '6'], [1800, '3']] : [[1800, '6'], [1200, '6'], [2400, '6'], [1800, '3']];
    const teks = [], yakin = [], w = await Tesseract.createWorker('ind');
    try {
      for (const [lebar, mode] of cara) {
        status.textContent = `Sedang dibaca ${teks.length + 1}/${cara.length}...`;
        await w.setParameters({ tessedit_pageseg_mode: mode });
        const { data } = await w.recognize(await jelaskan(file, jenis, lebar));
        teks.push(data.text); yakin.push(data.confidence);
        if (basi()) return;
      }
    } finally { await w.terminate(); }
    const isi = (k, v) => { if (v && !f.elements[k].value) f.elements[k].value = otomatis[k] = v; };
    let ragu = false;
    if (jenis === 'ktp') {
      const h = gabungKtp(teks);
      for (const k of ['nik', 'nama', 'jalan', 'rtrw', 'kel', 'kec', 'kab', 'tanggal_lahir']) isi(k, h[k]);
      if (h.nik || h.perempuan) f.elements.jenis_kelamin.value = h.perempuan ? 'P' : 'L';
      ragu = h.ragu;
    } else {
      teksBjb = teks.join('\n').toUpperCase();
      isi('no_rekening', suara(teks.map(t => cariNomor(t, 13))));
      pemilik.value = suara(teks.map(cariPemilik)) || '';
    }
    const ada = (jenis === 'ktp' ? ['nik', 'nama', 'jalan'] : ['no_rekening']).some(k => f.elements[k].value);
    status.textContent = ragu ? 'NIK dan tanggal lahir tidak terbaca pasti, isi manual' : ada ? `Terbaca (keyakinan OCR ${Math.round(Math.max(...yakin))}%), cocokkan dengan aslinya` : 'Belum terbaca, silakan isi manual';
  } catch {
    if (basi()) return;
    status.textContent = 'OCR tidak tersedia, isi manual';
  }
  input.setCustomValidity('');
  f.dispatchEvent(new Event('input'));
  const nama = f.nama.value.trim().toUpperCase();
}
// pratinjau foto supaya peserta tahu gambar yang dipilih sudah benar
for (const j of ['ktp', 'bjb']) f.elements[j].addEventListener('change', e => {
  const kotak = e.target.closest('.unggah');
  let img = kotak.querySelector('.pratinjau');
  if (!img) { img = new Image(); img.className = 'pratinjau'; img.alt = 'Pratinjau foto'; kotak.append(img); }
  if (img.src) URL.revokeObjectURL(img.src);
  img.hidden = !e.target.files[0];
  if (e.target.files[0]) img.src = URL.createObjectURL(e.target.files[0]);
});
for (const j of ['ktp', 'bjb']) f.elements[j].addEventListener('change', e => baca(j, e.target));

// sama = huruf-hurufnya sama; pada rekening "A QQ B" salah satu nama cukup
function namaSama(ktp, rekening) {
  const huruf = x => x.toUpperCase().replace(/[^A-Z]/g, '');
  return !!huruf(ktp) && rekening.toUpperCase().split(/\bQQ\b/).some(x => huruf(x) === huruf(ktp));
}
function tolak() {
  const d = document.createElement('dialog');
  d.style.cssText = 'max-width:min(480px,92vw);border:1px solid var(--garis);border-radius:16px;padding:24px;background:var(--panel);color:var(--teks)';
  d.innerHTML = '<h2>⚠ Pendaftaran ditolak</h2><p>Maaf, nama pemilik KTP tidak sama dengan nama pemilik rekening Bank BJB. Pendaftaran tidak dapat dilanjutkan.</p><p><small>Kalau ada salah baca, betulkan kolom nama sesuai dokumen asli.</small></p><form method="dialog"><button>Mengerti</button></form>';
  d.addEventListener('close', () => d.remove());
  document.body.append(d); d.showModal();
}