
<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

$id_user = (int) $_SESSION['id_user'];
$pesan = "";
$jenis_pesan = "";

// PROSES SIMPAN TEMA
if (isset($_POST['simpan_tema'])) {

    $tema = $_POST['theme_preference'] ?? 'light';

    if ($tema === 'light' || $tema === 'dark') {

        $stmt = mysqli_prepare($conn, "
            UPDATE user
            SET theme_preference = ?
            WHERE id_user = ?
        ");

        mysqli_stmt_bind_param($stmt, "si", $tema, $id_user);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['theme'] = $tema;

            $pesan = "Pengaturan tema berhasil disimpan!";
            $jenis_pesan = "success";
        } else {
            $pesan = "Gagal menyimpan pengaturan tema.";
            $jenis_pesan = "error";
        }

        mysqli_stmt_close($stmt);
    }
}

// AMBIL DATA AKUN TERBARU
$stmt = mysqli_prepare($conn, "
    SELECT username, role, theme_preference
    FROM user
    WHERE id_user = ?
");

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {
    session_destroy();
    header("Location: ../index.php");
    exit;
}

$tema_aktif = $user['theme_preference'] ?? 'light';
$dark_mode = ($tema_aktif === 'dark');
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pengaturan - Inventori Hotel</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f5f9fc;
    color: #334155;
    transition: 0.25s;
}

/* SIDEBAR */

.sidebar {
    width: 230px;
    height: 100vh;
    background: #b9e0f5;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 15px;
    overflow-y: auto;
    transition: 0.25s;
}

.logo {
    font-size: 21px;
    font-weight: bold;
    color: #244b66;
    margin-bottom: 35px;
    padding-left: 10px;
}

.menu-title {
    font-size: 11px;
    color: #52758d;
    margin: 20px 10px 10px;
    font-weight: bold;
}

.sidebar a {
    display: block;
    text-decoration: none;
    color: #35566c;
    padding: 12px;
    border-radius: 9px;
    margin-bottom: 5px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: white;
    color: #2677a8;
    font-weight: bold;
}

/* MAIN */

.main {
    margin-left: 230px;
    padding: 30px;
}

.header {
    margin-bottom: 25px;
}

.header h2 {
    color: #244b66;
    font-size: 25px;
    margin-bottom: 7px;
}

.header p {
    color: #8495a5;
    font-size: 14px;
}

/* CARD */

.card {
    background: white;
    border-radius: 13px;
    padding: 25px;
    margin-bottom: 22px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
    transition: 0.25s;
}

.card h3 {
    color: #315a76;
    font-size: 17px;
    margin-bottom: 8px;
}

.description {
    color: #8495a5;
    font-size: 13px;
    margin-bottom: 22px;
}

/* PROFIL */

.profile-row {
    display: flex;
    align-items: center;
    gap: 17px;
}

.avatar {
    width: 58px;
    height: 58px;
    background: #e5f4fc;
    color: #4286ad;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    font-weight: bold;
}

.profile-info h4 {
    color: #315a76;
    margin-bottom: 6px;
}

.profile-info p {
    color: #8495a5;
    font-size: 13px;
}

.role {
    display: inline-block;
    background: #edf7fc;
    color: #4286ad;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
    margin-top: 7px;
}

/* TEMA */

.theme-options {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.theme-option {
    flex: 1;
    min-width: 170px;
    border: 2px solid #e2eaf0;
    border-radius: 10px;
    padding: 17px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
}

.theme-option.selected {
    border-color: #78bce3;
    background: #f2faff;
}

.theme-option input {
    accent-color: #65b2df;
    width: 17px;
    height: 17px;
}

.theme-option strong {
    color: #315a76;
    font-size: 14px;
}

.theme-option p {
    color: #8495a5;
    font-size: 12px;
    margin-top: 5px;
}

.btn {
    border: none;
    background: #78bce3;
    color: white;
    padding: 12px 22px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 20px;
}

.btn:hover {
    background: #58a8d5;
}

/* INFORMASI */

.app-info {
    display: flex;
    justify-content: space-between;
    padding: 13px 0;
    border-bottom: 1px solid #edf1f4;
    font-size: 14px;
}

.app-info:last-child {
    border-bottom: none;
}

.app-info span:first-child {
    color: #8495a5;
}

.app-info span:last-child {
    color: #315a76;
    font-weight: bold;
}

/* ALERT */

.alert {
    padding: 13px 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.success {
    background: #e4f6eb;
    color: #287747;
}

.error {
    background: #fdeaea;
    color: #b83b3b;
}

/* =========================
   DARK MODE
========================= */

body.dark-mode {
    background: #17212b;
    color: #e2e8f0;
}

body.dark-mode .sidebar {
    background: #1e3445;
}

body.dark-mode .logo {
    color: #e0f2fe;
}

body.dark-mode .menu-title {
    color: #a5c7dc;
}

body.dark-mode .sidebar a {
    color: #d5e8f5;
}

body.dark-mode .sidebar a:hover,
body.dark-mode .sidebar a.active {
    background: #304d63;
    color: white;
}

body.dark-mode .header h2,
body.dark-mode .card h3,
body.dark-mode .profile-info h4 {
    color: #d8efff;
}

body.dark-mode .header p,
body.dark-mode .description,
body.dark-mode .profile-info p {
    color: #a0b5c5;
}

body.dark-mode .card {
    background: #243443;
    box-shadow: none;
}

body.dark-mode .avatar {
    background: #304d63;
    color: #c5e8ff;
}

body.dark-mode .role {
    background: #304d63;
    color: #c5e8ff;
}

body.dark-mode .theme-option {
    background: #243443;
    border-color: #405568;
}

body.dark-mode .theme-option.selected {
    background: #304d63;
    border-color: #78bce3;
}

body.dark-mode .theme-option strong {
    color: #e0f2fe;
}

body.dark-mode .theme-option p {
    color: #a0b5c5;
}

body.dark-mode .app-info {
    border-color: #405568;
}

body.dark-mode .app-info span:first-child {
    color: #a0b5c5;
}

body.dark-mode .app-info span:last-child {
    color: #d8efff;
}

/* RESPONSIVE */

@media (max-width: 700px) {

    .sidebar {
        width: 170px;
        padding: 20px 10px;
    }

    .main {
        margin-left: 170px;
        padding: 18px 12px;
    }

    .card {
        padding: 17px;
    }

    .header h2 {
        font-size: 21px;
    }
}

</style>

</head>

<body class="<?= $dark_mode ? 'dark-mode' : '' ?>">

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">INVENTORI</div>

    <div class="menu-title">MENU UTAMA</div>

    <a href="../dashboard.php">Dashboard</a>
    <a href="barang_masuk.php">Barang Masuk</a>
    <a href="barang_keluar.php">Barang Keluar</a>
    <a href="stock_opname.php">Stock Opname</a>
    <a href="all_item.php">All Item</a>

    <div class="menu-title">PENGATURAN</div>

    <a href="pengaturan.php" class="active">Pengaturan</a>

    <?php if ($_SESSION['role'] === 'admin') : ?>
        <a href="manajemen_user.php">Manajemen User</a>
    <?php endif; ?>

    <a href="../logout.php">Keluar</a>

</div>

<!-- MAIN -->

<div class="main">

    <div class="header">
        <h2>Pengaturan</h2>
        <p>Kelola informasi akun dan tampilan aplikasi.</p>
    </div>

    <?php if ($pesan != "") : ?>
        <div class="alert <?= $jenis_pesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- PROFIL AKUN -->

    <div class="card">

        <h3>Profil Akun</h3>

        <p class="description">
            Informasi akun yang sedang digunakan.
        </p>

        <div class="profile-row">

            <div class="avatar">
                <?= strtoupper(substr($user['username'], 0, 1)) ?>
            </div>

            <div class="profile-info">

                <h4><?= htmlspecialchars($user['username']) ?></h4>

                <p>Akun pengguna Inventori Hotel</p>

                <span class="role">
                    <?= strtoupper(htmlspecialchars($user['role'])) ?>
                </span>

            </div>

        </div>

    </div>

    <!-- PENGATURAN TEMA -->

    <div class="card">

        <h3>Pengaturan Tampilan</h3>

        <p class="description">
            Pilih tema tampilan aplikasi yang kamu inginkan.
        </p>

        <form method="POST">

            <div class="theme-options">

                <label class="theme-option <?= $tema_aktif === 'light' ? 'selected' : '' ?>">

                    <input
                        type="radio"
                        name="theme_preference"
                        value="light"
                        <?= $tema_aktif === 'light' ? 'checked' : '' ?>
                        onchange="ubahPilihan(this)"
                    >

                    <div>
                        <strong>Light Mode</strong>
                        <p>Tampilan terang dan bersih.</p>
                    </div>

                </label>

                <label class="theme-option <?= $tema_aktif === 'dark' ? 'selected' : '' ?>">

                    <input
                        type="radio"
                        name="theme_preference"
                        value="dark"
                        <?= $tema_aktif === 'dark' ? 'checked' : '' ?>
                        onchange="ubahPilihan(this)"
                    >

                    <div>
                        <strong>Dark Mode</strong>
                        <p>Tampilan dengan nuansa gelap.</p>
                    </div>

                </label>

            </div>

            <button type="submit" name="simpan_tema" class="btn">
                Simpan Pengaturan
            </button>

        </form>

    </div>

    <!-- INFORMASI APLIKASI -->

    <div class="card">

        <h3>Informasi Aplikasi</h3>

        <p class="description">
            Informasi mengenai sistem inventori.
        </p>

        <div class="app-info">
            <span>Nama Aplikasi</span>
            <span>Inventori Hotel</span>
        </div>

        <div class="app-info">
            <span>Versi Aplikasi</span>
            <span>1.0</span>
        </div>

        <div class="app-info">
            <span>Jenis Sistem</span>
            <span>Warehouse Inventory</span>
        </div>

    </div>

</div>

<script>
function ubahPilihan(input) {

    document.querySelectorAll('.theme-option').forEach(function(label) {
        label.classList.remove('selected');
    });

    input.closest('.theme-option').classList.add('selected');
}
</script>

</body>
</html>
