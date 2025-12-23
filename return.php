<?php
session_start();

// Koneksi database
$host = 'localhost';
$dbname = 'serviskit';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

// Inisialisasi session
if (!isset($_SESSION['restock_items'])) {
    $_SESSION['restock_items'] = [];
}

$message = '';

// Mode: apakah tampil form atau ringkasan?
$mode = $_GET['mode'] ?? 'form';

// Jika mode = summary, proses simpan ke database
if ($mode === 'summary') {
    if (empty($_SESSION['restock_items'])) {
        header("Location: return.php");
        exit;
    }

    try {
        $pdo->beginTransaction();
        foreach ($_SESSION['restock_items'] as $item) {
            $stmt = $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id = ? AND nama = ?");
            $stmt->execute([$item['jumlah'], $item['id_barang'], $item['nama_barang']]);
        }
        $pdo->commit();
        $items_to_show = $_SESSION['restock_items'];
        unset($_SESSION['restock_items']);
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "❌ Gagal menyimpan: " . $e->getMessage();
        $mode = 'form';
    }
}

// Jika mode = form, proses tambah item
if ($mode === 'form' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'tambah_item') {
        $id_barang = trim($_POST['id_barang'] ?? '');
        $nama_barang = trim($_POST['nama_barang'] ?? '');
        $jumlah_tambah = (int)($_POST['jumlah_tambah'] ?? 0);

        if ($id_barang && $nama_barang && $jumlah_tambah > 0) {
            $stmt = $pdo->prepare("SELECT id, nama FROM barang WHERE id = ? AND nama = ?");
            $stmt->execute([$id_barang, $nama_barang]);
            if ($stmt->fetch()) {
                $_SESSION['restock_items'][] = [
                    'id_barang' => $id_barang,
                    'nama_barang' => $nama_barang,
                    'jumlah' => $jumlah_tambah
                ];
                $message = "✅ Item ditambahkan ke daftar.";
            } else {
                $message = "❌ Barang tidak ditemukan.";
            }
        } else {
            $message = "❌ Semua field wajib diisi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Return Barang - ServisKit</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #d35454;
            background-image: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCI+PGNpcmNsZSBjeD0iMTAiIGN5PSIxMCIgcj0iNSIgZmlsbD0iI2QzNTQ1NCIgc3Ryb2tlPSJub25lIi8+PC9zdmc+');
            background-repeat: repeat;
            margin: 0; padding: 0;
            display: flex; flex-direction: column; align-items: center; min-height: 100vh;
        }
        .header {
            width: 100%;
            background-color: #c0392b;
            color: white;
            padding: 15px 0;
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .navbar {
            width: 100%;
            background-color: white;
            display: flex;
            justify-content: space-between;
            padding: 10px 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .logo { font-size: 20px; color: #c0392b; font-weight: bold; }
        .slogan { font-size: 18px; color: #c0392b; font-weight: bold; }
        .container { margin-top: 20px; width: 90%; max-width: 500px; }
        .form-card, .summary-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #333; }
        input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .button-group { display: flex; gap: 10px; margin-top: 20px; flex-wrap: wrap; }
        button { 
            flex: 1; 
            padding: 10px 20px; 
            border: none; 
            border-radius: 5px; 
            font-weight: bold; 
            cursor: pointer; 
            text-align: center;
            min-width: 100px;
        }
        
        /* Warna Tombol Form (Hitam + Putih) */
        .btn-cancel, .btn-add, .btn-complete {
            background: #222; /* hitam pekat */
            color: white;
        }

        .btn-cancel:hover, .btn-add:hover, .btn-complete:hover {
            background: #333;
            transform: translateY(-2px);
        }

        /* Warna Tombol Ringkasan (Sesuai Gambar) */
        .btn-print {
            background: #e67e22; /* oranye */
            color: white;
        }

        .btn-done {
            background: #2980b9; /* biru tua */
            color: white;
        }

        .btn-print:hover {
            background: #d35454;
        }

        .btn-done:hover {
            background: #1a5276;
        }

        /* Warna Pesan Sukses (Sesuai Gambar) */
        .message {
            background: #2ecc71; /* hijau cerah */
            color: white; /* teks putih */
            text-align: center;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-weight: bold;
            display: <?php echo $message ? 'block' : 'none'; ?>;
        }

        /* Tabel Ringkasan */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .summary-table th, .summary-table td {
            padding: 10px;
            text-align: left;
            border: 1px solid #ddd;
        }
        .summary-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .summary-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }
    </style>
</head>
<body>

<?php if ($mode === 'summary'): ?>
    <!-- TAMPILAN RINGKASAN -->
    <div class="header">Selamat Datang</div>
    <div class="navbar">
        <div class="logo">ServisKit</div>
        <div class="slogan">Selalu menyediakan sparepart yang anda butuhkan</div>
    </div>
    <div class="container">
        <div class="summary-card">
            <?php if (!empty($message)): ?>
                <div class="message" style="background:#e74c3c;"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <table class="summary-table">
                <thead>
                    <tr>
                        <th>ID Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>✔️</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($items_to_show)): ?>
                        <?php foreach ($items_to_show as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['id_barang']); ?></td>
                                <td><?php echo htmlspecialchars($item['nama_barang']); ?></td>
                                <td><?php echo htmlspecialchars($item['jumlah']); ?></td>
                                <td><input type="checkbox" checked disabled></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">Tidak ada data.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="summary-actions">
                <button type="button" class="btn-print" onclick="window.print()">Cetak</button>
                <button type="button" class="btn-done" onclick="location.href='return.php'">Selesai</button>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- TAMPILAN FORM INPUT -->
    <div class="header">Selamat Datang</div>
    <div class="navbar">
        <div class="logo">ServisKit</div>
        <div class="slogan">Selalu menyediakan sparepart yang anda butuhkan</div>
    </div>
    <div class="container">
        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" action="">
                <input type="hidden" name="action" value="tambah_item">

                <div class="form-group">
                    <label for="id_barang">ID Barang</label>
                    <input type="text" id="id_barang" name="id_barang" 
                           placeholder="Masukkan ID Barang" required>
                </div>

                <div class="form-group">
                    <label for="nama_barang">Nama Barang</label>
                    <input type="text" id="nama_barang" name="nama_barang" 
                           placeholder="Masukkan Nama Barang" required>
                </div>

                <div class="form-group">
                    <label for="jumlah_tambah">Jumlah Tambahan</label>
                    <input type="number" id="jumlah_tambah" name="jumlah_tambah" 
                           min="1" placeholder="Jumlah stok yang ditambahkan" required>
                </div>

                <div class="button-group">
                    <button type="button" class="btn-cancel" onclick="handleBatal()">Batal</button>
                    <button type="button" class="btn-add" onclick="confirmTambah()">Tambah</button>
                    <button type="button" class="btn-complete" id="btnSelesai" onclick="submitSelesai()" disabled>Selesai</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Ambil jumlah item dari session (via PHP)
    const itemCount = <?php echo count($_SESSION['restock_items']); ?>;

    // Update tombol Selesai saat halaman dimuat
    updateSelesaiButton();

    function updateSelesaiButton() {
        const btn = document.getElementById('btnSelesai');
        if (itemCount > 0) {
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';
        } else {
            btn.disabled = true;
            btn.style.opacity = '0.6';
            btn.style.cursor = 'not-allowed';
        }
    }

    function confirmTambah() {
        const id = document.getElementById('id_barang').value.trim();
        const nama = document.getElementById('nama_barang').value.trim();
        const jumlah = document.getElementById('jumlah_tambah').value.trim();

        if (!id || !nama || !jumlah || jumlah <= 0) {
            alert("❌ Harap lengkapi semua data.");
            return;
        }

        const konfirmasi = confirm(
            `❓ Konfirmasi Penambahan\n\n` +
            `ID: ${id}\n` +
            `Nama: ${nama}\n` +
            `Jumlah: ${jumlah}\n\n` +
            `Apakah Anda yakin ingin menambahkan item ini?`
        );

        if (konfirmasi) {
            // Submit form
            document.querySelector('form').submit();
        }
    }

    function handleBatal() {
        const id = document.getElementById('id_barang').value.trim();
        const nama = document.getElementById('nama_barang').value.trim();
        const jumlah = document.getElementById('jumlah_tambah').value.trim();

        if (id || nama || jumlah) {
            if (confirm("❓ Apakah Anda yakin ingin membatalkan?\n\nSemua data yang belum disimpan akan hilang.")) {
                document.getElementById('id_barang').value = '';
                document.getElementById('nama_barang').value = '';
                document.getElementById('jumlah_tambah').value = '';
            }
        } else {
            document.getElementById('id_barang').value = '';
            document.getElementById('nama_barang').value = '';
            document.getElementById('jumlah_tambah').value = '';
        }
    }

    function submitSelesai() {
        // Redirect ke mode summary
        window.location.href = 'return.php?mode=summary';
    }
    </script>

<?php endif; ?>

</body>
</html>