@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Halo Agen {{ Auth::user()->name }}</h2>
    <p>Halaman Aktivasi Produk dan Layanan</p>

    @if ($activation)
        <div class="card mt-4">
            <div class="card-body">
                <h5><strong>{{ $activation->package_name }}</strong></h5>
                <p>{{ $activation->domain }}</p>
                <p><strong>Harga:</strong> Rp {{ number_format($activation->price, 0, ',', '.') }}</p>
                <p><strong>Total Bayar:</strong> Rp {{ number_format($activation->price, 0, ',', '.') }}</p>
                <p><strong>Durasi:</strong> 1 Bulan</p>
                <p><strong>Berakhir:</strong> {{ $activation->end_date->format('Y-m-d') }}</p>
                <p><span class="badge bg-success">Aktif</span></p>

                @if ($activation->transfer_proof_url)
                    <a href="{{ $activation->transfer_proof_url }}" target="_blank" class="btn btn-primary">
                        <i class="fa fa-file-image"></i> Bukti Transfer
                    </a>
                @endif
            </div>
        </div>
    @else
        <p>Tidak ada layanan aktif.</p>
    @endif
</div>
@endsection
