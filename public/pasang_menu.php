<?php
// Menambahkan menu "Atur Bus" ke config.php, lalu file ini menghapus dirinya sendiri
require __DIR__ . '/../config.php';
if (empty($_SESSION['admin'])) { exit('Login dulu sebagai admin di admin.php, lalu buka halaman ini lagi.'); }
$file = __DIR__ . '/../config.php';
$isi = file_get_contents($file);
if (!str_contains($isi, "'bus.php'")) {
    $baru = preg_replace("/^([ \t]*)'statistik' => \['admin\.php'.*$/m",
        "$0\n$1'bus' => ['bus.php', 'directions_bus', 'Atur Bus'],", $isi, 1, $jumlah);
    if (!$jumlah) exit('Baris menu tidak ditemukan di config.php. Tambahkan menunya secara manual.');
    copy($file, __DIR__ . '/../config.cadangan.php');
    if (file_put_contents($file, $baru) === false) exit('config.php tidak bisa ditulis.');
}
unlink(__FILE__);
header('Location: bus.php');
