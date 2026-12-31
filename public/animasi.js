// Angka statistik menghitung naik saat halaman dibuka
if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
  document.querySelectorAll('.fakta b, .tiga b').forEach(el => {
    const teks = el.textContent.trim();
    if (!/^\d+$/.test(teks) || +teks === 0) return;
    const mulaiWaktu = performance.now();
    const langkah = kini => {
      const p = Math.min(1, (kini - mulaiWaktu) / 1200);
      el.textContent = Math.round(+teks * (1 - (1 - p) ** 3));
      if (p < 1) requestAnimationFrame(langkah);
    };
    requestAnimationFrame(langkah);
  });
}
