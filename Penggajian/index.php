<?php
require_once 'koneksi.php';

date_default_timezone_set('Asia/Jakarta');

$periode = date('Y-m');

// Nama bulan Indonesia
$namaBulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

$bulanIni = $namaBulan[(int)date('n')] . ' ' . date('Y');

// Mengambil seluruh karyawan dan transaksi gaji bulan ini
$query = $conn->prepare("
    SELECT
        k.*,
        (
            SELECT p.id
            FROM penggajian p
            WHERE p.karyawan_id = k.id
            AND p.periode = ?
            ORDER BY p.id DESC
            LIMIT 1
        ) AS id_transaksi
    FROM karyawan k
    ORDER BY k.id DESC
");

if (!$query) {
    die("Gagal mengambil data karyawan: " . $conn->error);
}

$query->bind_param("s", $periode);
$query->execute();

$dataKaryawan = $query->get_result();

// Jumlah karyawan
$resultKaryawan = $conn->query("
    SELECT COUNT(*) AS total FROM karyawan
");

$jumlahKaryawan = $resultKaryawan->fetch_assoc()['total'];

// Total seluruh penggajian
$resultGaji = $conn->query("
    SELECT COALESCE(SUM(gaji_bersih), 0) AS total
    FROM penggajian
");

$totalGaji = $resultGaji->fetch_assoc()['total'];

// Jumlah seluruh transaksi
$resultTransaksi = $conn->query("
    SELECT COUNT(*) AS total FROM penggajian
");

$totalTransaksi = $resultTransaksi->fetch_assoc()['total'];

// Jumlah karyawan yang sudah digaji bulan ini
$stmtSudah = $conn->prepare("
    SELECT COUNT(DISTINCT karyawan_id) AS total
    FROM penggajian
    WHERE periode = ?
");

$stmtSudah->bind_param("s", $periode);
$stmtSudah->execute();

$sudahGajian = $stmtSudah->get_result()->fetch_assoc()['total'];

$belumGajian = max(0, $jumlahKaryawan - $sudahGajian);

// Pesan notifikasi
$pesan = '';
$jenisPesan = '';

if (isset($_GET['pesan'])) {

    if ($_GET['pesan'] === 'berhasil') {

        $pesan = 'Gaji berhasil diproses!';
        $jenisPesan = 'success';

    } elseif ($_GET['pesan'] === 'ganda') {

        $namaPesan = $_GET['nama'] ?? 'Karyawan';

        $pesan = $namaPesan .
            ' sudah menerima gaji bulan ' .
            $bulanIni .
            '. Silakan lakukan penggajian kembali bulan depan!';

        $jenisPesan = 'danger';

    } elseif ($_GET['pesan'] === 'hapus') {

        $pesan = 'Data karyawan berhasil dihapus!';
        $jenisPesan = 'success';

    } elseif ($_GET['pesan'] === 'gagal') {

        $pesan = 'Terjadi kesalahan. Silakan periksa kembali!';
        $jenisPesan = 'danger';

    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Penggajian</title>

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

/* MAIN CONTENT */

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

/* KARTU STATISTIK */

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 30px;
}

.card {
    padding: 25px;
    border-radius: 15px;
    color: white;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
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

.card:nth-child(4) {
    background: linear-gradient(135deg, #ea580c, #fb923c);
}

.card h3 {
    font-size: 14px;
    margin-bottom: 15px;
}

.card h2 {
    font-size: 23px;
}

/* KONTEN DAN TABEL */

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
    gap: 10px;
}

.btn {
    display: inline-block;
    padding: 11px 17px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-size: 13px;
}

.btn:hover {
    opacity: 0.85;
}

.btn-gaji {
    background: #059669;
}

.btn-hapus {
    background: #dc2626;
}

.btn-slip {
    background: #2563eb;
}

.btn-disabled {
    background: #94a3b8;
    cursor: not-allowed;
    display: inline-block;
}

.action {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
    align-items: center;
}

.action form {
    margin: 0;
}

.status {
    display: inline-block;
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
}

.status-sudah {
    background: #dcfce7;
    color: #166534;
}

.status-belum {
    background: #fef3c7;
    color: #92400e;
}

.alert {
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: bold;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
}

.alert-danger {
    background: #fee2e2;
    color: #991b1b;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

th {
    background: #f8fafc;
    color: #334155;
    text-align: left;
}

th, td {
    padding: 16px;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}

tr:hover {
    background: #f8fafc;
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
    PAY<span>ROLL</span><br>
    <span style="font-size: 14px; color: white;">PURNAMA SARI</span>
</div>

    <a href="index.php" class="active">Dashboard</a>

    <a href="tambah_karyawan.php">Tambah Karyawan</a>

    <a href="riwayat.php">Riwayat Penggajian</a>

</div>


<!-- MAIN CONTENT -->

<div class="main">

    <div class="header">

        <div>
            <h1>Dashboard Penggajian</h1>

            <p>
                Selamat datang di Sistem Informasi Penggajian Karyawan.
            </p>

            <p>
                Periode:
                <strong><?php echo e($bulanIni); ?></strong>
            </p>
        </div>

        <div class="admin">
            Admin
        </div>

    </div>


    <!-- NOTIFIKASI -->

    <?php if ($pesan !== ''): ?>

        <div class="alert alert-<?php echo e($jenisPesan); ?>">
            <?php echo e($pesan); ?>
        </div>

    <?php endif; ?>


    <!-- KARTU STATISTIK -->

    <div class="cards">

        <div class="card">

            <h3>Total Karyawan</h3>

            <h2>
                <?php echo number_format($jumlahKaryawan); ?>
            </h2>

        </div>


        <div class="card">

            <h3>Total Penggajian</h3>

            <h2>
                <?php echo rupiah($totalGaji); ?>
            </h2>

        </div>


        <div class="card">

            <h3>Total Transaksi</h3>

            <h2>
                <?php echo number_format($totalTransaksi); ?>
            </h2>

        </div>


        <div class="card">

            <h3>Belum Digaji Bulan Ini</h3>

            <h2>
                <?php echo number_format($belumGajian); ?>
            </h2>

        </div>

    </div>


    <!-- TABEL KARYAWAN -->

    <div class="content">

        <div class="content-header">

            <h2>Data Karyawan</h2>

            <a href="tambah_karyawan.php" class="btn">
                + Tambah Karyawan
            </a>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>No</th>
                        <th>Nama Karyawan</th>
                        <th>Jabatan</th>
                        <th>Gaji Pokok</th>
                        <th>Tunjangan</th>
                        <th>Status Gaji</th>
                        <th>Aksi</th>
                    </tr>

                </thead>


                <tbody>

                <?php if ($dataKaryawan->num_rows > 0): ?>

                    <?php
                    $no = 1;

                    while ($karyawan = $dataKaryawan->fetch_assoc()):
                    ?>

                        <tr>

                            <td><?php echo $no++; ?></td>

                            <td>
                                <?php echo e($karyawan['nama']); ?>
                            </td>

                            <td>
                                <?php echo e($karyawan['jabatan']); ?>
                            </td>

                            <td>
                                <?php echo rupiah($karyawan['gaji_pokok']); ?>
                            </td>

                            <td>
                                <?php echo rupiah($karyawan['tunjangan']); ?>
                            </td>


                            <!-- STATUS GAJI -->

                            <td>

                                <?php if (!empty($karyawan['id_transaksi'])): ?>

                                    <span class="status status-sudah">
                                        SUDAH DIGAJI
                                    </span>

                                <?php else: ?>

                                    <span class="status status-belum">
                                        BELUM DIGAJI
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- TOMBOL AKSI -->

                            <td>

                                <div class="action">

                                    <?php if (!empty($karyawan['id_transaksi'])): ?>

                                        <span class="btn btn-disabled">
                                            Sudah Diproses
                                        </span>

                                        <a
                                            href="cetak_slip.php?id=<?php echo (int)$karyawan['id_transaksi']; ?>"
                                            class="btn btn-slip">
                                            Cetak Slip
                                        </a>

                                    <?php else: ?>

                                        <a
                                            href="proses_gaji.php?id=<?php echo (int)$karyawan['id']; ?>"
                                            class="btn btn-gaji"
                                            onclick="return confirm('Proses gaji karyawan ini untuk bulan ini?')">
                                            Proses Gaji
                                        </a>

                                    <?php endif; ?>


                                    <form
                                        action="hapus_karyawan.php"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus karyawan ini?')">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo (int)$karyawan['id']; ?>">

                                        <button
                                            type="submit"
                                            class="btn btn-hapus">
                                            Hapus
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7" class="empty">
                            Belum ada data karyawan.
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
$query->close();
$stmtSudah->close();
$conn->close();
?>