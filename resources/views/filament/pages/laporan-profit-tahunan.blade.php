<x-filament::page>
    <style>

        :root {
            --primary: #2563eb;
            --secondary: #10b981;
            --danger: #ef4444;
            --dark: #0f172a;
            --light: #f1f5f9;
            --card-bg: #ffffff;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
        }

        .header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 20px 32px;
            border-radius: 16px;
            text-align: center;
            margin-bottom: -20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
        }.toolbar {
    background: var(--light);
    padding: 24px;
    border-radius: 16px;
    margin-bottom: -30px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
    overflow-x: auto;
    
}
.toolbar-group {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    align-items: flex-end;
}
.btn {
    padding: 10px 18px;
    font-weight: 600;
    font-size: 14px;
    border-radius: 12px;
    color: white;
    text-decoration: none;
    transition: 0.2s ease-in-out;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    border: none;}

    .btn:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
}

.toolbar-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
}
.toolbar-field {
    display: flex;
    flex-direction: column;
    min-width: 200px;
}
.toolbar-item {
    display: flex;
    flex-direction: column;
}

.toolbar label {
    font-weight: 600;
    font-size: 14px;
    color: var(--dark);
    margin-bottom: 6px;
}

.toolbar select {
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 14px;
    border: 1px solid #cbd5e1;
    background-color: white;
    width: 200px;
}

.toolbar select:focus {
    outline: none;
    border-color: var(--primary);
}

.toolbar-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: flex-end;
}
.summary-item:active {
    transform: scale(0.98);
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.06);
}

        .btn.excel { background-color: #059669; }
        .btn.pdf { background-color: #059669; }
        .btn.back { background-color: var(--dark); }
        .btn.light-blue { background-color: var(--primary); }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: -10px;
        }

.summary-item {
    background: var(--card-bg);
    padding: 20px;
    border-left: 6px solid var(--primary);
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
    cursor: pointer;
    transform: scale(1);
}

.summary-item:hover {
    transform: translateY(-4px) scale(1.02);
    background-color: #f0f9ff;
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
}

        .summary-item .label {
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
        }

        .summary-item .value {
            font-weight: 800;
            font-size: 18px;
            color: var(--dark);
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .monthly-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease-in-out;
        }

        .monthly-card:hover {
            transform: translateY(-4px);
        }

        .monthly-title {
            font-weight: 700;
            font-size: 16px;
            color: var(--primary);
            margin-bottom: 12px;
        }

        .monthly-card ul {
            padding-left: 0;
            list-style: none;
            font-size: 14px;
            color: #374151;
        }

        .monthly-card ul li {
            margin-bottom: 6px;
        }

        .chart-container {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-top: 0px;
        }

        .chart-container .summary {
            font-weight: bold;
            font-size: 16px;
            color: var(--primary);
            margin-bottom: 16px;
        }

        canvas {
            max-height: 400px;
            width: 100% !important;
        }
    </style>


    <div class="header">
        <h2 class="text-xl font-bold text-center">📊 Laporan Profit Tahunan - {{ $this->tahun }}</h2>
    </div>

<form method="GET" class="toolbar">
     <div class="toolbar-row">
         <!-- Kiri: Filter -->
         <div class="toolbar-group">
        <div class="toolbar-field">
            <label for="team_id">Pilih Toko</label>
            <select name="team_id" id="team_id" onchange="this.form.submit()">
                @foreach ($this->availableTeams as $team)
                    <option value="{{ $team->id }}" {{ $team->id == $this->selectedTeamId ? 'selected' : '' }}>
                        {{ $team->name }}
                    </option>
                @endforeach
            </select>
        </div>
        
        <div class="toolbar-field">
            <label for="tahun">Pilih Tahun</label>
            <select name="tahun" id="tahun" onchange="this.form.submit()">
                @for ($y = now()->year; $y >= 2020; $y--)
                    <option value="{{ $y }}" {{ $y == $this->tahun ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>
        </div>
        
        <!-- Kanan: Tombol -->
        <div class="toolbar-buttons">
<a href="{{ route('laporan.export.tahunan.excel', ['tahun' => $this->tahun, 'team_id' => $this->selectedTeamId]) }}" class="btn excel"> 📥 Export Excel</a>
<a href="{{ route('laporan.export.tahunan.pdf', ['tahun' => $this->tahun, 'team_id' => $this->selectedTeamId]) }}" class="btn pdf">  📄 Export PDF</a>
<a href="{{ url('admin/' . request()->segment(2) . '/dashboard-overview') }}" class="btn light-blue"> ⬅ Kembali Ke Dashboard Semua Toko</a>
<a href="{{ url('admin/' . request()->segment(2) . '/transaksi-agens') }}" class="btn back"> ⬅ Kembali ke Transaksi Agen</a>
<a href="{{ url('admin/' . request()->segment(2) . '/laporan-profit-harian') }}" class="btn light-blue"> ⬅ Kembali ke Profit Harian</a>
            </div>
            </div>
</form>

      <div class="summary-grid">
        <div class="summary-item"><div class="label">📈 Total Omset</div><div class="value">Rp {{ number_format($this->totalSummary['omset'], 0, ',', '.') }}</div></div>
        <div class="summary-item"><div class="label">💹 Total Profit Kotor</div><div class="value">Rp {{ number_format($this->totalSummary['profit_kotor'], 0, ',', '.') }}</div></div>
        <div class="summary-item"><div class="label">✅ Total Profit Bersih</div><div class="value">Rp {{ number_format($this->totalSummary['profit_bersih'], 0, ',', '.') }}</div></div>
        <div class="summary-item"><div class="label">📤 Pengeluaran</div><div class="value">Rp {{ number_format($this->totalSummary['pengeluaran'], 0, ',', '.') }}</div></div>
        <div class="summary-item"><div class="label">🧮 Total Transaksi</div><div class="value">{{ $this->totalSummary['transaksi'] }}</div></div>
        <div class="summary-item"><div class="label">💸 Biaya Operasional</div><div class="value">Rp {{ number_format($this->totalSummary['biaya_operasional'], 0, ',', '.') }}</div></div>
    </div>

    <div class="cards">
            @foreach ($this->dataTahunan as $item)
        <div class="monthly-card">
            <div class="monthly-title">📅 {{ $item['bulan'] }}</div>
             <ul class="text-sm">
                {{-- <li>💰 Modal Cash: Rp {{ number_format($item['modal_cash'], 0, ',', '.') }}</li> --}}
                {{-- <li>🏦 Modal Saldo Bank: Rp {{ number_format($item['modal_saldo_berubah'], 0, ',', '.') }}</li> --}}
                <li>📈 Omset: Rp {{ number_format($item['omset'], 0, ',', '.') }}</li>
                <li>💹 Profit Kotor: Rp {{ number_format($item['profit_kotor'], 0, ',', '.') }}</li>
                <li>✅ Profit Bersih: Rp {{ number_format($item['profit_bersih'], 0, ',', '.') }}</li>
                <li>💸 Biaya Operasional: Rp {{ number_format($item['biaya_operasional'], 0, ',', '.') }}</li>
                <li>📤 Pengeluaran: Rp {{ number_format($item['pengeluaran'], 0, ',', '.') }}</li>
                <li>🧮 Jumlah Transaksi: {{ $item['total_transaksi'] }}</li>
            </ul>
        </div>
    @endforeach
    </div>

    <div class="chart-container">
<div class="summary">
    Total Profit Bersih Tahun Ini: Rp {{ number_format($this->totalSummary['profit_bersih'], 0, ',', '.') }}
    <canvas id="chartTahunan"></canvas>
</div>

    

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('chartTahunan').getContext('2d');

            const labels = @json(collect($this->dataTahunan)->pluck('bulan'));
const profitBersihData = @json(collect($this->dataTahunan)->pluck('profit_bersih'));
const profitKotorData = @json(collect($this->dataTahunan)->pluck('profit_kotor'));
const omsetData = @json(collect($this->dataTahunan)->pluck('omset'));
const potonganBankData = @json(collect($this->dataTahunan)->pluck('potongan_bank'));


            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Profit Bersih',
                            data: profitBersihData,
                            backgroundColor: '#3b82f6'
                        },
                        {
                            label: 'Profit Kotor',
                            data: profitKotorData,
                            backgroundColor: '#10b981'
                        },
                        {
                            label: 'Omset',
                            data: omsetData,
                            backgroundColor: '#5458A4'
                        },
                        {
                            label: 'Potongan bank',
                            data: potonganBankData,
                            backgroundColor: '#ED3237'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    plugins: {
                        title: { display: true, text: 'Grafik Profit Bersih, Profit Kotor, Potongan Bank & Omset Tahunan' },
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let value = context.raw || 0;
                                    return context.dataset.label + ': Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
</x-filament::page>
