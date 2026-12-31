const diam = matchMedia('(prefers-reduced-motion: reduce)').matches;
// seret dan lepas foto ke kotak unggah
document.querySelectorAll('.unggah').forEach(kotak => {
  const input = kotak.querySelector('input[type=file]');
  if (!input) return;
  ['dragover', 'dragleave', 'drop'].forEach(n => kotak.addEventListener(n, e => {
    e.preventDefault();
    kotak.classList.toggle('seret', n === 'dragover');
    const file = n === 'drop' && e.dataTransfer.files[0];
    if (!file || !input.accept.split(',').includes(file.type)) return;
    const t = new DataTransfer(); t.items.add(file); input.files = t.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }));
});
// indikator berputar selama OCR bekerja
document.querySelectorAll('.status').forEach(s => new MutationObserver(() =>
  s.classList.toggle('sibuk', /Memeriksa|Sedang/.test(s.textContent))
).observe(s, { childList: true }));
// konfeti saat pendaftaran terkirim
if (!diam && document.querySelector('.tengah > .kode')) for (let i = 0; i < 60; i++) {
  const k = document.createElement('i'); k.className = 'konfeti';
  k.style.cssText = `left:${Math.random() * 100}vw;background:hsl(${Math.random() * 360} 85% 60%);animation-delay:${Math.random()}s`;
  document.body.append(k); setTimeout(() => k.remove(), 4000);
}
