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

// Ambil parameter periode dari URL (misal: "Desember 2025")
$periode = isset($_GET['periode']) ? trim($_GET['periode']) : '';

// Mapping nama bulan ke angka
$bulan_map = [
    'Januari' => '01', 'Februari' => '02', 'Maret' => '03',
    'April' => '04', 'Mei' => '05', 'Juni' => '06',
    'Juli' => '07', 'Agustus' => '08', 'September' => '09',
    'Oktober' => '10', 'November' => '11', 'Desember' => '12'
];

// Inisialisasi kondisi filter
$where_clause = '';
$format_tanggal = '%Y-%m';

if ($periode) {
    $parts = explode(' ', $periode, 2);
    $bulan_nama = $parts[0] ?? '';
    $tahun = $parts[1] ?? '';

    if (isset($bulan_map[$bulan_nama]) && ctype_digit($tahun) && strlen($tahun) == 4) {
        $bulan_angka = $bulan_map[$bulan_nama];
        $target_bulan_tahun = $tahun . '-' . $bulan_angka;
        $where_clause = "WHERE DATE_FORMAT(tanggal, '$format_tanggal') = '$target_bulan_tahun'";
    }
}

// Query transaksi dengan filter (jika ada)
$query = "SELECT id, tanggal, total FROM transaksi $where_clause ORDER BY tanggal DESC";
$result = $koneksi->query($query);
$transaksi_list = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Transaksi - ServisKit</title>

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

        .laporan-box {
            width: 520px;
            background: white;
            margin: 30px auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0px 0px 15px rgba(0,0,0,0.2);
            text-align: center;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            padding: 10px 0;
            border-bottom: 2px solid #ccc;
            margin-bottom: 10px;
        }

        .transaksi-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .transaksi-item:last-child {
            border-bottom: none;
        }

        .checkbox {
            margin-left: 10px;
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

        @media print {
            body {
                background: white !important;
                margin: 0;
                padding: 0;
            }
            .laporan-box {
                box-shadow: none !important;
                margin: 0 !important;
                padding: 20px !important;
                width: 100% !important;
                max-width: 520px !important;
                border: none !important;
            }
            .btn-group {
                display: none;
            }
            .header-title, .top-banner {
                display: none;
            }
            * {
                color: #000 !important;
                background: transparent !important;
            }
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

    <div class="laporan-box">
        <h2 style="margin-bottom: 20px;">
            Daftar Transaksi<?= $periode ? " - " . htmlspecialchars($periode) : "" ?>
        </h2>

        <?php if (empty($transaksi_list)): ?>
            <p style="color: red; text-align: center;">
                Tidak ada transaksi<?= $periode ? " untuk periode $periode" : "" ?>.
            </p>
        <?php else: ?>
            <div class="table-header">
                <span>Id Transaksi</span>
                <span>Date</span>
                <span>Total Harga</span>
                <span></span>
            </div>

            <?php foreach ($transaksi_list as $trx): ?>
                <div class="transaksi-item">
                    <span><?= htmlspecialchars($trx['id']) ?></span>
                    <span><?= date('d-m-Y H:i:s', strtotime($trx['tanggal'])) ?></span>
                    <span>Rp<?= number_format($trx['total'], 0, ',', '.') ?></span>
                    <input type="checkbox" class="checkbox" checked>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="btn-group">
            <button class="btn" onclick="window.print()">Cetak</button>
            <a href="dashboard.php" class="btn">Kembali</a>
            <a href="buat_laporan.php" class="btn">Buat Laporan</a>
        </div>
    </div>

</body>
</html>