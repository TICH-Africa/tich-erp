@extends('layouts.logistics')

@section('title', 'Add vehicle')

@section('logistics-content')
<x-page-toolbar title="Add vehicle" meta="Register fleet asset" />

<article class="tich-card tich-mt-6" style="max-width:40rem;">
    <form method="POST" action="{{ route('logistics.vehicles.store') }}" enctype="multipart/form-data">
        @csrf
        @include('logistics.vehicles._form', ['vehicle' => null])
        <button type="submit" class="tich-btn tich-btn-primary tich-mt-4">Save vehicle</button>
    </form>
</article>
@endsection