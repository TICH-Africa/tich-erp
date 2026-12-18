@extends('layouts.logistics')

@section('title', $trip->request_number)

@section('logistics-content')
<x-page-toolbar :title="$trip->request_number" :meta="$trip->statusLabel()" />

<article class="tich-card tich-mt-6">
    @include('partials.logistics.trip-request-details')
</article>

@php $staffId = auth()->user()->staff_id; @endphp

@if ($trip->status === \App\Models\LogisticsTripRequest::STATUS_PENDING_DRIVER && $staffId && (int) $trip->driver_staff_id === (int) $staffId)
    <article class="tich-card tich-mt-6">
        <h2 class="tich-h3">Driver actions</h2>
        <form method="POST" action="{{ route('logistics.trip-requests.driver-approve', $trip) }}" class="tich-mt-4">
            @csrf
            <button type="submit" class="tich-btn tich-btn-primary">Approve &amp; start trip</button>
        </form>
        <form method="POST" action="{{ route('logistics.trip-requests.driver-reject', $trip) }}" class="tich-mt-4">
            @csrf
            <div class="tich-form-group">
                <label class="tich-label" for="reason">Decline reason</label>
                <textarea name="reason" id="reason" class="tich-input" rows="2" required></textarea>
            </div>
            <button type="submit" class="tich-btn tich-btn-secondary">Decline trip</button>
        </form>
    </article>
@endif

@if ($trip->status === \App\Models\LogisticsTripRequest::STATUS_ON_TRIP && $staffId && (int) $trip->driver_staff_id === (int) $staffId)
    <article class="tich-card tich-mt-6">
        <h2 class="tich-h3">Complete trip</h2>
        <form method="POST" action="{{ route('logistics.trip-requests.complete', $trip) }}">
            @csrf
            <div class="tich-form-group">
                <label class="tich-label" for="completion_notes">Notes (optional)</label>
                <textarea name="completion_notes" id="completion_notes" class="tich-input" rows="2"></textarea>
            </div>
            <button type="submit" class="tich-btn tich-btn-primary tich-mt-2">Mark trip complete</button>
        </form>
    </article>
@endif
@endsection