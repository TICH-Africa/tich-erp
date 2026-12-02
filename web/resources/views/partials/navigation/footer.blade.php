<footer class="tich-footer tich-footer--rich">
    <div class="tich-container">
        <div class="tich-footer__grid">
            <div class="tich-footer__brand">
                @include('partials.brand-logo')
                <p class="tich-text tich-mt-4">{{ $siteMeta['tagline'] ?? 'Community health education for Africa' }}</p>

                @if (!empty($socialLinks))
                    <div class="tich-footer__social tich-mt-4">
                        @foreach ($socialLinks as $social)
                            <a href="{{ $social['url'] }}" class="tich-footer__social-link" target="_blank" rel="noopener noreferrer" title="{{ $social['display_name'] }}">
                                @include('partials.navigation.social-icon', [
                                    'name' => $social['icon_name'] ?? null,
                                    'platform' => $social['platform'] ?? null,
                                ])
                                <span class="tich-sr-only">{{ $social['display_name'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <nav aria-label="Site navigation">
                <h2 class="tich-h3">Site navigation</h2>
                <ul class="tich-footer__list">
                    @foreach ($footerPrimaryMenu as $item)
                        <li><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-label="Quick links">
                <h2 class="tich-h3">Quick links</h2>
                <ul class="tich-footer__list">
                    @foreach ($footerQuickLinks as $item)
                        <li><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <div>
                <h2 class="tich-h3">Contact</h2>
                <ul class="tich-footer__list">
                    @foreach ($contactChannels as $channel)
                        <li>
                            <span class="tich-caption">{{ $channel['label'] }}</span><br>
                            @if (!empty($channel['href']) && $channel['href'] !== '#')
                                <a href="{{ $channel['href'] }}">{{ $channel['display_value'] }}</a>
                            @else
                                {{ $channel['display_value'] }}
                            @endif
                            @if (!empty($channel['secondary_value']))
                                <br><span class="tich-caption">{{ $channel['secondary_label'] }}</span><br>
                                @if (!empty($channel['secondary_href']) && $channel['secondary_href'] !== '#')
                                    <a href="{{ $channel['secondary_href'] }}">{{ $channel['secondary_value'] }}</a>
                                @else
                                    {{ $channel['secondary_value'] }}
                                @endif
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="tich-footer__bottom">
            <p>&copy; {{ date('Y') }} {{ $siteMeta['copyright'] ?? $siteMeta['institution_name'] }}</p>
            <p class="tich-caption">
                @include('partials.legal-links', ['separator' => ' · ', 'class' => ''])
                <span style="margin: 0 0.5rem;">·</span>
                Built for community health and development across Africa
            </p>
        </div>
    </div>
</footer>
