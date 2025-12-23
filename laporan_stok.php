<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

include '../config/koneksi.php';


$sql = "
SELECT 
    b.kode, b.nama, b.stok,
    COALESCE(SUM(sm.jumlah), 0) AS total_masuk,
    COALESCE(SUM(dt.jumlah), 0) AS total_terjual
FROM barang b
LEFT JOIN stok_masuk sm ON b.id = sm.id_barang
LEFT JOIN detail_transaksi dt ON b.id = dt.id_barang
GROUP BY b.id
";
$laporan = $koneksi->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Stok - ServisKit</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="header">
        <h1>ServisKit</h1>
        <span>Selalu menyediakan sparepart yang anda butuhkan</span>
    </div>

    <div class="dashboard-container">
        <h2>Laporan Stok</h2>
        <a href="dashboard.php">Kembali ke Dashboard</a>
        <table border="1" cellpadding="8" style="width: 100%; margin-top: 20px;">
            <tr>
                <th>Kode</th><th>Nama</th><th>Stok Saat Ini</th><th>Total Masuk</th><th>Total Terjual</th>
            </tr>
            <?php while($row = $laporan->fetch_assoc()): ?>
            <tr>
                <td><?= $row['kode'] ?></td>
                <td><?= $row['nama'] ?></td>
                <td><?= $row['stok'] ?></td>
                <td><?= $row['total_masuk'] ?></td>
                <td><?= $row['total_terjual'] ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <div class="footer">
        Hubungi Kami: +1234 567890
    </div>
</body>
</html>