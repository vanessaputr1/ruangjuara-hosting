<footer class="bg-rj-primary text-white pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-white border-opacity-25">
            <!-- Brand & Deskripsi (6 kolom di desktop) -->
            <div class="col-lg-6">
                <div class="d-flex align-items-center gap-2 fw-bold fs-4 text-white mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-white text-rj-primary" style="width: 36px; height: 36px;">
                        <i class="bi bi-trophy-fill fs-5"></i>
                    </span>
                    <span>Ruang<span class="text-white-50">Juara</span></span>
                </div>
                <p class="text-white text-opacity-75 small pe-lg-5 mb-0" style="max-width: 480px;">
                    Platform Hub Informasi Lomba, Program Beasiswa, dan Seminar Terintegrasi di Indonesia. Memudahkan pelajar, mahasiswa, dan masyarakat umum menemukan peluang pengembangan diri secara terpusat dan terverifikasi.
                </p>
            </div>

            <!-- Kategori (3 kolom di desktop, 6 di mobile) -->
            <div class="col-6 col-lg-3">
                <h6 class="fw-bold text-white mb-3">Kategori</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
                    <li><a href="{{ route('events.index', ['type' => 'lomba']) }}" class="text-white text-opacity-75 text-decoration-none">Info Lomba</a></li>
                    <li><a href="{{ route('events.index', ['type' => 'beasiswa']) }}" class="text-white text-opacity-75 text-decoration-none">Info Beasiswa</a></li>
                    <li><a href="{{ route('events.index', ['type' => 'seminar']) }}" class="text-white text-opacity-75 text-decoration-none">Info Seminar</a></li>
                </ul>
            </div>

            <!-- Bantuan & Kontak (3 kolom di desktop, 6 di mobile) -->
            <div class="col-6 col-lg-3">
                <h6 class="fw-bold text-white mb-3">Bantuan & Kontak</h6>
                <ul class="list-unstyled small text-white text-opacity-75 d-flex flex-column gap-2 mb-0">
                    <li><i class="bi bi-envelope me-2 text-white"></i> halo@ruangjuara.id</li>
                    <li><i class="bi bi-geo-alt me-2 text-white"></i> Yogyakarta, Indonesia</li>
                </ul>
            </div>
        </div>

        <div class="pt-4 d-flex flex-column flex-md-row justify-content-between align-items-center small text-white text-opacity-75">
            <p class="mb-2 mb-md-0">&copy; {{ date('Y') }} RuangJuara. Seluruh hak cipta dilindungi.</p>
        </div>
    </div>
</footer>