
<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: ../index.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

$pesan = "";
$jenis_pesan = "";

// TAMBAH USER
if (isset($_POST['tambah_user'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $id_departemen = !empty($_POST['id_departemen'])
        ? $_POST['id_departemen']
        : null;

    $cek = mysqli_prepare(
        $conn,
        "SELECT id_user FROM user WHERE username = ?"
    );
    mysqli_stmt_bind_param($cek, "s", $username);
    mysqli_stmt_execute($cek);
    $hasil_cek = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil_cek) > 0) {
        $pesan = "Username sudah digunakan!";
        $jenis_pesan = "error";
    } elseif ($username === "" || $password === "") {
        $pesan = "Username dan password wajib diisi!";
        $jenis_pesan = "error";
    } elseif (!in_array($role, ['admin', 'user'], true)) {
        $pesan = "Role tidak valid!";
        $jenis_pesan = "error";
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $query = mysqli_prepare(
            $conn,
            "INSERT INTO user
            (username, password, role, id_departemen, theme_preference, is_active)
            VALUES (?, ?, ?, ?, 'light', 1)"
        );

        mysqli_stmt_bind_param(
            $query,
            "sssi",
            $username,
            $password_hash,
            $role,
            $id_departemen
        );

        if (mysqli_stmt_execute($query)) {
            $pesan = "Pengguna berhasil ditambahkan!";
            $jenis_pesan = "success";
        } else {
            $pesan = "Gagal menambahkan pengguna.";
            $jenis_pesan = "error";
        }
    }
}

// AKTIFKAN / NONAKTIFKAN USER
if (isset($_GET['ubah_status'])) {
    $id = (int) $_GET['ubah_status'];

    if ($id !== (int) $_SESSION['id_user']) {
        $query = mysqli_prepare(
            $conn,
            "UPDATE user SET is_active = IF(is_active = 1, 0, 1)
             WHERE id_user = ?"
        );
        mysqli_stmt_bind_param($query, "i", $id);
        mysqli_stmt_execute($query);
    }

    header("Location: manajemen_user.php");
    exit;
}

// HAPUS USER
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    if ($id !== (int) $_SESSION['id_user']) {
        $query = mysqli_prepare(
            $conn,
            "DELETE FROM user WHERE id_user = ?"
        );
        mysqli_stmt_bind_param($query, "i", $id);
        mysqli_stmt_execute($query);
    }

    header("Location: manajemen_user.php");
    exit;
}

// AMBIL DATA USER
$data_user = mysqli_query(
    $conn,
    "SELECT user.*, departemen.departemen_name
     FROM user
     LEFT JOIN departemen
     ON user.id_departemen = departemen.id_departemen
     ORDER BY user.id_user DESC"
);

// AMBIL DATA DEPARTEMEN
$data_departemen = mysqli_query(
    $conn,
    "SELECT * FROM departemen ORDER BY departemen_name ASC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen User</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f5f8fb;
    color: #263746;
}

.sidebar {
    width: 230px;
    height: 100vh;
    background: #b9e0f5;
    position: fixed;
    left: 0;
    top: 0;
    padding: 25px 15px;
}

.logo {
    font-size: 21px;
    font-weight: bold;
    margin-bottom: 35px;
    padding-left: 10px;
}

.menu a {
    display: block;
    text-decoration: none;
    color: #345064;
    padding: 13px 15px;
    margin-bottom: 7px;
    border-radius: 8px;
    font-size: 14px;
}

.menu a:hover,
.menu a.active {
    background: white;
    color: #2475a5;
    font-weight: bold;
}

.main {
    margin-left: 230px;
    padding: 30px;
}

.header {
    margin-bottom: 25px;
}

.header h2 {
    font-size: 25px;
    margin-bottom: 7px;
}

.header p {
    color: #7b8995;
    font-size: 14px;
}

.card {
    background: white;
    border-radius: 12px;
    padding: 23px;
    margin-bottom: 22px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.04);
}

.card h3 {
    font-size: 17px;
    margin-bottom: 20px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}

.form-group label {
    display: block;
    font-size: 13px;
    margin-bottom: 8px;
    font-weight: bold;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce5eb;
    border-radius: 7px;
    outline: none;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #75bce4;
}

.btn {
    border: none;
    padding: 11px 17px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 13px;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: #77bde5;
    color: white;
    margin-top: 18px;
}

.btn-primary:hover {
    background: #55a7d8;
}

.btn-status {
    background: #e5f3fb;
    color: #347da8;
}

.btn-delete {
    background: #fff0f0;
    color: #d45b5b;
}

.message {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 18px;
    font-size: 14px;
}

.success {
    background: #e8f8ee;
    color: #27834a;
}

.error {
    background: #fff0f0;
    color: #c84e4e;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #edf0f2;
    font-size: 13px;
}

th {
    color: #748493;
    background: #f8fafc;
}

.status {
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 11px;
}

.status-active {
    background: #e6f7ed;
    color: #27834a;
}

.status-inactive {
    background: #fff0f0;
    color: #c84e4e;
}

.role {
    color: #397da5;
    font-weight: bold;
}

.action {
    display: flex;
    gap: 7px;
    align-items: center;
}

@media(max-width: 700px) {
    .sidebar {
        width: 170px;
        padding: 20px 10px;
    }

    .logo {
        font-size: 17px;
    }

    .menu a {
        font-size: 12px;
        padding: 11px 9px;
    }

    .main {
        margin-left: 170px;
        padding: 18px 12px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .header h2 {
        font-size: 21px;
    }

    .card {
        padding: 16px;
    }
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">INVENTORI</div>

    <nav class="menu">
        <a href="../dashboard.php">Dashboard</a>
        <a href="barang_masuk.php">Barang Masuk</a>
        <a href="barang_keluar.php">Barang Keluar</a>
        <a href="stock_opname.php">Stock Opname</a>
        <a href="all_item.php">All Item</a>
        <a href="pengaturan.php">Pengaturan</a>
        <a href="manajemen_user.php" class="active">Manajemen User</a>
        <a href="../logout.php">Logout</a>
    </nav>
</aside>

<main class="main">

    <div class="header">
        <h2>Manajemen User</h2>
        <p>Kelola akun pengguna aplikasi inventori.</p>
    </div>

    <?php if ($pesan != ""): ?>
        <div class="message <?= $jenis_pesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h3>Tambah Pengguna</h3>

        <form method="POST">
            <div class="form-grid">

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username"
                           placeholder="Masukkan username" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password"
                           placeholder="Masukkan password" required>
                </div>

                <div class="form-group">
                    <label>Role</label>
                    <select name="role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Departemen</label>
                    <select name="id_departemen">
                        <option value="">Tidak ada departemen</option>

                        <?php
                        mysqli_data_seek($data_departemen, 0);
                        while ($dep = mysqli_fetch_assoc($data_departemen)):
                        ?>
                            <option value="<?= $dep['id_departemen'] ?>">
                                <?= htmlspecialchars($dep['departemen_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

            </div>

            <button type="submit" name="tambah_user"
                    class="btn btn-primary">
                + Tambah Pengguna
            </button>
        </form>
    </section>

    <section class="card">
        <h3>Daftar Pengguna</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Departemen</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $no = 1; ?>
                    <?php while ($user = mysqli_fetch_assoc($data_user)): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                <?= htmlspecialchars($user['username']) ?>
                            </td>

                            <td class="role">
                                <?= htmlspecialchars(ucfirst($user['role'])) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $user['departemen_name'] ?? '-'
                                ) ?>
                            </td>

                            <td>
                                <?php if ($user['is_active'] == 1): ?>
                                    <span class="status status-active">
                                        Aktif
                                    </span>
                                <?php else: ?>
                                    <span class="status status-inactive">
                                        Nonaktif
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="action">

                                    <?php if ($user['id_user'] != $_SESSION['id_user']): ?>

                                        <a class="btn btn-status"
                                           href="?ubah_status=<?= $user['id_user'] ?>"
                                           onclick="return confirm('Ubah status pengguna ini?')">
                                            <?= $user['is_active'] == 1
                                                ? 'Nonaktifkan'
                                                : 'Aktifkan' ?>
                                        </a>

                                        <a class="btn btn-delete"
                                           href="?hapus=<?= $user['id_user'] ?>"
                                           onclick="return confirm('Yakin ingin menghapus pengguna ini?')">
                                            Hapus
                                        </a>

                                    <?php else: ?>
                                        <span style="color:#999;">Akun Anda</span>
                                    <?php endif; ?>

                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

</body>
</html>
