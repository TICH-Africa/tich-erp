@extends('layouts.app')

@section('title', 'Logistics')

@section('content')
<div class="tich-admin">
    @include('logistics.partials.sidebar')

    <div class="tich-admin__main">
        @include('partials.alerts')
        @yield('logistics-content')
    </div>
</div>
@endsection

@section('scripts')
    @parent
    @include('partials.navigation.sidebar-realtime-config')
    <x-asset.script path="js/tich-sidebar.js" />
@endsection