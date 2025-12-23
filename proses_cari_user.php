<?php
include "koneksi.php";

$id = $_POST['id_user'];

$cek = mysqli_query($koneksi, "SELECT * FROM tb_user WHERE id_user='$id'");
$data = mysqli_fetch_assoc($cek);

if ($data) {
    header("Location: index.php?halaman=update_input_baru&id=$id&nama_lama=".$data['nama_user']);
    exit();
} else {
    echo "<script>alert('ID User tidak ditemukan'); window.location='index.php?halaman=update_input_id';</script>";
}
?>
