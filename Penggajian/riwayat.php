<?php
require_once 'koneksi.php';

// Mengambil seluruh riwayat penggajian
$query = $conn->query("
    SELECT
        p.id,
        p.karyawan_id,
        p.tanggal,
        p.periode,
        p.gaji_pokok,
        p.tunjangan,
        p.potongan,
        p.gaji_bersih,
        k.nama,
        k.jabatan
    FROM penggajian p
    INNER JOIN karyawan k
        ON p.karyawan_id = k.id
    ORDER BY p.id DESC
");

if (!$query) {
    die("Gagal mengambil riwayat: " . $conn->error);
}

// Menghitung total transaksi
$totalTransaksi = $query->num_rows;

// Menghitung total gaji bersih
$resultTotal = $conn->query("
    SELECT COALESCE(SUM(gaji_bersih), 0) AS total
    FROM penggajian
");

$totalGaji = $resultTotal->fetch_assoc()['total'];

// Menghitung transaksi bulan ini
$periode = date('Y-m');

$stmtBulan = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM penggajian
    WHERE periode = ?
");

$stmtBulan->bind_param("s", $periode);
$stmtBulan->execute();

$transaksiBulanIni = $stmtBulan->get_result()->fetch_assoc()['total'];

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Riwayat Penggajian</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f5f9;
    color: #1e293b;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    height: 100vh;
    background: #172554;
    color: white;
    position: fixed;
    padding: 25px 18px;
}

.logo {
    font-size: 21px;
    font-weight: bold;
    margin-bottom: 40px;
}

.logo span {
    color: #38bdf8;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 10px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
}

/* MAIN */

.main {
    margin-left: 250px;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    gap: 15px;
}

.header h1 {
    font-size: 27px;
}

.header p {
    color: #64748b;
    margin-top: 8px;
}

.admin {
    background: white;
    padding: 12px 20px;
    border-radius: 12px;
    font-weight: bold;
}

/* KARTU */

.cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    padding: 25px;
    border-radius: 15px;
    color: white;
}

.card:nth-child(1) {
    background: linear-gradient(135deg, #2563eb, #60a5fa);
}

.card:nth-child(2) {
    background: linear-gradient(135deg, #059669, #34d399);
}

.card:nth-child(3) {
    background: linear-gradient(135deg, #9333ea, #c084fc);
}

.card h3 {
    font-size: 14px;
    margin-bottom: 15px;
}

.card h2 {
    font-size: 23px;
}

/* TABEL */

.content {
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.04);
}

.content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #f8fafc;
    color: #334155;
    text-align: left;
}

th, td {
    padding: 15px;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}

tr:hover {
    background: #f8fafc;
}

.btn {
    display: inline-block;
    padding: 10px 15px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
}

.btn:hover {
    opacity: 0.85;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #64748b;
}

/* RESPONSIVE */

@media (max-width: 1000px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 650px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .cards {
        grid-template-columns: 1fr;
    }

    .header {
        flex-direction: column;
        align-items: flex-start;
    }
}

</style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">
        PAY<span>ROLL</span>
    </div>

    <a href="index.php">Dashboard</a>

    <a href="tambah_karyawan.php">Tambah Karyawan</a>

    <a href="riwayat.php" class="active">Riwayat Penggajian</a>

</div>


<!-- MAIN CONTENT -->

<div class="main">

    <div class="header">

        <div>

            <h1>Riwayat Penggajian</h1>

            <p>
                Daftar seluruh transaksi pembayaran gaji karyawan.
            </p>

        </div>

        <div class="admin">
            Admin
        </div>

    </div>


    <!-- STATISTIK -->

    <div class="cards">

        <div class="card">

            <h3>Total Transaksi</h3>

            <h2>
                <?php echo number_format($totalTransaksi); ?>
            </h2>

        </div>


        <div class="card">

            <h3>Total Pengeluaran Gaji</h3>

            <h2>
                <?php echo rupiah($totalGaji); ?>
            </h2>

        </div>


        <div class="card">

            <h3>Transaksi Bulan Ini</h3>

            <h2>
                <?php echo number_format($transaksiBulanIni); ?>
            </h2>

        </div>

    </div>


    <!-- TABEL RIWAYAT -->

    <div class="content">

        <div class="content-header">

            <h2>Daftar Riwayat Gaji</h2>

            <a href="index.php" class="btn">
                Kembali ke Dashboard
            </a>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>No</th>
                        <th>Nama Karyawan</th>
                        <th>Jabatan</th>
                        <th>Tanggal</th>
                        <th>Periode</th>
                        <th>Gaji Pokok</th>
                        <th>Tunjangan</th>
                        <th>Potongan</th>
                        <th>Gaji Bersih</th>
                        <th>Aksi</th>
                    </tr>

                </thead>


                <tbody>

                <?php if ($totalTransaksi > 0): ?>

                    <?php
                    $no = 1;

                    while ($row = $query->fetch_assoc()):
                    ?>

                        <tr>

                            <td><?php echo $no++; ?></td>

                            <td>
                                <?php echo e($row['nama']); ?>
                            </td>

                            <td>
                                <?php echo e($row['jabatan']); ?>
                            </td>

                            <td>
                                <?php echo date('d-m-Y', strtotime($row['tanggal'])); ?>
                            </td>

                            <td>
                                <?php echo date('F Y', strtotime($row['periode'] . '-01')); ?>
                            </td>

                            <td>
                                <?php echo rupiah($row['gaji_pokok']); ?>
                            </td>

                            <td>
                                <?php echo rupiah($row['tunjangan']); ?>
                            </td>

                            <td>
                                <?php echo rupiah($row['potongan']); ?>
                            </td>

                            <td>
                                <strong>
                                    <?php echo rupiah($row['gaji_bersih']); ?>
                                </strong>
                            </td>

                            <td>

                                <a
                                    href="cetak_slip.php?id=<?php echo (int)$row['id']; ?>"
                                    class="btn">
                                    Cetak Slip
                                </a>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="10" class="empty">
                            Belum ada riwayat penggajian.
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

<?php
$stmtBulan->close();
$query->close();
$conn->close();
?>