@props(['step' => 1])
<div class="steps" role="progressbar" aria-label="Langkah booking" aria-valuemin="0" aria-valuemax="5" aria-valuenow="{{ $step }}">
    @foreach(range(1, 5) as $number)<span @class(['done' => $number <= $step])></span>@endforeach
</div>