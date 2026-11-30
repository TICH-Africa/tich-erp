@extends('layouts.app')

@section('title', 'Home')
@section('meta_description', config('tich-seo.pages.home.description'))

@section('content')
    @include('components.home.carousel', ['carousel' => $carousel, 'tickerMessage' => $tickerMessage, 'countdownEvent' => $countdownEvent])

    @include('components.home.programs-matrix', ['programs' => $programs, 'usingFallback' => $usingFallback])

    @include('components.home.research-snippet', ['research' => $research])

    @include('components.home.events-feed', ['events' => $events, 'usingFallback' => $usingFallback])

    @include('components.home.blog-feed', ['blogPosts' => $blogPosts, 'usingFallback' => $usingFallback])

    @if ($intakeBanner)
        @include('components.home.intake-banner', ['intakeBanner' => $intakeBanner])
    @endif
@endsection
