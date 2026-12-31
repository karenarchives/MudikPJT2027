<?php
require __DIR__ . '/../config.php';
atas('Cek tiket');
echo '<h1>Cek tiket</h1>';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf(); batasi('cek', 15);
    $q = $pdo->prepare('SELECT p.*, b.tujuan, t.nama titik, t.jam_kumpul FROM peserta p JOIN bus b ON b.id=p.bus_id JOIN titik_jemput t ON t.id=p.titik_id WHERE p.kode=? AND p.hp=?');
    $q->execute([strtoupper(trim($_POST['kode'] ?? '')), trim($_POST['hp'] ?? '')]);
    if ($d = $q->fetch()) {
        echo '<div class="kartu tiket"><p class="kode">' . e($d['kode']) . '</p>' . lencana($d['status'])
           . '<h2>Bandung ke ' . e($d['tujuan']) . '</h2>' . ($d['kab_tujuan'] !== '' ? '<p>Tujuan: ' . e($d['kab_tujuan']) . '</p>' : '') . '<p>' . e($d['nama']) . ($d['anggota'] ? ', ' . e($d['anggota']) : '') . '</p><p>' . (int)$d['kursi'] . ' kursi</p><p>Kumpul di ' . e($d['titik']) . ', pukul ' . e(substr($d['jam_kumpul'], 0, 5)) . '</p>';
        $k = $pdo->prepare('SELECT nomor FROM kursi WHERE peserta_id=? ORDER BY nomor'); $k->execute([$d['id']]);
        echo '<p>Nomor kursi: ' . e(implode(', ', $k->fetchAll(PDO::FETCH_COLUMN))) . '</p>';
        if ($d['status'] === 'Disetujui') echo '<div class="qr" id="qr" data-kode="' . e($d['kode']) . '"></div><script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script>new QRCode(qr, {text: qr.dataset.kode, width: 160, height: 160})</script>';
        if ($d['status'] === 'Disetujui') echo '<button onclick="print()">Cetak tiket</button>';
        if ($d['status'] === 'Disetujui') echo ' <a class="tombol sekunder" target="_blank" rel="noopener" href="https://wa.me/?text=' . rawurlencode("E-tiket PJT Smart Mudik 2027\nKode: {$d['kode']}\nNama: {$d['nama']}\nTujuan: {$d['tujuan']}") . '">Bagikan ke WhatsApp</a>';
        echo '</div>';
    } else echo '<p class="pesan">Tiket tidak ditemukan. Periksa kode dan nomor HP.</p>';
}
echo '<form method="post" class="kartu">' . csrf() . '<label>Kode tiket <input name="kode" maxlength="10" required></label>'
   . '<label>Nomor HP <input name="hp" type="tel" required></label><button>Cek tiket</button></form>';
bawah();
