<x-layouts.site title="Favorit"><h1>Lapangan favorit</h1><div class="card-grid spaced">
    @forelse($items as $favorite)<x-court-card :court="$favorite->court" />@empty <p class="panel">Belum ada lapangan favorit.</p>@endforelse
</div><div class="pager">{{ $items->links() }}</div></x-layouts.site>