<?php
include "koneksi.php";

$id = $_POST['id_user'];

$cek = mysqli_query($koneksi, "SELECT * FROM user WHERE id_user='$id'");
$data = mysqli_fetch_assoc($cek);

if ($data) {
    // kirim ke halaman update_input_baru
    header("Location: index.php?halaman=update_input_baru&id=$id&nama_lama=".$data['nama_user']);
} else {
    echo "ID tidak ditemukan";
}
?>
