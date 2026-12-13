<x-layouts.dashboard :title="$title" subtitle="Pantau aktivitas booking dan pendapatan.">
    <div class="metric-grid">@foreach($metrics as $name => $value)<article @class(['panel metric', 'metric-highlight' => $name === 'Pendapatan' || ($name === 'Transaksi' && auth()->user()->role === 'ADMIN')])><h2>{{ $name }}</h2><strong>{{ $value }}</strong></article>@endforeach</div>
    <section class="panel spaced"><h2>Pendapatan 7 hari terakhir</h2>
        <div class="chart">
            @php($peak = max(1, $days->max()))
            @foreach($days as $day => $amount)
                <div class="bar-column"><span class="bar" style="--size: {{ max(0, (int) ($amount / $peak * 100)) }}%" aria-hidden="true"></span><time datetime="{{ $day }}">{{ substr($day, 8) }}</time><small><x-idr :amount="$amount" /></small></div>
            @endforeach
        </div>
    </section>
</x-layouts.dashboard>