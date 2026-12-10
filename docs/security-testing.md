# ExpenseProof — Laporan Pengujian Keamanan & Manipulasi Data

Seluruh pengujian dijalankan secara langsung terhadap **MySQL (MariaDB 10.4.24)**, **Laravel 13 (PHP 8.4.20)**, **Node.js Express + Ethers.js v6**, dan **Hardhat Local EVM (`ExpenseProof.sol` di `0x5FbDB2315678afecb367f032d93F642f64180aa3`, Chain ID `31337`)**.

---

## 1. Suite Pengujian Otomatis

- **Pengujian Smart Contract Hardhat (`npx hardhat test`):** `7 passing`
- **Pengujian Laravel PHPUnit (`php artisan test`):** `5 passed (12 assertions)`

---

## 2. Pengujian Integrasi & Deteksi Manipulasi (End-to-End Nyata)

| Pengujian | Skenario | Aksi yang Dilakukan | Hasil yang Diamati | Status |
|---|---|---|---|---|
| **Test 1** | Transaksi Asli (`Rp75.000`) | Input transaksi `Rp75.000` melalui `POST /transactions`. Tercatat dengan ID `TXN-20261207-FDLGLI`, Blok `#2`, SHA-256 `93141c4d048be14d6def935b20bb2cc1489cc6ba383872e086f2f310d0840ae6`. Diverifikasi di `/verify`. | Label **`VALID (ASLI)`** | **LULUS** |
| **Test 2** | Manipulasi Database (`Rp75.000` → `Rp150.000`) | Menjalankan query SQL `UPDATE transactions SET amount = 150000.00 WHERE transaction_code = 'TXN-20261207-FDLGLI'` di MySQL. Verifikasi ulang via `/verify`. | Label **`TAMPERED (TERMANIPULASI)`**; UI menampilkan perbandingan hash baru vs hash asli on-chain | **LULUS** |
| **Test 3** | Transaksi Tidak Terdaftar | Menguji ID `TXN-99999999-NOTFND` pada halaman `/verify`. | Label **`NOT FOUND (TIDAK DITEMUKAN)`** | **LULUS** |
| **Test 4** | Registrasi ID Ganda | Mengirim `POST /api/transactions` ulang untuk ID `TXN-20261207-FDLGLI`. | Ditolak dengan **HTTP `409 Conflict`** | **LULUS** |
| **Test 5** | Konsistensi Bukti Blockchain | Memeriksa `/api/transactions/TXN-20261207-FDLGLI` dan `/explorer/TXN-20261207-FDLGLI` setelah Test 2 & Test 4. | Hash on-chain tetap `93141c4d048be14d6def935b20bb2cc1489cc6ba383872e086f2f310d0840ae6` dan Tx Hash tidak berubah | **LULUS** |
| **Test 6** | Retry Aman Saat Layanan Mati | Mengirim transaksi `Rp50.000` saat layanan Node mati (`failed`), lalu menyalakan layanan dan menekan tombol Retry. | Status berubah dari `failed` → **`registered`** | **LULUS** |

---

