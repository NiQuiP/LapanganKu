<x-layouts.dashboard settings title="Privasi dan Data" subtitle="Atur preferensi privasi serta penggunaan data pribadi.">
    <form method="post" action="{{ route('profile.privacy.save') }}" class="settings-form">
        @csrf
        @method('PATCH')

        @foreach($options as $key => $label)
            <label class="panel preference-row">
                <span><strong>{{ $label }}</strong><small class="muted">Atur sesuai preferensi akun</small></span>
                <input type="hidden" name="{{ $key }}" value="0">
                <input class="preference-switch" type="checkbox" role="switch" name="{{ $key }}" value="1" @checked(old($key, $preferences[$key] ?? false))>
            </label>
        @endforeach

        <button class="button wide settings-submit">Simpan Preferensi</button>
    </form>
    <p class="spaced"><a class="text-link" href="{{ route('profile.help') }}">Pusat Bantuan</a></p>
</x-layouts.dashboard>