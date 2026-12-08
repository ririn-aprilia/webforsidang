
<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$pesan = "";
$jenisPesan = "";

// Menyimpan barang baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_barang'])) {
    $itemCode = trim($_POST['item_code'] ?? '');
    $itemName = trim($_POST['item_name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $specification = trim($_POST['specification'] ?? '');
    $unit = trim($_POST['unit'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (
        $itemCode === '' ||
        $itemName === '' ||
        $brand === '' ||
        $specification === '' ||
        $unit === ''
    ) {
        $pesan = "Lengkapi semua kolom yang wajib diisi.";
        $jenisPesan = "error";
    } else {
        // Memeriksa kode barang agar tidak duplikat
        $check = mysqli_prepare($conn, "
            SELECT id_item FROM item WHERE item_code = ?
        ");

        mysqli_stmt_bind_param($check, "s", $itemCode);
        mysqli_stmt_execute($check);
        $checkResult = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($checkResult) > 0) {
            $pesan = "Kode barang sudah digunakan. Silakan gunakan kode lain.";
            $jenisPesan = "error";
        } else {
            $insert = mysqli_prepare($conn, "
                INSERT INTO item
                (item_code, item_name, brand, specification, unit, description, is_active)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ");

            mysqli_stmt_bind_param(
                $insert,
                "ssssss",
                $itemCode,
                $itemName,
                $brand,
                $specification,
                $unit,
                $description
            );

            if (mysqli_stmt_execute($insert)) {
                $_SESSION['flash_all_item'] = [
                    'pesan' => 'Barang berhasil ditambahkan ke master data.',
                    'jenis' => 'success'
                ];

                header("Location: all_item.php");
                exit;
            } else {
                $pesan = "Barang gagal disimpan. Silakan coba lagi.";
                $jenisPesan = "error";
            }

            mysqli_stmt_close($insert);
        }

        mysqli_stmt_close($check);
    }
}

// Pesan setelah berhasil menyimpan
if (isset($_SESSION['flash_all_item'])) {
    $pesan = $_SESSION['flash_all_item']['pesan'];
    $jenisPesan = $_SESSION['flash_all_item']['jenis'];
    unset($_SESSION['flash_all_item']);
}

// Pencarian barang
$keyword = trim($_GET['cari'] ?? '');

if ($keyword !== '') {
    $search = "%" . $keyword . "%";

    $query = mysqli_prepare($conn, "
        SELECT *
        FROM item
        WHERE item_code LIKE ?
           OR item_name LIKE ?
           OR brand LIKE ?
        ORDER BY id_item DESC
    ");

    mysqli_stmt_bind_param($query, "sss", $search, $search, $search);
    mysqli_stmt_execute($query);
    $result = mysqli_stmt_get_result($query);
} else {
    $result = mysqli_query($conn, "
        SELECT *
        FROM item
        ORDER BY id_item DESC
    ");
}

// Menghitung jumlah barang aktif
$countResult = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM item
    WHERE is_active = 1
");

$totalBarang = mysqli_fetch_assoc($countResult)['total'] ?? 0;

$username = $_SESSION['username'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'user';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Item - Sistem Inventori</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #ffffff;
            color: #23445b;
        }

        /* SIDEBAR */
        .sidebar {
            width: 230px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #b9e0f5;
            padding: 28px 16px;
        }

        .logo {
            font-size: 21px;
            font-weight: bold;
            color: #245b7c;
            text-align: center;
            margin-bottom: 40px;
        }

        .menu-title {
            font-size: 11px;
            font-weight: bold;
            color: #477c9d;
            margin: 20px 12px 12px;
        }

        .menu a {
            display: block;
            text-decoration: none;
            color: #315d78;
            padding: 13px 14px;
            margin-bottom: 7px;
            border-radius: 7px;
            font-size: 14px;
            transition: 0.2s;
        }

        .menu a:hover,
        .menu a.active {
            background: #ffffff;
            color: #24658d;
            font-weight: bold;
        }

        .logout {
            position: absolute;
            bottom: 25px;
            left: 16px;
            right: 16px;
            border-top: 1px solid #91c8e7;
            padding-top: 15px;
        }

        .logout a {
            display: block;
            text-decoration: none;
            color: #315d78;
            padding: 12px;
            font-size: 14px;
        }

        /* KONTEN */
        .main-content {
            margin-left: 230px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 25px;
            color: #245b7c;
        }

        .user-info {
            background: #e8f5fc;
            padding: 11px 17px;
            border-radius: 8px;
            font-size: 13px;
        }

        .page-description {
            margin-bottom: 23px;
        }

        .page-description h2 {
            font-size: 20px;
            margin-bottom: 7px;
            color: #315d78;
        }

        .page-description p {
            font-size: 13px;
            color: #63849a;
        }

        /* RINGKASAN */
        .summary-card {
            background: #eaf6fd;
            border: 1px solid #d3ebf9;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 22px;
            max-width: 260px;
        }

        .summary-card p {
            font-size: 13px;
            color: #527b94;
            margin-bottom: 10px;
        }

        .summary-card h3 {
            font-size: 27px;
            color: #24658d;
        }

        /* PANEL */
        .panel {
            background: #ffffff;
            border: 1px solid #dceef8;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 22px;
        }

        .panel-header {
            margin-bottom: 20px;
        }

        .panel-header h3 {
            font-size: 17px;
            color: #245b7c;
            margin-bottom: 6px;
        }

        .panel-header p {
            font-size: 12px;
            color: #63849a;
        }

        /* FORM */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 17px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 13px;
            color: #315d78;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cce3f1;
            border-radius: 6px;
            outline: none;
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #315d78;
            background: #ffffff;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #75b9df;
        }

        .form-group textarea {
            min-height: 75px;
            resize: vertical;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .btn-save {
            background: #8cc9ec;
            color: #23445b;
            border: none;
            border-radius: 6px;
            padding: 12px 22px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 18px;
        }

        .btn-save:hover {
            background: #b9e0f5;
        }

        .message {
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .message.success {
            background: #eaf6fd;
            color: #24658d;
            border: 1px solid #cce3f1;
        }

        .message.error {
            background: #ffffff;
            color: #315d78;
            border: 1px solid #8cc9ec;
        }

        /* PENCARIAN */
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 18px;
        }

        .search-form input {
            flex: 1;
            min-width: 0;
            padding: 11px 13px;
            border: 1px solid #cce3f1;
            border-radius: 6px;
            outline: none;
            font-size: 13px;
        }

        .btn-search {
            padding: 11px 19px;
            border: none;
            border-radius: 6px;
            background: #8cc9ec;
            color: #23445b;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-reset {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            padding: 11px 14px;
            border: 1px solid #cce3f1;
            border-radius: 6px;
            color: #315d78;
            font-size: 13px;
        }

        /* TABEL */
        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 750px;
        }

        th {
            background: #eaf6fd;
            color: #315d78;
            text-align: left;
            padding: 13px;
            white-space: nowrap;
        }

        td {
            padding: 13px;
            border-bottom: 1px solid #e5f1f8;
            color: #456b82;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 5px;
            background: #eaf6fd;
            color: #24658d;
            font-size: 11px;
        }

        .empty-table {
            text-align: center;
            padding: 25px;
        }

        @media (max-width: 750px) {
            .sidebar {
                width: 170px;
                padding: 22px 10px;
            }

            .logo {
                font-size: 16px;
            }

            .menu a {
                font-size: 12px;
                padding: 12px 9px;
            }

            .main-content {
                margin-left: 170px;
                padding: 20px 14px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar h1 {
                font-size: 21px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }

            .search-form {
                flex-wrap: wrap;
            }

            .search-form input {
                flex-basis: 100%;
            }
        }
    </style>
</head>

<body>

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="logo">INVENTORI HOTEL</div>

        <div class="menu">
            <div class="menu-title">MENU UTAMA</div>

            <a href="../dashboard.php">Dashboard</a>
            <a href="barang_masuk.php">Barang Masuk</a>
            <a href="barang_keluar.php">Barang Keluar</a>
            <a href="stock_opname.php">Stock Opname</a>
            <a href="all_item.php" class="active">All Item</a>

            <div class="menu-title">LAINNYA</div>
            <a href="pengaturan.php">Pengaturan</a>

            <?php if ($role === 'admin') : ?>
                <a href="manajemen_user.php">Manajemen User</a>
            <?php endif; ?>
        </div>

        <div class="logout">
            <a href="../logout.php">Keluar dari Sistem</a>
        </div>
    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <div class="topbar">
            <h1>All Item</h1>

            <div class="user-info">
                <?= e($username) ?> |
                <?= e(ucfirst($role)) ?>
            </div>
        </div>

        <div class="page-description">
            <h2>Master Data Barang</h2>
            <p>Daftar seluruh barang yang digunakan oleh departemen hotel.</p>
        </div>

        <?php if ($pesan !== '') : ?>
            <div class="message <?= e($jenisPesan) ?>">
                <?= e($pesan) ?>
            </div>
        <?php endif; ?>

        <div class="summary-card">
            <p>Total Barang Aktif</p>
            <h3><?= number_format((int) $totalBarang) ?></h3>
        </div>

        <!-- FORM TAMBAH BARANG -->
        <section class="panel">

            <div class="panel-header">
                <h3>Tambah Barang Baru</h3>
                <p>Masukkan data barang ke dalam master inventori.</p>
            </div>

            <form method="POST" action="all_item.php">

                <div class="form-grid">

                    <div class="form-group">
                        <label for="item_code">Kode Barang *</label>
                        <input
                            type="text"
                            id="item_code"
                            name="item_code"
                            placeholder="Contoh: FB001"
                            maxlength="30"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="item_name">Nama Barang *</label>
                        <input
                            type="text"
                            id="item_name"
                            name="item_name"
                            placeholder="Contoh: Oyster Sauce"
                            maxlength="130"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="brand">Merek *</label>
                        <input
                            type="text"
                            id="brand"
                            name="brand"
                            placeholder="Masukkan merek barang"
                            maxlength="100"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="specification">Spesifikasi *</label>
                        <input
                            type="text"
                            id="specification"
                            name="specification"
                            placeholder="Contoh: 1 liter"
                            maxlength="100"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="unit">Satuan *</label>
                        <input
                            type="text"
                            id="unit"
                            name="unit"
                            placeholder="Contoh: Botol, Pack, Pcs"
                            maxlength="30"
                            required>
                    </div>

                    <div class="form-group full-width">
                        <label for="description">Keterangan</label>
                        <textarea
                            id="description"
                            name="description"
                            placeholder="Tambahkan keterangan barang jika diperlukan"></textarea>
                    </div>

                </div>

                <button
                    type="submit"
                    name="tambah_barang"
                    class="btn-save">
                    + Simpan Barang
                </button>

            </form>

        </section>

        <!-- DAFTAR BARANG -->
        <section class="panel">

            <div class="panel-header">
                <h3>Daftar Seluruh Barang</h3>
                <p>Data master barang yang telah terdaftar dalam sistem.</p>
            </div>

            <form method="GET" action="all_item.php" class="search-form">

                <input
                    type="text"
                    name="cari"
                    placeholder="Cari kode, nama, atau merek barang..."
                    value="<?= e($keyword) ?>">

                <button type="submit" class="btn-search">
                    Cari
                </button>

                <?php if ($keyword !== '') : ?>
                    <a href="all_item.php" class="btn-reset">Reset</a>
                <?php endif; ?>

            </form>

            <div class="table-wrapper">
                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Merek</th>
                            <th>Spesifikasi</th>
                            <th>Satuan</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($result && mysqli_num_rows($result) > 0) : ?>

                            <?php $no = 1; ?>

                            <?php while ($barang = mysqli_fetch_assoc($result)) : ?>

                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= e($barang['item_code']) ?></td>
                                    <td><?= e($barang['item_name']) ?></td>
                                    <td><?= e($barang['brand']) ?></td>
                                    <td><?= e($barang['specification']) ?></td>
                                    <td><?= e($barang['unit']) ?></td>
                                    <td>
                                        <?php if ((int) $barang['is_active'] === 1) : ?>
                                            <span class="status">Aktif</span>
                                        <?php else : ?>
                                            <span class="status">Tidak Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else : ?>

                            <tr>
                                <td colspan="7" class="empty-table">
                                    <?= $keyword !== ''
                                        ? 'Barang yang dicari tidak ditemukan.'
                                        : 'Belum ada data barang.' ?>
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>
            </div>

        </section>

    </main>

</body>
</html>
