@extends('layouts.employee')

@section('title', $trip->request_number)

@section('employee-content')
<x-page-toolbar :title="$trip->request_number" :meta="$trip->statusLabel()">
    @if (in_array($trip->status, [\App\Models\LogisticsTripRequest::STATUS_PENDING_ADMIN, \App\Models\LogisticsTripRequest::STATUS_PENDING_DRIVER], true))
        <x-slot:actions>
            <form method="POST" action="{{ route('employee.logistics.trip-requests.cancel', $trip) }}" onsubmit="return confirm('Cancel this request?');">
                @csrf
                <button type="submit" class="tich-btn tich-btn-secondary">Cancel request</button>
            </form>
        </x-slot:actions>
    @endif
</x-page-toolbar>

<article class="tich-card tich-mt-6">
    @include('partials.logistics.trip-request-details')
</article>
@endsection