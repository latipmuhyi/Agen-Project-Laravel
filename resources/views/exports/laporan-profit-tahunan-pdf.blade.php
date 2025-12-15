<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Profit Tahunan</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: center; }
        th { background: #f1f1f1; }
        h2 { text-align: center; }
        .summary { font-weight: bold; margin-top: 12px; }
    </style>
</head>
<body>
    <h2>Laporan Profit Tahunan - {{ $tahun }}<br>{{ $team->name }}</h2>

    <table>
        <thead>
            <tr>
                <th>Bulan</th>
                <th>Total Transaksi</th>
                <th>Total Profit (Rp)</th>
                <th>Total Omset (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $row)
                <tr>
                    <td>{{ $row['bulan'] }}</td>
                    <td>{{ $row['total_transaksi'] }}</td>
                    <td>{{ number_format($row['total_profit'], 0, ',', '.') }}</td>
                    <td>{{ number_format($row['total_omset'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="summary">Total Profit Tahun Ini: Rp {{ number_format($totalProfit, 0, ',', '.') }}</p>
</body>
</html>
