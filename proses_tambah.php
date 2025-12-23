<?php
include "koneksi.php";

$nama = $_POST['nama_user'];
$role = $_POST['role'];

$query = "INSERT INTO tb_akun (nama_user, role)
          VALUES ('$nama', '$role')";

mysqli_query($koneksi, $query);

header("Location: index.php?halaman=tambah_sukses");
exit();
?>
