<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'kasir') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']);
    exit;
}

require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan']);
    exit;
}

if (empty($_POST['id_barang'])) {
    echo json_encode(['status' => 'error', 'message' => 'ID Barang tidak diberikan']);
    exit;
}

$id_barang = (int)$_POST['id_barang'];
if ($id_barang <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'ID Barang tidak valid']);
    exit;
}

$jumlah = 1;
$username = $_SESSION['username'];

$stmt = $koneksi->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    echo json_encode(['status' => 'error', 'message' => 'User tidak ditemukan']);
    exit;
}

$id_kasir = $user['id'];

if (!isset($_SESSION['id_transaksi'])) {
    $stmt = $koneksi->prepare("INSERT INTO transaksi (id_kasir, tanggal, total) VALUES (?, NOW(), 0)");
    $stmt->bind_param('i', $id_kasir);
    if (!$stmt->execute()) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal membuat transaksi']);
        exit;
    }
    $_SESSION['id_transaksi'] = $koneksi->insert_id;
    $stmt->close();
}

$id_transaksi = $_SESSION['id_transaksi'];

$stmt = $koneksi->prepare("SELECT nama, stok, harga_jual FROM barang WHERE id = ?");
$stmt->bind_param('i', $id_barang);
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

$stmt = $koneksi->prepare("SELECT jumlah FROM detail_transaksi WHERE id_transaksi = ? AND id_barang = ?");
$stmt->bind_param('ii', $id_transaksi, $id_barang);
$stmt->execute();
$detail = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($detail) {
    $jumlah_baru = $detail['jumlah'] + $jumlah;
    $subtotal_baru = $barang['harga_jual'] * $jumlah_baru;
    $stmt = $koneksi->prepare("UPDATE detail_transaksi SET jumlah = ?, subtotal = ? WHERE id_transaksi = ? AND id_barang = ?");
    $stmt->bind_param('iddii', $jumlah_baru, $subtotal_baru, $id_transaksi, $id_barang);
} else {
    $stmt = $koneksi->prepare("INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah, subtotal) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiid', $id_transaksi, $id_barang, $jumlah, $subtotal);
}

if ($stmt && $stmt->execute()) {
    // ✅ HITUNG ULANG TOTAL TRANSAKSI
    $stmt_total = $koneksi->prepare("SELECT SUM(subtotal) as total FROM detail_transaksi WHERE id_transaksi = ?");
    $stmt_total->bind_param("i", $id_transaksi);
    $stmt_total->execute();
    $result_total = $stmt_total->get_result()->fetch_assoc();
    $stmt_total->close();

    $total_baru = (float)$result_total['total'];

    // ✅ UPDATE TOTAL DI TABEL TRANSAKSI
    $stmt_update = $koneksi->prepare("UPDATE transaksi SET total = ? WHERE id = ?");
    $stmt_update->bind_param("di", $total_baru, $id_transaksi);
    $stmt_update->execute();
    $stmt_update->close();

    echo json_encode(['status' => 'success', 'message' => 'Barang berhasil ditambahkan ke transaksi']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan data ke transaksi']);
}

if ($stmt) {
    $stmt->close();
}
?>