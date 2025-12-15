<x-filament::page>
    <div>
        <style>
            body {
                font-family: 'Inter', sans-serif;
                font-size: 14px;
                background-color: #f9fafb;
                color: #1f2937;
                margin: 0;
                padding: 0;
                /* background: linear-gradient(to bottom, #f8fafc, #e0f2fe); */
            }

            .header {
                background-color: #2563eb;
                color: white;
                padding: 16px 24px;
                border-radius: 8px;
                margin-bottom: 10px;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
                text-align: center;
            }

            .main-layout {
                display: flex;
                flex-direction: column;
                gap: 24px;
            }

            @media (min-width: 1024px) {
                .main-layout {
                    flex-direction: row;
                }
            }

            .left-panel {
                flex: 1;
                display: flex;
                flex-wrap: wrap;
                gap: 12px;
                align-items: flex-end;
                margin-bottom: 10px;
            }

            .left-panel label {
                display: block;
                margin-bottom: 4px;
                font-weight: 600;
                color: #1e3a8a;
            }

            .left-panel select {
                padding: 10px;
                border-radius: 8px;
                border: 1px solid #D1D5DB;
                background-color: white;
                font-size: 14px;
                color: #374151;
                min-width: 120px;
            }

          .button-group {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    margin-top: 24px;
}

.button-group a {
    display: flex;
    align-items: center;
    gap: 8px;
    background-color: #2563eb;
    color: white;
    padding: 13px 19px;
    border-radius: 10px;
    font-weight: 600;
    text-decoration: none;
    font-size: 14px;
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.08);
    transition: all 0.2s ease;
    margin-bottom: 0px;
    color: white;
}

.button-group a:hover {
    /* background-color: #1e3a8a; */
    transform: translateY(-2px);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
}

.button-group a i {
    font-size: 16px;
}

            .summary-grid {
                display: flex;
                flex-wrap: wrap;
                gap: 16px;
                justify-content: flex-start;
                margin-bottom: 10px;
            }

            .summary-item {
                background: white;
                padding: 16px;
                border-radius: 12px;
                box-shadow: 0 4px 8px rgba(0,0,0,0.04);
                    transition: transform 0.2s ease, box-shadow 0.2s ease;
                flex: 1 1 200px;
                text-align: center;
            }
.summary-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08);
}

.summary-item:active {
    transform: scale(0.97);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.06);
}
            .summary-item .label {
                font-size: 14px;
                color: #6b7280;
                margin-bottom: 8px;
            }

            .summary-item .value {
                font-size: 18px;
                font-weight: bold;
                color: #111827;
            }

            .summary {
                font-weight: 600;
                color: #1e40af;
                margin-bottom: -10px;
            }

            .cards {
                display: flex;
                flex-wrap: wrap;
                gap: 16px;
                margin-top: 50px;
            }

            .card {
                background: white;
                border-left: 4px solid #3b82f6;
                border-radius: 12px;
                padding: 16px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
                width: 160px;
            }

            .card .tanggal {
                font-weight: 700;
                font-size: 16px;
                color: #1e293b;
                margin-bottom: 6px;
            }

            .card .transaksi,
            .card .profit,
            .card .omset {
                font-size: 13px;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                font-size: 12px;
                margin-top: 24px;
            }

            th, td {
                padding: 8px;
                border: 1px solid #e2e8f0;
                text-align: center;
            }

            th {
                background-color: #3b82f6;
                color: white;
            }

            tr:nth-child(even) {
                background-color: #f1f5f9;
            }

            .highlight-potongan { color: #b91c1c; }
            .highlight-bersih { color: #15803d; font-weight: bold; }
        </style>

        <div class="header">
            <h2>Laporan Profit Harian - {{ \Carbon\Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y') }}</h2>
        </div>

        <form method="GET">
            <div class="main-layout">
                <div class="left-panel">
                    <!-- FILTERS -->
                    <div>
                        <label for="team_id">Pilih Toko</label>
                        <select name="team_id" id="team_id" onchange="this.form.submit()">
                            @foreach ($this->availableTeams as $team)
                                <option value="{{ $team->id }}" @if($team->id == $this->selectedTeamId) selected @endif>
                                    {{ $team->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="bulan">Pilih Bulan</label>
                        <select name="bulan" id="bulan" onchange="this.form.submit()">
                            @for ($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ $bulan == $m ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="tahun">Pilih Tahun</label>
                        <select name="tahun" id="tahun" onchange="this.form.submit()">
                            @for ($y = now()->year; $y >= 2020; $y--)
                                <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>
                                    {{ $y }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="button-group">
                        <a href="{{ route('laporan.export.excel', ['bulan' => $this->bulan, 'tahun' => $this->tahun, 'team_id' => $this->selectedTeamId]) }}">📥 Export Excel</a>
                        <a href="{{ route('laporan.export.pdf', ['bulan' => $this->bulan, 'tahun' => $this->tahun, 'team_id' => $this->selectedTeamId]) }}">📄 Export PDF</a>
                        <a href="{{ url('admin/' . request()->segment(2) . '/dashboard-overview') }}"> ⬅ Kembali Ke Dashboard Semua Toko</a>
                        <a href="{{ url('admin/' . request()->segment(2) . '/transaksi-agens') }}"> ⬅ Kembali Ke Transaksi Agen</a>
                        <a href="{{ url('admin/' . request()->segment(2) . '/laporan-profit-tahunan') }}"> ⬅ Kembali Ke Profit Tahunan</a>                        
                    </div>
                </div>
            </div>
        </form>

        <div class="summary-grid">
            @foreach ([
                '💳 Total Modal' => $summary['modal_total'],
                '💵 Cash' => $summary['modal_cash'],
                '🏦 Saldo' => $summary['modal_saldo_berubah'],
                '📈 Omset' => $summary['omset'],
                '📊 Profit Kotor' => $summary['profit_kotor'],
                '💸 Biaya Operasional' => $summary['biaya_operasional'],
                '🧾 Pengeluaran' => $summary['pengeluaran'],
                '✅ Profit Bersih' => $summary['profit_bersih'],
                '🧮 Total Transaksi' => $summary['total_transaksi']
            ] as $label => $value)
                <div class="summary-item">
                    <div class="label">{{ $label }}</div>
                    <div class="value">Rp {{ number_format($value) }}</div>
                </div>
            @endforeach
        </div>

        <div class="summary">
            Total Profit Bersih Bulan Ini: Rp {{ number_format($this->totalProfitBersih, 0, ',', '.') }}
        </div>

        <table class="table-auto w-full text-sm text-left">
            <thead class="bg-gray-100 text-xs font-semibold text-gray-700 uppercase">
                <tr>
                    <th>Tanggal</th>
                    <th>Total Modal</th>
                    <th>Cash</th>
                    <th>Saldo</th>
                    <th>Omset</th>
                    <th>Profit Kotor</th>
                    <th>Biaya Operasional</th>
                    <th>Pengeluaran</th>
                    <th>Profit Bersih</th>
                    <th>Potongan Bank</th>
                    <th>Jumlah Transaksi</th>
                </tr>
            </thead>
               <tbody class="divide-y divide-gray-200">
                @foreach ($this->dataHarian as $item)
                    <tr>
                         <td class="px-4 py-2">{{ \Carbon\Carbon::parse($item['tanggal'])->format('d M Y') }}</td>
                                        <td class="px-4 py-2">
                    @if (!is_null($item['modal_total']))
                        Rp {{ number_format($item['modal_total'], 0, ',', '.') }}
                    @endif
                </td>
                <td class="px-4 py-2">
                    @if (!is_null($item['modal_cash']))
                        Rp {{ number_format($item['modal_cash'], 0, ',', '.') }}
                    @endif
                </td>
                <td class="px-4 py-2">
                    @if (!is_null($item['modal_saldo_berubah']))
                        Rp {{ number_format($item['modal_saldo_berubah'], 0, ',', '.') }}
                    @endif
                </td>
                        <td>Rp {{ number_format($item['omset'], 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($item['profit_kotor'], 0, ',', '.') }}</td>
                        <td style="color: #b45309;">Rp {{ number_format($item['biaya_operasional'], 0, ',', '.') }}</td>
                        <td style="color: #b45309;">Rp {{ number_format($item['pengeluaran'], 0, ',', '.') }}</td>
                        <td class="highlight-bersih">Rp {{ number_format($item['profit_bersih'], 0, ',', '.') }}</td>
                        <td class="highlight-potongan">Rp {{ number_format($item['potongan_bank'], 0, ',', '.') }}</td>
                        <td>{{ $item['total_transaksi'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <canvas id="chartHarian" style="margin-top: 50px; max-height: 330px;"></canvas>

        <div class="cards">
            @foreach ($this->dataHarian as $item)
                <div class="card">
                    <div class="tanggal">{{ \Carbon\Carbon::parse($item['tanggal'])->format('d') }}</div>
                    <div class="transaksi">Total Transaksi: {{ $item['total_transaksi'] }}</div>
                    <div class="profit">Profit Kotor: Rp {{ number_format($item['profit_kotor'], 0, ',', '.') }}</div>
                    <div class="profit">Profit Bersih: Rp {{ number_format($item['profit_bersih'], 0, ',', '.') }}</div>
                    <div class="omset">Omset: Rp {{ number_format($item['omset'], 0, ',', '.') }}</div>
                    <div style="font-size: 12px; color: #b45309;">
                        Biaya Operasional: Rp {{ number_format($item['biaya_operasional'], 0, ',', '.') }}
                    </div>
                </div>
            @endforeach
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const ctx = document.getElementById('chartHarian').getContext('2d');
                const labels = @json(collect($this->dataHarian)->pluck('tanggal')->map(fn($tgl) => \Carbon\Carbon::parse($tgl)->format('d M')));                
                const profitBersihData = @json(collect($this->dataHarian)->pluck('profit_bersih'));
                const profitKotorData = @json(collect($this->dataHarian)->pluck('profit_kotor'));
                const omsetData = @json(collect($this->dataHarian)->pluck('omset'));
                const biayaOperasionalData = @json(collect($this->dataHarian)->pluck('biaya_operasional'));
                const potonganBankData = @json(collect($this->dataHarian)->pluck('potongan_bank'));

                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [                            
                            { label: 'Profit Bersih', data: profitBersihData, backgroundColor: '#3b82f6' },
                            { label: 'Profit Kotor', data: profitKotorData, backgroundColor: '#10b981' },
                            { label: 'Omset', data: omsetData, backgroundColor: '#5458A4' },
                            { label: 'Biaya Operasional', data: biayaOperasionalData, backgroundColor: '#f59e0b' },
                            { label: 'Potongan Bank', data: potonganBankData, backgroundColor: '#ED3237' }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Grafik Omset, Profit, Biaya Operasional & Potongan Bank Harian'
                            },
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
        grid: { color: '#e5e7eb' }, // garis horizontal abu-abu muda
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
    </div>
</x-filament::page>