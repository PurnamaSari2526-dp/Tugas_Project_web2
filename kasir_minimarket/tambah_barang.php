<?php
require 'koneksi.php';

$pesan = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode']);
    $nama = trim($_POST['nama']);
    $harga = filter_var($_POST['harga'], FILTER_VALIDATE_INT);
    $stok = filter_var($_POST['stok'], FILTER_VALIDATE_INT);

    if ($kode === '' || $nama === '' ||
        $harga === false || $harga < 0 ||
        $stok === false || $stok < 0) {
        $pesan = "Data barang tidak valid.";
    } else {
        try {
            $sql = "INSERT INTO barang 
                    (kode_barang, nama_barang, harga, stok)
                    VALUES (?,?,?,?)";
            $stmt = $koneksi->prepare($sql);
            $stmt->execute([$kode, $nama, $harga, $stok]);
            $pesan = "Barang berhasil disimpan.";
        } catch (PDOException $e) {
            $pesan = "Gagal menyimpan. Periksa kode barang.";
        }
    }
}
?>

<h2>Tambah Barang Minimarket</h2>
<p><?= htmlspecialchars($pesan) ?></p>

<form method="POST">
    Kode Barang:<br>
    <input name="kode" required><br><br>

    Nama Barang:<br>
    <input name="nama" required><br><br>

    Harga:<br>
    <input type="number" name="harga" min="0" required><br><br>

    Stok:<br>
    <input type="number" name="stok" min="0" required><br><br>

    <button type="submit">Simpan Barang</button>
</form>

<p><a href="index.php">Kembali</a></p>