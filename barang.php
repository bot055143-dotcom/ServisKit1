<?php
// File ini hanya menangani logika CRUD
// Tampilan bisa dibuat lebih lengkap jika diperlukan
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

include 'config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['id'])) {
        // Edit
        $id = $_POST['id'];
        $kode = $_POST['kode'];
        $nama = $_POST['nama'];
        $merek = $_POST['merek'];
        $hb = $_POST['harga_beli'];
        $hj = $_POST['harga_jual'];
        $stok = $_POST['stok'];
        $lokasi = $_POST['lokasi'];
        $kategori = $_POST['kategori'];
        $koneksi->query("UPDATE barang SET kode='$kode', nama='$nama', merek='$merek', harga_beli='$hb', harga_jual='$hj', stok='$stok', lokasi='$lokasi', kategori='$kategori' WHERE id=$id");
    } else {
        // Tambah
        $kode = $_POST['kode'];
        $nama = $_POST['nama'];
        $merek = $_POST['merek'];
        $hb = $_POST['harga_beli'];
        $hj = $_POST['harga_jual'];
        $stok = $_POST['stok'];
        $lokasi = $_POST['lokasi'];
        $kategori = $_POST['kategori'];
        $koneksi->query("INSERT INTO barang (kode, nama, merek, harga_beli, harga_jual, stok, lokasi, kategori) VALUES ('$kode', '$nama', '$merek', '$hb', '$hj', '$stok', '$lokasi', '$kategori')");
    }
    header("Location: dashboard.php?success=Barang+berhasil+disimpan!");
    exit;
}

if (isset($_GET['hapus'])) {
    $koneksi->query("DELETE FROM barang WHERE id=" . $_GET['hapus']);
    header("Location: dashboard.php?success=Barang+berhasil+dihapus!");
    exit;
}
?>