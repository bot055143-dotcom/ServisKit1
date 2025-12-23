<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'kasir') {
    header("Location: login.php");
    exit;
}

include '../config/koneksi.php'; // Perhatikan path relatif

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Ambil action
$action = $_POST['action'] ?? '';

if ($action === 'batal') {
    $_SESSION['keranjang'] = [];
    header("Location: dashboard.php");
    exit;

} elseif ($action === 'tambah') {
    $id_barang = $_POST['id_barang'] ?? null;
    $jumlah = (int)($_POST['jumlah_barang'] ?? 0);

    if (!$id_barang || $jumlah <= 0) {
        $_SESSION['error'] = "Data tidak valid!";
        header("Location: dashboard.php");
        exit;
    }

    $barang = $koneksi->query("SELECT id, nama, harga_jual, stok FROM barang WHERE id = '$id_barang'")->fetch_assoc();

    if (!$barang) {
        $_SESSION['error'] = "Barang tidak ditemukan!";
        header("Location: dashboard.php");
        exit;
    }

    if ($jumlah > $barang['stok']) {
        $_SESSION['error'] = "Stok tidak cukup! Stok tersedia: " . $barang['stok'];
        header("Location: dashboard.php");
        exit;
    }

    $_SESSION['keranjang'][] = [
        'id' => $barang['id'],
        'nama' => $barang['nama'],
        'harga' => $barang['harga_jual'],
        'jumlah' => $jumlah,
        'subtotal' => $barang['harga_jual'] * $jumlah
    ];

    $_SESSION['success'] = "Barang berhasil ditambahkan ke keranjang!";
    header("Location: dashboard.php");
    exit;

} elseif ($action === 'selesai') {
    if (empty($_SESSION['keranjang'])) {
        $_SESSION['error'] = "Keranjang kosong!";
        header("Location: ../dashboard.php"); 
        exit;
    }

    $koneksi->autocommit(FALSE);

    try {
        $total = 0;
        foreach ($_SESSION['keranjang'] as $item) {
            $total += $item['subtotal'];
        }

        $koneksi->query("INSERT INTO transaksi (id_kasir, total, tanggal) 
                         VALUES ({$_SESSION['user_id']}, $total, NOW())");
        $transaksi_id = $koneksi->insert_id;

        foreach ($_SESSION['keranjang'] as $item) {
            $koneksi->query("INSERT INTO detail_transaksi (id_transaksi, id_barang, jumlah, subtotal) 
                             VALUES ($transaksi_id, '{$item['id']}', {$item['jumlah']}, {$item['subtotal']})");

            $koneksi->query("UPDATE barang SET stok = stok - {$item['jumlah']} WHERE id = '{$item['id']}'");
        }

        $koneksi->commit();
        $_SESSION['keranjang'] = [];
        $_SESSION['success'] = "Transaksi berhasil diproses!";
        header("Location: dashboard.php");
        exit;

    } catch (Exception $e) {
        $koneksi->rollback();
        $_SESSION['error'] = "Gagal memproses transaksi.";
        header("Location: dashboard.php");
        exit;
    }

} else {
    header("Location: dashboard.php");
    exit;
}
?>