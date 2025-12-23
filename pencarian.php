<?php
session_start();

// Cek login sebagai kasir
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'kasir') {
    header("Location: ../login.php");
    exit;
}

require_once '../config/koneksi.php';

$hasil = [];
$keyword = '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $keyword = trim($_GET['q'] ?? '');

    if (!empty($keyword)) {
        // Cari berdasarkan id (angka) atau nama
        $stmt = $koneksi->prepare("
            SELECT id AS id_barang, nama AS nama_barang, stok, gambar 
            FROM barang 
            WHERE id LIKE ? OR nama LIKE ?
        ");
        $cari = "%$keyword%";
        $stmt->bind_param("ss", $cari, $cari);
        $stmt->execute();
        $result = $stmt->get_result();
        $hasil = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pencarian Barang - ServisKit</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: url('https://via.placeholder.com/1920x1080?text=Red+Pattern') repeat;
            background-color: #d32f2f;
            background-image: 
                linear-gradient(rgba(255,255,255,0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px);
            background-size: 20px 20px;
            color: white;
            padding: 20px;
        }

        .btn-kembali {
            position: absolute;
            top: 20px;
            left: 20px;
            background: #333;
            color: white;
            padding: 6px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            z-index: 10;
        }

        .search-container {
            display: flex;
            justify-content: center;
            margin: 30px auto;
            max-width: 500px;
        }

        .search-box {
            position: relative;
            width: 100%;
            max-width: 400px;
        }

        .search-box input[type="text"] {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 6px 0 0 6px;
            font-size: 14px;
            outline: none;
        }

        .search-box button {
            position: absolute;
            right: 0;
            top: 0;
            height: 100%;
            width: 40px;
            background: #d32f2f;
            color: white;
            border: none;
            border-radius: 0 6px 6px 0;
            cursor: pointer;
            font-size: 16px;
        }

        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 8px rgba(0,0,0,0.05);
            color: black;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .product-card {
            border: 1px solid #eee;
            border-radius: 8px;
            overflow: hidden;
            padding: 15px;
            text-align: center;
            position: relative;
            transition: border 0.2s;
        }

        .product-card:hover {
            border: 1px solid #d32f2f;
        }

        .product-image {
            width: 100%;
            height: 150px;
            object-fit: contain;
            background: #fafafa;
            margin-bottom: 10px;
        }

        .product-name {
            font-weight: bold;
            margin-bottom: 5px;
            font-size: 16px;
            line-height: 1.3;
        }

        .product-stok {
            color: #666;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .add-btn {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: none;
            border: none;
            font-size: 18px;
            color: #333;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 4px;
            transition: background 0.2s;
        }

        .add-btn:hover {
            background: #f0f0f0;
        }

        .add-btn:active {
            transform: scale(0.95);
        }

        .no-result {
            text-align: center;
            padding: 40px;
            color: #666;
            font-size: 16px;
        }

        @media (max-width: 768px) {
            .grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
            .search-box input[type="text"] {
                padding: 8px 10px;
            }
        }
    </style>
</head>
<body>

    <!-- Tombol Kembali -->
    <a href="dashboard.php" class="btn-kembali">Kembali</a>

    <!-- Search Box -->
    <div class="search-container">
        <div class="search-box">
            <form method="GET">
                <input type="text" name="q" placeholder="Cari ID atau Nama Barang" value="<?= htmlspecialchars($keyword) ?>">
                <button type="submit">🔍</button>
            </form>
        </div>
    </div>

    <!-- Container Hasil -->
    <div class="container">
        <?php if (!empty($hasil)): ?>
            <div class="grid">
                <?php foreach ($hasil as $barang): ?>
                    <div class="product-card">
                        <img src="../Assets/images/<?= htmlspecialchars($barang['gambar']) ?>" alt="<?= htmlspecialchars($barang['nama_barang']) ?>" class="product-image">
                        <div class="product-name"><?= htmlspecialchars($barang['nama_barang']) ?></div>
                        <div class="product-stok">Stok: <?= $barang['stok'] ?></div>
                        <!-- Kirim ke TAMBAH.PHP -->
                        <button class="add-btn" data-id="<?= $barang['id_barang'] ?>" onclick="tambahKeKeranjang(this)">+</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($keyword !== ''): ?>
            <div class="no-result">
                ❌ Tidak ditemukan barang "<strong><?= htmlspecialchars($keyword) ?></strong>"
            </div>
        <?php else: ?>
            <div class="no-result">
                🔍 Masukkan kata kunci untuk mencari barang
            </div>
        <?php endif; ?>
    </div>

    <!-- Script AJAX → ke TAMBAH.PHP -->
    <script>
function tambahKeKeranjang(button) {
    const id_barang = button.getAttribute('data-id');
    const originalText = button.textContent;
    
    button.textContent = '✓';
    button.disabled = true;
    button.style.color = '#4CAF50';
    button.style.backgroundColor = 'transparent';

    fetch('ajax_tambah.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
    },
    body: 'id_barang=' + encodeURIComponent(id_barang)
})
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            setTimeout(() => {
                button.textContent = '+';
                button.disabled = false;
                button.style.color = '#333';
                button.style.backgroundColor = 'transparent';
            }, 1000);
        } else {
            alert(data.message || 'Gagal menambahkan');
            button.textContent = originalText;
            button.disabled = false;
            button.style.color = '#333';
            button.style.backgroundColor = 'transparent';
        }
    })
    .catch(error => {
        alert('Error: ' + error.message);
        button.textContent = originalText;
        button.disabled = false;
        button.style.color = '#333';
        button.style.backgroundColor = 'transparent';
    });
}
</script>

</body>
</html>