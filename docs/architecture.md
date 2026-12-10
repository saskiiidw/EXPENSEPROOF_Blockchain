# ExpenseProof — Dokumentasi Teknis Arsitektur & Alur Sistem

## 1. Desain Hibrid On-Chain / Off-Chain

ExpenseProof memisahkan data keuangan lengkap dari bukti kriptografi permanen:

1. **Off-Chain (MySQL):** Menyimpan atribut finansial lengkap (`transaction_code`, `reference_transaction_id`, `name`, `type`, `amount`, `category`, `transaction_date`, `description`) beserta metadata pencatatan blockchain (`data_hash`, `blockchain_tx_hash`, `block_number`, `registered_at`, `registration_status`).
2. **On-Chain (`ExpenseProof.sol`):** Hanya menyimpan `transactionId`, `bytes32 dataHash`, `uint256 timestamp`, `address registeredBy`, dan `bool exists`.

---

## 2. Canonical JSON & Hashing SHA-256

Baik proses registrasi (`TransactionController::store`) maupun verifikasi (`TransactionVerificationService::verify`) menggunakan fungsi tunggal `TransactionHashService::computeHash()` agar hasil serialisasi selalu identik:

```json
{
  "transaction_code": "TXN-20261208-A1B2C3",
  "reference_transaction_code": "",
  "name": "Pembelian Perlengkapan Kantor",
  "type": "expense",
  "amount": "75000.00",
  "category": "Operasional",
  "transaction_date": "2026-12-08",
  "description": "Kertas printer dan tinta"
}
```

Aturan normalisasi:
- Urutan key JSON selalu tetap seperti contoh di atas.
- Spasi di awal/akhir dipotong (`trim()`) dan baris baru dinormalisasi (`\r\n` → `\n`).
- Nilai `type` diseragamkan ke huruf kecil (`income` atau `expense`).
- Nilai `amount` dinormalisasi ke string 2 desimal tetap tanpa kehilangan presisi floating-point.
- `transaction_date` diformat baku `YYYY-MM-DD`.
- JSON di-encode dengan `JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE` lalu di-hash menggunakan `hash('sha256', $json)`.

---

## 3. Status Registrasi & Mekanisme Retry Aman

- Transaksi pertama kali disimpan di MySQL dengan status `pending`.
- Jika transaksi blockchain berhasil ditambang (`tx.wait(1)`), status diperbarui menjadi `registered` beserta `blockchain_tx_hash`, `block_number`, dan `registered_at`.
- Jika layanan Node.js atau node Hardhat tidak aktif/gagal, status diperbarui menjadi `failed` dan pesan error disimpan di kolom `registration_error`.
- **Retry Aman:** `TransactionController::retry()` selalu memeriksa `GET /api/transactions/{code}` terlebih dahulu untuk memulihkan kondisi *partial failure*. Jika belum ada di smart contract, barulah mengirim `POST /api/transactions`.
- **Tanpa Edit / Hapus:** Route `edit`, `update`, dan `destroy` tidak disediakan. Perbaikan kesalahan dilakukan melalui pencatatan transaksi koreksi baru yang merujuk ke `reference_transaction_id`.

---

## 4. Alur Verifikasi & Blockchain Explorer

- **Verifikasi (`/verify`):** Menghitung ulang hash SHA-256 kanonis dari baris MySQL terbaru lalu membandingkannya dengan `ExpenseProof.getTransaction(transactionId)`:
  - `VALID (ASLI)`: Hash hitung ulang cocok dengan `bytes32 dataHash` on-chain.
  - `TAMPERED (TERMANIPULASI)`: Hash hitung ulang berbeda dengan hash on-chain (atau baris MySQL dihapus sementara bukti on-chain masih ada).
  - `NOT FOUND (TIDAK DITEMUKAN)`: ID transaksi tidak terdaftar di smart contract.
- **Blockchain Explorer (`/explorer`):** Mengambil data langsung dari `getAllTransactionIds()`, `getTransaction(id)`, dan log event `TransactionRegistered` di Hardhat RPC melalui layanan Node.js sehingga independen dari manipulasi tabel MySQL.
