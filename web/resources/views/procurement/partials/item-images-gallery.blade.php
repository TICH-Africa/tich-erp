@php
    /** @var list<string>|null $imagePaths */
    $imagePaths = $imagePaths ?? [];
    $urls = app(\App\Services\Procurement\ProcurementItemImageService::class)->urlList($imagePaths);
    $galleryId = 'procurement-item-photos-' . substr(md5(implode('|', $urls)), 0, 8);
@endphp

@if ($urls !== [])
    <section
        class="tich-item-media{{ isset($extraClass) ? ' '.$extraClass : '' }}"
        aria-labelledby="{{ $galleryId }}-heading"
        data-procurement-item-gallery
    >
        <h2 class="tich-h3 tich-item-media__heading" id="{{ $galleryId }}-heading">Photos</h2>

        <div class="tich-item-media__layout">
            @foreach ($urls as $index => $url)
                <button
                    type="button"
                    class="tich-item-media__frame"
                    data-procurement-photo-trigger
                    data-photo-url="{{ $url }}"
                    data-photo-index="{{ $index }}"
                    aria-label="View photo {{ $index + 1 }} of {{ count($urls) }}"
                >
                    <img src="{{ $url }}" alt="" loading="{{ $index === 0 ? 'eager' : 'lazy' }}">
                </button>
            @endforeach
        </div>
    </section>

    @once
        @push('scripts')
            <div class="tich-item-media-lightbox" data-procurement-photo-lightbox hidden aria-hidden="true" role="dialog" aria-modal="true" aria-label="Photo viewer">
                <button type="button" class="tich-item-media-lightbox__backdrop" data-procurement-photo-close tabindex="-1" aria-label="Close"></button>
                <div class="tich-item-media-lightbox__panel">
                    <button type="button" class="tich-item-media-lightbox__close" data-procurement-photo-close aria-label="Close">&times;</button>
                    <img class="tich-item-media-lightbox__img" src="" alt="">
                    <div class="tich-item-media-lightbox__nav">
                        <button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" data-procurement-photo-prev aria-label="Previous photo">Previous</button>
                        <span class="tich-item-media-lightbox__counter" data-procurement-photo-counter></span>
                        <button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" data-procurement-photo-next aria-label="Next photo">Next</button>
                    </div>
                </div>
            </div>
            <script>
                (function () {
                    var lightbox = document.querySelector('[data-procurement-photo-lightbox]');
                    if (!lightbox || lightbox.dataset.bound === '1') {
                        return;
                    }
                    lightbox.dataset.bound = '1';

                    var img = lightbox.querySelector('.tich-item-media-lightbox__img');
                    var counter = lightbox.querySelector('[data-procurement-photo-counter]');
                    var urls = [];
                    var index = 0;

                    var activeGallery = null;

                    function collectUrls(gallery) {
                        activeGallery = gallery || activeGallery;
                        if (!activeGallery) {
                            urls = [];
                            return;
                        }
                        urls = Array.from(activeGallery.querySelectorAll('[data-procurement-photo-trigger]'))
                            .map(function (el) { return el.getAttribute('data-photo-url'); })
                            .filter(Boolean);
                    }

                    function show(at) {
                        if (!urls.length) {
                            return;
                        }
                        index = (at + urls.length) % urls.length;
                        img.src = urls[index];
                        counter.textContent = (index + 1) + ' / ' + urls.length;
                        lightbox.hidden = false;
                        lightbox.setAttribute('aria-hidden', 'false');
                        document.body.style.overflow = 'hidden';
                        lightbox.querySelector('.tich-item-media-lightbox__close').focus();
                    }

                    function hide() {
                        lightbox.hidden = true;
                        lightbox.setAttribute('aria-hidden', 'true');
                        img.removeAttribute('src');
                        document.body.style.overflow = '';
                    }

                    document.addEventListener('click', function (e) {
                        var trigger = e.target.closest('[data-procurement-photo-trigger]');
                        if (trigger) {
                            e.preventDefault();
                            collectUrls(trigger.closest('[data-procurement-item-gallery]'));
                            var i = parseInt(trigger.getAttribute('data-photo-index') || '0', 10);
                            show(i);
                            return;
                        }
                        if (e.target.closest('[data-procurement-photo-close]')) {
                            hide();
                            return;
                        }
                        if (e.target.closest('[data-procurement-photo-prev]')) {
                            show(index - 1);
                            return;
                        }
                        if (e.target.closest('[data-procurement-photo-next]')) {
                            show(index + 1);
                        }
                    });

                    document.addEventListener('keydown', function (e) {
                        if (lightbox.hidden) {
                            return;
                        }
                        if (e.key === 'Escape') {
                            hide();
                        } else if (e.key === 'ArrowLeft') {
                            show(index - 1);
                        } else if (e.key === 'ArrowRight') {
                            show(index + 1);
                        }
                    });
                })();
            </script>
        @endpush
    @endonce
@endif