<?php
require 'koneksi.php';

$debug = true;
$pesan = "";
$hasil = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $cartItems = json_decode($_POST['cart_data'] ?? '[]', true);
    $bayar = filter_var($_POST['bayar'] ?? null, FILTER_VALIDATE_INT);

    if (
        !is_array($cartItems) ||
        empty($cartItems) ||
        $bayar === false ||
        $bayar === null ||
        $bayar < 0
    ) {
        $pesan = "Keranjang belanja kosong atau pembayaran tidak valid.";

    } else {

        try {

            // Memulai transaksi database
            $koneksi->beginTransaction();

            // Menggabungkan barang yang sama
            $gabung = [];

            foreach ($cartItems as $item) {

                $id = (int)($item['id_barang'] ?? 0);
                $jumlah = (int)($item['jumlah'] ?? 0);

                if ($id <= 0 || $jumlah <= 0) {
                    throw new Exception("Data barang tidak valid.");
                }

                $gabung[$id] = ($gabung[$id] ?? 0) + $jumlah;
            }

            // Mengambil data barang
            $stmtCari = $koneksi->prepare(
                "SELECT * FROM barang
                 WHERE id_barang = ?
                 FOR UPDATE"
            );

            $totalBelanja = 0;
            $baris = [];

            foreach ($gabung as $id => $jumlah) {

                $stmtCari->execute([$id]);
                $barang = $stmtCari->fetch(PDO::FETCH_ASSOC);

                if (!$barang) {
                    throw new Exception("Barang tidak ditemukan.");
                }

                if ($jumlah > $barang['stok']) {
                    throw new Exception(
                        "Stok tidak mencukupi untuk barang: "
                        . $barang['nama_barang']
                    );
                }

                // Menghitung subtotal
                $subtotal = $barang['harga'] * $jumlah;

                $totalBelanja += $subtotal;

                $baris[] = [
                    'id' => $id,
                    'nama' => $barang['nama_barang'],
                    'harga' => (int)$barang['harga'],
                    'jumlah' => $jumlah,
                    'subtotal' => $subtotal
                ];
            }

            // Memeriksa pembayaran
            if ($bayar < $totalBelanja) {
                throw new Exception(
                    "Uang pembayaran kurang dari total belanja."
                );
            }

            // Menghitung kembalian
            $kembalian = $bayar - $totalBelanja;

            // Menyimpan transaksi penjualan
            $stmt = $koneksi->prepare(
                "INSERT INTO penjualan
                (total, bayar, kembalian)
                VALUES (?, ?, ?)"
            );

            $stmt->execute([
                $totalBelanja,
                $bayar,
                $kembalian
            ]);

            $idPenjualan = $koneksi->lastInsertId();

            // MENYIMPAN DETAIL PENJUALAN
            // Perbaikan: menggunakan harga_satuan
            $stmtDetail = $koneksi->prepare(
                "INSERT INTO detail_penjualan
                (id_penjualan, id_barang, jumlah, harga_satuan, subtotal)
                VALUES (?, ?, ?, ?, ?)"
            );

            // Mengurangi stok barang
            $stmtStock = $koneksi->prepare(
                "UPDATE barang
                 SET stok = stok - ?
                 WHERE id_barang = ?"
            );

            foreach ($baris as $r) {

                // Simpan detail transaksi
                $stmtDetail->execute([
                    $idPenjualan,
                    $r['id'],
                    $r['jumlah'],
                    $r['harga'],
                    $r['subtotal']
                ]);

                // Update stok
                $stmtStock->execute([
                    $r['jumlah'],
                    $r['id']
                ]);
            }

            // Menyelesaikan transaksi database
            $koneksi->commit();

            // Data untuk struk
            $hasil = [
                'items' => $baris,
                'total' => $totalBelanja,
                'bayar' => $bayar,
                'kembalian' => $kembalian
            ];

            $pesan = "Transaksi berhasil disimpan!";

        } catch (PDOException $e) {

            if ($koneksi->inTransaction()) {
                $koneksi->rollBack();
            }

            $pesan = $debug
                ? "Error database: " . $e->getMessage()
                : "Terjadi kesalahan database.";

        } catch (Exception $e) {

            if ($koneksi->inTransaction()) {
                $koneksi->rollBack();
            }

            $pesan = $e->getMessage();
        }
    }
}

// Mengambil barang terbaru setelah transaksi
$barangList = $koneksi->query(
    "SELECT * FROM barang
     WHERE stok > 0
     ORDER BY nama_barang"
)->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Minimarket Purnama</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f3f4f6;
    margin: 0;
    padding: 30px 20px;
    color: #1f2937;
}

.pos-card {
    max-width: 950px;
    margin: auto;
    background: white;
    border-radius: 20px;
    border: 1px solid #e5e7eb;
    padding: 35px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.05);
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 18px;
}

.icon-box {
    background: #ef4444;
    color: white;
    width: 65px;
    height: 65px;
    border-radius: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
}

.title h1 {
    margin: 0;
    font-size: 26px;
}

.title p {
    margin: 5px 0 0;
    color: #6b7280;
}

.badge {
    background: #dcfce7;
    color: #16a34a;
    padding: 10px 18px;
    border-radius: 25px;
    font-weight: bold;
}

.section-title {
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 20px;
}

.input-group {
    margin-bottom: 25px;
}

.input-group label {
    display: block;
    margin-bottom: 10px;
    font-size: 17px;
}

.select-row {
    display: flex;
    gap: 15px;
}

select,
input[type="number"] {
    width: 100%;
    padding: 17px;
    border: 1px solid #d1d5db;
    border-radius: 12px;
    font-size: 17px;
}

.btn-add {
    background: black;
    color: white;
    border: none;
    padding: 0 30px;
    border-radius: 30px;
    font-weight: bold;
    cursor: pointer;
    white-space: nowrap;
}

.cart-table {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0 30px;
}

.cart-table th {
    text-align: left;
    color: #6b7280;
    padding: 15px 5px;
    border-bottom: 1px solid #eee;
}

.cart-table td {
    padding: 15px 5px;
    border-bottom: 1px solid #eee;
}

.item-name {
    font-weight: bold;
}

.item-price {
    font-size: 13px;
    color: #6b7280;
    margin-top: 5px;
}

.qty-control {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
}

.qty-btn {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    border: 1px solid #ccc;
    background: white;
    cursor: pointer;
    font-weight: bold;
}

.subtotal {
    text-align: right;
    font-weight: bold;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 30px 0;
}

.total-label {
    font-size: 23px;
    font-weight: bold;
}

.total-amount {
    font-size: 27px;
    font-weight: bold;
}

.change-row {
    display: flex;
    justify-content: space-between;
    margin: 25px 0;
}

.change-label {
    font-weight: bold;
}

.change-amount {
    color: #16a34a;
    font-size: 20px;
    font-weight: bold;
}

.btn-submit {
    width: 100%;
    background: #111827;
    color: white;
    border: none;
    padding: 17px;
    border-radius: 30px;
    font-weight: bold;
    font-size: 16px;
    cursor: pointer;
    margin-top: 15px;
}

.btn-add:hover,
.btn-submit:hover {
    background: #374151;
}

.alert {
    background: #fef2f2;
    color: #dc2626;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.alert-success {
    background: #f0fdf4;
    color: #16a34a;
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.nav-link {
    display: inline-block;
    margin-top: 25px;
    color: #2563eb;
    text-decoration: none;
}

.struk {
    border: 1px dashed #9ca3af;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 30px;
}

.struk-row {
    display: flex;
    justify-content: space-between;
    margin-top: 12px;
}

.struk-row.bold {
    font-weight: bold;
}

.btn-print {
    margin-top: 20px;
    padding: 12px;
    background: #16a34a;
    color: white;
    border: none;
    border-radius: 10px;
    cursor: pointer;
}

@media (max-width: 600px) {

    .pos-card {
        padding: 18px;
    }

    .header {
        flex-wrap: wrap;
        gap: 15px;
    }

    .title h1 {
        font-size: 19px;
    }

    .select-row {
        flex-direction: column;
    }

    .btn-add {
        padding: 15px;
        justify-content: center;
    }

    .cart-table {
        font-size: 13px;
    }
}

@media print {

    body {
        background: white;
        padding: 0;
    }

    .pos-card {
        border: none;
        box-shadow: none;
    }

    .header,
    .alert-success,
    form,
    .nav-link,
    .btn-print {
        display: none;
    }

}

</style>

</head>

<body>

<div class="pos-card">

    <div class="header">

        <div class="brand">

            <div class="icon-box">🛒</div>

            <div class="title">
                <h1>MINIMARKET Purnama</h1>
                <p>Sistem Kasir &amp; Penjualan</p>
            </div>

        </div>

        <span class="badge">Simulasi</span>

    </div>

    <?php if ($pesan): ?>

        <div class="<?= $hasil ? 'alert-success' : 'alert' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>

    <?php endif; ?>


    <?php if ($hasil): ?>

    <div class="struk">

        <h2>Struk Pembayaran</h2>

        <table class="cart-table">

            <thead>
                <tr>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th style="text-align:right;">Subtotal</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($hasil['items'] as $r): ?>

                <tr>

                    <td>
                        <div class="item-name">
                            <?= htmlspecialchars($r['nama']) ?>
                        </div>

                        <div class="item-price">
                            Rp <?= number_format($r['harga'], 0, ',', '.') ?>
                        </div>
                    </td>

                    <td><?= (int)$r['jumlah'] ?></td>

                    <td class="subtotal">
                        Rp <?= number_format($r['subtotal'], 0, ',', '.') ?>
                    </td>

                </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

        <div class="struk-row bold">
            <span>Total</span>
            <span>Rp <?= number_format($hasil['total'], 0, ',', '.') ?></span>
        </div>

        <div class="struk-row">
            <span>Bayar</span>
            <span>Rp <?= number_format($hasil['bayar'], 0, ',', '.') ?></span>
        </div>

        <div class="struk-row bold">
            <span>Kembalian</span>
            <span>Rp <?= number_format($hasil['kembalian'], 0, ',', '.') ?></span>
        </div>

        <button
            type="button"
            class="btn-print"
            onclick="window.print()">
            🖨 Cetak Struk
        </button>

    </div>

    <?php endif; ?>


    <form method="POST" id="posForm">

        <div class="section-title">
            Transaksi Penjualan
        </div>


        <div class="input-group">

            <label>Pilih Barang</label>

            <div class="select-row">

                <select id="selectBarang">

                    <?php foreach ($barangList as $b): ?>

                    <option
                        value="<?= (int)$b['id_barang'] ?>"
                        data-nama="<?= htmlspecialchars($b['nama_barang'], ENT_QUOTES) ?>"
                        data-harga="<?= (int)$b['harga'] ?>"
                        data-stok="<?= (int)$b['stok'] ?>">

                        <?= htmlspecialchars($b['nama_barang']) ?>
                        - Rp <?= number_format($b['harga'], 0, ',', '.') ?>
                        (Stok: <?= (int)$b['stok'] ?>)

                    </option>

                    <?php endforeach; ?>

                </select>

                <button
                    type="button"
                    class="btn-add"
                    onclick="tambahBarang()">

                    + Tambah

                </button>

            </div>

        </div>


        <table class="cart-table">

            <thead>

                <tr>
                    <th style="width:50%;">Barang</th>
                    <th style="text-align:center;">Jumlah</th>
                    <th style="text-align:right;">Subtotal</th>
                </tr>

            </thead>

            <tbody id="cartTableBody">

                <tr>
                    <td colspan="3" style="text-align:center;">
                        Belum ada barang dipilih
                    </td>
                </tr>

            </tbody>

        </table>


        <input
            type="hidden"
            name="cart_data"
            id="cartDataInput">


        <div class="summary-row">

            <span class="total-label">
                Total Belanja
            </span>

            <span class="total-amount" id="displayTotal">
                Rp 0
            </span>

        </div>


        <div class="input-group">

            <label>Uang Pembayaran (Rp)</label>

            <input
                type="number"
                name="bayar"
                id="inputBayar"
                placeholder="Masukkan uang pembayaran"
                min="0"
                step="1"
                required
                oninput="hitungTotalDanKembalian()">

        </div>


        <div class="change-row">

            <span class="change-label">
                Kembalian
            </span>

            <span class="change-amount" id="displayKembalian">
                Rp 0
            </span>

        </div>


        <button type="submit" class="btn-submit">

            🧾 Proses &amp; Simpan Transaksi

        </button>

    </form>


    <a href="index.php" class="nav-link">
        ← Kembali ke List Barang
    </a>

</div>


<script>

let cart = [];


function escapeHtml(teks) {

    return String(teks).replace(/[&<>"']/g, function(c) {

        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[c];

    });

}


// MENAMBAHKAN BARANG
function tambahBarang() {

    const select = document.getElementById('selectBarang');

    const selectedOption = select.options[select.selectedIndex];

    if (!selectedOption) return;

    const id_barang = selectedOption.value;

    const nama_barang = selectedOption.getAttribute('data-nama');

    const harga = parseInt(
        selectedOption.getAttribute('data-harga')
    ) || 0;

    const stok = parseInt(
        selectedOption.getAttribute('data-stok')
    ) || 0;


    let existingItem = cart.find(
        item => item.id_barang === id_barang
    );


    if (existingItem) {

        if (existingItem.jumlah < stok) {

            existingItem.jumlah += 1;

        } else {

            alert("Jumlah melebihi stok yang tersedia!");

            return;

        }

    } else {

        if (stok > 0) {

            cart.push({

                id_barang: id_barang,
                nama_barang: nama_barang,
                harga: harga,
                jumlah: 1,
                stok: stok

            });

        } else {

            alert("Stok barang habis!");

            return;

        }

    }

    renderCart();

}


// MENGUBAH JUMLAH BARANG
function changeQty(id_barang, delta) {

    let item = cart.find(
        i => i.id_barang === id_barang
    );

    if (item) {

        let newQty = item.jumlah + delta;

        if (newQty > item.stok) {

            alert("Jumlah melebihi stok yang tersedia!");

            return;

        }

        if (newQty <= 0) {

            cart = cart.filter(
                i => i.id_barang !== id_barang
            );

        } else {

            item.jumlah = newQty;

        }

    }

    renderCart();

}


// FORMAT RUPIAH
function formatRupiah(number) {

    return 'Rp ' + new Intl.NumberFormat('id-ID').format(number);

}


// MENAMPILKAN KERANJANG
function renderCart() {

    const tbody = document.getElementById('cartTableBody');

    tbody.innerHTML = '';

    let totalBelanja = 0;


    if (cart.length === 0) {

        tbody.innerHTML = `
            <tr>
                <td colspan="3" style="text-align:center;">
                    Belum ada barang dipilih
                </td>
            </tr>
        `;

    } else {

        cart.forEach(item => {

            let subtotal = item.harga * item.jumlah;

            totalBelanja += subtotal;

            tbody.innerHTML += `

                <tr>

                    <td>

                        <div class="item-name">
                            ${escapeHtml(item.nama_barang)}
                        </div>

                        <div class="item-price">
                            ${formatRupiah(item.harga)}
                        </div>

                    </td>

                    <td>

                        <div class="qty-control">

                            <button
                                type="button"
                                class="qty-btn"
                                onclick="changeQty('${item.id_barang}', -1)">
                                -
                            </button>

                            <span>${item.jumlah}</span>

                            <button
                                type="button"
                                class="qty-btn"
                                onclick="changeQty('${item.id_barang}', 1)">
                                +
                            </button>

                        </div>

                    </td>

                    <td class="subtotal">
                        ${formatRupiah(subtotal)}
                    </td>

                </tr>

            `;

        });

    }


    document.getElementById('displayTotal').innerText =
        formatRupiah(totalBelanja);


    document.getElementById('cartDataInput').value =
        JSON.stringify(cart);


    hitungTotalDanKembalian();

}


// MENGHITUNG KEMBALIAN
function hitungTotalDanKembalian() {

    let totalBelanja = 0;

    cart.forEach(item => {

        totalBelanja += item.harga * item.jumlah;

    });


    const bayar = parseInt(
        document.getElementById('inputBayar').value
    ) || 0;


    const kembalian = bayar - totalBelanja;


    if (bayar >= totalBelanja && totalBelanja > 0) {

        document.getElementById('displayKembalian').innerText =
            formatRupiah(kembalian);

    } else {

        document.getElementById('displayKembalian').innerText =
            'Rp 0';

    }

}


// MEMASTIKAN KERANJANG TIDAK KOSONG
document.getElementById('posForm').addEventListener(
    'submit',
    function(event) {

        if (cart.length === 0) {

            event.preventDefault();

            alert("Silakan pilih barang terlebih dahulu!");

            return;

        }

        document.getElementById('cartDataInput').value =
            JSON.stringify(cart);

    }
);

</script>

</body>
</html>