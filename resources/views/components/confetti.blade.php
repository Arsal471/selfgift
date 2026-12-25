{{-- A short burst when a gift opens. Hidden for people who ask for less motion. --}}
<div class="confetti" aria-hidden="true">
    @for ($i = 0; $i < 18; $i++)
        <i style="--angle: {{ $i * 20 + ($i % 3) * 7 }}deg; --distance: {{ 90 + ($i * 37) % 80 }}px; --delay: {{ ($i % 4) * 25 }}ms"></i>
    @endfor
</div>
