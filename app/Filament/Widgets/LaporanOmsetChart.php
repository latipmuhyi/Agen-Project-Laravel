<?php

namespace App\Filament\Widgets;

use App\Models\TransaksiAgen;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;

class LaporanOmsetChart extends ChartWidget
{
    protected static ?string $heading = 'Grafik Omzet BRILINK';
    protected static ?int $sort = 1;
    public ?string $filter = 'today';
    protected static string $color = 'primary';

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

        // Ambil semua nominal dari semua transaksi lalu filter manual
        $allData = Trend::model(TransaksiAgen::class)
            ->between($dateRange['start'], $dateRange['end'])
            ->{$dateRange['period']}()
            ->sum('nominal');

        // Filter hanya TRANSFER & TARIK_TUNAI
        $omset = collect($allData)->map(function ($item) {
            $tanggal = $item->date;
            $total = TransaksiAgen::whereDate('created_at', $tanggal)
                ->whereIn('kategori_transaksi', ['TRANSFER', 'TARIK_TUNAI'])
                ->sum('nominal');

            return (object)[
                'date' => $tanggal,
                'aggregate' => $total,
            ];
        });

        $labels = $omset->map(function ($item) use ($dateRange) {
            $date = Carbon::parse($item->date);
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
                    'label' => 'Omzet ' . $this->getFilters()[$activeFilter],
                    'fill' => true,
                    'data' => $omset->pluck('aggregate'),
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
