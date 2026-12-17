<x-layouts.dashboard title="Dashboard Mitra" subtitle="Pantau booking dan lapangan aktif.">
    <div class="metric-grid">
        @foreach($metrics as $name => $value)
            <article class="panel metric"><h2>{{ $name }}</h2><strong>{{ $value }}</strong></article>
        @endforeach
    </div>
    <section class="panel spaced">
        <h2>Kelola venue</h2>
        <nav aria-label="Akses cepat Mitra">
            <a class="data-row" href="{{ route('owner.venues') }}">Daftar venue</a>
            <a class="data-row" href="{{ route('owner.slots') }}">Jadwal &amp; slot</a>
            <a class="data-row" href="{{ route('owner.reservations') }}">Reservasi</a>
            <a class="data-row" href="{{ route('owner.revenue') }}">Laporan pendapatan</a>
        </nav>
    </section>
</x-layouts.dashboard>
