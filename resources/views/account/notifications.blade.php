<x-layouts.dashboard settings title="Notifikasi"><section class="panel spaced">
    @forelse($items as $notification)
        <div class="data-row"><span>{{ $notification->message }}<small>{{ $notification->created_at->tz('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</small></span>
        @unless($notification->read_at)<form method="post" action="{{ route('notifications.read', $notification) }}">@csrf @method('PATCH')<button class="button secondary">Tandai dibaca</button></form>@endunless</div>
    @empty <p class="muted">Belum ada notifikasi.</p>@endforelse
</section><div class="pager">{{ $items->links() }}</div></x-layouts.dashboard>