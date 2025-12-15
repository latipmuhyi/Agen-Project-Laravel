<?php

namespace App\Filament\Widgets;

use App\Models\TransaksiAgen;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;


class LaporanProfitChart extends ChartWidget
{
     protected static ?string $heading = 'Grafik Profit BRILINK';
    protected static ?int $sort = 1;
    public ?string $filter = 'today';
    protected static string $color = 'success';

   protected function getData(): array
    {
        $activeFilter = $this->filter;

        $dateRange = match ($activeFilter) {
            'today' => [
                'start' => now()->startOfDay(),
                'end' => now()->endOfDay(),
                'period' => 'perHour',
            ],
            'week' => [
                'start' => now()->startOfWeek(),
                'end' => now()->endOfWeek(),
                'period' => 'perDay',
            ],
            'month' => [
                'start' => now()->startOfMonth(),
                'end' => now()->endOfMonth(),
                'period' => 'perDay',
            ],
            'year' => [
                'start' => now()->startOfYear(),
                'end' => now()->endOfYear(),
                'period' => 'perMonth',
            ],
        };

        // Ambil data admin_dalam dan admin_luar
        $trendQuery = Trend::model(TransaksiAgen::class)
            ->between($dateRange['start'], $dateRange['end']);

        $adminDalam = $trendQuery->{$dateRange['period']}()->sum('admin_dalam');
        $adminLuar = $trendQuery->{$dateRange['period']}()->sum('admin_luar');

        // Hitung total profit
        $profit = collect($adminDalam)->map(function ($value, $index) use ($adminLuar) {
    return [
        'date' => $value->date,
        'aggregate' => $value->aggregate + ($adminLuar[$index]->aggregate ?? 0),
    ];
});


        $labels = $profit->map(function ($item) use ($dateRange) {
    $date = Carbon::parse($item['date']);
    return match ($dateRange['period']) {
        'perHour' => $date->format('H:i'),
        'perDay' => $date->format('d M'),
        'perMonth' => $date->format('M Y'),
        default => $date->toDateString(),
    };
});

return [
    'datasets' => [
        [
            'label' => 'Profit ' . $this->getFilters()[$activeFilter],
            'fill' => true,
            'data' => $profit->pluck('aggregate'),
        ],
    ],
    'labels' => $labels,
];

    }

    protected function getFilters(): ?array
    {
        return [
            'today' => 'Hari Ini',
            'week' => 'Minggu Ini',
            'month' => 'Bulan Ini',
            'year' => 'Tahun Ini',
        ];
    }


    protected function getType(): string
    {
        return 'line';
    }
}
