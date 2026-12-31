<?php
require __DIR__ . '/../config.php';
$aksi = $_POST['aksi'] ?? ''; $galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') cek_csrf();
// pembuatan admin pertama hanya boleh dari komputer server sendiri
$baru = !$pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn()
    && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'])
    && in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1']);
$u = trim($_POST['username'] ?? ''); $pw = (string)($_POST['password'] ?? '');
if ($aksi === 'buat' && $baru) {
    if ($u !== '' && strlen($pw) >= 10) {
        $pdo->prepare('INSERT INTO admin (username,password) VALUES (?,?)')->execute([$u, password_hash($pw, PASSWORD_DEFAULT)]);
        header('Location: admin.php'); exit;
    }
    $galat = 'Isi nama pengguna dan kata sandi minimal 10 karakter.';
}
if ($aksi === 'login') {
    batasi('login', 5);
    $q = $pdo->prepare('SELECT * FROM admin WHERE username=?'); $q->execute([$u]); $a = $q->fetch();
    if ($a && password_verify($pw, $a['password'])) {
        session_regenerate_id(true); $_SESSION['admin'] = $a['id']; header('Location: admin.php' . (($_GET['hal'] ?? '') === 'database' ? '?hal=database' : '')); exit;
    }
    $galat = 'Nama pengguna atau kata sandi salah.';
}
if ($aksi === 'keluar') { session_destroy(); header('Location: admin.php'); exit; }
if (empty($_SESSION['admin'])) {
    atas($baru ? 'Buat admin' : 'Masuk admin');
    echo '<form method="post" class="kartu masuk">' . csrf() . '<img src="img/logo-mudik.png" alt=""><h1>' . ($baru ? 'Buat admin pertama' : 'Masuk admin') . '</h1>'
       . ($galat ? '<p class="pesan" role="alert">' . e($galat) . '</p>' : '')
       . '<label>Nama pengguna <input name="username" autocomplete="username" required></label>'
       . '<label>Kata sandi <input type="password" name="password" required></label>'
       . '<button class="penuh" name="aksi" value="' . ($baru ? 'buat">Buat akun' : 'login">Masuk') . '</button></form>';
    bawah(); exit;
}
if ($aksi === 'Disetujui' || $aksi === 'Ditolak') {
    $pdo->beginTransaction();
    $q = $pdo->prepare('SELECT * FROM peserta WHERE id=? FOR UPDATE'); $q->execute([(int)$_POST['id']]); $p = $q->fetch();
    if ($p && $p['status'] === 'Menunggu') {
        $pdo->prepare('UPDATE peserta SET status=? WHERE id=?')->execute([$aksi, $p['id']]);
        if ($aksi === 'Ditolak') {
            $pdo->prepare('DELETE FROM kursi WHERE peserta_id=?')->execute([$p['id']]);
            $pdo->prepare('UPDATE bus SET sisa=sisa+? WHERE id=?')->execute([$p['kursi'], $p['bus_id']]);
        }
        $pdo->prepare('INSERT INTO log_admin (admin_id,aksi) VALUES (?,?)')->execute([$_SESSION['admin'], "$aksi {$p['kode']}"]);
    }
    $pdo->commit(); header('Location: admin.php?hal=peserta'); exit;
}

$hal = $_GET['hal'] ?? 'ringkasan';
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=data-pemudik.csv');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Kode','Peran','Nama','NIK','HP','Alamat','Rute','Status','Kab/Kota Tujuan']);
    // satu baris per orang; NIK diberi awalan ' agar Excel tidak membulatkannya
    $rows = $pdo->query("SELECT p.kode, 'Pendaftar' peran, p.nama, p.nik, p.hp, p.alamat, b.tujuan, p.status, p.kab_tujuan FROM peserta p JOIN bus b ON b.id=p.bus_id
        UNION ALL SELECT p.kode, 'Anggota', a.nama, a.nik, p.hp, p.alamat, b.tujuan, p.status, p.kab_tujuan FROM anggota_keluarga a
        JOIN peserta p ON p.id=a.peserta_id JOIN bus b ON b.id=p.bus_id ORDER BY kode, peran DESC", PDO::FETCH_NUM);
    foreach ($rows as $r) {
        foreach ($r as $i => $v) if ($i === 3 || preg_match('/^[=+\-@\t\r]/', (string)$v)) $r[$i] = "'$v";
        fputcsv($out, $r);
    }
    exit;
}
function tabel($rows) {
    if (!$rows) { echo '<p class="kartu">Belum ada data.</p>'; return; }
    echo '<div class="tabel"><table><tr>';
    foreach (array_keys($rows[0]) as $k) echo '<th>' . e($k) . '</th>';
    echo '</tr>';
    foreach ($rows as $r) { echo '<tr>'; foreach ($r as $v) echo '<td>' . e($v) . '</td>'; echo '</tr>'; }
    echo '</table></div>';
}
dasbor_atas($hal === 'database' ? '' : ($hal === 'peserta' ? 'peserta' : 'statistik'));

if ($hal === 'database') {
    // daftar tetap: nama tabel tidak pernah diambil langsung dari URL
    $daftar = ['peserta','anggota_keluarga','bus','kursi','titik_jemput','dokumen','admin','log_admin','pengumuman','kehadiran'];
    $t = in_array($_GET['t'] ?? '', $daftar, true) ? $_GET['t'] : 'peserta';
    $h = max(1, (int)($_GET['h'] ?? 1));
    echo '<h1>Basis data</h1><div class="filter">';
    foreach ($daftar as $n) echo '<a class="tombol ' . ($n === $t ? '' : 'sekunder') . '" href="?hal=database&amp;t=' . $n . '">' . $n . ' (' . (int)$pdo->query("SELECT COUNT(*) FROM $n")->fetchColumn() . ')</a>';
    echo '</div>';
    $rows = $pdo->query("SELECT * FROM $t LIMIT 50 OFFSET " . (($h - 1) * 50))->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) {
        unset($r['password']);
        foreach (['nik','no_kk','no_rekening'] as $k) if (!empty($r[$k])) $r[$k] = str_repeat('*', strlen($r[$k]) - 4) . substr($r[$k], -4);
    }
    unset($r);
    tabel($rows);
    echo '<p>' . ($h > 1 ? "<a class=\"tombol sekunder\" href=\"?hal=database&amp;t=$t&amp;h=" . ($h - 1) . '">Sebelumnya</a> ' : '')
       . (count($rows) === 50 ? "<a class=\"tombol sekunder\" href=\"?hal=database&amp;t=$t&amp;h=" . ($h + 1) . '">Berikutnya</a>' : '') . '</p>';
} elseif ($hal === 'peserta') {
    $cari = trim($_GET['cari'] ?? ''); $st = $_GET['status'] ?? '';
    $q = $pdo->prepare("SELECT p.*, b.tujuan, (SELECT GROUP_CONCAT(nomor ORDER BY nomor) FROM kursi k WHERE k.peserta_id=p.id) no_kursi FROM peserta p JOIN bus b ON b.id=p.bus_id
        WHERE (p.nama LIKE ? OR p.kode LIKE ? OR p.nik LIKE ?) AND (?='' OR p.status=?) ORDER BY p.id DESC");
    $q->execute(["%$cari%", "%$cari%", "%$cari%", $st, $st]); $data = $q->fetchAll();
    echo '<h1>Data dan verifikasi pemudik</h1><form class="filter"><input type="hidden" name="hal" value="peserta"><input name="cari" value="' . e($cari) . '" placeholder="Cari NIK, nama, atau kode" aria-label="Cari"><select name="status" aria-label="Status"><option value="">Semua status</option>';
    foreach (['Menunggu','Disetujui','Ditolak','Batal'] as $o) echo '<option' . ($o === $st ? ' selected' : '') . ">$o</option>";
    echo '</select><button>Cari</button><button class="sekunder" name="csv" value="1">Unduh CSV</button></form>';
    echo '<div class="belah"><div class="tabel"><table><thead><tr><th>Kode tiket</th><th>Pemudik dan NIK</th><th>Tujuan</th><th>Status</th></tr></thead><tbody>';
    foreach ($data as $r) echo '<tr tabindex="0" data-r="' . e(json_encode(array_intersect_key($r, array_flip(['id','kode','nama','nik','no_rekening','tujuan','kab_tujuan','no_kursi','kursi','hp','status'])))) . '"><td class="mono">' . e($r['kode']) . '</td><td><b>' . e($r['nama']) . '</b><small class="mono">' . e($r['nik']) . '</small></td><td>' . e($r['tujuan']) . '<small>' . (int)$r['kursi'] . ' orang</small></td><td>' . lencana($r['status']) . '</td></tr>';
    if (!$data) echo '<tr><td colspan="4">Belum ada peserta yang cocok.</td></tr>';
    echo '</tbody></table></div>';
    if ($data) {
        echo '<aside class="kartu utama"><small>Inspeksi rekaman</small><h2 data-i="nama"></h2><dl>';
        foreach (['kode'=>'Kode tiket','status'=>'Status','nik'=>'NIK KTP','no_rekening'=>'Rekening BJB','hp'=>'Nomor HP','tujuan'=>'Rute bus','kab_tujuan'=>'Kab/kota tujuan','no_kursi'=>'Nomor kursi','kursi'=>'Jumlah rombongan'] as $k => $v) echo "<dt><small>$v</small></dt><dd class=\"mono\" data-i=\"$k\"></dd>";
        echo '</dl><p><a data-dok="KTP" target="_blank" class="tombol sekunder">Foto KTP</a> <a data-dok="BJB" target="_blank" class="tombol sekunder">Foto tabungan</a> <a data-dok="SKTM" target="_blank" class="tombol sekunder">SKTM</a></p>'
           . '<form method="post" id="putus">' . csrf() . '<input type="hidden" name="id"><button class="penuh" name="aksi" value="Disetujui">Setujui dan terbitkan QR</button><p></p><button class="penuh merah" name="aksi" value="Ditolak">Tolak</button></form></aside>';
    }
    echo '</div><script src="js/peserta.js?v=' . filemtime(__DIR__ . '/js/peserta.js') . '"></script>';
} else {
    $s = $pdo->query("SELECT COUNT(*) total, COALESCE(SUM(kursi),0) orang,
        COALESCE(SUM(IF(program='Balik Rantau 2027',0,kursi)),0) mudik, COALESCE(SUM(IF(program='Balik Rantau 2027',kursi,0)),0) balik,
        COALESCE(SUM(status='Menunggu'),0) tunggu, COALESCE(SUM(status='Disetujui'),0) setuju
        FROM peserta WHERE status IN ('Menunggu','Disetujui')")->fetch();
    echo '<ul class="fakta statistik">';
    foreach (['total' => 'Total Pendaftar', 'orang' => 'Total Peserta', 'mudik' => 'Mudik Gratis', 'balik' => 'Balik Rantau'] as $k => $v) echo '<li><b>' . (int)$s[$k] . "</b>$v</li>";
    echo '</ul><div class="kotak ajakan"><span>Kelola seluruh data pendaftaran, validasi dokumen, sponsor, dan manifes bus langsung di database. '
       . (int)$s['tunggu'] . ' menunggu verifikasi, ' . (int)$s['setuju'] . ' disetujui.</span><a class="tombol" href="admin.php?hal=database">Buka Database</a></div><h2>Aktivitas terakhir</h2>';
    tabel($pdo->query('SELECT l.waktu, a.username, l.aksi FROM log_admin l JOIN admin a ON a.id=l.admin_id ORDER BY l.id DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC));
}
dasbor_bawah();
