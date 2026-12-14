@php
    $groups = [
        [
            'headingId' => 'member-companies-heading',
            'heading' => 'Công ty thành viên',
            'items' => $memberCompanies,
            'illustrative' => $memberCompaniesAreIllustrative,
        ],
        [
            'headingId' => 'members-heading',
            'heading' => $copy['members_heading']['value'],
            'items' => $partners,
            'illustrative' => $partnersAreIllustrative,
        ],
    ];
@endphp
<section id="cong-ty-thanh-vien" class="member-strip">
    <div class="container member-strip__groups @if($memberCompanies && $partners) member-strip__groups--split @endif">
        @foreach($groups as $group)
            @continue($group['items'] === [])
            <section class="member-strip__group" aria-labelledby="{{ $group['headingId'] }}">
                <header class="member-strip__heading">
                    <h2 class="home-section-ribbon" id="{{ $group['headingId'] }}">{{ $group['heading'] }}</h2>
                    @if($group['illustrative'])<p class="home-badge">Bố cục minh họa</p>@endif
                </header>
                <ul class="member-strip__list">
                    @foreach($group['items'] as $member)
                        <li @class(['home-linked-card' => !empty($member['url'])])>
                            <div class="member-strip__logo home-media">
                                @if(!empty($member['logo']))
                                    <img src="{{ asset($member['logo']) }}" alt="Logo {{ $member['name'] }}" loading="lazy" decoding="async">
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
            </section>
        @endforeach
    </div>
</section>
