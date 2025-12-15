<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Profit Harian</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background-color: #f1f1f1; }
    </style>
</head>
<body>
    <h2>Laporan Profit Harian - {{ \Carbon\Carbon::createFromDate($tahun, $bulan)->translatedFormat('F Y') }}</h2>
    <p><strong>Toko:</strong> {{ $team->name }}</p>
    <p><strong>Total Profit:</strong> Rp {{ number_format($totalProfit, 0, ',', '.') }}</p>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Omset</th>
                <th>Profit</th>
                <th>Potongan Bank</th>
                <th>Total Transaksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $item)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($item['tanggal'])->format('d M Y') }}</td>
                    <td>Rp {{ number_format($item['omset'], 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item['profit'], 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item['potongan_bank'], 0, ',', '.') }}</td>
                    <td>{{ $item['total_transaksi'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
