<?php
require __DIR__ . '/../config.php';
if (empty($_SESSION['admin'])) { header('Location: admin.php'); exit; }
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'hadir') {
        $q = $pdo->prepare("SELECT id, nama, kursi FROM peserta WHERE kode=? AND status='Disetujui'");
        $q->execute([strtoupper(trim($_POST['kode'] ?? ''))]);
        if ($p = $q->fetch()) {
            $i = $pdo->prepare('INSERT IGNORE INTO kehadiran VALUES (?,NOW(),?)');
            $i->execute([$p['id'], $_SESSION['admin']]);
            $pesan = $i->rowCount() ? "Hadir: {$p['nama']} ({$p['kursi']} orang)." : "{$p['nama']} sudah diabsen sebelumnya.";
        } else $pesan = 'Kode tidak ditemukan atau belum disetujui.';
    } elseif ($aksi === 'umumkan') {
        $j = trim($_POST['judul'] ?? ''); $isi = trim($_POST['isi'] ?? '');
        if ($j !== '' && $isi !== '') {
            $pdo->prepare('INSERT INTO pengumuman (judul,isi) VALUES (?,?)')->execute([mb_substr($j, 0, 150), $isi]);
            $pesan = 'Pengumuman tayang di Beranda.';
        }
    } elseif ($aksi === 'hapus') {
        $pdo->prepare('DELETE FROM pengumuman WHERE id=?')->execute([(int)($_POST['id'] ?? 0)]);
        $pesan = 'Pengumuman dihapus.';
    }
}
dasbor_atas('petugas');
if ($pesan) echo '<p class="pesan" role="status">' . e($pesan) . '</p>';
echo '<form method="post" class="kotak">' . csrf() . '<h2>Absensi keberangkatan</h2><label>Kode tiket <input name="kode" maxlength="10" required autofocus></label><button name="aksi" value="hadir">Tandai hadir</button></form>';
echo '<div class="tabel"><table><tr><th>Waktu</th><th>Kode</th><th>Nama</th></tr>';
foreach ($pdo->query('SELECT h.waktu, p.kode, p.nama FROM kehadiran h JOIN peserta p ON p.id=h.peserta_id ORDER BY h.waktu DESC') as $r)
    echo '<tr><td>' . e($r['waktu']) . '</td><td class="mono">' . e($r['kode']) . '</td><td>' . e($r['nama']) . '</td></tr>';
echo '</table></div><form method="post" class="kotak">' . csrf() . '<h2>Buat pengumuman</h2><label>Judul <input name="judul" maxlength="150" required></label><label>Isi <textarea name="isi" rows="3" required></textarea></label><button name="aksi" value="umumkan">Tayangkan</button></form>';
foreach ($pdo->query('SELECT id, judul FROM pengumuman ORDER BY id DESC') as $u)
    echo '<form method="post" class="kotak baris">' . csrf() . '<b>' . e($u['judul']) . '</b><input type="hidden" name="id" value="' . (int)$u['id'] . '"><button class="merah" name="aksi" value="hapus">Hapus</button></form>';
dasbor_bawah();
