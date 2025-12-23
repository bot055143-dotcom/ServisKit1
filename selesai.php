<?php
session_start();

// Cek login sebagai kasir
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'kasir') {
    header("Location: ../login.php");
    exit;
}

// Sertakan koneksi database
require_once '../config/koneksi.php';

$pesan = '';
$nama = $_SESSION['nama'] ?? 'Kasir';
$username = $_SESSION['username'];

// Jika tidak ada transaksi aktif, redirect ke dashboard
if (!isset($_SESSION['id_transaksi'])) {
    header("Location: dashboard.php");
    exit;
}

$id_transaksi = $_SESSION['id_transaksi'];

// Ambil data transaksi
$stmt_trans = $koneksi->prepare("SELECT id, tanggal, total, id_kasir FROM transaksi WHERE id = ?");
$stmt_trans->bind_param("i", $id_transaksi);
$stmt_trans->execute();
$result_trans = $stmt_trans->get_result();
$transaksi = $result_trans->fetch_assoc();
$stmt_trans->close();

if (!$transaksi) {
    $pesan = "Transaksi tidak ditemukan!";
} else {
    // Ambil detail transaksi + nama & harga dari tabel barang
    $stmt_detail = $koneksi->prepare("
        SELECT dt.id_barang, dt.jumlah, b.nama, b.harga_jual
        FROM detail_transaksi dt
        JOIN barang b ON dt.id_barang = b.id
        WHERE dt.id_transaksi = ?
    ");
    $stmt_detail->bind_param("i", $id_transaksi);
    $stmt_detail->execute();
    $result_detail = $stmt_detail->get_result();
    $detail = $result_detail->fetch_all(MYSQLI_ASSOC);
    $stmt_detail->close();

    // Hitung total harga
    $total_harga = 0;
    foreach ($detail as $item) {
        $total_harga += $item['jumlah'] * $item['harga_jual'];
    }

    // Update total di tabel transaksi
    $stmt_update = $koneksi->prepare("UPDATE transaksi SET total = ? WHERE id = ?");
    $stmt_update->bind_param("di", $total_harga, $id_transaksi);
    $stmt_update->execute();
    $stmt_update->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Struk Transaksi - ServisKit</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: url('../Assets/images/bgc.jpeg') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        .header-title {
            text-align: center;
            font-size: 40px;
            font-weight: 900;
            margin-top: 25px;
            color: white;
            text-shadow: 0px 0px 5px black;
        }

        .top-banner {
            margin-top: 20px;
            width: 100%;
            background: white;
            padding: 18px 50px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .top-banner div {
            font-size: 26px;
            font-weight: bold;
            color: red;
        }

        .struk-box {
            width: 520px;
            background: white;
            margin: 30px auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0px 0px 15px rgba(0,0,0,0.2);
            text-align: center;
            font-size: 14px;
        }

        .struk-header {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .total-harga {
            font-size: 32px;
            font-weight: bold;
            color: #d00;
            margin: 20px 0;
        }

        .item-list {
            text-align: left;
            margin: 20px 0;
            font-size: 14px;
        }

        .item-list li {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            padding: 5px 0;
            border-bottom: 1px solid #ccc;
        }

        .item-list li:last-child {
            border-bottom: 2px solid #000;
        }

        .footer-text {
            font-size: 12px;
            margin-top: 20px;
            line-height: 1.5;
            text-align: center;
        }

        .btn-group {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin-top: 20px;
        }

        .btn {
            background: #222;
            color: white;
            border: none;
            padding: 10px 22px;
            border-radius: 6px;
            cursor: pointer;
            min-width: 110px;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn:hover {
            background: #444;
        }

        /* === STYLE UNTUK CETAK — STRUK DI TENGAH HALAMAN === */
        @media print {
            body {
                background: white !important;
                margin: 0;
                padding: 0;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
            }
            .struk-box {
                box-shadow: none !important;
                margin: 0 !important;
                padding: 20px !important;
                width: 100% !important;
                max-width: 520px !important;
                border: 1px solid #ccc !important;
                background: white !important;
            }
            .item-list li {
                border-bottom: 1px solid #000 !important;
                padding: 5px 0 !important;
            }
            .item-list li:last-child {
                border-bottom: 2px solid #000 !important;
            }
            .btn-group {
                display: none;
            }
            .header-title, .top-banner {
                display: none;
            }
            /* PAKSA WARNA HITAM UNTUK SEMUA TEKS DAN GARIS */
            * {
                color: #000 !important;
                background: transparent !important;
            }
            /* HILANGKAN HEADER PRINT BROWSER (URL, tanggal, nomor halaman) */
            @page {
                margin: 0;
            }
        }
    </style>
</head>

<body>

    <h1 class="header-title">Selamat Datang</h1>

    <div class="top-banner">
        <div>ServisKit</div>
        <div>Selalu menyediakan sparepart yang anda butuhkan</div>
    </div>

    <div class="struk-box">

        <?php if ($pesan): ?>
            <div style="padding: 10px; background: #f8d7da; color: #721c24; margin-bottom: 20px; border-radius: 6px;">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($transaksi && !empty($detail)): ?>
            <div class="struk-header">ServisKit</div>
            <div class="total-harga">Rp<?= number_format($total_harga, 0, ',', '.') ?></div>

            <ul class="item-list">
                <?php foreach ($detail as $item): ?>
                    <li>
                        <span><?= htmlspecialchars($item['nama']) ?></span>
                        <span><?= $item['jumlah'] ?> x Rp<?= number_format($item['harga_jual'], 0, ',', '.') ?></span>
                    </li>
                <?php endforeach; ?>
                <li style="border-top: 1px solid #ccc; margin-top: 10px; padding-top: 5px;">
                    <strong>Total Harga</strong>
                    <strong>Rp<?= number_format($total_harga, 0, ',', '.') ?></strong>
                </li>
            </ul>

            <div class="footer-text">
                Terima kasih sudah servis disini<br>
                Jika ada yang bisa dibantu<br>
                Silahkan hubungi nomor dibawah ini<br>
                <strong>0812345678910</strong><br>
                Date: <?= date('d-m-Y H:i:s', strtotime($transaksi['tanggal'])) ?>
            </div>

            <div class="btn-group">
                <button class="btn" onclick="window.print()">Cetak</button>
                <a href="laporan_transaksi.php" class="btn">Selesai</a>
            </div>

        <?php else: ?>
            <p style="color: red; text-align: center;">Tidak ada item untuk ditampilkan.</p>
            <div class="btn-group">
                <a href="dashboard.php" class="btn">Kembali ke Dashboard</a>
            </div>
        <?php endif; ?>

    </div>

</body>
</html>