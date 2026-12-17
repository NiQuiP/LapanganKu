<x-layouts.dashboard title="Laporan pendapatan" subtitle="Ringkasan pembayaran yang sudah lunas.">
    <div class="metric-grid">
        <article class="panel metric metric-highlight"><h2>Total pendapatan</h2><strong><x-idr :amount="$total" /></strong></article>
        <article class="panel metric"><h2>Pendapatan 7 hari terakhir</h2><strong><x-idr :amount="$days->sum()" /></strong></article>
    </div>
    <x-revenue-chart :$days />
    <section class="panel spaced">
        <h2>Rincian harian</h2>
        @foreach($days->reverse() as $day => $amount)
            <div class="data-row">
                <time datetime="{{ $day }}">{{ \Carbon\CarbonImmutable::parse($day)->format('d/m/Y') }}</time>
                <strong><x-idr :amount="$amount" /></strong>
            </div>
        @endforeach
    </section>
</x-layouts.dashboard>
