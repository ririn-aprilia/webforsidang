
<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . "/../config/koneksi.php";

// Mengambil data stok seluruh barang
$query = mysqli_query($conn, "
    SELECT
        i.id_item,
        i.item_code,
        i.item_name,
        i.brand,
        i.specification,
        i.unit,
        i.is_active,
        COALESCE(SUM(
            CASE
                WHEN st.transaction_type = 'masuk' THEN st.quantity
                WHEN st.transaction_type = 'keluar' THEN -st.quantity
                ELSE 0
            END
        ), 0) AS stok,
        COALESCE(dept.departemen, '-') AS departemen
    FROM item i
    LEFT JOIN stock_transactions st
        ON i.id_item = st.id_item
    LEFT JOIN (
        SELECT
            st2.id_item,
            GROUP_CONCAT(
                DISTINCT d.departemen_name
                ORDER BY d.departemen_name
                SEPARATOR ', '
            ) AS departemen
        FROM stock_transactions st2
        LEFT JOIN departemen d
            ON st2.id_departemen = d.id_departemen
        WHERE st2.transaction_type = 'masuk'
        GROUP BY st2.id_item
    ) dept ON i.id_item = dept.id_item
    GROUP BY
        i.id_item,
        i.item_code,
        i.item_name,
        i.brand,
        i.specification,
        i.unit,
        i.is_active,
        dept.departemen
    ORDER BY i.item_name ASC
");

// Mengambil ringkasan stok
$total_barang = 0;
$total_stok = 0;
$barang_habis = 0;

$data_barang = [];

while ($row = mysqli_fetch_assoc($query)) {
    $data_barang[] = $row;

    if ($row['is_active'] == 1) {
        $total_barang++;
        $total_stok += (float) $row['stok'];

        if ((float) $row['stok'] <= 0) {
            $barang_habis++;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Stock Opname - Inventori Hotel</title>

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

/* SUMMARY */
.summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.summary-card {
    background: white;
    padding: 22px;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.summary-card p {
    color: #8495a5;
    font-size: 13px;
    margin-bottom: 12px;
}

.summary-card h2 {
    color: #315a76;
    font-size: 25px;
}

/* CONTENT */
.card {
    background: white;
    border-radius: 13px;
    padding: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.04);
}

.card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.card-header h3 {
    color: #315a76;
    font-size: 17px;
}

.search {
    padding: 11px 14px;
    border: 1px solid #dce6ed;
    border-radius: 8px;
    width: 250px;
    outline: none;
}

.search:focus {
    border-color: #80c5eb;
}

/* TABLE */
.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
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

input[type="checkbox"] {
    width: 16px;
    height: 16px;
    cursor: pointer;
    accent-color: #70b8df;
}

.status {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 11px;
    background: #e4f6eb;
    color: #287747;
}

.status.empty {
    background: #fdeaea;
    color: #b83b3b;
}

.stock {
    font-weight: bold;
    color: #315a76;
}

.stock.zero {
    color: #c65b5b;
}

.empty-row {
    text-align: center;
    color: #94a3b8;
    padding: 25px;
}

/* BUTTON */
.actions {
    display: flex;
    gap: 10px;
    margin-bottom: 18px;
    flex-wrap: wrap;
}

.btn {
    border: none;
    background: #78bce3;
    color: white;
    padding: 11px 18px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: bold;
    cursor: pointer;
}

.btn:hover {
    background: #58a8d5;
}

.btn.secondary {
    background: #edf7fc;
    color: #42647c;
}

.btn.secondary:hover {
    background: #dceefa;
}

/* TABEL KHUSUS CETAK */
.print-area {
    display: none;
}

@media (max-width: 900px) {
    .summary {
        grid-template-columns: 1fr;
    }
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

    .card {
        padding: 17px;
    }

    .search {
        width: 100%;
    }

    .header h2 {
        font-size: 21px;
    }
}

/* CETAK */
@media print {
    @page {
        size: A4 portrait;
        margin: 15mm;
    }

    body {
        background: white;
        color: black;
    }

    .sidebar,
    .header,
    .summary,
    .card,
    .no-print {
        display: none !important;
    }

    .main {
        margin: 0;
        padding: 0;
        width: 100%;
    }

    .print-area {
        display: block !important;
        width: 100%;
    }

    .print-header {
        text-align: center;
        margin-bottom: 20px;
    }

    .print-header h2 {
        font-size: 18px;
        margin-bottom: 6px;
    }

    .print-header p {
        font-size: 12px;
    }

    .print-info {
        display: flex;
        justify-content: space-between;
        font-size: 11px;
        margin-bottom: 12px;
    }

    .print-table {
        width: 100%;
        min-width: 100%;
        border-collapse: collapse;
    }

    .print-table th,
    .print-table td {
        border: 1px solid #999;
        color: black;
        padding: 10px 8px;
        font-size: 11px;
    }

    .print-table th {
        background: #eeeeee !important;
        text-align: center;
        font-weight: bold;
    }

    .print-table td {
        height: 35px;
    }

    .print-table .center {
        text-align: center;
    }

    .print-table .soh-cell {
        min-width: 100px;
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
    <a href="barang_keluar.php">Barang Keluar</a>
    <a href="stock_opname.php" class="active">Stock Opname</a>
    <a href="all_item.php">All Item</a>

    <div class="menu-title">PENGATURAN</div>

    <a href="pengaturan.php">Pengaturan</a>

    <?php if ($_SESSION['role'] === 'admin') : ?>
        <a href="manajemen_user.php">Manajemen User</a>
    <?php endif; ?>

    <a href="../logout.php">Keluar</a>
</div>

<!-- MAIN -->
<div class="main">

    <div class="header">
        <h2>Stock Opname</h2>
        <p>Pantau jumlah persediaan barang yang tersedia di gudang.</p>
    </div>

    <!-- RINGKASAN -->
    <div class="summary">

        <div class="summary-card">
            <p>Total Jenis Barang Aktif</p>
            <h2><?= number_format($total_barang) ?></h2>
        </div>

        <div class="summary-card">
            <p>Total Kuantitas Stok</p>
            <h2><?= number_format($total_stok, 3, ',', '.') ?></h2>
        </div>

        <div class="summary-card">
            <p>Barang dengan Stok Habis</p>
            <h2><?= number_format($barang_habis) ?></h2>
        </div>

    </div>

    <!-- TABEL STOCK OPNAME -->
    <div class="card">

        <div class="card-header">
            <h3>Daftar Persediaan Barang</h3>

            <input
                type="text"
                id="searchInput"
                class="search"
                placeholder="Cari kode atau nama barang..."
                onkeyup="cariBarang()"
            >
        </div>

        <div class="actions">
            <button class="btn secondary" onclick="pilihSemua()">
                Pilih Semua
            </button>

            <button class="btn secondary" onclick="hapusPilihan()">
                Hapus Pilihan
            </button>

            <button class="btn" onclick="cetakLaporan()">
                Cetak Laporan
            </button>
        </div>

        <div class="table-wrapper">
            <table id="tabelStok">

                <thead>
                    <tr>
                        <th class="no-print">
                            <input type="checkbox" id="checkAll" onclick="toggleAll(this)">
                        </th>
                        <th>No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Merek</th>
                        <th>Spesifikasi</th>
                        <th>Satuan</th>
                        <th>Stok Tersedia</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($data_barang) > 0) : ?>

                        <?php $no = 1; ?>

                        <?php foreach ($data_barang as $b) : ?>

                            <tr
                                data-departemen="<?= htmlspecialchars($b['departemen'], ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <td class="no-print">
                                    <input
                                        type="checkbox"
                                        class="pilih-barang"
                                        onchange="perbaruiCheckAll()"
                                    >
                                </td>

                                <td><?= $no++ ?></td>

                                <td><?= htmlspecialchars($b['item_code']) ?></td>

                                <td><?= htmlspecialchars($b['item_name']) ?></td>

                                <td><?= htmlspecialchars($b['brand']) ?></td>

                                <td><?= htmlspecialchars($b['specification']) ?></td>

                                <td><?= htmlspecialchars($b['unit']) ?></td>

                                <td class="stock <?= $b['stok'] <= 0 ? 'zero' : '' ?>">
                                    <?= number_format((float)$b['stok'], 3, ',', '.') ?>
                                </td>

                                <td>
                                    <?php if ($b['is_active'] != 1) : ?>
                                        <span class="status empty">Nonaktif</span>
                                    <?php elseif ($b['stok'] <= 0) : ?>
                                        <span class="status empty">Stok Habis</span>
                                    <?php else : ?>
                                        <span class="status">Tersedia</span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="9" class="empty-row">
                                Belum ada data barang.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>
        </div>

    </div>

    <!-- TABEL KHUSUS CETAK -->
    <div class="print-area" id="printArea">

        <div class="print-header">
            <h2>STOCK OPNAME - INVENTORI HOTEL</h2>
            <p>Lembar Pemeriksaan Persediaan Barang Gudang</p>
        </div>

        <div class="print-info">
            <span>Tanggal: <span id="tanggalCetak"></span></span>
            <span>Petugas: ____________________</span>
        </div>

        <table class="print-table">
            <thead>
                <tr>
                    <th style="width: 40px;">No</th>
                    <th>Nama Item</th>
                    <th>Departemen</th>
                    <th>Stok Sistem</th>
                    <th>SOH</th>
                </tr>
            </thead>

            <tbody id="isiTabelCetak">
            </tbody>
        </table>

    </div>

</div>

<script>
// PENCARIAN BARANG
function cariBarang() {
    let input = document.getElementById("searchInput");
    let filter = input.value.toLowerCase();

    let rows = document.querySelectorAll("#tabelStok tbody tr");

    rows.forEach(function(row) {
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(filter) ? "" : "none";
    });
}

// PILIH SEMUA
function pilihSemua() {
    document.querySelectorAll(".pilih-barang").forEach(function(check) {
        if (check.closest("tr").style.display !== "none") {
            check.checked = true;
        }
    });

    perbaruiCheckAll();
}

// HAPUS PILIHAN
function hapusPilihan() {
    document.querySelectorAll(".pilih-barang").forEach(function(check) {
        check.checked = false;
    });

    document.getElementById("checkAll").checked = false;
}

// CHECKBOX UTAMA
function toggleAll(source) {
    document.querySelectorAll(".pilih-barang").forEach(function(check) {
        if (check.closest("tr").style.display !== "none") {
            check.checked = source.checked;
        }
    });
}

// PERBARUI CHECKBOX UTAMA
function perbaruiCheckAll() {
    let semua = document.querySelectorAll(".pilih-barang");

    let terlihat = Array.from(semua).filter(function(check) {
        return check.closest("tr").style.display !== "none";
    });

    document.getElementById("checkAll").checked =
        terlihat.length > 0 && terlihat.every(function(check) {
            return check.checked;
        });
}

// CETAK LAPORAN BARANG TERPILIH
function cetakLaporan() {
    let rows = document.querySelectorAll("#tabelStok tbody tr");
    let adaPilihan = false;

    let isiCetak = document.getElementById("isiTabelCetak");
    isiCetak.innerHTML = "";

    let nomor = 1;

    rows.forEach(function(row) {
        let checkbox = row.querySelector(".pilih-barang");

        if (checkbox && checkbox.checked) {
            adaPilihan = true;

            let kolom = row.querySelectorAll("td");
            let namaItem = kolom[3].innerText.trim();
            let stokSistem = kolom[7].innerText.trim();
            let departemen = row.dataset.departemen || "-";

            let barisCetak = document.createElement("tr");

            let data = [
                nomor,
                namaItem,
                departemen,
                stokSistem,
                ""
            ];

            data.forEach(function(nilai, index) {
                let td = document.createElement("td");
                td.textContent = nilai;

                if (index === 0 || index === 3 || index === 4) {
                    td.classList.add("center");
                }

                if (index === 4) {
                    td.classList.add("soh-cell");
                }

                barisCetak.appendChild(td);
            });

            isiCetak.appendChild(barisCetak);
            nomor++;
        }
    });

    if (!adaPilihan) {
        alert("Pilih minimal satu barang untuk dicetak!");
        return;
    }

    // Tanggal cetak
    let sekarang = new Date();

    document.getElementById("tanggalCetak").textContent =
        sekarang.toLocaleDateString("id-ID", {
            day: "2-digit",
            month: "long",
            year: "numeric"
        });

    window.print();
}
</script>

</body>
</html>
