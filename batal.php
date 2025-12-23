<?php
session_start();
unset($_SESSION['id_transaksi']); // Hapus transaksi sementara
header("Location: dashboard.php");
exit;
?>