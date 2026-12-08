<header class="tich-doc-letterhead">
    @if (! empty($institution['logo_src']))
        @php
            $payslipLogoStyle = ! empty($compactPayslip)
                ? ((! empty($forPdf))
                    ? 'width:48mm;height:auto;max-height:15mm;object-fit:contain;display:block;margin:0 auto 6pt;'
                    : 'width:48mm;height:auto;max-height:15mm;object-fit:contain;display:block;margin:0 auto 6pt;image-rendering:-webkit-optimize-contrast;')
                : '';
        @endphp
        <img
            src="{{ $institution['logo_src'] }}"
            alt="{{ $institution['short_name'] ?? 'Institution logo' }}"
            class="tich-doc-letterhead__logo"
            @if ($payslipLogoStyle !== '') style="{{ $payslipLogoStyle }}" @endif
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
