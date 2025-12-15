<x-filament::page>
    <style>
        /* ========== GLOBAL RESETS & BASE ========== */
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f8fafc;
            color: #0f172a;
                /* background: linear-gradient(to right, #f8fafc, #e0f2fe); */
        }
.filter-group {
    display: flex;
    flex-direction: column;
    min-width: 180px;
}
        /* ========== BUTTONS ========== */
        .btn {
            display: inline-block;
            padding: 13px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            color: white;
            text-decoration: none;
            transition: background 0.2s ease, transform 0.1s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn.back { background-color: #0f172a; }
        .btn.blue { background-color: #2563eb; }
        .btn.green { background-color: #059669; }

        /* ========== FILTER BAR ========== */
.filter-bar-horizontal {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    background: #f1f5f9;
    padding: 16px;
    border-radius: 12px;
    align-items: flex-end;
    margin-bottom: -15px;
}

.filter-bar-horizontal .filter-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 200px;
}

.filter-bar-horizontal .filter-group select,
.filter-bar-horizontal .filter-group input[type="date"] {
    padding: 8px 10px;
    font-size: 14px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background-color: white;
    width: 180px;
}

.filter-bar-horizontal .filter-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
    .nav-link-button {
        background: #ffffff;
        color: #0f172a;
        padding: 10px 14px;
        font-size: 14px;
        font-weight: 600;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        text-align: left;
        transition: background 0.2s ease, transform 0.1s ease;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
        display: flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
    }

    .nav-link-button:hover {
        background-color: #f1f5f9;
        transform: translateY(-1px);
    }

        /* ========== GLOBAL SUMMARY ========== */
        .global-summary {
            background: linear-gradient(to right, #ecfdf5, #f0fdf4);
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #bbf7d0;
            margin-bottom: -10px; /* <= Ini kunci utamanya */
        }


        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }

        .summary-item {
            background: white;
            padding: 10px;
            border-left: 5px solid #2563eb;
            border-radius: 10px;
            font-size: 14px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
.summary-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
}

.summary-item:active {
    transform: scale(0.98);
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.08);
}
        .summary-item .label {
            font-weight: 500;
            color: #475569;
            margin-bottom: 4px;
        }

        .summary-item .value {
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        /* ========== TOKO CARDS ========== */
        .dashboard-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .toko-card {
            flex: 1 1 340px;
            max-width: 370px;
            background: linear-gradient(to top right, #e0f2fe, #f8fafc);
            border-left: 6px solid #3b82f6;
            border-radius: 16px;
            padding: 21px;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
        }

        .toko-card:hover {
            transform: translateY(-4px);
        }

        .toko-title {
            font-size: 18px;
            font-weight: bold;
            color: #1e3a8a;
            margin-bottom: 16px;
        }

        .toko-list {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
            padding: 0;
            list-style: none;
        }

        .toko-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 9px 13px;
            background: white;
            border-radius: 10px;
            font-size: 14px;
            color: #334155;
            border-left: 5px solid transparent;
        }

        .toko-list li:hover {
            background: #f1f5f9;
            border-left-color: #3b82f6;
        }

        .toko-list li span {
            font-weight: 600;
            color: #64748b;
        }

        .toko-list li strong {
            font-weight: 700;
            color: #1e293b;
        }

        /* ========== MEDIA ========== */
        @media (max-width: 640px) {
            .filter-bar > div,
            .toko-card {
                max-width: 100%;
            }
        }
    </style>

    <div class="header">
        <h2 class="text-xl font-bold text-center">📊 Laporan Dasboard Semua Toko - {{ $this->tahun }}</h2>
    </div>

    {{-- Filter --}}
<div class="filter-bar-horizontal">
    <div class="filter-group">
        <label for="filterTanggal">📆 Filter Waktu</label>
        <select id="filterTanggal" wire:model.lazy="filterTanggal">
            <option value="harian">📅 Harian</option>
            <option value="bulanan">🗓️ Bulanan</option>
            <option value="tahunan">📆 Tahunan</option>
        </select>
    </div>
    <div class="filter-group">
        <label for="selectedDate">🗓️ Tanggal</label>
        <input id="selectedDate" type="date" wire:model.lazy="selectedDate">
    </div>
    <div class="filter-buttons">
        <a href="{{ url('admin/' . request()->segment(2) . '/transaksi-agens') }}" class="btn back"> ⬅ Kembali Ke Transaksi Agen</a>
        <a href="{{ url('admin/' . request()->segment(2) . '/laporan-profit-harian') }}" class="btn blue"> ⬅ Kembali Ke Profit Harian</a>
        <a href="{{ url('admin/' . request()->segment(2) . '/laporan-profit-tahunan') }}" class="btn blue"> ⬅ Kembali Ke Profit Tahunan</a>
    </div>
</div>


    {{-- Ringkasan Global --}}
    <div class="global-summary">
        <h3 class="text-green-700 font-bold mb-2">📊 Ringkasan Semua Toko</h3>
        <div class="summary-grid">
            <div class="summary-item"><div class="label">🧾 Total Modal</div><div class="value">Rp {{ number_format($this->totalGlobal['modal_total']) }}</div></div>
            <div class="summary-item"><div class="label">💵 Total Cash</div><div class="value">Rp {{ number_format($this->totalGlobal['modal_cash']) }}</div></div>
            <div class="summary-item"><div class="label">🏦 Total Saldo</div><div class="value">Rp {{ number_format($this->totalGlobal['modal_saldo_berubah']) }}</div></div>
            <div class="summary-item"><div class="label">📈 Total Omset</div><div class="value">Rp {{ number_format($this->totalGlobal['omset']) }}</div></div>
            <div class="summary-item"><div class="label">✅ Total Profit Bersih</div><div class="value text-emerald-700">Rp {{ number_format($this->totalGlobal['profit_bersih']) }}</div></div>
            <div class="summary-item"><div class="label">💹 Total Profit Kotor</div><div class="value text-green-600">Rp {{ number_format($this->totalGlobal['profit_kotor']) }}</div></div>
            <div class="summary-item"><div class="label">🧮 Total Transaksi</div><div class="value">{{ $this->totalGlobal['total_transaksi'] }}</div></div>
            <div class="summary-item"><div class="label">💸 Total Biaya Operasional</div><div class="value text-orange-600">Rp {{ number_format($this->totalGlobal['biaya_operasional']) }}</div></div>
            <div class="summary-item"><div class="label">📤 Total Pengeluaran</div><div class="value text-orange-600">Rp {{ number_format($this->totalGlobal['pengeluaran']) }}</div></div>
        </div>
    </div>

    {{-- Data Per Toko --}}
    <div class="dashboard-grid">
      @foreach($this->semuaToko as $toko)
            <div class="toko-card">
                <div class="toko-title">🏪 {{ strtoupper($toko['nama']) }}</div>
                <ul class="toko-list">
                    <li><span>🧾 Modal</span><strong>Rp {{ number_format($toko['modal_total']) }}</strong></li>
                    <li><span>💵 Cash</span><strong>Rp {{ number_format($toko['modal_cash']) }}</strong></li>
                    <li><span>🏦 Saldo</span><strong>Rp {{ number_format($toko['modal_saldo_berubah']) }}</strong></li>                    
                    <li><span>📈 Omset</span><strong>Rp {{ number_format($toko['omset']) }}</strong></li>
                    <li><span>💹 Profit Kotor</span><strong>Rp {{ number_format($toko['profit_kotor']) }}</strong></li>
                    <li><span>💸 Biaya Operasional</span><strong>Rp {{ number_format($toko['biaya_operasional']) }}</strong></li>
                    <li><span>📤 Pengeluaran</span><strong>Rp {{ number_format($toko['pengeluaran']) }}</strong></li>
                    <li><span>✅ Profit Bersih</span><strong>Rp {{ number_format($toko['profit_bersih']) }}</strong></li>
                    <li><span>🧮 Transaksi</span><strong>{{ $toko['total_transaksi'] }}</strong></li>
                </ul>
            </div>
        @endforeach
    </div>
</x-filament::page>
