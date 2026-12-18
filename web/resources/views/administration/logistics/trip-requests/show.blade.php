@extends('layouts.administration')

@section('title', $trip->request_number)

@section('administration-content')
<x-page-toolbar :title="$trip->request_number" :meta="$trip->statusLabel()" />

<article class="tich-card tich-mt-6">
    @include('partials.logistics.trip-request-details')
</article>

@if ($trip->status === \App\Models\LogisticsTripRequest::STATUS_PENDING_ADMIN)
    <article class="tich-card tich-mt-6">
        <h2 class="tich-h3">Administration approval</h2>
        <form method="POST" action="{{ route('administration.logistics.trip-requests.approve', $trip) }}" class="tich-mt-4">
            @csrf
            <div class="tich-form-group">
                <label class="tich-label" for="vehicle_id">Assign vehicle</label>
                <select name="vehicle_id" id="vehicle_id" class="tich-input" required>
                    <option value="">Select vehicle</option>
                    @foreach ($vehicles as $vehicle)
                        <option value="{{ $vehicle->id }}" @selected((string) old('vehicle_id', $trip->vehicle_id) === (string) $vehicle->id)>
                            {{ $vehicle->displayLabel() }} — {{ $vehicle->assignedDriver?->fullName() ?? 'No driver' }} ({{ ucfirst(str_replace('_', ' ', $vehicle->status)) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tich-btn tich-btn-primary">Approve &amp; send to driver</button>
        </form>
        <form method="POST" action="{{ route('administration.logistics.trip-requests.reject', $trip) }}" class="tich-mt-6">
            @csrf
            <div class="tich-form-group">
                <label class="tich-label" for="reason">Decline reason</label>
                <textarea name="reason" id="reason" class="tich-input" rows="2" required></textarea>
            </div>
            <button type="submit" class="tich-btn tich-btn-secondary">Decline request</button>
        </form>
    </article>
@endif
@endsection