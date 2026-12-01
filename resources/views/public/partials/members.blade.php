<section id="cong-ty-thanh-vien" @class(['member-strip', 'member-strip--preview' => $footerPreview]) aria-labelledby="members-heading">
    <div class="container">
        <div class="member-strip__heading">
            <h2 id="members-heading">Công ty thành viên</h2>
            @if($membersAreIllustrative)<p class="home-badge">Bố cục minh họa</p>@endif
        </div>
        <ul class="member-strip__list">
            @foreach($members as $member)
                <li>
                    <div class="member-strip__logo">
                        @if(!empty($member['logo']))
                            <img src="{{ asset($member['logo']) }}" alt="Logo {{ $member['name'] }}" loading="lazy" decoding="async">
                        @elseif($footerPreview && $membersAreIllustrative && isset($member['initial']))
                            <span class="member-strip__initial" aria-hidden="true">{{ $member['initial'] }}</span>
                        @else
                            <span>Logo chờ cung cấp</span>
                        @endif
                    </div>
                    @if(!empty($member['url']))
                        <a href="{{ $member['url'] }}">{{ $member['name'] }}</a>
                    @else
                        <span>{{ $member['name'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
