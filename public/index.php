<?php
require __DIR__ . '/../config.php';
$galat = ''; $kode = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf(); batasi('daftar', 10);
    $p = fn($k) => trim((string)($_POST[$k] ?? ''));
    $anggota = []; $nikA = [];
    foreach ((array)($_POST['anggota'] ?? []) as $i => $n) {
        $n = trim($n); $k = trim($_POST['nik_anggota'][$i] ?? '');
        if ($n . $k === '') continue;
        $anggota[] = $n; $nikA[] = $k;
    }
    $jml = 1 + count($anggota);
    $kursi = array_unique(array_map('intval', (array)($_POST['kursi'] ?? [])));
    $semua = array_merge([$p('nik')], $nikA);
    $alamat = implode(', ', [$p('jalan'), 'RT/RW ' . $p('rtrw'), $p('kel'), $p('kec'), $p('kab')]);
    $file = [];
    foreach (['KTP' => 'ktp', 'BJB' => 'bjb', 'SKTM' => 'sktm'] as $jenis => $k) {
        $f = $_FILES[$k] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10485760) continue;
        $boleh = ['image/jpeg' => 'jpg', 'image/png' => 'png'] + ($jenis === 'SKTM' ? ['application/pdf' => 'pdf'] : []);
        $ext = $boleh[mime_content_type($f['tmp_name'])] ?? null;
        if ($ext) $file[$jenis] = [$f['tmp_name'], bin2hex(random_bytes(16)) . ".$ext"];
    }
    $q = $pdo->prepare('SELECT * FROM bus WHERE id=?'); $q->execute([(int)$p('bus_id')]); $b = $q->fetch();
    foreach (['nama','jalan','rtrw','kel','kec','kab','tanggal_lahir','domisili','kota_domisili','pekerjaan','program','kab_tujuan'] as $k) if ($p($k) === '') $galat = 'Ada data wajib yang kosong.';
    if (count(preg_grep('/^\d{16}$/', $semua)) !== count($semua) || count(array_unique($semua)) !== count($semua) || !preg_match('/^\d{16}$/', $p('no_kk'))) $galat = 'NIK dan nomor KK harus 16 angka, dan NIK tidak boleh sama.';
    elseif (!in_array($p('kab_tujuan'), KAB_JATENG, true)) $galat = 'Pilih kabupaten/kota tujuan di Jawa Tengah.';
    elseif (!preg_match('/^08\d{8,12}$/', $p('hp'))) $galat = 'Nomor HP harus diawali 08 dan terdiri atas 10–14 angka.';
    elseif (!(($h = fn($x) => preg_replace('/[^A-Z]/', '', strtoupper($x)))($p('nama')) !== ''
        && in_array($h($p('nama')), array_map($h, preg_split('/\bQQ\b/i', $p('nama_rekening'))), true)))
        $galat = 'Pendaftaran ditolak: nama di KTP tidak sama dengan nama pemilik rekening Bank BJB.';
    elseif (!preg_match('/^\d{13}$/', $p('no_rekening'))) $galat = 'Nomor rekening BJB harus 13 angka.';
    elseif (count($file) < 3) $galat = 'Unggah KTP, buku tabungan (JPG/PNG), dan SKTM (JPG/PNG/PDF), masing-masing maksimal 10 MB.';
    elseif (!$b || $jml > 5 || in_array('', $anggota, true) || count($kursi) !== $jml || min($kursi) < 1 || max($kursi) > $b['kapasitas']) $galat = 'Periksa anggota keluarga dan pilihan kursi.';
    elseif (empty($_POST['setuju'])) $galat = 'Persetujuan belum dicentang.';
    if (!$galat) {
        try {
            $pdo->beginTransaction();
            // antrekan pendaftaran agar NIK ganda tidak lolos bersamaan
            $pdo->query('SELECT id FROM bus FOR UPDATE')->fetchAll();
            $q = $pdo->prepare('UPDATE bus SET sisa=sisa-? WHERE id=? AND sisa>=?'); $q->execute([$jml, $b['id'], $jml]);
            if (!$q->rowCount()) throw new RuntimeException('penuh');
            $tanda = implode(',', array_fill(0, count($semua), '?'));
            $c = $pdo->prepare("SELECT (SELECT COUNT(*) FROM peserta WHERE status<>'Batal' AND nik IN ($tanda)) + (SELECT COUNT(*) FROM anggota_keluarga a JOIN peserta p ON p.id=a.peserta_id WHERE p.status<>'Batal' AND a.nik IN ($tanda))");
            $c->execute([...$semua, ...$semua]);
            if ($c->fetchColumn()) throw new RuntimeException('NIK ganda');
            $baru = strtoupper(bin2hex(random_bytes(5)));
            $pdo->prepare('INSERT INTO peserta (kode,nik,nama,hp,anggota,kursi,bus_id,jenis_kelamin,tanggal_lahir,alamat,no_kk,titik_id,darurat_nama,darurat_hp,no_rekening) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$baru, $p('nik'), $p('nama'), $p('hp'), implode(', ', $anggota), $jml, $b['id'], $p('jenis_kelamin'), $p('tanggal_lahir'), mb_substr($alamat, 0, 255), $p('no_kk'), (int)$p('titik_id'), '', '', $p('no_rekening')]);
            $id = $pdo->lastInsertId();
            $pdo->prepare('UPDATE peserta SET domisili=?, kota_domisili=?, pekerjaan=?, usaha=?, program=?, kab_tujuan=? WHERE id=?')
                ->execute([mb_substr($p('domisili'), 0, 255), mb_substr($p('kota_domisili'), 0, 50), mb_substr($p('pekerjaan'), 0, 80), mb_substr($p('usaha'), 0, 80), $p('program') === 'Balik Rantau 2027' ? 'Balik Rantau 2027' : 'Mudik Gratis 2027', $p('kab_tujuan'), $id]);
            foreach ($anggota as $i => $n) $pdo->prepare('INSERT INTO anggota_keluarga (peserta_id,nik,nama) VALUES (?,?,?)')->execute([$id, $nikA[$i], $n]);
            // kunci utama (bus_id, nomor) menolak kursi yang sudah diambil
            foreach ($kursi as $n) $pdo->prepare('INSERT INTO kursi VALUES (?,?,?)')->execute([$b['id'], $n, $id]);
            foreach ($file as $jenis => [$tmp, $nama]) {
                if (!move_uploaded_file($tmp, __DIR__ . "/../uploads/$nama")) throw new RuntimeException('upload');
                $pdo->prepare('INSERT INTO dokumen (peserta_id,jenis,nama_file) VALUES (?,?,?)')->execute([$id, $jenis, $nama]);
            }
            $pdo->commit(); $kode = $baru;
        } catch (Exception $ex) {
            $pdo->rollBack(); error_log($ex->getMessage());
            $galat = 'Pendaftaran gagal. Kursi mungkin baru diambil orang lain, atau NIK sudah terdaftar.';
        }
    }
}
$bus = $pdo->query('SELECT * FROM bus')->fetchAll();
$isi = [];
foreach ($pdo->query('SELECT bus_id, nomor FROM kursi') as $r) $isi[$r['bus_id']][] = (int)$r['nomor'];
atas('Daftar mudik');
if ($kode) { echo '<div class="kartu tengah"><h1>Pendaftaran terkirim</h1><p>Simpan kode tiket ini. Panitia akan memeriksa dokumen Anda.</p><p class="kode">' . e($kode) . '</p><a class="tombol" href="cek.php">Cek tiket</a></div>'; bawah(); exit; }
if ($galat) echo '<p class="pesan" role="alert">' . e($galat) . ' Silakan isi ulang formulir.</p>';
function isian($label, $nama, $atr = '') { echo "<label>$label <input name=\"$nama\" required $atr></label>"; }
?>
<div id="awal">
<?php $kap = array_sum(array_column($bus, 'kapasitas')); $sisa = array_sum(array_column($bus, 'sisa')); $titik = $pdo->query('SELECT nama FROM titik_jemput LIMIT 1')->fetchColumn();
$orang = (int)$pdo->query("SELECT COALESCE(SUM(kursi),0) FROM peserta WHERE status NOT IN ('Ditolak','Batal')")->fetchColumn(); ?>
<?php foreach ($pdo->query('SELECT judul, isi FROM pengumuman ORDER BY id DESC LIMIT 3') as $u) echo '<div class="kartu umum"><span class="ikon">campaign</span><div><b>' . e($u['judul']) . '</b><p>' . nl2br(e($u['isi'])) . '</p></div></div>'; ?>
<div class="hero">
  <section class="kartu utama"><span class="lencana Disetujui">Program resmi 2027</span>
    <h1>Program mudik dan balik rantau <em>gratis</em> <span class="kilau">PJT 2027</span></h1>
    <p>“Mudik Aman, Nyaman, Bersama Sedulur Jawa Tengah.” Siapkan KTP, buku tabungan Bank BJB, dan SKTM untuk mendapatkan tiket digital keberangkatan dari Bandung Raya.</p>
    <p><button type="button" id="mulai">Mulai pendaftaran <span class="ikon">arrow_forward</span></button> <a class="tombol sekunder" href="cek.php">Cek tiket saya</a></p>
    <div class="tiga"><div><b><?= $orang ?></b>Pemudik terdaftar</div><div><b>OCR</b>Bantuan isi data</div><div><b>Gratis</b>Tanpa biaya admin</div></div>
    <div class="jalan" aria-hidden="true"><svg class="bus" viewBox="0 0 120 56"><rect x="2" y="4" width="112" height="40" rx="10" fill="var(--utama)"/><path d="M12 12h16v13H12zM33 12h16v13H33zM54 12h16v13H54zM75 12h16v13H75zM96 12h10q6 0 6 8v5H96z" fill="#dff3ff"/><path d="M2 31h112v5H2z" fill="var(--dua)"/><g class="roda"><circle cx="28" cy="45" r="9"/><path d="M28 38v14M21 45h14"/></g><g class="roda"><circle cx="90" cy="45" r="9"/><path d="M90 38v14M83 45h14"/></g></svg></div></section>
  <article class="kartu"><b>Kartu &amp; mitra resmi</b> <button type="button" class="tab" data-pas="0">Bank BJB</button> <button type="button" class="tab sekunder" data-pas="1">PJT Bandung</button>
    <div class="pas"><span class="ikon">account_balance</span> Bank BJB, mitra resmi<h2>Siapkan buku tabungan BJB</h2>Siapkan halaman nomor rekening</div>
    <div class="pas pjt" hidden><span class="ikon">directions_bus</span> Paguyuban Jawa Tengah<h2>Guyub Gayeng Migunani</h2>Cabang Bandung Raya</div>
    <div class="ubin"><div>Sisa kuota<br><b><?= $sisa ?> kursi</b></div><div>Titik kumpul<br><b><?= e($titik) ?></b></div></div>
    <ul class="daftar-rute"><?php foreach ($bus as $b): ?><li><span>Bandung ke <b><?= e($b['tujuan']) ?></b></span><span><?= $b['sisa'] ? 'Sisa ' . (int)$b['sisa'] . ' kursi' : 'Penuh' ?></span></li><?php endforeach ?></ul></article>
</div>
<ul class="fakta"><li><b>OCR</b>KTP &amp; Bank BJB</li><li><b>Maks 5</b>Orang / kelompok</li><li><b><?= count(KAB_JATENG) ?></b>Kab/Kota Jateng</li><li><b>QR</b>Tiket digital</li></ul>
<section class="kartu tengah"><h2>Didukung oleh</h2>
  <div class="geser" tabindex="0" aria-label="Sponsor">
    <figure class="slide"><span class="tanda">Penyelenggara</span><img src="img/logo.png" alt=""><figcaption>Paguyuban Jawa Tengah Cabang Bandung Raya<small>Guyub Gayeng Migunani</small></figcaption></figure>
    <?php foreach ($pdo->query('SELECT * FROM sponsor WHERE aktif=1 ORDER BY id') as $sp) {
        $kartu = ($sp['file'] !== '' ? '<img style="background:' . e($sp['latar']) . '" src="' . e($sp['file']) . '" alt="">' : '')
             . '<figcaption>' . e($sp['nama']) . '<small>' . e($sp['keterangan']) . '</small></figcaption>';
        if ($sp['url'] !== '') $kartu = '<a href="' . e($sp['url']) . '" target="_blank" rel="noopener sponsored">' . $kartu . '</a>';
        echo '<figure class="slide"><span class="tanda">Sponsor resmi</span>' . $kartu . '</figure>';
    } ?>
  </div><div class="titik-geser"></div></section>
<div class="grid">
  <section class="kartu"><h2>Pantauan kuota tujuan</h2><div class="tabel"><table><tr><th>Tujuan</th><th>Terisi</th><th>Status</th></tr>
    <?php foreach ($bus as $b): $x = $b['kapasitas'] - $b['sisa']; ?><tr><td><b><?= e($b['tujuan']) ?></b></td><td class="mono"><?= $x ?> / <?= (int)$b['kapasitas'] ?><progress max="<?= (int)$b['kapasitas'] ?>" value="<?= $x ?>"></progress></td><td><span class="lencana <?= $b['sisa'] ? 'Disetujui' : 'Ditolak' ?>"><?= $b['sisa'] ? 'Sisa ' . (int)$b['sisa'] : 'Penuh' ?></span></td></tr><?php endforeach ?></table></div></section>
  <aside class="kartu utama"><h2>Alur pendaftaran</h2><?php foreach ([['Verifikasi OCR','Unggah KTP dan buku tabungan BJB'],['Data pemudik','Kontak dan nomor KK'],['Anggota keluarga','Maksimal 4 orang tambahan'],['Pilih bus & kursi','Pilih tujuan dan nomor kursi'],['Tiket digital QR','Setelah disetujui']] as $i => [$j,$k]) echo '<div class="kotak"><b>' . ($i+1) . '. ' . e($j) . '</b><small>' . e($k) . '</small></div>'; ?></aside>
</div>
</div>
<form method="post" enctype="multipart/form-data" id="daftar" data-terisi="<?= e(json_encode((object)$isi)) ?>" hidden><?= csrf() ?>
<div class="mitra"><img src="img/logo.png" alt="Logo PJT"><img src="img/logo-mudik.png" alt="Logo Smart Mudik"><img src="img/sponsor-bjb.png" alt="Bank BJB"></div>
<ol class="kartu tahap" id="tahap"><li>OCR</li><li>Data</li><li>Keluarga</li><li>Kursi</li><li>Selesai</li></ol>
<fieldset class="kartu"><h2>Verifikasi dokumen (OCR)</h2><p>Unggah foto KTP dan halaman identitas tabungan Bank BJB. Nama keduanya harus sama.</p>
<div class="dua lebar2">
  <section class="dok"><h3><svg class="logo-dok" viewBox="0 0 48 32" role="img" aria-label="KTP"><rect x="1" y="1" width="46" height="30" rx="4" fill="#BFE0F5" stroke="#1B5180" stroke-width="2"/><circle cx="36" cy="13" r="4" fill="#1B5180"/><path d="M29 25c1-8 13-8 14 0z" fill="#1B5180"/><path d="M6 10h16M6 16h18M6 22h12" stroke="#1B5180" stroke-width="2.5"/></svg> 1. Foto KTP asli (wajib) <span class="status" id="s-ktp">Belum diunggah</span></h3>
    <label class="unggah">Ambil foto atau pilih dari galeri<input type="file" name="ktp" accept="image/jpeg,image/png" required><small>Jelas, tidak buram, tidak terpotong. Maksimal 10 MB.</small></label><?php
    isian('NIK (16 digit)', 'nik', 'inputmode="numeric" pattern="\d{16}" maxlength="16" placeholder="32xxxxxxxxxxxxxx"');
    isian('Nama lengkap (sesuai KTP)', 'nama', 'maxlength="100"'); ?>
    <div class="paro"><?php isian('Tanggal lahir', 'tanggal_lahir', 'type="date"'); ?>
    <label>Jenis kelamin <select name="jenis_kelamin"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></label></div>
    <?php isian('Alamat KTP (jalan, nomor, kampung)', 'jalan', 'maxlength="90"'); ?>
    <div class="paro"><?php isian('RT/RW', 'rtrw', 'maxlength="9" placeholder="000/000"'); isian('Kelurahan/Desa', 'kel', 'maxlength="40"'); isian('Kecamatan', 'kec', 'maxlength="40"'); isian('Kabupaten/Kota', 'kab', 'maxlength="40"'); ?></div>
    <label>Alamat lengkap (gabungan otomatis) <input id="gabung" readonly></label></section>
  <section class="dok"><h3><img class="logo-dok putih" src="img/sponsor-bjb.png" alt=""> 2. Buku tabungan Bank BJB <span class="status" id="s-bjb">Belum diunggah</span></h3>
    <label class="unggah">Foto halaman identitas BJB<input type="file" name="bjb" accept="image/jpeg,image/png" required><small>Nama dan 13 digit nomor rekening harus terlihat.</small></label><?php
    isian('Nomor rekening (13 digit)', 'no_rekening', 'inputmode="numeric" pattern="\d{13}" maxlength="13"'); ?>
    <p id="cocok" class="pesan" hidden></p>
    <div class="kotak"><b>Ringkasan terbaca</b><small>Nama pemudik</small><b id="p-nama">-</b><small>NIK KTP</small><span class="mono" id="p-nik">-</span><small>Rekening BJB</small><span class="mono" id="p-rek">-</span></div>
    <div class="kotak"><b>Panduan foto lolos OCR</b><small>Cahaya merata tanpa pantulan</small><small>Keempat sudut terlihat utuh</small><small>Nama di KTP dan BJB sama, tanpa singkatan</small></div></section>
</div>
<label><input type="checkbox" required> Saya sudah memeriksa hasil pembacaan KTP dan buku tabungan, dan isinya sesuai dokumen asli.</label></fieldset>
<fieldset class="kartu"><h2>Data tambahan</h2><div class="dua"><?php
  isian('Nomor KK', 'no_kk', 'inputmode="numeric" pattern="\d{16}" maxlength="16"'); isian('Nomor HP', 'hp', 'type="tel" pattern="08\d{8,12}"');
  
  isian('Alamat domisili di Bandung Raya', 'domisili', 'maxlength="255"'); ?>
  <label>Kota/kabupaten domisili <select name="kota_domisili"><option>Kota Bandung</option><option>Kota Cimahi</option><option>Kabupaten Bandung</option><option>Kabupaten Bandung Barat</option><option>Kabupaten Sumedang</option></select></label>
  <?php isian('Pekerjaan', 'pekerjaan', 'maxlength="80"'); ?>
  <label>Nama usaha (opsional) <input name="usaha" maxlength="80"></label>
  <label>Program <select name="program"><option>Mudik Gratis 2027</option><option>Balik Rantau 2027</option></select></label>
  <label>SKTM (foto atau PDF, maksimal 10 MB) <input type="file" name="sktm" accept="image/jpeg,image/png,application/pdf" required></label></div></fieldset>
<fieldset class="kartu"><h2>Anggota keluarga</h2><p>Paling banyak 4 orang selain Anda. Kosongkan jika tidak ada.</p>
  <?php for ($i = 0; $i < 4; $i++): ?><div class="dua"><label>Nama anggota <?= $i + 1 ?> <input name="anggota[<?= $i ?>]" maxlength="75" class="agt"></label><label>NIK <input name="nik_anggota[<?= $i ?>]" inputmode="numeric" pattern="\d{16}" maxlength="16"></label></div><?php endfor ?></fieldset>
<fieldset class="kartu"><h2>Tujuan dan kursi</h2><div class="dua">
  <label>Rute bus <select name="bus_id" id="bus"><?php foreach ($bus as $b): ?><option value="<?= (int)$b['id'] ?>" data-n="<?= (int)$b['kapasitas'] ?>"><?= e($b['tujuan']) ?> (sisa <?= (int)$b['sisa'] ?>)</option><?php endforeach ?></select></label>
  <label>Kabupaten/kota tujuan (Jawa Tengah) <select name="kab_tujuan" required><option value="">Pilih salah satu</option><?php foreach (KAB_JATENG as $k): ?><option><?= e($k) ?></option><?php endforeach ?></select></label>
  <label>Titik kumpul <select name="titik_id"><?php foreach ($pdo->query('SELECT * FROM titik_jemput') as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['nama']) ?></option><?php endforeach ?></select></label></div>
  <p id="info" aria-live="polite"></p><div id="denah" class="denah"></div></fieldset>
<fieldset class="kartu"><h2>Periksa lalu kirim</h2><p id="ringkas"></p><label><input type="checkbox" name="setuju" value="1" required> Data dan dokumen saya benar, dan boleh dipakai untuk program mudik.</label></fieldset>
<div class="aksi"><button type="button" class="sekunder" id="mundur">Kembali</button><button type="button" id="maju">Lanjutkan</button><button id="kirim">Kirim pendaftaran</button></div>
</form>
<script src="js/daftar.js?v=<?= filemtime(__DIR__ . '/js/daftar.js') ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js"></script>
<?php bawah();