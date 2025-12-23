<?php
include "koneksi.php";

$id = $_POST['id_user'];

mysqli_query($koneksi, "DELETE FROM tb_user WHERE id_user='$id'");

header("Location: index.php?halaman=hapus_sukses");
exit();
?>
