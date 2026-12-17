@props(['days'])

<section class="panel spaced">
    <h2>Grafik pendapatan 7 hari terakhir</h2>
    <div class="chart">
        @php($peak = max(1, $days->max()))
        @foreach($days as $day => $amount)
            <div class="bar-column">
                <span class="bar" style="--size: {{ max(0, (int) ($amount / $peak * 100)) }}%" aria-hidden="true"></span>
                <time datetime="{{ $day }}">{{ substr($day, 8) }}</time>
                <small><x-idr :amount="$amount" /></small>
            </div>
        @endforeach
    </div>
</section>
