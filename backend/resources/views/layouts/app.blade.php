<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ExpenseProof') — Sistem Integritas Transaksi Keuangan Berbasis Blockchain</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --ep-navy: #0f172a;
            --ep-navy-light: #1e3a8a;
            --ep-emerald: #059669;
            --ep-emerald-soft: #ecfdf5;
            --ep-bg: #f8fafc;
            --ep-border: #e2e8f0;
        }
        body {
            background-color: var(--ep-bg);
            color: #1e293b;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .ep-navbar {
            background: linear-gradient(90deg, var(--ep-navy) 0%, #172554 100%);
            border-bottom: 3px solid var(--ep-emerald);
        }
        .ep-brand-badge {
            background-color: var(--ep-emerald);
            color: #ffffff;
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        .nav-link {
            color: rgba(255, 255, 255, 0.82) !important;
            font-weight: 500;
            border-radius: 6px;
            padding: 0.45rem 0.85rem !important;
        }
        .nav-link:hover, .nav-link.active {
            color: #ffffff !important;
            background-color: rgba(5, 150, 105, 0.25);
        }
        .ep-card {
            background: #ffffff;
            border: 1px solid var(--ep-border);
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }
        .ep-kpi-label {
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 600;
        }
        .ep-mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.84rem;
            word-break: break-all;
        }
        .btn-emerald {
            background-color: var(--ep-emerald);
            border-color: var(--ep-emerald);
            color: #ffffff;
            font-weight: 500;
        }
        .btn-emerald:hover {
            background-color: #047857;
            border-color: #047857;
            color: #ffffff;
        }
        .btn-navy {
            background-color: var(--ep-navy);
            border-color: var(--ep-navy);
            color: #ffffff;
            font-weight: 500;
        }
        .btn-navy:hover {
            background-color: var(--ep-navy-light);
            border-color: var(--ep-navy-light);
            color: #ffffff;
        }
        .table thead th {
            font-size: 0.76rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            background-color: #f1f5f9;
            border-bottom-color: var(--ep-border);
        }
        main {
            flex: 1;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg ep-navbar py-2">
    <div class="container">
        <a class="navbar-brand text-white fw-bold d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
            <span class="ep-brand-badge"><i class="bi bi-shield-check"></i></span>
            <span>ExpenseProof</span>
        </a>
        <button class="navbar-toggler border-light text-white" type="button" data-bs-toggle="collapse" data-bs-target="#epNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="epNav">
            <ul class="navbar-nav ms-auto gap-1">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <i class="bi bi-speedometer2 me-1"></i> Dasbor
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('transactions.create') ? 'active' : '' }}" href="{{ route('transactions.create') }}">
                        <i class="bi bi-plus-circle me-1"></i> Input Transaksi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('transactions.index', 'transactions.show') ? 'active' : '' }}" href="{{ route('transactions.index') }}">
                        <i class="bi bi-clock-history me-1"></i> Riwayat Transaksi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('explorer.*') ? 'active' : '' }}" href="{{ route('explorer.index') }}">
                        <i class="bi bi-boxes me-1"></i> Blockchain Explorer
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('verify.*') ? 'active' : '' }}" href="{{ route('verify.index') }}">
                        <i class="bi bi-patch-check me-1"></i> Verifikasi Transaksi
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="py-4">
    <div class="container">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </div>
</main>

<footer class="py-3 border-top bg-white mt-4">
    <div class="container d-flex flex-wrap justify-content-between align-items-center text-muted small">
        <span><strong>ExpenseProof</strong> — Sistem Integritas Keuangan Hibrid Off-Chain (MySQL) &amp; On-Chain (Ethereum/Hardhat)</span>
        <span>Demonstrasi Akademik • SHA-256 + Solidity</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
