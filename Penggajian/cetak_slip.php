<?php

require_once 'koneksi.php';

// Memastikan ID transaksi tersedia
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID transaksi tidak valid.");
}

$id = (int) $_GET['id'];

// Mengambil data transaksi dan karyawan
$stmt = $conn->prepare("
    SELECT
        p.id,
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
    WHERE p.id = ?
");

if (!$stmt) {
    die("Gagal mengambil data slip gaji.");
}

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Data slip gaji tidak ditemukan.");
}

$gaji = $result->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Slip Gaji Karyawan</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f1f5f9;
    padding: 30px;
    color: #1e293b;
}

.container {
    max-width: 750px;
    background: white;
    margin: auto;
    padding: 40px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.header {
    text-align: center;
    border-bottom: 3px solid #172554;
    padding-bottom: 20px;
    margin-bottom: 25px;
}

.header h1 {
    color: #172554;
    margin-bottom: 8px;
}

.header p {
    color: #64748b;
}

.info {
    margin-bottom: 25px;
    line-height: 2;
}

.info table {
    width: 100%;
}

.info td:first-child {
    width: 180px;
    font-weight: bold;
}

.judul {
    font-size: 18px;
    margin-bottom: 15px;
    color: #172554;
}

.detail {
    width: 100%;
    border-collapse: collapse;
}

.detail th,
.detail td {
    padding: 14px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
}

.detail th {
    background: #172554;
    color: white;
}

.detail td:last-child {
    text-align: right;
}

.total {
    margin-top: 20px;
    padding: 20px;
    background: #dcfce7;
    border-radius: 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 19px;
    font-weight: bold;
    color: #166534;
}

.footer {
    text-align: center;
    margin-top: 40px;
    color: #64748b;
    font-size: 13px;
}

.buttons {
    text-align: center;
    margin-top: 25px;
}

.btn {
    padding: 12px 22px;
    border: none;
    border-radius: 8px;
    text-decoration: none;
    color: white;
    cursor: pointer;
    font-size: 14px;
    display: inline-block;
    margin: 5px;
}

.btn-print {
    background: #2563eb;
}

.btn-back {
    background: #64748b;
}

@media print {

    body {
        background: white;
        padding: 0;
    }

    .container {
        box-shadow: none;
        border-radius: 0;
        max-width: 100%;
    }

    .buttons {
        display: none;
    }

}

</style>

</head>

<body>

<div class="container">

    <div class="header">

        <h1>PAYROLL</h1>

        <p>SLIP GAJI KARYAWAN</p>

        <p>Sistem Informasi Penggajian</p>

    </div>


    <h3 class="judul">Informasi Karyawan</h3>

    <div class="info">

        <table>

            <tr>
                <td>ID Transaksi</td>
                <td>: <?php echo (int)$gaji['id']; ?></td>
            </tr>

            <tr>
                <td>Nama Karyawan</td>
                <td>: <?php echo e($gaji['nama']); ?></td>
            </tr>

            <tr>
                <td>Jabatan</td>
                <td>: <?php echo e($gaji['jabatan']); ?></td>
            </tr>

            <tr>
                <td>Tanggal Pembayaran</td>
                <td>: <?php echo date('d-m-Y', strtotime($gaji['tanggal'])); ?></td>
            </tr>

            <tr>
                <td>Periode Gaji</td>
                <td>: <?php echo date('F Y', strtotime($gaji['periode'] . '-01')); ?></td>
            </tr>

        </table>

    </div>


    <h3 class="judul">Rincian Penggajian</h3>

    <table class="detail">

        <thead>

            <tr>
                <th>Keterangan</th>
                <th>Jumlah</th>
            </tr>

        </thead>

        <tbody>

            <tr>
                <td>Gaji Pokok</td>

                <td>
                    <?php echo rupiah($gaji['gaji_pokok']); ?>
                </td>
            </tr>

            <tr>
                <td>Tunjangan</td>

                <td>
                    <?php echo rupiah($gaji['tunjangan']); ?>
                </td>
            </tr>

            <tr>
                <td>Potongan</td>

                <td>
                    <?php echo rupiah($gaji['potongan']); ?>
                </td>
            </tr>

        </tbody>

    </table>


    <div class="total">

        <span>GAJI BERSIH</span>

        <span>
            <?php echo rupiah($gaji['gaji_bersih']); ?>
        </span>

    </div>


    <div class="footer">

        <p>Slip gaji ini dibuat secara otomatis oleh sistem PAYROLL.</p>

        <p>Harap simpan slip gaji ini sebagai bukti pembayaran.</p>

    </div>


    <div class="buttons">

        <button onclick="window.print()" class="btn btn-print">
            Cetak Slip Gaji
        </button>

        <a href="index.php" class="btn btn-back">
            Kembali ke Dashboard
        </a>

    </div>

</div>

</body>

</html>

<?php
$stmt->close();
$conn->close();
?>