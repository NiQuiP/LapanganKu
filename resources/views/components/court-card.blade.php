@props(['court', 'photoFirst' => false])
<article @class(['panel court-card', 'photo-first' => $photoFirst])>
    @if($court->images->first())
        <a class="court-photo" href="{{ route('courts.show', $court) }}" aria-label="Lihat {{ $court->name }}">
            <img src="{{ $court->images->first()->image_url }}" alt="Lapangan {{ $court->sport->name }} di {{ $court->name }}" width="374" height="120">
            @if($photoFirst)<span>{{ $court->sport->name }}</span>@endif
        </a>
    @endif
    <div class="court-caption"><h3><a href="{{ route('courts.show', $court) }}">{{ $court->name }}</a></h3><p class="muted">{{ $court->venue->address }} · mulai <x-idr :amount="$court->price_per_hour" />/jam</p></div>
    <a class="text-link court-link" href="{{ route('courts.show', $court) }}">Lihat selengkapnya <span aria-hidden="true">›</span></a>
</article>