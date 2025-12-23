<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$pesan = '';
$tampilkan_daftar = false;

// Koneksi ke database
$host = 'localhost';
$db   = 'serviskit';
$user = 'root';
$pass = ''; // sesuaikan jika pakai password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// Proses form: simpan ke tabel `laporan`
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_laporan'])) {
    $id_laporan = trim($_POST['id_laporan']);
    $periode = trim($_POST['periode_laporan']);

    if ($id_laporan === '' || $periode === '') {
        $pesan = "Semua field harus diisi!";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO laporan (id_laporan, periode_laporan) VALUES (?, ?)");
            $stmt->execute([$id_laporan, $periode]);
            $pesan = "Laporan kasir berhasil disimpan!";
            $tampilkan_daftar = true;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $pesan = "ID Laporan sudah ada! Gunakan ID yang berbeda.";
            } else {
                $pesan = "Terjadi kesalahan: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Laporan Kasir - ServisKit</title>
    <style>
        body {
            background: url('https://via.placeholder.com/1920x1080?text=Red+Pattern') repeat;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background-color: #d32f2f;
            background-image: 
                linear-gradient(rgba(255,255,255,0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px);
            background-size: 20px 20px;
        }

        .header-top {
            background: #d32f2f;
            padding: 10px 0;
            text-align: center;
            color: white;
            font-weight: bold;
            font-size: 24px;
        }

        .header-bottom {
            background: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #d32f2f;
        }

        .header-bottom .brand {
            font-size: 20px;
            font-weight: bold;
            color: #d32f2f;
        }

        .header-bottom .slogan {
            font-size: 18px;
            color: #d32f2f;
            font-weight: bold;
        }

        .container {
            width: 400px;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin: 50px auto;
            text-align: center;
            position: relative;
        }

        .container::before {
            content: 'ServisKit';
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 16px;
            color: #d32f2f;
            opacity: 0.2;
            font-weight: bold;
        }

        .pesan {
            margin: 10px 0;
            padding: 8px;
            border-radius: 5px;
            font-weight: bold;
            background-color: #d4edda;
            color: #155724;
            text-align: center;
        }

        label {
            display: block;
            text-align: left;
            margin: 15px 0 5px;
            font-weight: bold;
            color: #333;
        }

        input[type="text"] {
            width: 100%;
            padding: 10px;
            margin: 5px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .btn-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 20px;
        }

        button {
            width: 100px;
            padding: 10px;
            background: #333;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            transition: background 0.2s;
        }

        button:hover {
            background: #555;
        }

        /* Tampilan daftar laporan */
        .laporan-list {
            margin-top: 20px;
            text-align: left;
        }

        .laporan-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.2s;
        }

        .laporan-item:hover {
            background-color: #f9f9f9;
        }

        .laporan-item span {
            flex: 1;
        }

        .checkmark {
            color: #4CAF50;
            font-weight: bold;
            font-size: 20px;
        }

        .selesai-btn {
            margin-top: 20px;
            width: 120px;
            padding: 10px;
            background: #333;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header-top">Laporan Kasir</div>
    <div class="header-bottom">
        <div class="brand">ServisKit</div>
        <div class="slogan">Selalu menyediakan sparepart yang anda butuhkan</div>
    </div>

    <div class="container">
        <?php if ($pesan && !$tampilkan_daftar): ?>
            <div class="pesan"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <?php if (!$tampilkan_daftar): ?>
            <!-- FORM LAPORAN KASIR -->
            <form method="POST">
                <label>Id_Laporan</label>
                <input type="text" name="id_laporan" placeholder="Contoh: LP001" required> <!-- ✅ Sudah diubah -->

                <label>Periode_Laporan</label>
                <input type="text" name="periode_laporan" placeholder="Contoh: Desember 2025" required>

                <div class="btn-row">
                    <button type="button" onclick="window.location.href='dashboard.php'">Batal</button>
                    <button type="submit">Buat</button>
                </div>
            </form>
        <?php else: ?>
            <!-- TAMPILKAN KONFIRMASI + DAFTAR PERIODE -->
            <div class="pesan">
                Laporan kasir berhasil disimpan!
            </div>

            <div class="laporan-list">
                <?php
                $stmt = $pdo->query("SELECT id_laporan, periode_laporan FROM laporan ORDER BY periode_laporan DESC");
                $data = $stmt->fetchAll();
                foreach ($data as $row):
                ?>
                    <div class="laporan-item" onclick="window.location.href='laporan_transaksi.php?periode=<?= urlencode($row['periode_laporan']) ?>'">
                        <span><?= htmlspecialchars($row['id_laporan']) ?></span>
                        <span><?= htmlspecialchars($row['periode_laporan']) ?></span>
                        <span class="checkmark">✓</span>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Tombol Selesai untuk kembali ke dashboard -->
            <button class="selesai-btn" onclick="window.location.href='dashboard.php'">Selesai</button>
        <?php endif; ?>
    </div>
</body>
</html>