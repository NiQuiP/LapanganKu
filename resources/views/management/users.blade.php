<x-layouts.dashboard title="Kelola pengguna" subtitle="Ubah peran dan status akun."><section class="panel spaced">
    @forelse($items as $user)<div class="data-row">
        <span><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span>
        @if($user->role !== 'ADMIN')
            <form class="inline-form" method="post" action="{{ route('admin.users.update', $user) }}">@csrf @method('PATCH')
                <label>Peran <select name="role">@foreach(['CUSTOMER' => 'CUSTOMER', 'OWNER' => 'Mitra'] as $role => $label)<option value="{{ $role }}" @selected($user->role === $role)>{{ $label }}</option>@endforeach</select></label>
                <label>Status <select name="is_active"><option value="1">Aktif</option><option value="0" @selected(!$user->is_active)>Nonaktif</option></select></label>
                <button class="button">Simpan</button>
            </form>
        @else<span class="pill">ADMIN</span>@endif
    </div>@empty<p>Belum ada pengguna.</p>@endforelse
</section><div class="pager">{{ $items->links() }}</div></x-layouts.dashboard>