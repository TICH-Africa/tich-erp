@extends('layouts.logistics')

@section('title', 'Edit vehicle')

@section('logistics-content')
<x-page-toolbar title="Edit vehicle" :meta="$vehicle->plate_number" />

<article class="tich-card tich-mt-6" style="max-width:40rem;">
    <form method="POST" action="{{ route('logistics.vehicles.update', $vehicle) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('logistics.vehicles._form')
        <button type="submit" class="tich-btn tich-btn-primary tich-mt-4">Update vehicle</button>
    </form>
</article>
@endsection