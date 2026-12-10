# Dokumentasi Teknis Proyek ExpenseProof

Dokumen ini merupakan hasil audit source code dan hasil pengujian yang tersedia. Label informasi:

- **TERVERIFIKASI:** ditemukan langsung pada source code, konfigurasi, atau hasil pengujian.
- **BELUM DIVERIFIKASI:** belum berhasil diperiksa atau diuji secara langsung.
- **BELUM TERSEDIA:** belum dibuat atau tidak ada bukti pendukung.

## 1. Ringkasan Proyek

**TERVERIFIKASI:** ExpenseProof adalah aplikasi web hibrid *off-chain* dan *on-chain* untuk pencatatan transaksi keuangan dan deteksi manipulasi data. Laravel/MySQL menyimpan data lengkap transaksi, sedangkan smart contract `ExpenseProof.sol` menyimpan bukti minimal berupa ID transaksi, hash SHA-256 dalam `bytes32`, timestamp, alamat registrar, dan status keberadaan.

Sistem bukan gateway pembayaran, dompet kripto, atau bank, melainkan demonstrasi akademik integritas data. Implementasi blockchain menggunakan node Ethereum lokal Hardhat dengan Chain ID `31337`; ini bukan jaringan publik yang terdesentralisasi.

## 2. Teknologi dan Versi

| Komponen | Teknologi/Versi Aktual | Status |
|---|---|---|
| Bahasa backend | PHP `8.4.20` | TERVERIFIKASI |
| Framework backend | Laravel Framework `13.45.0` | TERVERIFIKASI |
| Runtime Laravel lainnya | Laravel Tinker `3.2.0` | TERVERIFIKASI |
| Database | MariaDB/MySQL melalui konektor MySQL, database `expenseproof` | TERVERIFIKASI |
| DB server teruji pada laporan pengujian | MariaDB `10.4.24` | TERVERIFIKASI dalam hasil pengujian |
| Frontend | Blade, Bootstrap `5.3.3`, Bootstrap Icons `1.11.3` | TERVERIFIKASI |
| Asset pipeline backend | Vite `7.0.7`, laravel-vite-plugin `2.0.0`, Tailwind CSS `4.0.0` | TERVERIFIKASI |
| Blockchain development | Hardhat `2.30.0` pada lockfile; Hardhat Toolbox `5.0.0` | TERVERIFIKASI |
| Smart contract | Solidity `0.8.28` | TERVERIFIKASI |
| Blockchain library | Ethers.js `6.17.0` pada lockfile | TERVERIFIKASI |
| Node.js service | Express `4.22.3`, dotenv `16.6.1` | TERVERIFIKASI |
| Runtime Node | Node.js `22.x` dan npm `10.x` tercatat pada README | TERVERIFIKASI dokumentasi |
| Hashing | PHP `hash('sha256', ...)` | TERVERIFIKASI |
| Testing PHP | PHPUnit `12.5.47` pada lockfile | TERVERIFIKASI |
| Testing smart contract | Hardhat/Mocha/Chai melalui Hardhat Toolbox | TERVERIFIKASI |
| Web server aplikasi | Laravel development server pada `127.0.0.1:8000` | TERVERIFIKASI |
| Web server layanan blockchain | Express pada `127.0.0.1:3001` | TERVERIFIKASI |
| Blockchain RPC | Hardhat node pada `127.0.0.1:8545` | TERVERIFIKASI |

Dependency backend juga mencakup Faker `1.24.1`, Laravel Pint `1.32.3`, Mockery, dan Symfony komponen melalui framework. Frontend package menyertakan Axios `^1.11.0` dan Tailwind, tetapi tampilan yang aktif menggunakan Blade/CDN Bootstrap; tidak terdapat bukti penggunaan Axios pada source frontend saat audit.

## 3. Struktur Folder Relevan

```text
expenseproof/
├── README.md
├── docs/
│   ├── architecture.md
│   └── security-testing.md
├── backend/
│   ├── app/
│   │   ├── Http/Controllers/   # Dashboard, transaksi, verifikasi, explorer
│   │   ├── Http/Requests/      # Validasi input transaksi
│   │   ├── Models/             # Eloquent Transaction dan User
│   │   └── Services/           # Hash, blockchain HTTP, verifikasi
│   ├── config/blockchain.php
│   ├── config/database.php
│   ├── database/migrations/
│   ├── database/seeders/
│   ├── resources/views/
│   │   ├── dashboard/
│   │   ├── transactions/
│   │   ├── verify/
│   │   ├── explorer/
│   │   └── layouts/app.blade.php
│   ├── routes/web.php
│   └── tests/{Unit,Feature}/
├── blockchain/
│   ├── contracts/ExpenseProof.sol
│   ├── scripts/deploy.js
│   ├── service/
│   │   ├── server.js
│   │   ├── blockchainClient.js
│   │   └── deployed-contract.json
│   ├── test/ExpenseProof.test.js
│   └── hardhat.config.js
```

- `backend/app/Http/Controllers`: mengorkestrasi halaman, request, dan layanan.
- `backend/app/Services`: layer hash, HTTP ke Node.js, dan keputusan verifikasi.
- `backend/database/migrations`: membuat tabel Laravel dan tabel domain.
- `backend/resources/views`: antarmuka Blade.
- `blockchain/contracts`: definisi dan aturan smart contract.
- `blockchain/scripts`: deployment ke jaringan local.
- `blockchain/service`: API Express, koneksi Ethers, dan metadata deployment.
- `blockchain/test`: pengujian unit smart contract.
- `docs`: dokumentasi arsitektur dan pengujian yang sudah ada.

## 4. Arsitektur Sistem

```mermaid
flowchart LR
    Browser["Browser"]
    Laravel["Laravel 13 / Blade"]
    MySQL["MySQL / MariaDB"]
    Express["Node.js Express Service\n127.0.0.1:3001"]
    Ethers["Ethers.js v6"]
    Hardhat["Hardhat Local EVM\nChain 31337"]
    Contract["ExpenseProof.sol"]

    Browser -->|"HTTP route & form"| Laravel
    Laravel -->|"Eloquent / SQL"| MySQL
    Laravel -->|"X-API-Key + JSON HTTP"| Express
    Express --> Ethers
    Ethers -->|"JSON-RPC"| Hardhat
    Hardhat --> Contract
```

Alur data:

1. Browser mengirim transaksi ke route Laravel.
2. Laravel memvalidasi input, membuat `transaction_code` unik, menghitung canonical payload dan SHA-256, lalu menyimpan MySQL dengan status `pending`.
3. Laravel memanggil Node.js `/api/transactions` dengan `transactionId` dan hash.
4. Node memvalidasi hash sebagai heksadesimal 64 karakter dan mengirimnya sebagai `bytes32` ke smart contract.
5. Contract menolak duplikasi atau hash nol, menyimpan bukti, dan memancarkan event `TransactionRegistered`.
6. Node mengambil receipt, block, proof, dan mengembalikan metadata ke Laravel.
7. Laravel memperbarui metadata on-chain atau status `failed`.
8. Verifikasi mengambil data terbaru dari MySQL, menghitung ulang SHA-256, dan membandingkannya dengan proof on-chain.

## 5. Alur Registrasi Transaksi

```mermaid
flowchart TD
    A["Pengguna membuka /transactions/create"] --> B["Validasi form"]
    B --> C["Generate ID TXN-YYYYMMDD-XXXXXX"]
    C --> D["Bentuk canonical payload"]
    D --> E["Hitung SHA-256"]
    E --> F["Simpan MySQL status pending"]
    F --> G{"Layanan blockchain tersedia?"}
    G -->|Tidak| H["Simpan status failed + pesan error"]
    G -->|Ya| I["POST /api/transactions"]
    I --> J{"Smart contract menerima?"}
    J -->|Duplikat / data tidak valid| K["Status failed"]
    J -->|Berhasil| L["Ambil tx hash, block, timestamp"]
    L --> M["Update MySQL status registered"]
```

**TERVERIFIKASI:** retry aman memanggil `getTransaction` terlebih dahulu. Jika bukti sudah ada, Laravel mengsinkronkan metadata MySQL; bila belum ada, Laravel menghitung ulang hash dari data MySQL saat ini dan mencoba registrasi.

## 6. Alur Verifikasi Integritas

```mermaid
flowchart TD
    A["Input transaction_code pada /verify"] --> B["Cari transaksi di MySQL"]
    A --> C["GET bukti dari smart contract"]
    B --> D{"Layanan blockchain OK?"}
    C --> D
    D -->|Tidak| E["SERVICE_ERROR"]
    D -->|Ya| F{"Bukti on-chain ada?"}
    F -->|Tidak| G{"Data MySQL ada?"}
    G -->|Tidak| H["NOT_FOUND"]
    G -->|Ya| I["NOT_FOUND, status MySQL disertakan"]
    F -->|Ya| J{"Data MySQL ada?"}
    J -->|Tidak| K["TAMPERED: data MySQL hilang"]
    J -->|Ya| L["Canonicalisasi data MySQL"]
    L --> M["Hitung SHA-256"]
    M --> N{"Hash sama dengan on-chain?"}
    N -->|Ya| O["VALID"]
    N -->|Tidak| P["TAMPERED"]
```

## 7. Analisis Database

Database aktif pada `.env.example` dan `.env` adalah `expenseproof`, koneksi `mysql`, host `127.0.0.1`, port `3306`, charset `utf8mb4`, dan collation `utf8mb4_unicode_ci`.

### 7.1 Tabel Utama `transactions`

| Kolom | Tipe | Null | Key/Default | Fungsi |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | tidak | Primary key auto increment | Primary key internal |
| `transaction_code` | VARCHAR(32) | tidak | Unique | ID bisnis/rahasia referensi on-chain |
| `reference_transaction_id` | BIGINT UNSIGNED | ya | Foreign key ke `transactions.id`, `restrictOnDelete` | Transaksi asli yang dikoreksi |
| `name` | VARCHAR(150) | tidak | — | Nama/judul transaksi |
| `type` | ENUM(income,expense) | tidak | — | Jenis transaksi |
| `amount` | DECIMAL(15,2) | tidak | — | Nominal Rupiah |
| `category` | VARCHAR(80) | tidak | — | Kategori |
| `transaction_date` | DATE | tidak | — | Tanggal transaksi |
| `description` | TEXT | ya | — | Keterangan atau koreksi |
| `data_hash` | CHAR(64) | tidak | — | SHA-256 hex |
| `blockchain_tx_hash` | VARCHAR(66) | ya | Indexed | Ethereum transaction hash |
| `block_number` | UNSIGNED BIGINT | ya | — | Nomor blok |
| `registered_at` | TIMESTAMP | ya | — | Waktu pencatatan |
| `registration_status` | ENUM(pending,registered,failed) | tidak | default `pending`, indexed | Sinkronisasi chain |
| `registration_error` | TEXT | ya | — | Pesan kegagalan |
| `created_at` | TIMESTAMP | ya | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | ya | — | Waktu diperbarui |

Relasi: `transactions.reference_transaction_id` → `transactions.id` membentuk relasi self-referencing BelongsTo/HasMany untuk koreksi. Tidak ada relasi user pada tabel transaksi.

### 7.2 Tabel Framework

| Tabel | Fungsi |
|---|---|
| `users` | Akun Laravel: id, name, email unik, email_verified_at, password, remember_token, timestamps |
| `password_reset_tokens` | Token reset password dengan email sebagai primary key |
| `sessions` | Session database: id, user_id, IP, user agent, payload, last_activity |
| `cache`, `cache_locks` | Penyimpanan cache dan lock |
| `jobs`, `job_batches`, `failed_jobs` | Antrian dan kegagalan job |
| `migrations` | Riwayat migration yang dijalankan |

ERD:

```mermaid
erDiagram
    TRANSACTIONS {
        bigint id PK
        varchar transaction_code UK
        bigint reference_transaction_id FK
        varchar name
        enum type
        decimal amount
        varchar category
        date transaction_date
        text description
        char data_hash
        varchar blockchain_tx_hash
        bigint block_number
        timestamp registered_at
        enum registration_status
        text registration_error
        timestamp created_at
        timestamp updated_at
    }
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }
    TRANSACTIONS ||--o{ TRANSACTIONS : "reference_transaction_id"
```

## 8. Analisis Smart Contract

Nama: `ExpenseProof`; pragma: `^0.8.28`; lisensi SPDX MIT.

State utama:

- `address public owner`.
- `mapping(address => bool) public authorizedRegistrars`.
- `mapping(string => TransactionProof) private records`.
- `string[] private transactionIds`.
- Struct `TransactionProof`: `transactionId`, `bytes32 dataHash`, `uint256 timestamp`, `address registeredBy`, `bool exists`.

Fungsi:

| Fungsi | Fungsi |
|---|---|
| `constructor()` | Menetapkan deployer sebagai owner dan registrar pertama |
| `setRegistrar(address,bool)` | Owner mengotorisasi atau mencabut registrar |
| `registerTransaction(string,bytes32)` | Memvalidasi ID/hash, menolak duplikasi, menyimpan proof, menambah index |
| `transactionExists(string)` | Mengecek ID |
| `getTransaction(string)` | Mengambil proof atau record kosong bila belum ada |
| `verifyTransactionHash(string,bytes32)` | Mengembalikan `(exists, matches)` |
| `getTotalTransactions()` | Jumlah ID terdaftar |
| `getTransactionIdAt(uint256)` | Mengambil ID berdasarkan index |
| `getAllTransactionIds()` | Mengembalikan seluruh ID untuk Explorer |

Event `TransactionRegistered` memuat ID hasil index, ID plain, hash, timestamp, dan registrar. Event `RegistrarUpdated` memuat alamat dan status otorisasi.

Custom errors:

- `UnauthorizedCaller(address)`
- `InvalidAddress()`
- `InvalidTransactionId()`
- `InvalidDataHash()`
- `TransactionAlreadyRegistered(string)`
- `IndexOutOfBounds(uint256,uint256)`

**TERVERIFIKASI:** tidak ada mekanisme overwrite/delete pada record. Registrasi duplikat dicegah oleh `records[transactionId].exists`. Hash nol dan ID kosong ditolak. Tidak ada nama/nominal/kategori tersimpan on-chain.

Potongan penting:

```solidity
if (records[transactionId].exists) {
    revert TransactionAlreadyRegistered(transactionId);
}

records[transactionId] = TransactionProof({
    transactionId: transactionId,
    dataHash: dataHash,
    timestamp: block.timestamp,
    registeredBy: msg.sender,
    exists: true
});
```

Lokasi: [ExpenseProof.sol](blockchain/contracts/ExpenseProof.sol).

## 9. Algoritma SHA-256 dan Canonical JSON

Urutan atribut pada canonical payload:

1. `transaction_code`
2. `reference_transaction_code`
3. `name`
4. `type`
5. `amount`
6. `category`
7. `transaction_date`
8. `description`

Normalisasi:

- Text dipotong spasi awal/akhir.
- `\r\n` dan `\r` menjadi `\n`.
- `type` menjadi huruf kecil.
- `amount` menjadi string angka dengan dua angka desimal, misalnya `75000.00`.
- tanggal dipotong menjadi sepuluh karakter sehingga format `YYYY-MM-DD`.
- referensi kosong menjadi string `""`.
- JSON dibentuk dengan `JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE`.

Contoh:

```json
{"transaction_code":"TXN-20261208-A1B2C3","reference_transaction_code":"","name":"Pembelian Perlengkapan Kantor","type":"expense","amount":"75000.00","category":"Operasional","transaction_date":"2026-12-08","description":"Kertas printer dan tinta"}
```

Hash = `hash('sha256', canonicalJson)`, menghasilkan 64 karakter hex. Untuk smart contract, Node menambahkan `0x` dan memvalidasi pola `0x[0-9a-f]{64}` sehingga hasil menjadi `bytes32`.

Pseudocode:

```text
PROSES_HASH(transaksi):
  payload = urutan tetap [transaction_code, reference_code, name, type,
                          amount, category, transaction_date, description]
  trim text dan normalisasi newline
  ubah type ke lowercase
  ubah amount ke string tepat dua desimal
  canonicalJson = JSON_UNESCAPED payload
  sha256Hex = SHA256(canonicalJson)
  bytes32 = 0x + sha256Hex

VERIFIKASI(transactionCode):
  dataMySQL = cari transaction_code
  bukti = kontrak.getTransaction(transactionCode)
  jika layanan gagal -> SERVICE_ERROR
  jika bukti dan data tidak ada -> NOT_FOUND
  jika bukti ada dan data tidak ada -> TAMPERED
  hashBaru = PROSES_HASH(dataMySQL)
  jika constant-time compare(hashBaru, bukti.dataHash) -> VALID
  selain itu -> TAMPERED
```

**TERVERIFIKASI:** implementasi menggunakan SHA-256 PHP, bukan Keccak-256. Ethers mungkin menghitung Keccak untuk fungsi atau alamat EVM, tetapi `dataHash` tetap berasal dari SHA-256.

## 10. Fitur Aplikasi

### Dasbor

- Menampilkan total transaksi, pemasukan, pengeluaran, jumlah registered/failed, transaksi terbaru.
- Menampilkan status layanan, RPC, kontrak, chain ID, blok terbaru, dan alamat kontrak.
- Tombol menuju verifikasi dan input transaksi.

### Input Transaksi

- Input nama, jenis, nominal, kategori, tanggal, deskripsi, dan referensi koreksi opsional.
- Validasi: nama `<=150`, type enum, amount `>0` dan `<=999999999999.99`, kategori `<=80`, tanggal `Y-m-d`, deskripsi `<=2000`, referensi harus ada.
- Backend membuat ID, canonical hash, menyimpan MySQL, dan memanggil blockchain.
- Tidak ada autentikasi pengguna pada route yang diperiksa.

### Riwayat Transaksi

- Menyajikan tabel paginasi 12 baris.
- Filter status dan jenis.
- Menampilkan detail dan verifikasi.
- Tidak menyediakan Edit/Destroy.

### Detail Transaksi

- Menampilkan data MySQL, canonical JSON saat ini, hash tersimpan, metadata blockchain, dan koreksi yang mereferensikannya.
- Menampilkan tombol retry untuk `pending`/`failed`.
- Transaksi registered dapat membuat catatan koreksi baru.

### Verifikasi

- Menerima ID, membandingkan hash baru dan on-chain.
- Menampilkan status VALID, TAMPERED, NOT FOUND, atau SERVICE_ERROR beserta payload dan bukti on-chain.

### Blockchain Explorer

- Membaca kontrak, log event, daftar ID, block saat ini, dan bukti permanen.
- Detail menampilkan tx hash, block, timestamp, registrar, dan referensi silang MySQL.

Fitur yang belum selesai atau perlu pengujian UI tambahan: laporan PDF, export, autentikasi/otorisasi pengguna, notifikasi, dan edit/hapus biasa. Tidak ditemukan implementasi fitur tersebut pada route atau view.

## 11. Hasil Pengujian

### Pengujian aktual yang dijalankan saat audit

| Pengujian | Hasil Aktual | Status |
|---|---|---|
| Hardhat: 7 test smart contract | 7 passing | TERVERIFIKASI |
| Laravel PHPUnit dengan Herd PHP 8.4.20 | 5 passed, 12 assertions | TERVERIFIKASI |
| Uji hash kanonis | Bentuk setara menghasilkan hash sama | TERVERIFIKASI |
| Uji manipulasi amount | Hash Rp75.000 berbeda dari Rp150.000 | TERVERIFIKASI |
| Uji render halaman inti | Dashboard, riwayat, input, verifikasi, explorer status 200 | TERVERIFIKASI |
| Uji route edit/delete | DELETE/PUT/PATCH tidak tersedia (405) | TERVERIFIKASI |

Percobaan Laravel awal tanpa konfigurasi PATH Herd gagal karena shell memakai PHP `7.4.29`. Pengujian ulang dengan Herd PHP `8.4.20` berhasil.

### Pengujian integrasi yang dicatat pada dokumen proyek

| Pengujian | Bukti yang Dicatat | Status |
|---|---|---|
| Registrasi Rp75.000 | ID `TXN-20261207-FDLGLI`, hash `93141c4d048be14d6def935b20bb2cc1489cc6ba383872e086f2f310d0840ae6`, block `#2`, hasil VALID | TERVERIFIKASI pada hasil pengujian terdokumentasi |
| Manipulasi MySQL | Amount `75000.00` menjadi `150000.00`, hasil TAMPERED | TERVERIFIKASI pada hasil pengujian terdokumentasi |
| ID tidak ditemukan | `TXN-99999999-NOTFND`, hasil NOT FOUND | TERVERIFIKASI pada hasil pengujian terdokumentasi |
| Registrasi duplikat | HTTP 409 / custom error `TransactionAlreadyRegistered` | TERVERIFIKASI pada hasil pengujian serta Hardhat test |
| Konsistensi explorer | Hash on-chain tetap sama setelah manipulasi MySQL | TERVERIFIKASI pada hasil pengujian terdokumentasi |
| Retry aman | Status `failed` menjadi `registered` setelah layanan dinyalakan | TERVERIFIKASI pada hasil pengujian terdokumentasi |


## 12. Keamanan dan Keterbatasan

### Mekanisme yang diterapkan

- SHA-256 untuk fingerprint payload.
- Canonicalisasi deterministik untuk mengurangi perbedaan serialisasi.
- `hash_equals` untuk pembandingan hasil verifikasi.
- Hash on-chain sebagai bukti permanen pada smart contract.
- Registrasi ID ganda ditolak pada contract dan lapisan Node.
- Validasi form Laravel dan validasi tipe/hash Node/contract.
- API key Node opsional melalui `X-API-Key`.
- Private key registrar dibaca dari environment Node.
- Pemisahan data sensitive off-chain dan bukti minimal on-chain.
- Pencegahan edit/delete route pada MySQL layer aplikasi.
- Retry aman dengan pemeriksaan kontrak sebelum registrasi ulang.
- Custom errors dan status `failed` untuk kegagalan.

