<?php
session_start();

// Cek apakah user sudah login sebagai kasir
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'kasir') {
    header("Location: ../login.php");
    exit;
}

$nama = $_SESSION['nama'] ?? 'Kasir';
?>


<!DOCTYPE html>
<html>
<head>
    <title>Dashboard Kasir - ServisKit</title>

    <link rel="stylesheet" href="../Assets/css/style.css">

</head>

<body>

    <!-- ======= JUDUL ======= -->
    <h1 class="header-title">Selamat Datang</h1>

    <!-- ======= BANNER ======= -->
    <div class="top-banner">
        <div>ServisKit</div>
        <div>Selalu menyediakan sparepart yang anda butuhkan</div>
    </div>

    <!-- ======= CARD FORM ======= -->
    <div class="form-box">

        <label>Id_Barang</label>
        <input type="text" placeholder="Value">

        <label>Jumlah_Barang</label>
        <input type="text" placeholder="Value">

        <div class="btn-group">
            <div class="row">
                <button class="btn">Batal</button>
                <a href="tambah.php" class="btn">Tambah</a>
                <button class="btn">Selesai</button>
            </div>

            <div class="row">
                <a href="return.php" class="btn">Return</a>
                <a href="pencarian.php" class="btn">Pencarian</a>
                <a href="laporan_transaksi.php" class="btn">Laporan</a>
            </div>
        </div>

    </div>

</body>
</html>