# ExpenseProof — Sistem Integritas Transaksi Keuangan Berbasis Blockchain

**ExpenseProof** adalah aplikasi web pencatatan transaksi keuangan dan deteksi manipulasi data berbasis arsitektur hibrid *off-chain* dan *on-chain*. Aplikasi ini dibangun menggunakan **Laravel 13** (PHP 8.4), **MySQL / MariaDB**, **Node.js + Express + Ethers.js v6**, serta jaringan lokal **Ethereum Hardhat (`ExpenseProof.sol`)**.

> **Catatan:** ExpenseProof dibuat khusus untuk demonstrasi akademik integritas data dan deteksi perubahan (*tamper detection*). Aplikasi ini bukan sistem perbankan, payment gateway, maupun dompet kripto.

---

## Ringkasan Arsitektur

- **Off-Chain (`backend/` — Laravel 13 + MySQL):** Menyimpan detail transaksi (`transaction_code`, `name`, `type`, `amount`, `category`, `transaction_date`, `description`, `data_hash`, `blockchain_tx_hash`, `block_number`, `registered_at`, `registration_status`), menghitung hash SHA-256 kanonis, dan menyajikan antarmuka web Bootstrap 5.
- **On-Chain (`blockchain/` — Hardhat + Solidity + Node.js Ethers.js):** Hanya menyimpan bukti kriptografi minimal (`transactionId`, `bytes32 dataHash`, `timestamp`, `registeredBy`, `exists`) di dalam `ExpenseProof.sol`. Data bukti yang sudah tercatat bersifat permanen dan menolak ID duplikat.

---

## Prasyarat Sistem

- **PHP 8.4.20** (Laravel Herd) dengan ekstensi aktif: `openssl`, `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `ctype`, `curl`, `fileinfo`
- **Composer 2.9+** (milik Herd)
- **MySQL / MariaDB** (XAMPP, berjalan pada `127.0.0.1:3306`)
- **Node.js 22.x** & **npm 10.x**

---

## Panduan Instalasi

### 1. Blockchain & Layanan Integrasi (`blockchain/`)

```powershell
cd .\blockchain
npm install
copy .env.example .env
npx hardhat test
```

Untuk registrasi transaksi lokal, isi `REGISTRAR_PRIVATE_KEY` pada file lokal `blockchain/.env` dengan private key akun uji Hardhat lokal. File contoh sengaja tidak berisi private key. Jangan gunakan private key wallet sungguhan atau konfigurasi lokal ini pada jaringan publik. API key bersifat opsional; jika diaktifkan, gunakan nilai yang sama di `blockchain/.env` dan `backend/.env`.

### 2. Backend Laravel & MySQL (`backend/`)

1. Jalankan **MySQL** dari **XAMPP Control Panel**, lalu pastikan database `expenseproof` sudah dibuat.
2. Siapkan `.env` dan jalankan migrasi menggunakan PHP & Composer milik Herd:

```powershell
$env:PATH = "$env:USERPROFILE\.config\herd\bin;$env:PATH"
cd .\backend
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

---

## Cara Menjalankan Aplikasi (3 Terminal)

Karena node Hardhat lokal menyimpan state blockchain di memori, jalankan komponen dengan urutan berikut:

1. **Terminal 1 — Jalankan Node Blockchain Lokal Hardhat:**
   ```powershell
   cd .\blockchain
   npx hardhat node
   ```

2. **Terminal 2 — Deploy Smart Contract & Jalankan Layanan Node.js:**
   ```powershell
   cd .\blockchain
   npm run deploy:local
   npm run service
   ```
   *(Layanan berjalan di `http://127.0.0.1:3001`.)*

3. **Terminal 3 — Jalankan Server Laravel 13 (PHP Herd 8.4.20):**
   ```powershell
   $env:PATH = "$env:USERPROFILE\.config\herd\bin;$env:PATH"
   cd .\backend
   php artisan serve --host=127.0.0.1 --port=8000
   ```
   Buka `http://127.0.0.1:8000` pada browser.

> **Penting:** Jika `npx hardhat node` dimatikan lalu dinyalakan ulang, state blockchain lokal akan kembali kosong. Jalankan ulang `npm run deploy:local`. Data MySQL tidak otomatis terhapus; jalankan `php artisan migrate:fresh` hanya jika memang ingin menghapus seluruh tabel pada database demo.
