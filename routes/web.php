<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\LaporanProfitController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanTahunanExportController;




Route::get('/', function () {
    return view('welcome');
});

Route::get('/laporan-profit', [LaporanProfitController::class, 'index'])->name('laporan.profit');

Route::get('/laporan/export/tahunan/excel', [LaporanTahunanExportController::class, 'exportExcel'])
    ->name('laporan.export.tahunan.excel');

Route::get('/laporan/export/tahunan/pdf', [LaporanTahunanExportController::class, 'exportPDF'])
    ->name('laporan.export.tahunan.pdf');

Route::get('/laporan/export/excel', [LaporanExportController::class, 'exportExcel'])->name('laporan.export.excel');
Route::get('/laporan/export/pdf', [LaporanExportController::class, 'exportPDF'])->name('laporan.export.pdf');

Route::get('/export/pengeluaran/excel', [\App\Http\Controllers\ExportController::class, 'pengeluaranExcel'])->name('export.pengeluaran.excel');
Route::get('/export/pengeluaran/pdf', [\App\Http\Controllers\ExportController::class, 'pengeluaranPdf'])->name('export.pengeluaran.pdf');

Route::middleware(['auth'])->group(function () {
    Route::get('/my-service', [UserServiceController::class, 'index'])->name('user.service');
});

Route::get('/download-template', function() {
    return Excel::download(new TemplateExport, 'template.xlsx');
})->name('download-template');
