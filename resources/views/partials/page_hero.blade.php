<div class="page-hero-mini{{ !empty($pageHeroLogo) ? ' page-hero-mini--brand' : '' }}">
    <div class="container">
        <div class="page-hero-mini-inner">
            @if(!empty($pageHeroLogo))
            <div class="page-hero-logo-wrap">
                <img src="{{ asset('assets/images/logo-teleport.png') }}" alt="Teleport.Net" class="page-hero-logo" width="200" height="48">
            </div>
            @endif
            <div class="page-hero-mini-text">
                @if(!empty($pageTag))<span class="section-tag">{{ $pageTag }}</span>@endif
                <h1>{{ $pageHeading }}</h1>
                @if(!empty($pageLead))<p>{{ $pageLead }}</p>@endif
            </div>
        </div>
    </div>
</div>
