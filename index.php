<?php
$halaman = isset($_GET['halaman']) ? $_GET['halaman'] : 'splash';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ServisKit - Selamat Datang</title>
    
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
</head>
<body>

    <?php if ($halaman == 'splash'): ?>
        <div class="splash-screen background-pattern">
            <div class="logo-text">ServiceKit</div>
            <i class="fas fa-wrench icon-wrench"></i> 
        </div>

        <script> 
            setTimeout(function() {
                window.location.href = '?halaman=beranda';
            }, 3000); 
        </script>

    <?php else: ?>
        <div class="header-top">Selamat Datang</div>
        <div class="header-sub">
            <div class="brand-name">ServisKit</div>
            <div class="tagline">Selalu menyediakan sparepart yang anda butuhkan</div>
        </div>

        <div class="main-container background-pattern">
            <div class="white-card">
                
                <?php if ($halaman == 'beranda'): ?>
                    <div class="layout-home">
                        <a href="?halaman=kelola" class="btn btn-center">Kelola Akun</a>
                        <button class="btn btn-left">Laporan Keuangan</button>
                        <button class="btn btn-right">Laporan stok</button>
                    </div>

                <?php elseif ($halaman == 'kelola'): ?>
                    <div class="layout-grid">
                        <a href="?halaman=beranda" class="btn">Batal</a>
                        <a href="?halaman=hapus_input" class="btn">Hapus</a>
                        <a href="?halaman=update_input_id" class="btn">Update Akun</a>
                        <a href="?halaman=tambah_input" class="btn">Tambah</a>
                    </div>

                <?php elseif ($halaman == 'hapus_input'): ?>
                    <form method="post" action="proses_hapus.php">
<div class="layout-form">
    <div class="form-title">Masukan Id User</div>

    <div class="input-container spacer-large">
        <div class="input-group">
            <label>Id User</label>
            <input type="text" name="id_user" required>
        </div>
    </div>

    <button type="submit" class="btn">Konfirmasi</button>
</div>
</form>

                <?php elseif ($halaman == 'hapus_sukses'): ?>
                    <div class="layout-message">
                        <div class="message-text">Data User Berhasil Dihapus.</div>
                        <a href="?halaman=kelola" class="btn">Selesai</a>
                    </div>

                <?php elseif ($halaman == 'tambah_input'): ?>
                   <form method="post" action="proses_tambah.php">
<div class="layout-form">
    <div class="form-title">Tambah User</div>

    <div class="input-container">
        <div class="input-group">
            <label>Id_User</label>
            <input type="text" name="id_user" required>
        </div>

        <div class="input-group">
            <label>Nama_User</label>
            <input type="text" name="nama_user" required>
        </div>

        <div class="input-group">
            <label>Role</label>
            <input type="text" name="role" required>
        </div>
    </div>

    <div class="btn-confirm-wrapper">
        <button type="submit" class="btn">Konfirmasi</button>
    </div>
</div>
</form>

                <?php elseif ($halaman == 'tambah_sukses'): ?>
                    <div class="layout-message">
                        <div class="message-text">Data User Berhasil Ditambah</div>
                        <a href="?halaman=kelola" class="btn">Selesai</a>
                    </div>

                <?php elseif ($halaman == 'update_input_id'): ?>
                    <form method="post" action="proses_cari_user.php">
                    <div class="layout-form">
                        <div class="form-title">Masukan ID User</div>
                        <div class="input-container spacer-large">
                            <div class="input-group">
                            <label>ID_USER</label>
                            <input type="text" name="id_user" required>
                        </div>
                        </div>
                       <button type="submit" class="btn">Konfirmasi</button>
                    </div>
                    </form>

                <?php elseif ($halaman == 'update_input_baru'): ?>
                    <div class="layout-form">
                        <div class="form-title">Update User</div>
                        <div class="input-container">
                            <div class="input-group"><label>Nama_User_Lama</label><input type="text" placeholder="Value"></div>
                            <div class="input-group"><label>Nama_User_Baru</label><input type="text" placeholder="Value"></div>
                        </div>
                        <div class="btn-confirm-wrapper"><a href="?halaman=update_sukses" class="btn">Konfirmasi</a></div>
                    </div>

                <?php elseif ($halaman == 'update_sukses'): ?>
                    <div class="layout-message">
                        <div class="message-text">Data User Berhasil Diubah</div>
                        <a href="?halaman=kelola" class="btn">Selesai</a>
                    </div>

                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

</body>
</html>