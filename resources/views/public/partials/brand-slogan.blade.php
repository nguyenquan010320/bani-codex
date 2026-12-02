<span class="brand-slogan" id="{{ $sloganId }}">
    @foreach($sloganLines ?? $siteBrand['slogan'] as $line)
        <span>{{ $line }}</span>
    @endforeach
</span>
