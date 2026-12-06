<?php
require_once 'koneksi.php';

date_default_timezone_set('Asia/Jakarta');

$periode = date('Y-m');
$tanggal = date('Y-m-d');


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


// =====================================
// PROSES SIMPAN GAJI
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['id'] ?? 0);
    $potongan = $_POST['potongan'] ?? '';

    if ($id <= 0 || !is_numeric($potongan) || $potongan < 0) {
        header("Location: index.php?pesan=gagal");
        exit;
    }

    $potongan = (int)$potongan;
    $namaKaryawan = '';

    try {

        $conn->begin_transaction();

        // Ambil data karyawan dan kunci baris
        $stmt = $conn->prepare("
            SELECT id, nama, gaji_pokok, tunjangan
            FROM karyawan
            WHERE id = ?
            FOR UPDATE
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $hasil = $stmt->get_result();

        if ($hasil->num_rows === 0) {
            throw new Exception("Karyawan tidak ditemukan.");
        }

        $karyawan = $hasil->fetch_assoc();

        $namaKaryawan = $karyawan['nama'];

        $stmt->close();


        // CEK GAJI BULAN INI
        $stmtCek = $conn->prepare("
            SELECT id
            FROM penggajian
            WHERE karyawan_id = ?
            AND periode = ?
            LIMIT 1
        ");

        $stmtCek->bind_param("is", $id, $periode);
        $stmtCek->execute();

        $cek = $stmtCek->get_result();

        if ($cek->num_rows > 0) {

            $stmtCek->close();

            $conn->rollback();

            header(
                "Location: index.php?pesan=ganda&nama=" .
                urlencode($namaKaryawan)
            );

            exit;
        }

        $stmtCek->close();


        // HITUNG GAJI
        $gajiPokok = (int)$karyawan['gaji_pokok'];

        $tunjangan = (int)$karyawan['tunjangan'];

        $gajiBersih = $gajiPokok + $tunjangan - $potongan;


        if ($gajiBersih < 0) {
            throw new Exception("Potongan melebihi total gaji.");
        }


        // SIMPAN TRANSAKSI GAJI
        $stmtSimpan = $conn->prepare("
            INSERT INTO penggajian
            (
                karyawan_id,
                tanggal,
                periode,
                gaji_pokok,
                tunjangan,
                potongan,
                gaji_bersih
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmtSimpan->bind_param(
            "issiiii",
            $id,
            $tanggal,
            $periode,
            $gajiPokok,
            $tunjangan,
            $potongan,
            $gajiBersih
        );

        $stmtSimpan->execute();

        $stmtSimpan->close();


        // SIMPAN TRANSAKSI
        $conn->commit();


        header("Location: index.php?pesan=berhasil");
        exit;


    } catch (mysqli_sql_exception $e) {

        $conn->rollback();

        error_log($e->getMessage());

        // Jika database mendeteksi gaji ganda
        if ($e->getCode() == 1062) {

            header(
                "Location: index.php?pesan=ganda&nama=" .
                urlencode($namaKaryawan)
            );

            exit;
        }

        header("Location: index.php?pesan=gagal");
        exit;


    } catch (Exception $e) {

        $conn->rollback();

        error_log($e->getMessage());

        header("Location: index.php?pesan=gagal");
        exit;

    }

}


// =====================================
// MENAMPILKAN FORM POTONGAN GAJI
// =====================================

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {

    header("Location: index.php?pesan=gagal");
    exit;

}


// Ambil data karyawan
$stmt = $conn->prepare("
    SELECT *
    FROM karyawan
    WHERE id = ?
");

$stmt->bind_param("i", $id);

$stmt->execute();

$hasil = $stmt->get_result();


if ($hasil->num_rows === 0) {

    $stmt->close();

    header("Location: index.php?pesan=gagal");
    exit;

}

$karyawan = $hasil->fetch_assoc();

$stmt->close();


// CEK APAKAH SUDAH DIGAJI
$stmtCek = $conn->prepare("
    SELECT id
    FROM penggajian
    WHERE karyawan_id = ?
    AND periode = ?
    LIMIT 1
");

$stmtCek->bind_param("is", $id, $periode);

$stmtCek->execute();

$hasilCek = $stmtCek->get_result();


if ($hasilCek->num_rows > 0) {

    $stmtCek->close();

    header(
        "Location: index.php?pesan=ganda&nama=" .
        urlencode($karyawan['nama'])
    );

    exit;

}

$stmtCek->close();


$total = (int)$karyawan['gaji_pokok']
       + (int)$karyawan['tunjangan'];

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Proses Gaji</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            padding: 30px;
        }

        .container {
            max-width: 500px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            color: #172554;
            text-align: center;
            margin-bottom: 20px;
        }

        .info {
            background: #eff6ff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            line-height: 1.8;
        }

        .periode {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #059669;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background: #047857;
        }

        .kembali {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #2563eb;
            text-decoration: none;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Form Proses Gaji</h2>

    <div class="periode">
        Periode Penggajian: <?= e($bulanIni); ?>
    </div>

    <div class="info">

        <strong>Nama:</strong>
        <?= e($karyawan['nama']); ?><br>

        <strong>Jabatan:</strong>
        <?= e($karyawan['jabatan']); ?><br>

        <strong>Gaji Pokok:</strong>
        <?= rupiah($karyawan['gaji_pokok']); ?><br>

        <strong>Tunjangan:</strong>
        <?= rupiah($karyawan['tunjangan']); ?><br>

        <strong>Total Sebelum Potongan:</strong>
        <?= rupiah($total); ?>

    </div>


    <form method="POST" action="proses_gaji.php">

        <input
            type="hidden"
            name="id"
            value="<?= (int)$karyawan['id']; ?>"
        >

        <label>Potongan Gaji (Rp)</label>

        <input
            type="number"
            name="potongan"
            min="0"
            max="<?= $total; ?>"
            value="0"
            required
        >

        <button
            type="submit"
            onclick="return confirm('Simpan penggajian karyawan ini untuk bulan <?= e($bulanIni); ?>?')"
        >
            Simpan Gaji
        </button>

    </form>


    <a href="index.php" class="kembali">
        Kembali ke Dashboard
    </a>

</div>

</body>

</html>