<?php
session_start();

// Cek login sebagai kasir
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'kasir') {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']);
        exit;
    }
    header("Location: ../login.php");
    exit;
}

require_once '../config/koneksi.php';

// ================================
// MODE AJAX: Tambah barang via tombol "+"
// ================================
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id_barang'])) {
        $id_barang = intval($_POST['id_barang']);
        $jumlah = 1;
        $username = $_SESSION['username'];

        // Ambil id_kasir
        $stmt = $koneksi->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            echo json_encode(['status' => 'error', 'message' => 'User tidak ditemukan']);
            exit;
        }

        $id_kasir = $user['id'];

        // Buat transaksi jika belum ada
        if (!isset($_SESSION['id_transaksi'])) {
            $stmt = $koneksi->prepare("INSERT INTO transaksi (id_kasir, tanggal, total) VALUES (?, NOW(), 0)");
            $stmt->bind_param("i", $id_kasir);
            if (!$stmt->execute()) {
                echo json_encode(['status' => 'error', 'message' => 'Gagal buat transaksi']);
                exit;
            }
            $_SESSION['id_transaksi'] = $koneksi->insert_id;
            $stmt->close();
        }

        $id_transaksi = $_SESSION['id_transaksi'];

        // Ambil data barang
        $stmt = $koneksi->prepare("SELECT nama, stok, harga_jual FROM barang WHERE id = ?");
        $stmt->bind_param("i", $id_barang);
        $stmt->execute();
        $barang = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$barang) {
            echo json_encode(['status' => 'error', 'message' => 'Barang tidak ditemukan']);
            exit;
        }

        if ($barang['stok'] < $jumlah) {
            echo json_encode(['status' => 'error', 'message' => 'Stok tidak cukup']);
            exit;
        }

        $subtotal = $barang['harga_jual'] * $jumlah;

        // Cek apakah sudah ada di detail_transaksi
        $stmt = $koneksi->prepare("SELECT jumlah FROM detail_transaksi WHERE id_transaksi = ? AND id_barang = ?");
        $stmt->bind_param("ii", $id_transaksi, $id_barang);
        $stmt->execute();
        $detail = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($detail) {
            $jumlah_baru = $detail['jumlah'] + $jumlah;
            $subtotal_baru = $barang['harga_jual'] * $jumlah_baru;
            $stmt = $koneksi->prepare("UPDATE detail_transaksi SET jumlah = ?, subtotal = ? WHERE id_transaksi = ? AND id_barang = ?");
            $stmt->bind_param("iddii", $jumlah_baru, $subtotal_baru, $id_transaksi, $id_barang);
        } else {
            $stmt = $koneksi->prepare("INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah, subtotal) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiid", $id_transaksi, $id_barang, $jumlah, $subtotal);
        }

        if ($stmt && $stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Barang ditambahkan']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan']);
        }

        if ($stmt) $stmt->close();
        exit; // ✅ PASTIKAN EXIT DI SINI
    }
}

// ================================
// MODE BIASA: Tampilkan form HTML
// ================================
$pesan = '';
$nama = $_SESSION['nama'] ?? 'Kasir';
$username = $_SESSION['username'];

// Ambil id_kasir dari tabel users
$stmt_user = $koneksi->prepare("SELECT id FROM users WHERE username = ?");
$stmt_user->bind_param("s", $username);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();
$stmt_user->close();

if (!$user) {
    die("User tidak ditemukan!");
}

$id_kasir = $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_barang = trim($_POST['id_barang'] ?? '');
    $jumlah = trim($_POST['jumlah'] ?? '');

    if (empty($id_barang) || empty($jumlah) || !is_numeric($jumlah) || $jumlah <= 0) {
        $pesan = "Isi Id_Barang dan Jumlah_Barang dengan benar!";
    } else {
        if (!isset($_SESSION['id_transaksi'])) {
            $stmt_trans = $koneksi->prepare("INSERT INTO transaksi (id_kasir, tanggal, total) VALUES (?, NOW(), 0)");
            $stmt_trans->bind_param("i", $id_kasir);
            if ($stmt_trans->execute()) {
                $_SESSION['id_transaksi'] = $koneksi->insert_id;
                $pesan = "Transaksi baru dibuat! ID: " . $_SESSION['id_transaksi'];
            } else {
                $pesan = "Gagal membuat transaksi: " . $stmt_trans->error;
                $stmt_trans->close();
                goto end;
            }
            $stmt_trans->close();
        }

        $id_transaksi = $_SESSION['id_transaksi'];

        $stmt = $koneksi->prepare("INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $id_transaksi, $id_barang, $jumlah);

        if ($stmt->execute()) {
            $pesan = "Barang berhasil ditambahkan!";
            $id_barang = '';
            $jumlah = '';
        } else {
            $pesan = "Gagal menyimpan data: " . $stmt->error;
        }
        $stmt->close();
    }
}
end:
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tambah Barang - ServisKit</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; font-family:Arial,sans-serif; }
        body { background:url('../Assets/images/bgc.jpeg') no-repeat center center fixed; background-size:cover; }
        .header-title { text-align:center; font-size:40px; font-weight:900; margin-top:25px; color:white; text-shadow:0 0 5px black; }
        .top-banner { margin-top:20px; width:100%; background:white; padding:18px 50px; display:flex; justify-content:space-between; align-items:center; }
        .top-banner div { font-size:26px; font-weight:bold; color:red; }
        .form-box { width:520px; background:white; margin:30px auto; padding:40px; border-radius:12px; box-shadow:0 0 15px rgba(0,0,0,0.2); }
        label { font-weight:bold; display:block; font-size:16px; margin-bottom:5px; }
        input { width:100%; padding:12px; border:1px solid #ccc; margin-bottom:20px; border-radius:6px; font-size:15px; }
        .btn-group { display:flex; flex-direction:column; gap:15px; text-align:center; margin-top:10px; }
        .row { display:flex; justify-content:center; gap:25px; }
        .btn { background:#222; color:white; border:none; padding:10px 22px; border-radius:6px; cursor:pointer; min-width:110px; font-size:14px; text-decoration:none; display:inline-block; text-align:center; }
        .btn:hover { background:#444; }
        .pesan { padding:10px; margin-bottom:20px; border-radius:6px; text-align:center; font-weight:bold; }
        .pesan.sukses { background-color:#d4edda; color:#155724; }
        .pesan.error { background-color:#f8d7da; color:#721c24; }
    </style>
</head>
<body>

    <h1 class="header-title">Selamat Datang</h1>
    <div class="top-banner">
        <div>ServisKit</div>
        <div>Selalu menyediakan sparepart yang anda butuhkan</div>
    </div>

    <div class="form-box">
        <?php if ($pesan): ?>
            <div class="pesan <?= strpos($pesan, 'berhasil') !== false ? 'sukses' : 'error' ?>">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label>Id_Barang</label>
            <input type="text" name="id_barang" placeholder="Masukkan ID Barang" 
                   value="<?= htmlspecialchars($_POST['id_barang'] ?? '') ?>">

            <label>Jumlah_Barang</label>
            <input type="number" name="jumlah" placeholder="Masukkan Jumlah" min="1"
                   value="<?= htmlspecialchars($_POST['jumlah'] ?? '') ?>">

            <div class="btn-group">
                <div class="row">
                    <a href="batal.php" class="btn">Batal</a>
                    <button type="submit" class="btn">Tambah</button>
                    <a href="selesai.php" class="btn">Selesai</a>
                </div>
                <div class="row">
                    <a href="pencarian.php" class="btn">Pencarian</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Script AJAX untuk tombol "+" di pencarian.php -->
    <script>
    function tambahBarangAJAX(id_barang) {
        fetch('tambah.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'id_barang=' + encodeURIComponent(id_barang)
        })
        .then(response => response.json())
        .then(data => {
            if (data.status !== 'success') {
                alert(data.message || 'Gagal menambahkan');
            }
        })
        .catch(error => {
            alert('Koneksi gagal: ' + error.message);
        });
    }
    </script>

</body>
</html>