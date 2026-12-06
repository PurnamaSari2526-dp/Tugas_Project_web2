<?php
require_once 'koneksi.php';

$pesan = '';
$jenisPesan = '';

$namaInput = '';
$jabatanInput = '';

/* =========================================
   AMBIL DATA JABATAN
========================================= */

$daftarJabatan = [];

$queryJabatan = $conn->query("
    SELECT id, nama_jabatan, gaji_pokok, tunjangan
    FROM jabatan
    ORDER BY id ASC
");

if (!$queryJabatan) {
    die("Gagal mengambil data jabatan: " . $conn->error);
}

while ($row = $queryJabatan->fetch_assoc()) {
    $daftarJabatan[] = $row;
}

/* =========================================
   PROSES TAMBAH KARYAWAN
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $namaInput = trim($_POST['nama'] ?? '');
    $jabatanInput = $_POST['jabatan_id'] ?? '';

    if ($namaInput === '' || $jabatanInput === '') {

        $pesan = 'Nama karyawan dan jabatan wajib diisi!';
        $jenisPesan = 'danger';

    } elseif (
        !ctype_digit((string)$jabatanInput) ||
        (int)$jabatanInput <= 0
    ) {

        $pesan = 'Pilihan jabatan tidak valid!';
        $jenisPesan = 'danger';

    } else {

        $jabatan_id = (int)$jabatanInput;

        /* Ambil data gaji berdasarkan jabatan */

        $stmtJabatan = $conn->prepare("
            SELECT nama_jabatan, gaji_pokok, tunjangan
            FROM jabatan
            WHERE id = ?
        ");

        if (!$stmtJabatan) {
            die("Kesalahan query jabatan: " . $conn->error);
        }

        $stmtJabatan->bind_param("i", $jabatan_id);
        $stmtJabatan->execute();

        $hasilJabatan = $stmtJabatan->get_result();

        if ($hasilJabatan->num_rows === 0) {

            $pesan = 'Jabatan tidak ditemukan!';
            $jenisPesan = 'danger';

        } else {

            $dataJabatan = $hasilJabatan->fetch_assoc();

            $jabatan = $dataJabatan['nama_jabatan'];
            $gaji_pokok = (int)$dataJabatan['gaji_pokok'];
            $tunjangan = (int)$dataJabatan['tunjangan'];

            /* =========================================
               CEK NAMA DAN STATUS PENGGAJIAN
            ========================================= */

            $periode = date('Y-m');

            $cek = $conn->prepare("
                SELECT
                    k.id,
                    k.nama,
                    (
                        SELECT COUNT(*)
                        FROM penggajian p
                        WHERE p.karyawan_id = k.id
                        AND p.periode = ?
                    ) AS sudah_gajian
                FROM karyawan k
                WHERE LOWER(TRIM(k.nama)) = LOWER(TRIM(?))
                LIMIT 1
            ");

            if (!$cek) {
                die("Kesalahan pengecekan karyawan: " . $conn->error);
            }

            $cek->bind_param("ss", $periode, $namaInput);
            $cek->execute();

            $hasilCek = $cek->get_result();

            if ($hasilCek->num_rows > 0) {

                $dataLama = $hasilCek->fetch_assoc();

                if ((int)$dataLama['sudah_gajian'] > 0) {

                    $pesan = $dataLama['nama'] .
                        ' sudah menerima gaji bulan ini (' .
                        $periode .
                        '). Penggajian hanya dapat dilakukan satu kali dalam satu periode.';

                } else {

                    $pesan = $dataLama['nama'] .
                        ' sudah terdaftar sebagai karyawan, tetapi belum menerima gaji bulan ini (' .
                        $periode .
                        '). Silakan lakukan penggajian melalui Dashboard.';

                }

                $jenisPesan = 'danger';

            } else {

                /* =========================================
                   SIMPAN KARYAWAN BARU
                ========================================= */

                $stmt = $conn->prepare("
                    INSERT INTO karyawan
                    (
                        nama,
                        jabatan,
                        jabatan_id,
                        gaji_pokok,
                        tunjangan
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                if (!$stmt) {
                    die("Kesalahan penyimpanan: " . $conn->error);
                }

                $stmt->bind_param(
                    "ssiii",
                    $namaInput,
                    $jabatan,
                    $jabatan_id,
                    $gaji_pokok,
                    $tunjangan
                );

                if ($stmt->execute()) {

                    $stmt->close();
                    $cek->close();
                    $stmtJabatan->close();

                    header("Location: index.php?pesan=berhasil");
                    exit;

                } else {

                    if ($stmt->errno == 1062) {

                        $pesan = 'Nama karyawan sudah terdaftar di sistem!';

                    } else {

                        $pesan = 'Gagal menyimpan data: ' . $stmt->error;

                    }

                    $jenisPesan = 'danger';
                    $stmt->close();
                }
            }

            $cek->close();
        }

        $stmtJabatan->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Tambah Karyawan</title>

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

.main {
    margin-left: 250px;
    padding: 30px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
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

.content {
    background: white;
    padding: 30px;
    border-radius: 15px;
    max-width: 800px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.04);
}

.content h2 {
    margin-bottom: 25px;
    color: #172554;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 9px;
    font-weight: bold;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
    outline: none;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #2563eb;
}

.form-group input[readonly] {
    background: #f1f5f9;
    color: #475569;
    cursor: not-allowed;
}

.keterangan {
    color: #64748b;
    font-size: 13px;
    margin-top: 7px;
}

.buttons {
    display: flex;
    gap: 10px;
    margin-top: 25px;
}

.btn {
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    text-decoration: none;
    color: white;
    cursor: pointer;
    font-size: 14px;
}

.btn-save {
    background: #059669;
}

.btn-back {
    background: #64748b;
}

.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: bold;
    line-height: 1.6;
}

.alert-danger {
    background: #fee2e2;
    color: #991b1b;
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

    .header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

}

</style>

</head>

<body>

<div class="sidebar">

    <div class="logo">
        PAY<span>ROLL</span>
    </div>

    <a href="index.php">Dashboard</a>

    <a href="tambah_karyawan.php" class="active">
        Tambah Karyawan
    </a>

    <a href="riwayat.php">Riwayat Penggajian</a>

</div>

<div class="main">

    <div class="header">

        <div>
            <h1>Tambah Karyawan</h1>

            <p>
                Masukkan data karyawan baru ke dalam sistem penggajian.
            </p>
        </div>

        <div class="admin">
            Admin
        </div>

    </div>

    <div class="content">

        <h2>Formulir Data Karyawan</h2>

        <?php if ($pesan !== ''): ?>

            <div class="alert alert-danger">
                <?php echo e($pesan); ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">

                <label>Nama Karyawan</label>

                <input
                    type="text"
                    name="nama"
                    placeholder="Masukkan nama karyawan"
                    maxlength="100"
                    value="<?php echo e($namaInput); ?>"
                    required>

            </div>

            <div class="form-group">

                <label>Jabatan</label>

                <select
                    name="jabatan_id"
                    id="jabatan"
                    required>

                    <option value="">-- Pilih Jabatan --</option>

                    <?php foreach ($daftarJabatan as $j): ?>

                        <option
                            value="<?php echo (int)$j['id']; ?>"
                            data-gaji="<?php echo (int)$j['gaji_pokok']; ?>"
                            data-tunjangan="<?php echo (int)$j['tunjangan']; ?>"
                            <?php echo ((string)$jabatanInput === (string)$j['id']) ? 'selected' : ''; ?>>

                            <?php echo e($j['nama_jabatan']); ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label>Gaji Pokok</label>

                <input
                    type="text"
                    id="gaji_pokok"
                    placeholder="Gaji pokok otomatis"
                    readonly>

                <div class="keterangan">
                    Gaji pokok mengikuti jabatan yang dipilih.
                </div>

            </div>

            <div class="form-group">

                <label>Tunjangan</label>

                <input
                    type="text"
                    id="tunjangan"
                    placeholder="Tunjangan otomatis"
                    readonly>

                <div class="keterangan">
                    Tunjangan mengikuti jabatan yang dipilih.
                </div>

            </div>

            <div class="buttons">

                <button type="submit" class="btn btn-save">
                    Simpan Karyawan
                </button>

                <a href="index.php" class="btn btn-back">
                    Kembali
                </a>

            </div>

        </form>

    </div>

</div>

<script>

const pilihanJabatan = document.getElementById('jabatan');

const inputGaji = document.getElementById('gaji_pokok');

const inputTunjangan = document.getElementById('tunjangan');

function formatRupiah(angka) {

    return 'Rp ' + Number(angka).toLocaleString('id-ID');

}

function tampilkanGaji() {

    const pilihan = pilihanJabatan.options[pilihanJabatan.selectedIndex];

    if (!pilihan.value) {

        inputGaji.value = '';
        inputTunjangan.value = '';

        return;

    }

    const gaji = pilihan.dataset.gaji;
    const tunjangan = pilihan.dataset.tunjangan;

    inputGaji.value = formatRupiah(gaji);
    inputTunjangan.value = formatRupiah(tunjangan);

}

pilihanJabatan.addEventListener('change', tampilkanGaji);

tampilkanGaji();

</script>

</body>

</html>

<?php
$conn->close();
?>
