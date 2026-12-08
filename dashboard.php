
<?php
session_start();

if (!isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . "/config/koneksi.php";

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Mengambil jumlah jenis barang aktif
$queryItem = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM item
    WHERE is_active = 1
");

$totalItem = 0;
if ($queryItem) {
    $totalItem = mysqli_fetch_assoc($queryItem)['total'];
}

// Mengambil ringkasan transaksi bulan ini
$querySummary = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_transaksi,
        SUM(transaction_type = 'masuk') AS barang_masuk,
        SUM(transaction_type = 'keluar') AS barang_keluar
    FROM stock_transactions
    WHERE MONTH(transaction_date) = MONTH(CURDATE())
    AND YEAR(transaction_date) = YEAR(CURDATE())
");

$summary = [
    'total_transaksi' => 0,
    'barang_masuk' => 0,
    'barang_keluar' => 0
];

if ($querySummary) {
    $summary = mysqli_fetch_assoc($querySummary);
}

// Mengambil aktivitas transaksi enam bulan terakhir
$queryChart = mysqli_query($conn, "
    SELECT
        DATE_FORMAT(transaction_date, '%b %Y') AS bulan,
        SUM(transaction_type = 'masuk') AS masuk,
        SUM(transaction_type = 'keluar') AS keluar
    FROM stock_transactions
    WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
    GROUP BY YEAR(transaction_date), MONTH(transaction_date)
    ORDER BY YEAR(transaction_date), MONTH(transaction_date)
");

$chartData = [];

if ($queryChart) {
    while ($row = mysqli_fetch_assoc($queryChart)) {
        $chartData[] = $row;
    }
}

// Mengambil aktivitas terbaru
$queryActivity = mysqli_query($conn, "
    SELECT
        st.transaction_type,
        st.quantity,
        st.transaction_date,
        i.item_name,
        d.departemen_name
    FROM stock_transactions st
    LEFT JOIN item i ON st.id_item = i.id_item
    LEFT JOIN departemen d ON st.id_departemen = d.id_departemen
    ORDER BY st.transaction_date DESC, st.id_transaction DESC
    LIMIT 5
");

$activities = [];

if ($queryActivity) {
    while ($row = mysqli_fetch_assoc($queryActivity)) {
        $activities[] = $row;
    }
}

$maxChart = 1;

foreach ($chartData as $data) {
    $maxChart = max(
        $maxChart,
        (int) $data['masuk'],
        (int) $data['keluar']
    );
}

$username = $_SESSION['username'] ?? 'Pengguna';
$role = $_SESSION['role'] ?? 'user';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Inventori</title>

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

        /* AREA UTAMA */
        .main-content {
            margin-left: 230px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 15px;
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

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h2 {
            font-size: 20px;
            margin-bottom: 7px;
            color: #315d78;
        }

        .welcome p {
            font-size: 13px;
            color: #63849a;
        }

        /* KARTU RINGKASAN */
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: #eaf6fd;
            border: 1px solid #d3ebf9;
            border-radius: 10px;
            padding: 22px;
        }

        .summary-card p {
            font-size: 13px;
            color: #527b94;
            margin-bottom: 13px;
        }

        .summary-card h3 {
            font-size: 28px;
            color: #24658d;
        }

        .summary-card span {
            display: block;
            font-size: 11px;
            color: #63849a;
            margin-top: 8px;
        }

        /* PANEL */
        .panel {
            background: #ffffff;
            border: 1px solid #dceef8;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 25px;
        }

        .panel-header {
            margin-bottom: 22px;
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

        /* GRAFIK */
        .chart {
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            gap: 15px;
            min-height: 220px;
            padding: 15px 5px 0;
            border-bottom: 1px solid #cde5f3;
        }

        .chart-month {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .bars {
            height: 175px;
            width: 100%;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 5px;
        }

        .bar {
            width: 24px;
            max-width: 40%;
            min-height: 3px;
            border-radius: 5px 5px 0 0;
        }

        .bar.in {
            background: #8cc9ec;
        }

        .bar.out {
            background: #367fa9;
        }

        .month-label {
            font-size: 11px;
            color: #527b94;
            margin: 10px 0;
            text-align: center;
        }

        .legend {
            display: flex;
            justify-content: center;
            gap: 22px;
            margin-top: 18px;
            font-size: 12px;
            color: #527b94;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .legend-color {
            width: 11px;
            height: 11px;
            border-radius: 3px;
        }

        .legend-in {
            background: #8cc9ec;
        }

        .legend-out {
            background: #367fa9;
        }

        .empty-chart {
            width: 100%;
            text-align: center;
            padding: 75px 10px;
            color: #63849a;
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
        }

        th {
            background: #eaf6fd;
            color: #315d78;
            text-align: left;
            padding: 13px;
            white-space: nowrap;
        }

        td {
            padding: 14px 13px;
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

            .summary-cards {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar h1 {
                font-size: 21px;
            }

            .chart {
                gap: 5px;
            }

            .bar {
                width: 15px;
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

            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="pages/barang_masuk.php">Barang Masuk</a>
            <a href="pages/barang_keluar.php">Barang Keluar</a>
            <a href="pages/stock_opname.php">Stock Opname</a>
            <a href="pages/all_item.php">All Item</a>

            <div class="menu-title">LAINNYA</div>
            <a href="pages/pengaturan.php">Pengaturan</a>

            <?php if ($role === 'admin') : ?>
                <a href="pages/manajemen_user.php">Manajemen User</a>
            <?php endif; ?>
        </div>

        <div class="logout">
            <a href="logout.php">Keluar dari Sistem</a>
        </div>
        
    </aside>

    <!-- KONTEN DASHBOARD -->
    <main class="main-content">

        <div class="topbar">
            <h1>Dashboard</h1>

            <div class="user-info">
                <?= e($username) ?> |
                <?= e(ucfirst($role)) ?>
            </div>
        </div>

        <div class="welcome">
            <h2>Selamat Datang, <?= e($username) ?>!</h2>
            <p>Berikut ringkasan data inventori hotel saat ini.</p>
        </div>

        <!-- RINGKASAN -->
        <section class="summary-cards">

            <div class="summary-card">
                <p>Total Jenis Barang</p>
                <h3><?= number_format((int) $totalItem) ?></h3>
                <span>Barang aktif dalam master data</span>
            </div>

            <div class="summary-card">
                <p>Barang Masuk Bulan Ini</p>
                <h3><?= number_format((int) ($summary['barang_masuk'] ?? 0)) ?></h3>
                <span>Jumlah transaksi masuk</span>
            </div>

            <div class="summary-card">
                <p>Barang Keluar Bulan Ini</p>
                <h3><?= number_format((int) ($summary['barang_keluar'] ?? 0)) ?></h3>
                <span>Jumlah transaksi keluar</span>
            </div>

        </section>

        <!-- GRAFIK -->
        <section class="panel">

            <div class="panel-header">
                <h3>Grafik Aktivitas Barang</h3>
                <p>Jumlah transaksi barang masuk dan keluar selama enam bulan terakhir.</p>
            </div>

            <?php if (count($chartData) > 0) : ?>

                <div class="chart">

                    <?php foreach ($chartData as $data) :
                        $masuk = (int) $data['masuk'];
                        $keluar = (int) $data['keluar'];

                        $tinggiMasuk = ($masuk / $maxChart) * 100;
                        $tinggiKeluar = ($keluar / $maxChart) * 100;
                    ?>

                        <div class="chart-month">
                            <div class="bars">
                                <div
                                    class="bar in"
                                    style="height: <?= $tinggiMasuk ?>%;"
                                    title="Masuk: <?= $masuk ?> transaksi">
                                </div>

                                <div
                                    class="bar out"
                                    style="height: <?= $tinggiKeluar ?>%;"
                                    title="Keluar: <?= $keluar ?> transaksi">
                                </div>
                            </div>

                            <div class="month-label">
                                <?= e($data['bulan']) ?>
                            </div>
                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="legend">
                    <div class="legend-item">
                        <div class="legend-color legend-in"></div>
                        Barang Masuk
                    </div>

                    <div class="legend-item">
                        <div class="legend-color legend-out"></div>
                        Barang Keluar
                    </div>
                </div>

            <?php else : ?>

                <div class="empty-chart">
                    Belum ada data transaksi untuk ditampilkan.
                </div>

            <?php endif; ?>

        </section>

        <!-- AKTIVITAS TERBARU -->
        <section class="panel">

            <div class="panel-header">
                <h3>Aktivitas Terbaru</h3>
                <p>Lima transaksi barang terakhir yang tercatat.</p>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Barang</th>
                            <th>Departemen</th>
                            <th>Jumlah</th>
                            <th>Jenis Transaksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($activities) > 0) : ?>

                            <?php foreach ($activities as $activity) : ?>
                                <tr>
                                    <td><?= e($activity['transaction_date']) ?></td>

                                    <td><?= e($activity['item_name'] ?? '-') ?></td>

                                    <td><?= e($activity['departemen_name'] ?? '-') ?></td>

                                    <td><?= e($activity['quantity']) ?></td>

                                    <td>
                                        <span class="status">
                                            <?= e(ucfirst($activity['transaction_type'])) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php else : ?>

                            <tr>
                                <td colspan="5" class="empty-table">
                                    Belum ada aktivitas transaksi.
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
