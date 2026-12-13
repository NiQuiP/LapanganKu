<x-layouts.dashboard title="Audit log" subtitle="Riwayat perubahan administratif."><section class="panel spaced">
    @forelse($items as $event)<div class="data-row"><span><strong>{{ $event->action }}</strong><small>{{ $event->subject_id }}</small></span><time>{{ $event->created_at->tz('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time></div>
    @empty<p>Belum ada aktivitas administratif.</p>@endforelse
</section><div class="pager">{{ $items->links() }}</div></x-layouts.dashboard>