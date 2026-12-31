<?php
require __DIR__ . '/../config.php';
if (empty($_SESSION['admin'])) { header('Location: admin.php'); exit; }
$pesan = $_SESSION['pesan_bus'] ?? ''; unset($_SESSION['pesan_bus']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $tujuan = trim($_POST['tujuan'] ?? ''); $kap = (int)($_POST['kapasitas'] ?? 0);
    $tgl = ($_POST['tanggal'] ?? '') ?: null; $jam = ($_POST['jam'] ?? '') ?: null;
    $pesan = 'Tersimpan.';
    if ($aksi === 'hapus') {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM kursi WHERE bus_id=? AND peserta_id IS NULL')->execute([$id]);
            $pdo->prepare('DELETE FROM bus WHERE id=?')->execute([$id]);
            $pdo->commit(); $pesan = 'Bus dihapus.';
        } catch (PDOException $ex) { $pdo->rollBack(); $pesan = 'Bus ini sudah punya pendaftar, jadi tidak bisa dihapus.'; }
    } elseif ($tujuan === '' || mb_strlen($tujuan) > 80 || $kap < 1 || $kap > 100) {
        $pesan = 'Isi tujuan, dan kapasitas 1 sampai 100.';
    } elseif ($aksi === 'tambah') {
        $pdo->prepare('INSERT INTO bus (tujuan,kapasitas,sisa,tanggal_berangkat,jam_berangkat) VALUES (?,?,?,?,?)')->execute([$tujuan, $kap, $kap, $tgl, $jam]);
    } elseif ($aksi === 'ubah') {
        $pdo->beginTransaction();
        $q = $pdo->prepare('SELECT kapasitas, sisa FROM bus WHERE id=? FOR UPDATE'); $q->execute([$id]); $b = $q->fetch();
        $q = $pdo->prepare('SELECT COALESCE(MAX(nomor),0) FROM kursi WHERE bus_id=? AND peserta_id IS NOT NULL'); $q->execute([$id]);
        $minimal = $b ? max((int)$q->fetchColumn(), $b['kapasitas'] - $b['sisa']) : 0;
        if (!$b) $pesan = 'Bus tidak ditemukan.';
        elseif ($kap < $minimal) $pesan = "Kapasitas minimal $minimal karena kursinya sudah dipesan.";
        else $pdo->prepare('UPDATE bus SET tujuan=?, kapasitas=?, sisa=?, tanggal_berangkat=?, jam_berangkat=? WHERE id=?')
            ->execute([$tujuan, $kap, $b['sisa'] + $kap - $b['kapasitas'], $tgl, $jam, $id]);
        $pdo->commit();
    }
    $_SESSION['pesan_bus'] = $pesan; header('Location: bus.php'); exit;
}
function isianBus($b = []) {
    echo '<div class="dua"><label>Kota tujuan <input name="tujuan" maxlength="80" required value="' . e($b['tujuan'] ?? '') . '"></label>'
       . '<label>Kapasitas kursi <input type="number" name="kapasitas" min="1" max="100" required value="' . e($b['kapasitas'] ?? 50) . '"></label>'
       . '<label>Tanggal berangkat <input type="date" name="tanggal" value="' . e($b['tanggal_berangkat'] ?? '') . '"></label>'
       . '<label>Jam berangkat <input type="time" name="jam" value="' . e(substr((string)($b['jam_berangkat'] ?? ''), 0, 5)) . '"></label></div>';
}
dasbor_atas('bus');
if ($pesan) echo '<p class="pesan" role="status">' . e($pesan) . '</p>';
echo '<form method="post" class="kotak">' . csrf() . '<h2>Tambah bus</h2>'; isianBus();
echo '<button name="aksi" value="tambah">Tambah bus</button></form>';
foreach ($pdo->query('SELECT * FROM bus ORDER BY id') as $b) {
    echo '<form method="post" class="kotak">' . csrf() . '<input type="hidden" name="id" value="' . (int)$b['id'] . '">'
       . '<h2>' . e(nama_bus($b['id'])) . '</h2><p>Terisi ' . ($b['kapasitas'] - $b['sisa']) . ', sisa ' . (int)$b['sisa'] . '</p>';
    isianBus($b);
    echo '<button name="aksi" value="ubah">Simpan</button> <button class="merah" name="aksi" value="hapus" formnovalidate onclick="return confirm(\'Hapus bus ini?\')">Hapus</button></form>';
}
dasbor_bawah();
