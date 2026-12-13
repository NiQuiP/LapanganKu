<x-layouts.dashboard title="Daftar venue" subtitle="Kelola semua venue dan lapangan yang kamu miliki.">
    <div class="toolbar"><a class="button" href="{{ route('owner.venues.new') }}">Tambah venue</a></div>
    @forelse($items as $venue)
        <section class="panel stack spaced">
            <div class="toolbar"><div><h2>{{ $venue->name }}</h2><p class="muted">{{ $venue->address }}</p></div><x-status :value="$venue->status" /><a class="text-link" href="{{ route('owner.venues.edit', $venue) }}">Edit venue</a></div>
            @foreach($venue->courts as $court)
                <details><summary>{{ $court->name }} · <x-idr :amount="$court->price_per_hour" />/jam</summary>
                    <x-court-form :court="$court" :venue="$venue" :sports="$sports" />
                </details>
            @endforeach
            <details><summary>Tambah lapangan</summary><x-court-form :court="null" :venue="$venue" :sports="$sports" /></details>
        </section>
    @empty<p class="panel">Belum ada venue. Buat venue untuk mengajukan moderasi.</p>@endforelse
    <div class="pager">{{ $items->links() }}</div>
</x-layouts.dashboard>