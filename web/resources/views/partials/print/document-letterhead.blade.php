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
            @php
                $contactLineParts = array_filter([
                    $institution['address'] ?? null,
                    ! empty($institution['phone']) ? 'Tel: '.$institution['phone'] : null,
                    ! empty($institution['email']) ? 'Email: '.$institution['email'] : null,
                ]);
            @endphp
            @if ($contactLineParts !== [])
                <p class="tich-doc-letterhead__contact-line">{{ implode(' | ', $contactLineParts) }}</p>
            @endif
        @else
            <p class="tich-doc-letterhead__tagline">{{ $institution['tagline'] ?? '' }}</p>
            @if (! empty($institution['address']))
                <p class="tich-doc-letterhead__address">{{ $institution['address'] }}</p>
            @endif
        @endif
    </div>
</header>
