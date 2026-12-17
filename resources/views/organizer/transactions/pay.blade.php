@extends('layouts.dashboard')

@section('title', 'Pembayaran Biaya Publikasi — RuangJuara')
@section('page_title', 'Pembayaran Biaya Publikasi')
@section('page_subtitle', 'Selesaikan pembayaran agar kegiatan Anda masuk ke antrean ACC Final Admin')

@section('sidebar')
    @include('organizer.partials.sidebar')
@endsection

@section('topbar_actions')
    <a href="{{ route('organizer.events.show', $event) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-lg-5 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                <div>
                    <div class="small text-muted">Nomor Tagihan (Order ID)</div>
                    <div class="fw-bold text-rj-primary fs-5">{{ $transaction->order_id }}</div>
                </div>
                <span class="badge bg-warning text-dark rounded-pill px-3 py-2">Menunggu Pembayaran</span>
            </div>

            <div class="bg-light rounded-4 p-4 border mb-4">
                <div class="small text-muted mb-1">Rincian Publikasi Kegiatan</div>
                <h2 class="h6 fw-bold text-dark mb-3">{{ $event->title }}</h2>

                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Jenis Kegiatan</span>
                    <span class="fw-semibold">{{ $event->eventType->name }}</span>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Penyelenggara</span>
                    <span class="fw-semibold">{{ $event->organizer->organization_name }}</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-rj-primary">Total Pembayaran</span>
                    <span class="h4 fw-bold text-rj-primary mb-0">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</span>
                </div>
            </div>

            @if($snapError)
                <div class="alert alert-warning small rounded-3 mb-4">
                    <i class="bi bi-info-circle-fill me-1"></i> {{ $snapError }}
                </div>
            @endif

            <div class="d-grid gap-2">
                @if($snapToken)
                    <button type="button" id="pay-button" class="btn btn-rj-primary py-3 rounded-3 fw-bold">
                        <i class="bi bi-shield-check me-1"></i> Bayar Sekarang dengan Midtrans Snap
                    </button>
                @endif

                <a href="{{ route('organizer.transactions.check', $event) }}" class="btn btn-outline-primary w-100 py-2 rounded-3 fw-semibold">
                    <i class="bi bi-arrow-clockwise me-1"></i> Cek & Sinkronkan Status Pembayaran
                </a>

                @if(app()->environment('local'))
                    <form action="{{ route('organizer.transactions.simulate', $event) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-success w-100 py-2 rounded-3 fw-semibold">
                            <i class="bi bi-lightning-charge me-1"></i> Simulasi Pembayaran Lunas (Mode Localhost)
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@if($snapToken)
    @push('scripts')
        @php
            $snapUrl = config('services.midtrans.is_production')
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js';
        @endphp
        <script src="{{ $snapUrl }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
        <script>
            const payBtn = document.getElementById('pay-button');
            const jsonCheckUrl = "{{ route('organizer.transactions.check-json', $event) }}";
            const fallbackCheckUrl = "{{ route('organizer.transactions.check', $event) }}";
            let pollingTimer = null;

            function startPolling() {
                if (pollingTimer) return;

                payBtn.disabled = true;
                payBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memverifikasi pembayaran...';

                let attempts = 0;
                const maxAttempts = 10;

                pollingTimer = setInterval(function () {
                    attempts++;

                    fetch(jsonCheckUrl, {
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'settlement' && data.redirect) {
                            clearInterval(pollingTimer);
                            window.location.href = data.redirect;
                        } else if (attempts >= maxAttempts) {
                            clearInterval(pollingTimer);
                            window.location.href = fallbackCheckUrl;
                        }
                    })
                    .catch(() => {
                        if (attempts >= maxAttempts) {
                            clearInterval(pollingTimer);
                            window.location.href = fallbackCheckUrl;
                        }
                    });
                }, 2000);
            }

            payBtn.addEventListener('click', function () {
                window.snap.pay('{{ $snapToken }}', {
                    onSuccess: function () {
                        startPolling();
                    },
                    onPending: function () {
                        startPolling();
                    },
                    onError: function () {
                        alert('Pembayaran gagal atau dibatalkan. Silakan coba kembali.');
                    },
                    onClose: function () {
                        startPolling();
                    }
                });
            });
        </script>
    @endpush
@endif