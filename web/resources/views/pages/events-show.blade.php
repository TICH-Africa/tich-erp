@extends('layouts.app')

@section('title', $event->title)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($event->subtitle ?: $event->description ?: $event->title), 160, ''))

@php
    $seo = [
        'type' => 'article',
        'image' => $event->cover_image_url ?? $event->cover_image_path ?? null,
        'url' => route('events.show', $event->slug),
    ];
@endphp

@section('content')
    <x-animated-section animation="top">
        <article class="tich-event-show" itemscope itemtype="https://schema.org/Event">
            <header class="tich-event-show__hero">
                <div class="tich-container tich-event-show__hero-content">
                    <div class="tich-hero--split">
                        <div class="tich-hero__copy">
                            <x-animated-card animation="left">
                                <p class="tich-event-show__back">
                                    <a href="{{ route('events') }}" class="tich-event-show__back-link">← All events</a>
                                </p>
                            </x-animated-card>
                            <x-animated-card animation="bottom">
                                <p class="tich-event-show__eyebrow">{{ strtoupper(str_replace('_', ' ', $event->event_type ?? 'EVENT')) }}</p>
                                <h1 class="tich-event-show__title" itemprop="name">{{ $event->title }}</h1>
                                @if (!empty($event->subtitle))
                                    <p class="tich-event-show__lead" itemprop="description">{{ $event->subtitle }}</p>
                                @endif
                            </x-animated-card>
                        </div>

                        @if (!empty($event->is_important))
                            {{-- The Title is the heading one line away, so the timer says what it counts. --}}
                            <x-event-countdown :event="$event" caption="Starts in" />
                        @endif
                    </div>
                </div>
            </header>

            <div class="tich-container tich-event-show__body">
                <div class="tich-event-show__layout">
                    <div class="tich-event-show__main">
                        <x-animated-card animation="fade">
                            @if (!empty($event->cover_image_url) || !empty($event->cover_image_path))
                                <figure class="tich-event-show__figure">
                                    <img
                                        src="{{ $event->cover_image_url ?? $event->cover_image_path }}"
                                        alt="{{ $event->title }}"
                                        class="tich-event-show__figure-image"
                                    >
                                </figure>
                            @endif

                            @if (!empty($event->description))
                                <h2 class="tich-h3">About this event</h2>
                                <div class="tich-event-show__description tich-prose">{!! $event->description !!}</div>
                            @else
                                <p class="tich-text">More details for this event will be published soon.</p>
                            @endif
                        </x-animated-card>

                        @if (! empty($event->media) && count($event->media))
                            <x-animated-card animation="fade">
                                <section class="tich-event-gallery" aria-labelledby="event-gallery-heading">
                                    <h2 class="tich-h3" id="event-gallery-heading">Event photos and videos</h2>
                                    <div class="tich-event-gallery__grid">
                                        @foreach ($event->media as $media)
                                            <figure class="tich-event-gallery__item">
                                                @if ($media->type === 'video')
                                                    <video
                                                        src="{{ $media->url }}"
                                                        class="tich-event-gallery__video"
                                                        controls
                                                        preload="metadata"
                                                        playsinline
                                                    ></video>
                                                @else
                                                    <img
                                                        src="{{ $media->url }}"
                                                        alt="{{ $media->caption ?: $event->title }}"
                                                        class="tich-event-gallery__image"
                                                        loading="lazy"
                                                    >
                                                @endif
                                                @if (! empty($media->caption))
                                                    <figcaption>{{ $media->caption }}</figcaption>
                                                @endif
                                            </figure>
                                        @endforeach
                                    </div>
                                </section>
                            </x-animated-card>
                        @endif
                    </div>

                    <x-animated-card animation="right">
                        <aside class="tich-event-show__aside">
                            <h2 class="tich-h3">Details</h2>
                            <dl class="tich-event-show__meta">
                                @if (!empty($event->formatted_date))
                                    <div>
                                        <dt>Starts</dt>
                                        <dd>{{ $event->formatted_date }}@if (!empty($event->formatted_time)) · {{ $event->formatted_time }}@endif</dd>
                                    </div>
                                @endif
                                @if (!empty($event->formatted_end))
                                    <div>
                                        <dt>Ends</dt>
                                        <dd>{{ $event->formatted_end }}</dd>
                                    </div>
                                @endif
                                @if (!empty($event->venue))
                                    <div>
                                        <dt>Venue</dt>
                                        <dd>{{ $event->venue }}</dd>
                                    </div>
                                @endif
                                <div>
                                    <dt>Type</dt>
                                    <dd>{{ ucfirst(str_replace('_', ' ', $event->event_type ?? 'event')) }}</dd>
                                </div>
                            </dl>

                            <div class="tich-event-show__actions">
                                @if (!empty($event->registration_url_or_form))
                                    <a href="{{ $event->registration_url_or_form }}" class="tich-btn tich-btn-primary">Register</a>
                                @endif
                                <a href="{{ route('events') }}" class="tich-btn tich-btn-secondary">Browse events</a>
                            </div>
                        </aside>
                    </x-animated-card>
                </div>
            </div>
        </article>
    </x-animated-section>
@endsection

@section('seo_jsonld')
    @include('partials.seo-jsonld-organization')
    @php
        $eventLd = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'description' => $event->subtitle ?: $event->description,
            'url' => route('events.show', $event->slug),
            'image' => $event->cover_image_url ?? $event->cover_image_path ?? null,
            'startDate' => optional($event->start_datetime ?? null)->toAtomString(),
            'endDate' => optional($event->end_datetime ?? null)->toAtomString(),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => ! empty($event->venue) ? [
                '@type' => 'Place',
                'name' => $event->venue,
                'address' => $event->location ?? $event->venue,
            ] : null,
            'organizer' => [
                '@type' => 'EducationalOrganization',
                'name' => $siteMeta['institution_name'] ?? 'TICH in Africa',
                'url' => url('/'),
            ],
        ], fn ($v) => $v !== null && $v !== '');
    @endphp
    <script type="application/ld+json">{!! json_encode($eventLd, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script>
@endsection
