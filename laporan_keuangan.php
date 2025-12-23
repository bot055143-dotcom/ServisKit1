<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

include 'config/koneksi.php';

$pendapatan = $koneksi->query("SELECT SUM(total) as total FROM transaksi")->fetch_assoc()['total'];
$biaya_beli = $koneksi->query("SELECT SUM(b.harga_beli * dt.jumlah) as total FROM detail_transaksi dt JOIN barang b ON dt.id_barang = b.id")->fetch_assoc()['total'];
$laba_bersih = $pendapatan - $biaya_beli;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Keuangan - Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="header">
        <h1>ServisKit</h1>
        <span>Selalu menyediakan sparepart yang anda butuhkan</span>
    </div>

    <div class="dashboard-container">
        <h2>Laporan Keuangan</h2>
        <a href="dashboard.php">Kembali ke Dashboard</a>
        <div style="margin: 20px 0; text-align: left;">
            <p><strong>Total Pendapatan:</strong> Rp<?= number_format($pendapatan) ?></p>
            <p><strong>Total Biaya Beli Barang:</strong> Rp<?= number_format($biaya_beli) ?></p>
            <p><strong>Laba Bersih:</strong> Rp<?= number_format($laba_bersih) ?></p>
        </div>
    </div>

    <div class="footer">
        Hubungi Kami: +1234 567890
    </div>
</body>
</html>