@extends('layouts.dashboard')

@section('title', 'Dashboard Admin — RuangJuara')
@section('page_title', 'Dashboard Administrator')
@section('page_subtitle', 'Pusat kendali verifikasi kegiatan, laporan pengunjung, dan performa platform RuangJuara')

@section('sidebar')
    @include('admin.partials.sidebar')
@endsection

@section('content')
    <!-- Statistik Ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="small text-muted mb-1">Antrean Verifikasi Awal</div>
                <div class="h3 fw-bold text-info mb-0">{{ $stats['pending_verification'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="small text-muted mb-1">Antrean ACC Final</div>
                <div class="h3 fw-bold text-rj-secondary mb-0">{{ $stats['waiting_final_approval'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="small text-muted mb-1">Kegiatan Tayang</div>
                <div class="h3 fw-bold text-success mb-0">{{ $stats['published'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="small text-muted mb-1">Laporan Pending</div>
                <div class="h3 fw-bold text-danger mb-0">{{ $stats['pending_reports'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="small text-muted mb-1">Total Penyelenggara</div>
                <div class="h4 fw-bold text-rj-primary mb-0">{{ $stats['total_organizers'] }} Instansi</div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="small text-muted mb-1">Total Peserta Terdaftar</div>
                <div class="h4 fw-bold text-rj-primary mb-0">{{ $stats['total_visitors'] }} Akun</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                <div class="small text-muted mb-1">Pendapatan Publikasi (Settlement)</div>
                <div class="h4 fw-bold text-success mb-0">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Antrean Prioritas Verifikasi -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold text-rj-primary mb-0">Antrean Prioritas Verifikasi & ACC Final</h2>
                    <a href="{{ route('admin.events.index') }}" class="small text-rj-secondary text-decoration-none fw-semibold">Semua Kegiatan</a>
                </div>

                @if($priorityEvents->isEmpty())
                    <div class="text-center py-5 text-muted small">
                        <i class="bi bi-check2-circle display-5 text-success d-block mb-2"></i>
                        Tidak ada antrean pengajuan yang menunggu tindakan Admin saat ini.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Kegiatan & Penyelenggara</th>
                                    <th>Status</th>
                                    <th class="text-end">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($priorityEvents as $event)
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark">{{ Str::limit($event->title, 42) }}</div>
                                            <div class="text-muted" style="font-size: 0.78rem;">{{ $event->organizer->organization_name }} • {{ $event->eventType->name }}</div>
                                        </td>
                                        <td>@include('organizer.partials.status-badge', ['status' => $event->publication_status])</td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.events.show', $event) }}" class="btn btn-rj-primary btn-sm rounded-pill px-3">Tinjau</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <!-- Log Aktivitas Moderasi -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h2 class="h6 fw-bold text-rj-primary mb-3">Log Aktivitas Status Terbaru</h2>
                <div class="d-flex flex-column gap-3">
                    @forelse($recentLogs as $log)
                        <div class="p-3 rounded-3 bg-light border small">
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold text-rj-primary">{{ Str::limit($log->event->title ?? '-', 32) }}</span>
                                <span class="text-muted" style="font-size: 0.72rem;">{{ $log->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="mt-1">
                                Status: <span class="badge bg-secondary">{{ $log->new_status }}</span>
                            </div>
                            <div class="text-muted mt-1" style="font-size: 0.78rem;">{{ Str::limit($log->note, 70) }}</div>
                        </div>
                    @empty
                        <div class="text-center text-muted small py-4">Belum ada aktivitas status. </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection