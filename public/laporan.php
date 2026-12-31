<?php
require __DIR__ . '/../config.php';
if (empty($_SESSION['admin'])) { header('Location: admin.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $alasan = mb_substr(trim($_POST['alasan'] ?? ''), 0, 200);
    $pdo->beginTransaction();
    $q = $pdo->prepare("SELECT * FROM peserta WHERE id=? AND status IN ('Menunggu','Disetujui') FOR UPDATE");
    $q->execute([(int)($_POST['id'] ?? 0)]);
    if ($alasan !== '' && ($p = $q->fetch())) {
        $k = $pdo->prepare('SELECT nomor FROM kursi WHERE peserta_id=? ORDER BY nomor'); $k->execute([$p['id']]);
        $pdo->prepare("UPDATE peserta SET status='Batal', alasan_batal=?, dibatalkan=NOW(), kursi_dilepas=? WHERE id=?")
            ->execute([$alasan, implode(', ', $k->fetchAll(PDO::FETCH_COLUMN)), $p['id']]);
        $pdo->prepare('DELETE FROM kursi WHERE peserta_id=?')->execute([$p['id']]);
        $pdo->prepare('UPDATE bus SET sisa=sisa+? WHERE id=?')->execute([$p['kursi'], $p['bus_id']]);
        $pdo->prepare('INSERT INTO log_admin (admin_id,aksi) VALUES (?,?)')->execute([$_SESSION['admin'], "Batal {$p['kode']}"]);
    }
    $pdo->commit(); header('Location: laporan.php?l=perbis#detail'); exit;
}
$l = $_GET['l'] ?? 'perbis'; if (!in_array($l, ['perbis', 'batal', 'kursi'], true)) $l = 'perbis';
function ambil($sql, $p = []) { global $pdo; $q = $pdo->prepare($sql); $q->execute($p); return $q->fetchAll(PDO::FETCH_ASSOC); }
function unduh($file, $kolom, $rows) {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=$file.csv");
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF"); fputcsv($out, $kolom);
    // awalan ' menjaga angka nol di depan nomor HP dan mencegah rumus Excel
    foreach ($rows as $r) fputcsv($out, array_map(fn($v) => preg_match('/^([=+@\t\r]|-.|0\d)/', (string)$v) ? "'$v" : $v, array_values($r)));
    exit;
}
function judul($judul, $ket, $alat = '') {
    echo '<div class="judul-laporan"><div><h2>' . $judul . '</h2><small>' . $ket . '</small></div><div class="filter">' . $alat
       . '<button type="button" onclick="print()">' . ikon('print') . ' Cetak PDF</button><a class="tombol sekunder" href="?' . e(http_build_query(array_merge($_GET, ['l' => $_GET['l'] ?? 'perbis', 'csv' => 1]))) . '">' . ikon('download') . ' Export CSV</a></div></div>';
}
$daftarBus = ambil('SELECT * FROM bus ORDER BY id');

if ($l === 'perbis') {
    $rows = [];
    foreach ($daftarBus as $b) $rows[] = ['bus' => nama_bus($b['id']), 'rute' => 'Bandung → ' . $b['tujuan'], 'kap' => (int)$b['kapasitas'],
        'isi' => $b['kapasitas'] - $b['sisa'], 'sisa' => (int)$b['sisa'], 'okupansi' => ($b['kapasitas'] ? round(($b['kapasitas'] - $b['sisa']) * 100 / $b['kapasitas']) : 0) . '%'];
    $kolom = ['Armada Bus', 'Rute', 'Kapasitas', 'Terisi', 'Tersedia', 'Okupansi'];
    if (isset($_GET['csv'])) unduh('laporan-perbis-pjt-2027', $kolom, $rows);
    dasbor_atas($l);
    judul('Rekapitulasi Laporan Perbis', 'Ringkasan okupansi kursi, peserta aktif, dan kursi kosong per armada bus.');
    echo '<div class="armada">';
    foreach ($rows as $r) echo '<div class="kotak"><div class="baris"><b>' . $r['bus'] . '</b><b class="emas">' . $r['okupansi'] . ' Terisi</b></div><p>' . e($r['rute']) . '</p><div class="baris angka"><span class="hijau">Terisi: <b>' . $r['isi'] . '</b></span><span class="biru">Kosong: <b>' . $r['sisa'] . '</b></span><span>Kapasitas: <b>' . $r['kap'] . '</b></span></div></div>';
    echo '</div><div class="tabel"><table><tr>';
    foreach ($kolom as $k) echo "<th>$k</th>";
    echo '</tr>';
    foreach ($rows as $r) { echo '<tr>'; foreach ($r as $v) echo '<td>' . e($v) . '</td>'; echo '</tr>'; }
    echo '</table></div>';

    // daftar peserta aktif, tempat admin membatalkan pendaftaran
    $aktif = ambil("SELECT p.id, p.kode, p.nama, p.program, p.status, b.id bus_id, (SELECT GROUP_CONCAT(nomor ORDER BY nomor) FROM kursi WHERE peserta_id=p.id) kursi
        FROM peserta p JOIN bus b ON b.id=p.bus_id WHERE p.status IN ('Menunggu','Disetujui') ORDER BY b.id, p.id");
    echo '<div class="aksi-batal" id="detail"><h2>Peserta aktif per bus</h2>';
    if (!$aktif) echo '<p class="kotak">Belum ada peserta.</p>';
    else {
        echo '<div class="tabel"><table><tr><th>Bus</th><th>No. Reg</th><th>Nama</th><th>Program</th><th>Kursi</th><th>Status</th><th>Pembatalan</th></tr>';
        foreach ($aktif as $r) echo '<tr><td>' . nama_bus($r['bus_id']) . '</td><td class="mono">' . e($r['kode']) . '</td><td>' . e($r['nama']) . '</td><td>' . e($r['program']) . '</td><td>' . e($r['kursi']) . '</td><td>' . lencana($r['status']) . '</td>'
            . '<td><form method="post" onsubmit="return confirm(\'Batalkan pendaftaran ini?\')">' . csrf() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><input name="alasan" placeholder="Alasan" aria-label="Alasan batal" maxlength="200" required> <button class="merah">Batalkan</button></form></td></tr>';
        echo '</table></div>';
    }
    echo '</div>';
} elseif ($l === 'batal') {
    $rows = ambil("SELECT p.kode, p.nama, b.tujuan, p.kursi_dilepas, p.alasan_batal, DATE_FORMAT(p.dibatalkan, '%d-%m-%Y') tanggal FROM peserta p JOIN bus b ON b.id=p.bus_id WHERE p.status='Batal' ORDER BY p.dibatalkan DESC");
    $kolom = ['No. Reg', 'Nama Peserta', 'Tujuan', 'Kursi Dilepas', 'Alasan Batal', 'Tanggal'];
    if (isset($_GET['csv'])) unduh('laporan-batal-pjt-2027', $kolom, $rows);
    dasbor_atas($l);
    judul('Laporan Pendaftaran Batal', 'Daftar pendaftar yang dibatalkan beserta alasan dan kursi yang dilepas.');
    echo '<div class="tabel"><table><tr>';
    foreach ($kolom as $k) echo "<th>$k</th>";
    echo '</tr>';
    foreach ($rows as $r) { echo '<tr>'; foreach ($r as $v) echo '<td>' . e($v) . '</td>'; echo '</tr>'; }
    if (!$rows) echo '<tr><td colspan="6">Belum ada pembatalan.</td></tr>';
    echo '</table></div>';
} else {
    $b = null;
    foreach ($daftarBus as $x) if (!$b || (int)$x['id'] === (int)($_GET['bus'] ?? 0)) $b = $x;
    $st = in_array($_GET['status'] ?? '', ['Terisi', 'Kosong'], true) ? $_GET['status'] : '';
    $isi = []; $grup = [];
    if ($b) {
        foreach (ambil('SELECT k.nomor, p.id, p.kode, p.nama, p.hp FROM kursi k LEFT JOIN peserta p ON p.id=k.peserta_id WHERE k.bus_id=? ORDER BY p.id, k.nomor', [$b['id']]) as $r) {
            if ($r['id'] === null) $isi[$r['nomor']] = ['Tidak Tersedia', '-', '-', '-']; // kursi dikunci tanpa pendaftar
            else $grup[$r['id']][] = $r;
        }
        // kursi dipasangkan berurutan dengan pendaftar, lalu anggota keluarganya
        foreach ($grup as $id => $g) {
            $nama = array_merge([$g[0]['nama']], array_column(ambil('SELECT nama FROM anggota_keluarga WHERE peserta_id=? ORDER BY id', [$id]), 'nama'));
            foreach ($g as $i => $r) $isi[$r['nomor']] = ['Terisi', $nama[$i] ?? $g[0]['nama'], $r['kode'], $r['hp']];
        }
    }
    $rows = [];
    for ($n = 1; $n <= ($b['kapasitas'] ?? 0); $n++) {
        [$status, $nama, $kode, $hp] = $isi[$n] ?? ['Kosong', '-', '-', '-'];
        if ($st && $status !== $st) continue;
        $rows[] = [nama_bus($b['id']), $n, $status, $nama, $kode, $status === 'Terisi' ? $b['tujuan'] : '-', $hp];
    }
    $kolom = ['Armada Bus', 'Nomor Kursi', 'Status', 'Nama Penumpang', 'No. Registrasi', 'Tujuan', 'WhatsApp'];
    if (isset($_GET['csv'])) unduh('laporan-penumpang-per-kursi-bus-pjt-' . sprintf('%02d', $b['id'] ?? 0) . '-pjt-2027', $kolom, $rows);
    dasbor_atas($l);
    $alat = '<form class="filter"><input type="hidden" name="l" value="kursi"><select name="bus" aria-label="Bus" onchange="this.form.submit()">';
    foreach ($daftarBus as $x) $alat .= '<option value="' . (int)$x['id'] . '"' . ($x['id'] === $b['id'] ? ' selected' : '') . '>' . nama_bus($x['id']) . ' · ' . e($x['tujuan']) . '</option>';
    $alat .= '</select><select name="status" aria-label="Status kursi" onchange="this.form.submit()">';
    foreach (['' => 'Semua Kursi', 'Terisi' => 'Terisi', 'Kosong' => 'Kosong'] as $v => $t) $alat .= '<option value="' . $v . '"' . ($v === $st ? ' selected' : '') . ">$t</option>";
    $alat .= '</select></form>';
    judul('Laporan Penumpang Per Kursi By Name', ($b ? nama_bus($b['id']) . ' · ' : '') . 'Daftar urut nomor kursi beserta nama penumpang, status kursi, tujuan, dan kontak.', $alat);
    echo '<div class="tabel"><table><tr><th>No. Kursi</th><th>Status</th><th>Nama Penumpang</th><th>No. Reg</th><th>Tujuan</th><th>WhatsApp</th></tr>';
    foreach ($rows as [, $n, $status, $nama, $kode, $tujuan, $hp]) echo '<tr><td class="mono emas"><b>Kursi ' . $n . '</b></td><td><span class="lencana ' . str_replace(' ', '-', $status) . '">' . $status . '</span></td><td><b>' . e($nama) . '</b></td><td class="mono">' . e($kode) . '</td><td>' . e($tujuan) . '</td><td>'
        . ($hp === '-' ? '-' : '<a target="_blank" rel="noopener" href="https://wa.me/62' . e(substr($hp, 1)) . '">' . e($hp) . '</a>') . '</td></tr>';
    echo '</table></div>';
}
dasbor_bawah();
