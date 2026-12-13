@props(['booking'])
@php
    $items = $booking->items->sortBy('slot.start_at');
    $first = $items->first()->slot;
    $last = $items->last()->slot;
@endphp
<dl class="details">
    <div><dt>Lapangan</dt><dd>{{ $first->court->name }}</dd></div>
    <div><dt>Jadwal</dt><dd>{{ $first->start_at->tz('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMM YYYY') }} · {{ $first->start_at->tz('Asia/Jakarta')->format('H:i') }}–{{ $last->end_at->tz('Asia/Jakarta')->format('H:i') }} WIB</dd></div>
    <div><dt>Durasi</dt><dd>{{ $items->count() }} jam</dd></div>
</dl>