let asli = null, urutan = 0;
function latarKartu() { kotak.style.background = mode.value ? warna.value : 'repeating-conic-gradient(#ccc 0 25%, #fff 0 50%) 0 / 20px 20px'; }
// hanya warna yang tersambung ke tepi gambar yang dihapus, warna di dalam logo tetap utuh
async function proses() {
  if (!asli) { kotak.hidden = true; simpan.disabled = false; return; }
  const nomor = ++urutan; simpan.disabled = true;
  let file = asli;
  if (hapuslatar.checked) {
    const g = await createImageBitmap(asli), s = Math.min(1, 800 / Math.max(g.width, g.height));
    const c = document.createElement('canvas'), w = c.width = Math.round(g.width * s), h = c.height = Math.round(g.height * s);
    const k = c.getContext('2d'); k.drawImage(g, 0, 0, w, h);
    const data = k.getImageData(0, 0, w, h), d = data.data, acuan = [d[0], d[1], d[2]], sudah = new Uint8Array(w * h), antre = [];
    for (let x = 0; x < w; x++) antre.push(x, (h - 1) * w + x);
    for (let y = 0; y < h; y++) antre.push(y * w, y * w + w - 1);
    while (antre.length) {
      const i = antre.pop(); if (sudah[i]) continue; sudah[i] = 1;
      if (Math.hypot(d[i*4] - acuan[0], d[i*4+1] - acuan[1], d[i*4+2] - acuan[2]) > +peka.value) continue;
      d[i*4+3] = 0;
      const x = i % w;
      if (x > 0) antre.push(i - 1); if (x < w - 1) antre.push(i + 1);
      if (i >= w) antre.push(i - w); if (i < w * (h - 1)) antre.push(i + w);
    }
    k.putImageData(data, 0, 0);
    file = new File([await new Promise(r => c.toBlob(r, 'image/png'))], 'logo.png', { type: 'image/png' });
  }
  if (nomor !== urutan) return;
  const t = new DataTransfer(); t.items.add(file); logo.files = t.files;
  kotak.hidden = !file; if (file) contoh.src = URL.createObjectURL(file); simpan.disabled = false;
}
logo.onchange = () => { asli = logo.files[0]; proses(); };
hapuslatar.onchange = peka.onchange = proses;
mode.onchange = warna.oninput = latarKartu; latarKartu();
