<x-layouts.dashboard title="Moderasi venue" subtitle="Tinjau pengajuan dan status venue.">
    <nav class="chips" aria-label="Status venue">
        @foreach(['' => 'Semua', 'PENDING' => 'Pengajuan baru', 'APPROVED' => 'Aktif', 'SUSPENDED' => 'Ditangguhkan'] as $status => $label)
            <a @class(['pill','positive' => (request('status') ?? '') === $status]) href="{{ route('admin.venues', array_filter(['status' => $status])) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <section class="panel"><h2>Data terbaru</h2>
        @forelse($items as $venue)<div class="data-row"><span><strong>{{ $venue->name }}</strong><small>{{ $venue->owner->name }} · {{ $venue->address }}</small></span><x-status :value="$venue->status" />
            <form class="inline-form" method="post" action="{{ route('admin.venues.update', $venue) }}">
                @csrf @method('PATCH')
                <button class="button" name="status" value="APPROVED" @disabled($venue->status === 'APPROVED')>Setujui</button>
                <button class="button secondary" name="status" value="SUSPENDED" @disabled($venue->status === 'SUSPENDED')>Tangguhkan</button>
            </form></div>
        @empty<p>Tidak ada venue dengan status ini.</p>@endforelse
    </section><div class="pager">{{ $items->links() }}</div>
</x-layouts.dashboard>