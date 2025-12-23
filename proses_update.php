<?php
include "koneksi.php";

$id       = $_POST['id_user'];
$nama_lama = $_POST['nama_lama'];
$nama_baru = $_POST['nama_baru'];


mysqli_query($koneksi, "UPDATE user SET nama_user='$nama_baru' WHERE id_user='$id'");

header("Location: index.php?halaman=update_sukses");
exit();
?>
