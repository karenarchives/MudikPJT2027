<?php
require __DIR__ . '/../config.php';
if (empty($_SESSION['admin'])) { header('Location: admin.php'); exit; }
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($aksi === 'tambah') {
        $nama = trim($_POST['nama'] ?? ''); $ket = trim($_POST['keterangan'] ?? '');
        $gambar = trim($_POST['gambar'] ?? ''); $url = trim($_POST['url'] ?? '');
        $f = $_FILES['logo'] ?? null; $adaFile = $f && $f['error'] !== UPLOAD_ERR_NO_FILE;
        $ext = $adaFile && $f['error'] === UPLOAD_ERR_OK && $f['size'] <= 2097152 ? (['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'][mime_content_type($f['tmp_name'])] ?? null) : null;
        $latar = ($_POST['mode'] ?? '') === 'warna' && preg_match('/^#[0-9a-f]{6}$/i', $_POST['warna'] ?? '') ? $_POST['warna'] : '';
        $sah = fn($u) => $u === '' || (strlen($u) <= 500 && preg_match('~^https?://[^\s"<>]+$~i', $u));
        if ($nama === '' || mb_strlen($nama) > 80 || $ket === '' || mb_strlen($ket) > 150) $pesan = 'Isi nama sponsor dan keterangan.';
        elseif (!$sah($gambar) || !$sah($url)) $pesan = 'URL harus diawali http:// atau https://.';
        elseif ($adaFile && !$ext) $pesan = 'Flyer harus PNG, JPG, atau WebP, maksimal 2 MB.';
        else {
            $file = $gambar;
            if ($adaFile) {
                $file = 'img/sponsor/' . bin2hex(random_bytes(12)) . ".$ext";
                if (!is_dir(__DIR__ . '/img/sponsor')) mkdir(__DIR__ . '/img/sponsor', 0755, true);
                if (!move_uploaded_file($f['tmp_name'], __DIR__ . "/$file")) $file = null;
            }
            if ($file !== null) {
                $pdo->prepare('INSERT INTO sponsor (nama,keterangan,url,file,latar) VALUES (?,?,?,?,?)')->execute([$nama, $ket, $url, $file, $latar]);
                header('Location: kelola.php'); exit;
            }
            $pesan = 'File gagal disimpan.';
        }
    } elseif ($aksi === 'ubah_aktif') {
        $pdo->prepare('UPDATE sponsor SET aktif=1-aktif WHERE id=?')->execute([$id]);
        header('Location: kelola.php'); exit;
    } elseif ($aksi === 'hapus_sponsor') {
        $q = $pdo->prepare('SELECT file FROM sponsor WHERE id=?'); $q->execute([$id]); $file = (string)$q->fetchColumn();
        $pdo->prepare('DELETE FROM sponsor WHERE id=?')->execute([$id]);
        if (str_starts_with($file, 'img/sponsor/') && is_file(__DIR__ . "/$file")) unlink(__DIR__ . "/$file");
        header('Location: kelola.php'); exit;
    } elseif ($aksi === 'admin') {
        $u = trim($_POST['username'] ?? ''); $p = (string)($_POST['password'] ?? '');
        if ($u === '' || mb_strlen($u) > 50 || strlen($p) < 10) $pesan = 'Isi nama pengguna dan kata sandi minimal 10 karakter.';
        else try {
            $pdo->prepare('INSERT INTO admin (username,password) VALUES (?,?)')->execute([$u, password_hash($p, PASSWORD_DEFAULT)]);
            $pesan = 'Akun admin dibuat.';
        } catch (PDOException $e) { $pesan = 'Nama pengguna sudah dipakai.'; }
    } elseif ($aksi === 'hapus_admin' && $id !== (int)$_SESSION['admin']) {
        try { $pdo->prepare('DELETE FROM admin WHERE id=?')->execute([$id]); $pesan = 'Akun dihapus.'; }
        catch (PDOException $e) { $pesan = 'Akun ini punya riwayat verifikasi, jadi tidak bisa dihapus.'; }
    }
}
function hapus($aksi, $id) { return '<form method="post" onsubmit="return confirm(\'Hapus?\')">' . csrf() . '<input type="hidden" name="id" value="' . (int)$id . '"><button class="merah" name="aksi" value="' . $aksi . '">Hapus</button></form>'; }
$hal = ($_GET['hal'] ?? '') === 'admin' || in_array($_POST['aksi'] ?? '', ['admin', 'hapus_admin'], true) ? 'admin' : 'sponsor';
dasbor_atas($hal);
if ($pesan) echo '<p class="pesan" role="status">' . e($pesan) . '</p>';
if ($hal === 'admin') {
    echo '<h2>Akun admin</h2>';
    foreach ($pdo->query('SELECT id, username FROM admin ORDER BY id') as $a) echo '<div class="kotak baris"><b>' . e($a['username']) . '</b>' . ($a['id'] == $_SESSION['admin'] ? '<span>Anda</span>' : hapus('hapus_admin', $a['id'])) . '</div>';
    echo '<form method="post" action="kelola.php?hal=admin" class="kotak">' . csrf() . '<label>Nama pengguna baru <input name="username" maxlength="50" required></label>'
       . '<label>Kata sandi (minimal 10 karakter) <input type="password" name="password" minlength="10" autocomplete="new-password" required></label><button name="aksi" value="admin">Tambah admin</button></form>';
    dasbor_bawah(); exit;
}
?>
<form method="post" enctype="multipart/form-data" class="kotak"><?= csrf() ?><h2><?= ikon('add_circle') ?> Tambah Banner Sponsor</h2>
  <div class="dua">
    <label>Nama Sponsor * <input name="nama" maxlength="80" placeholder="Contoh: BANK BJB SYARIAH" required></label>
    <label>Keterangan / Tagline * <input name="keterangan" maxlength="150" placeholder="Contoh: Layanan Keuangan Mudik Aman 2027" required></label>
    <label>URL Gambar Banner (opsional) <input type="url" name="gambar" maxlength="500" placeholder="https://... (kosongkan jika pakai gradasi)"></label>
    <label>URL Tujuan Sponsor (opsional) <input type="url" name="url" maxlength="500" placeholder="https://..."></label>
  </div>
  <label class="unggah">Upload Flyer Sponsor (opsional, JPG/PNG/WebP, maks. 2 MB) <input type="file" name="logo" id="logo" accept="image/png,image/jpeg,image/webp"></label>
  <details><summary>Atur latar gambar</summary>
    <label><input type="checkbox" id="hapuslatar"> Hapus latar gambar otomatis</label>
    <label>Kepekaan hapus latar <input type="range" id="peka" min="10" max="120" value="40"></label>
    <div class="paro"><label>Latar kartu <select name="mode" id="mode"><option value="">Transparan</option><option value="warna">Pakai warna</option></select></label>
    <label>Warna latar <input type="color" name="warna" id="warna" value="#ffffff"></label></div>
  </details>
  <figure class="contoh" id="kotak" hidden><img id="contoh" alt="Pratinjau flyer"></figure>
  <p class="kanan"><button name="aksi" value="tambah" id="simpan"><?= ikon('save') ?> Simpan Sponsor</button></p></form>
<h2>Daftar Banner Sponsor Aktif &amp; Tersimpan</h2>
<?php foreach ($pdo->query('SELECT * FROM sponsor ORDER BY id') as $s) {
    echo '<div class="kotak baris banner">' . ($s['file'] !== '' ? '<img class="logo-dok" style="background:' . e($s['latar']) . '" src="' . e($s['file']) . '" alt="">' : '')
       . '<div><b>' . e($s['nama']) . '</b> <span class="lencana ' . ($s['aktif'] ? 'Disetujui">Aktif' : 'Batal">Nonaktif') . '</span><small>' . e($s['keterangan']) . '</small></div>'
       . '<form method="post">' . csrf() . '<input type="hidden" name="id" value="' . (int)$s['id'] . '"><button class="sekunder" name="aksi" value="ubah_aktif">' . ($s['aktif'] ? 'Nonaktifkan' : 'Aktifkan') . '</button></form>'
       . hapus('hapus_sponsor', $s['id']) . '</div>';
} ?>
<script src="js/sponsor.js?v=<?= filemtime(__DIR__ . '/js/sponsor.js') ?>"></script>
<?php dasbor_bawah();
