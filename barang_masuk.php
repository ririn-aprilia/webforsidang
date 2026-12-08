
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

// Mengambil data barang aktif
$queryItem = mysqli_query($conn, "
    SELECT id_item, item_code, item_name, brand, specification, unit
    FROM item
    WHERE is_active = 1
    ORDER BY item_name ASC
");

// Mengambil data departemen
$queryDepartemen = mysqli_query($conn, "
    SELECT id_departemen, departemen_name
    FROM departemen
    ORDER BY departemen_name ASC
");

// Menyimpan transaksi barang masuk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {

    $idItem = (int) ($_POST['id_item'] ?? 0);
    $idDepartemen = (int) ($_POST['id_departemen'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $tanggal = $_POST['transaction_date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    $idUser = (int) $_SESSION['id_user'];

    if ($idItem <= 0 || $idDepartemen <= 0 || $quantity <= 0 || $tanggal === '') {
        $pesan = "Mohon lengkapi semua data dengan benar.";
        $jenisPesan = "error";
    } else {

        // Memastikan barang masih aktif
        $checkItem = mysqli_prepare($conn, "
            SELECT id_item FROM item
            WHERE id_item = ? AND is_active = 1
        ");
        mysqli_stmt_bind_param($checkItem, "i", $idItem);
        mysqli_stmt_execute($checkItem);
        $itemValid = mysqli_stmt_get_result($checkItem);

        // Memastikan departemen tersedia
        $checkDept = mysqli_prepare($conn, "
            SELECT id_departemen FROM departemen
            WHERE id_departemen = ?
        ");
        mysqli_stmt_bind_param($checkDept, "i", $idDepartemen);
        mysqli_stmt_execute($checkDept);
        $deptValid = mysqli_stmt_get_result($checkDept);

        if (mysqli_num_rows($itemValid) === 0) {
            $pesan = "Barang tidak ditemukan atau sudah tidak aktif.";
            $jenisPesan = "error";
        } elseif (mysqli_num_rows($deptValid) === 0) {
            $pesan = "Departemen tidak ditemukan.";
            $jenisPesan = "error";
        } else {

            $insert = mysqli_prepare($conn, "
                INSERT INTO stock_transactions
                (
                    id_item,
                    id_departemen,
                    transaction_type,
                    quantity,
                    transaction_date,
                    notes,
                    created_by
                )
                VALUES (?, ?, 'masuk', ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $insert,
                "iiissi",
                $idItem,
                $idDepartemen,
                $quantity,
                $tanggal,
                $notes,
                $idUser
            );

            if (mysqli_stmt_execute($insert)) {
                $_SESSION['flash_barang_masuk'] = [
                    'pesan' => 'Transaksi barang masuk berhasil disimpan.',
                    'jenis' => 'success'
                ];

                header("Location: barang_masuk.php");
                exit;
            } else {
                $pesan = "Transaksi gagal disimpan. Periksa struktur database.";
                $jenisPesan = "error";
            }

            mysqli_stmt_close($insert);
        }

        mysqli_stmt_close($checkItem);
        mysqli_stmt_close($checkDept);
    }
}

// Pesan setelah penyimpanan
if (isset($_SESSION['flash_barang_masuk'])) {
    $pesan = $_SESSION['flash_barang_masuk']['pesan'];
    $jenisPesan = $_SESSION['flash_barang_masuk']['jenis'];
    unset($_SESSION['flash_barang_masuk']);
}

// Mengambil riwayat barang masuk
$queryRiwayat = mysqli_query($conn, "
    SELECT
        st.quantity,
        st.transaction_date,
        st.notes,
        i.item_code,
        i.item_name,
        i.brand,
        i.unit,
        d.departemen_name
    FROM stock_transactions st
    LEFT JOIN item i ON st.id_item = i.id_item
    LEFT JOIN departemen d ON st.id_departemen = d.id_departemen
    WHERE st.transaction_type = 'masuk'
    ORDER BY st.transaction_date DESC, st.id_transaction DESC
    LIMIT 20
");

$username = $_SESSION['username'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'user';
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barang Masuk - Sistem Inventori</title>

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
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group label {
    font-size: 13px;
    font-weight: bold;
    color: #315d78;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #cce3f1;
    border-radius: 6px;
    outline: none;
    background: #ffffff;
    color: #315d78;
    font-family: Arial, sans-serif;
    font-size: 13px;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #75b9df;
}

.form-group textarea {
    min-height: 80px;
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
    margin-top: 20px;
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

/* TABEL */
.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    min-width: 700px;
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
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">INVENTORI HOTEL</div>

    <div class="menu">
        <div class="menu-title">MENU UTAMA</div>

        <a href="../dashboard.php">Dashboard</a>
        <a href="barang_masuk.php" class="active">Barang Masuk</a>
        <a href="barang_keluar.php">Barang Keluar</a>
        <a href="stock_opname.php">Stock Opname</a>
        <a href="all_item.php">All Item</a>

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

<main class="main-content">

    <div class="topbar">
        <h1>Barang Masuk</h1>

        <div class="user-info">
            <?= e($username) ?> | <?= e(ucfirst($role)) ?>
        </div>
    </div>

    <div class="page-description">
        <h2>Pencatatan Barang Masuk</h2>
        <p>Catat barang yang diterima dan tentukan departemen tujuan penggunaannya.</p>
    </div>

    <?php if ($pesan !== '') : ?>
        <div class="message <?= e($jenisPesan) ?>">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="panel">

        <div class="panel-header">
            <h3>Input Barang Masuk</h3>
            <p>Lengkapi data barang yang diterima.</p>
        </div>

        <form method="POST" action="barang_masuk.php">

            <div class="form-grid">

                <div class="form-group full-width">
                    <label for="id_item">Pilih Barang *</label>

                    <select name="id_item" id="id_item" required>
                        <option value="">-- Pilih barang dari All Item --</option>

                        <?php if ($queryItem) : ?>
                            <?php while ($item = mysqli_fetch_assoc($queryItem)) : ?>
                                <option value="<?= (int) $item['id_item'] ?>">
                                    <?= e($item['item_code']) ?> -
                                    <?= e($item['item_name']) ?> -
                                    <?= e($item['brand']) ?> -
                                    <?= e($item['specification']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_departemen">Departemen Tujuan *</label>

                    <select name="id_departemen" id="id_departemen" required>
                        <option value="">-- Pilih departemen --</option>

                        <?php if ($queryDepartemen) : ?>
                            <?php while ($dept = mysqli_fetch_assoc($queryDepartemen)) : ?>
                                <option value="<?= (int) $dept['id_departemen'] ?>">
                                    <?= e($dept['departemen_name']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="quantity">Jumlah Barang *</label>

                    <input
                        type="number"
                        name="quantity"
                        id="quantity"
                        min="1"
                        step="1"
                        placeholder="Masukkan jumlah barang"
                        required>
                </div>

                <div class="form-group">
                    <label for="transaction_date">Tanggal Barang Masuk *</label>

                    <input
                        type="date"
                        name="transaction_date"
                        id="transaction_date"
                        value="<?= date('Y-m-d') ?>"
                        required>
                </div>

                <div class="form-group full-width">
                    <label for="notes">Keterangan</label>

                    <textarea
                        name="notes"
                        id="notes"
                        placeholder="Contoh: Barang diterima dari vendor"></textarea>
                </div>

            </div>

            <button
                type="submit"
                name="simpan"
                class="btn-save">
                Simpan Barang Masuk
            </button>

        </form>

    </section>

    <section class="panel">

        <div class="panel-header">
            <h3>Riwayat Barang Masuk</h3>
            <p>Menampilkan 20 transaksi barang masuk terakhir.</p>
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Merek</th>
                        <th>Departemen</th>
                        <th>Jumlah</th>
                        <th>Satuan</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($queryRiwayat && mysqli_num_rows($queryRiwayat) > 0) : ?>

                        <?php $no = 1; ?>

                        <?php while ($data = mysqli_fetch_assoc($queryRiwayat)) : ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= e($data['transaction_date']) ?></td>
                                <td><?= e($data['item_code'] ?? '-') ?></td>
                                <td><?= e($data['item_name'] ?? '-') ?></td>
                                <td><?= e($data['brand'] ?? '-') ?></td>
                                <td><?= e($data['departemen_name'] ?? '-') ?></td>
                                <td><?= e($data['quantity']) ?></td>
                                <td><?= e($data['unit'] ?? '-') ?></td>
                                <td><?= e($data['notes'] ?? '-') ?></td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="9" class="empty-table">
                                Belum ada transaksi barang masuk.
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
