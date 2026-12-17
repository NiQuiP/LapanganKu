<x-layouts.dashboard :title="$title" subtitle="Pantau aktivitas booking dan pendapatan.">
    <div class="metric-grid">@foreach($metrics as $name => $value)<article @class(['panel metric', 'metric-highlight' => $name === 'Pendapatan' || ($name === 'Transaksi' && auth()->user()->role === 'ADMIN')])><h2>{{ $name }}</h2><strong>{{ $value }}</strong></article>@endforeach</div>
    <x-revenue-chart :$days />
</x-layouts.dashboard>
