
<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

$pesan = "";
$jenis_pesan = "";

// Mengambil daftar departemen
$departemen = mysqli_query($conn, "
    SELECT * FROM departemen
    ORDER BY departemen_name ASC
");

// Mengambil daftar barang aktif
$items = mysqli_query($conn, "
    SELECT * FROM item
    WHERE is_active = 1
    ORDER BY item_name ASC
");

// Proses barang keluar
if (isset($_POST['simpan'])) {
    $id_item = (int) $_POST['id_item'];
    $id_departemen = (int) $_POST['id_departemen'];
    $quantity = (float) $_POST['quantity'];
    $tanggal = $_POST['transaction_date'];
    $notes = trim($_POST['notes']);
    $created_by = (int) $_SESSION['id_user'];

    if ($id_item <= 0 || $id_departemen <= 0 || $quantity <= 0 || empty($tanggal)) {
        $pesan = "Mohon isi semua data dengan benar.";
        $jenis_pesan = "error";
    } else {
        // Menghitung stok barang saat ini
        $stmt = mysqli_prepare($conn, "
            SELECT
                COALESCE(SUM(
                    CASE
                        WHEN transaction_type = 'masuk' THEN quantity
                        WHEN transaction_type = 'keluar' THEN -quantity
                        ELSE 0
                    END
                ), 0) AS stok
            FROM stock_transactions
            WHERE id_item = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $id_item);
        mysqli_stmt_execute($stmt);

        $hasil_stok = mysqli_stmt_get_result($stmt);
        $data_stok = mysqli_fetch_assoc($hasil_stok);
        $stok_tersedia = (float) $data_stok['stok'];

        mysqli_stmt_close($stmt);

        if ($quantity > $stok_tersedia) {
            $pesan = "Stok tidak mencukupi! Stok tersedia: " . $stok_tersedia;
            $jenis_pesan = "error";
        } else {
            $stmt = mysqli_prepare($conn, "
                INSERT INTO stock_transactions
                (id_item, id_departemen, transaction_type, quantity, transaction_date, notes, created_by)
                VALUES (?, ?, 'keluar', ?, ?, ?, ?)
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "iidssi",
                $id_item,
                $id_departemen,
                $quantity,
                $tanggal,
                $notes,
                $created_by
            );

            if (mysqli_stmt_execute($stmt)) {
                $pesan = "Barang berhasil dikeluarkan!";
                $jenis_pesan = "success";
            } else {
                $pesan = "Gagal menyimpan transaksi: " . mysqli_error($conn);
                $jenis_pesan = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }
}

// Mengambil riwayat barang keluar
$riwayat = mysqli_query($conn, "
    SELECT
        st.*,
        i.item_code,
        i.item_name,
        i.brand,
        i.unit,
        d.departemen_name,
        u.username
    FROM stock_transactions st
    JOIN item i ON st.id_item = i.id_item
    JOIN departemen d ON st.id_departemen = d.id_departemen
    LEFT JOIN user u ON st.created_by = u.id_user
    WHERE st.transaction_type = 'keluar'
    ORDER BY st.created_at DESC
    LIMIT 20
");

// Menghitung stok untuk setiap barang
function hitungStok($conn, $id_item) {
    $stmt = mysqli_prepare($conn, "
        SELECT COALESCE(SUM(
            CASE
                WHEN transaction_type = 'masuk' THEN quantity
                WHEN transaction_type = 'keluar' THEN -quantity
                ELSE 0
            END
        ), 0) AS stok
        FROM stock_transactions
        WHERE id_item = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_item);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return (float) $data['stok'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barang Keluar - Inventori Hotel</title>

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

/* CONTENT */
.card {
    background: white;
    border-radius: 13px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.card h3 {
    color: #315a76;
    margin-bottom: 20px;
    font-size: 17px;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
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
    color: #526779;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #dce6ed;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
    background: white;
    color: #334155;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #80c5eb;
}

.form-group textarea {
    resize: vertical;
    min-height: 80px;
}

.full {
    grid-column: 1 / -1;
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
}

.btn:hover {
    background: #58a8d5;
}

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

/* TABLE */
.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #edf7fc;
    color: #42647c;
    font-size: 13px;
    text-align: left;
    padding: 14px;
}

td {
    padding: 14px;
    border-bottom: 1px solid #edf1f4;
    font-size: 13px;
}

.stock-info {
    font-size: 12px;
    color: #78a8c5;
    margin-top: 3px;
}

.empty {
    text-align: center;
    color: #94a3b8;
    padding: 25px;
}

@media (max-width: 700px) {
    .sidebar {
        width: 170px;
        padding: 20px 10px;
    }

    .main {
        margin-left: 170px;
        padding: 18px 12px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .full {
        grid-column: auto;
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

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="logo">INVENTORI</div>

    <div class="menu-title">MENU UTAMA</div>

    <a href="../dashboard.php">Dashboard</a>
    <a href="barang_masuk.php">Barang Masuk</a>
    <a href="barang_keluar.php" class="active">Barang Keluar</a>
    <a href="stock_opname.php">Stock Opname</a>
    <a href="all_item.php">All Item</a>

    <div class="menu-title">PENGATURAN</div>

    <a href="pengaturan.php">Pengaturan</a>

    <?php if ($_SESSION['role'] === 'admin') : ?>
        <a href="manajemen_user.php">Manajemen User</a>
    <?php endif; ?>

    <a href="../logout.php">Keluar</a>
</div>

<!-- MAIN CONTENT -->
<div class="main">

    <div class="header">
        <h2>Barang Keluar</h2>
        <p>Catat pengeluaran barang gudang untuk setiap departemen.</p>
    </div>

    <?php if ($pesan != "") : ?>
        <div class="alert <?= $jenis_pesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- FORM BARANG KELUAR -->
    <div class="card">
        <h3>Form Pengeluaran Barang</h3>

        <form method="POST">
            <div class="form-grid">

                <div class="form-group">
                    <label>Departemen Pengambil</label>
                    <select name="id_departemen" required>
                        <option value="">Pilih Departemen</option>

                        <?php
                        mysqli_data_seek($departemen, 0);
                        while ($d = mysqli_fetch_assoc($departemen)) :
                        ?>
                            <option value="<?= $d['id_departemen'] ?>">
                                <?= htmlspecialchars($d['departemen_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Tanggal Pengeluaran</label>
                    <input type="date" name="transaction_date"
                           value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group full">
                    <label>Pilih Barang</label>
                    <select name="id_item" required>
                        <option value="">Cari dan pilih barang</option>

                        <?php
                        mysqli_data_seek($items, 0);
                        while ($item = mysqli_fetch_assoc($items)) :
                            $stok = hitungStok($conn, $item['id_item']);
                        ?>
                            <option value="<?= $item['id_item'] ?>"
                                <?= $stok <= 0 ? 'disabled' : '' ?>>
                                <?= htmlspecialchars($item['item_name']) ?>
                                - <?= htmlspecialchars($item['brand']) ?>
                                (Stok: <?= $stok . ' ' . htmlspecialchars($item['unit']) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Jumlah Barang Keluar</label>
                    <input type="number" name="quantity"
                           min="0.001" step="0.001"
                           placeholder="Masukkan jumlah" required>
                </div>

                <div class="form-group">
                    <label>Keterangan</label>
                    <input type="text" name="notes"
                           placeholder="Contoh: Kebutuhan operasional">
                </div>

                <div class="form-group full">
                    <button type="submit" name="simpan" class="btn">
                        Simpan Pengeluaran
                    </button>
                </div>

            </div>
        </form>
    </div>

    <!-- RIWAYAT -->
    <div class="card">
        <h3>Riwayat Barang Keluar</h3>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Departemen</th>
                        <th>Jumlah</th>
                        <th>Petugas</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($riwayat) > 0) : ?>
                        <?php $no = 1; ?>
                        <?php while ($r = mysqli_fetch_assoc($riwayat)) : ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= date('d-m-Y', strtotime($r['transaction_date'])) ?></td>
                                <td><?= htmlspecialchars($r['item_code']) ?></td>
                                <td>
                                    <?= htmlspecialchars($r['item_name']) ?>
                                    <div class="stock-info">
                                        <?= htmlspecialchars($r['brand']) ?>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($r['departemen_name']) ?></td>
                                <td>
                                    <?= $r['quantity'] . ' ' . htmlspecialchars($r['unit']) ?>
                                </td>
                                <td><?= htmlspecialchars($r['username'] ?? '-') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="7" class="empty">
                                Belum ada riwayat barang keluar.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
