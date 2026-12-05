<header class="tich-doc-letterhead">
    @if (! empty($institution['logo_src']))
        <img
            src="{{ $institution['logo_src'] }}"
            alt="{{ $institution['short_name'] ?? 'Institution logo' }}"
            class="tich-doc-letterhead__logo"
        >
    @else
        <div class="tich-doc-letterhead__mark" aria-hidden="true">{{ $institution['brand_initial'] ?? 'T' }}</div>
    @endif
    <div>
        <p class="tich-doc-letterhead__name">{{ $institution['name'] ?? 'TICH in Africa' }}</p>
        @if (! empty($compactPayslip))
            <hr class="tich-doc-letterhead__rule">
            <div class="tich-doc-letterhead__contact">
                @if (! empty($institution['address']))
                    <p>{{ $institution['address'] }}</p>
                @endif
                @if (! empty($institution['phone']))
                    <p>Tel: {{ $institution['phone'] }}</p>
                @endif
                @if (! empty($institution['email']))
                    <p>Email: {{ $institution['email'] }}</p>
                @endif
            </div>
        @else
            <p class="tich-doc-letterhead__tagline">{{ $institution['tagline'] ?? '' }}</p>
            @if (! empty($institution['address']))
                <p class="tich-doc-letterhead__address">{{ $institution['address'] }}</p>
            @endif
        @endif
    </div>
</header>
