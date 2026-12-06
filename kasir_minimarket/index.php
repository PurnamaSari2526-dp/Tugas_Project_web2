<?php
require 'koneksi.php';

$query = $koneksi->query(
    "SELECT * FROM barang ORDER BY id_barang DESC"
);
$barang = $query->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kasir Minimarket</title>
<style>
    body {
        font-family: Arial, sans-serif;
        background: #f4f6f8;
        padding: 30px;
    }
    .container {
        max-width: 950px;
        margin: auto;
        background: white;
        padding: 25px;
        border-radius: 10px;
    }
    h2 { color: #d71920; }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th {
        background: #d71920;
        color: white;
    }
    th, td {
        padding: 12px;
        border: 1px solid #ddd;
    }
    a {
        display: inline-block;
        background: #1976d2;
        color: white;
        padding: 10px;
        text-decoration: none;
        margin-bottom: 15px;
    }
</style>
</head>
<body>
<div class="container">
<h2>Sistem Kasir Minimarket</h2>

<a href="tambah_barang.php">Tambah Barang</a>
<a href="transaksi.php">Transaksi Kasir</a>

<table>
<tr>
    <th>Kode</th>
    <th>Nama Barang</th>
    <th>Harga</th>
    <th>Stok</th>
</tr>

<?php foreach ($barang as $b): ?>
<tr>
    <td><?= htmlspecialchars($b['kode_barang']) ?></td>
    <td><?= htmlspecialchars($b['nama_barang']) ?></td>
    <td>Rp <?= number_format($b['harga'],0,',','.') ?></td>
    <td><?= (int)$b['stok'] ?></td>
</tr>
<?php endforeach; ?>
</table>
</div>
</body>
</html>