<?php
require_once 'koneksi.php';

// Penghapusan hanya melalui POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

// Validasi ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: index.php?pesan=gagal");
    exit;
}

try {

    // Periksa apakah karyawan tersedia
    $stmtKaryawan = $conn->prepare("
        SELECT id, nama
        FROM karyawan
        WHERE id = ?
    ");

    if (!$stmtKaryawan) {
        throw new Exception($conn->error);
    }

    $stmtKaryawan->bind_param("i", $id);
    $stmtKaryawan->execute();

    $hasilKaryawan = $stmtKaryawan->get_result();

    if ($hasilKaryawan->num_rows === 0) {
        $stmtKaryawan->close();

        header("Location: index.php?pesan=gagal");
        exit;
    }

    $karyawan = $hasilKaryawan->fetch_assoc();
    $stmtKaryawan->close();

    // Periksa riwayat penggajian
    $stmtCek = $conn->prepare("
        SELECT COUNT(*) AS jumlah
        FROM penggajian
        WHERE karyawan_id = ?
    ");

    if (!$stmtCek) {
        throw new Exception($conn->error);
    }

    $stmtCek->bind_param("i", $id);
    $stmtCek->execute();

    $hasilCek = $stmtCek->get_result();
    $dataCek = $hasilCek->fetch_assoc();

    $stmtCek->close();

    // Jika memiliki riwayat gaji, jangan hapus permanen
    if ((int)$dataCek['jumlah'] > 0) {
        header("Location: index.php?pesan=ada_riwayat");
        exit;
    }

    // Hapus karyawan jika belum pernah menerima gaji
    $stmtHapus = $conn->prepare("
        DELETE FROM karyawan
        WHERE id = ?
    ");

    if (!$stmtHapus) {
        throw new Exception($conn->error);
    }

    $stmtHapus->bind_param("i", $id);

    if (!$stmtHapus->execute()) {
        throw new Exception($stmtHapus->error);
    }

    if ($stmtHapus->affected_rows > 0) {

        $stmtHapus->close();

        header("Location: index.php?pesan=hapus");
        exit;

    }

    $stmtHapus->close();

    header("Location: index.php?pesan=gagal");
    exit;

} catch (Exception $e) {

    error_log("Kesalahan hapus karyawan: " . $e->getMessage());

    header("Location: index.php?pesan=gagal");
    exit;
}
?>