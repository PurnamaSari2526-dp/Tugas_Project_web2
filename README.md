# TUGAS PROJECT WEB 2

## Deskripsi Repository
Repository ini merupakan penggabungan dua proyek aplikasi berbasis web, yaitu Website Penggajian Karyawan dan Website Kasir Minimarket. Kedua proyek dikembangkan menggunakan PHP dan MySQL untuk membantu pengelolaan data dan proses operasional secara terkomputerisasi.

## Daftar Proyek

### 1. Website Penggajian Karyawan
Aplikasi berbasis web untuk mengelola data karyawan dan proses penggajian.

Fitur:
- Mengelola data karyawan.
- Menambahkan dan menghapus karyawan.
- Memproses penggajian.
- Melihat riwayat penggajian.
- Mencetak slip gaji.

Database: `db_penggajian1`

Folder: `Penggajian/`

### 2. Website Kasir Minimarket
Aplikasi berbasis web untuk membantu pengelolaan barang dan transaksi penjualan minimarket.

Fitur:
- Menampilkan data barang.
- Menambahkan barang.
- Mengelola transaksi penjualan.
- Mencetak struk transaksi.

Database: `db_minimarket`

Folder: `kasir_minimarket/`

## Teknologi yang Digunakan
- PHP
- MySQL
- HTML
- CSS
- JavaScript
- XAMPP

## Struktur Repository

```text
Tugas_Project_web2/
│
├── Penggajian/
│   ├── index.php
│   ├── koneksi.php
│   ├── tambah_karyawan.php
│   ├── hapus_karyawan.php
│   ├── proses_gaji.php
│   ├── riwayat.php
│   └── cetak_slip.php
│
├── kasir_minimarket/
│   ├── index.php
│   ├── koneksi.php
│   ├── tambah_barang.php
│   └── transaksi.php
│
└── README.md
```

## Pembagian Branch

| Branch | Keterangan |
|---|---|
| main | Branch utama repository |
| feature/penggajian | Pengembangan Website Penggajian Karyawan |
| feature/kasir-minimarket | Pengembangan Website Kasir Minimarket |

## Cara Menjalankan Proyek
1. Instal XAMPP.
2. Aktifkan Apache dan MySQL.
3. Siapkan database masing-masing proyek melalui phpMyAdmin.
4. Sesuaikan konfigurasi koneksi database.
5. Letakkan folder proyek di dalam htdocs.
6. Jalankan aplikasi melalui browser menggunakan localhost.

## Tujuan Repository
Menggabungkan dua proyek Web 2 ke dalam satu repository GitHub dengan pembagian branch untuk mempermudah pengelolaan dan pengembangan masing-masing aplikasi.