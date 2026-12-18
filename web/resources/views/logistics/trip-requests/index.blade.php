@extends('layouts.logistics')

@section('title', 'Trip requests')

@section('logistics-content')
<x-page-toolbar title="Trip requests" meta="Fleet movements and approvals" />

<div class="tich-card tich-mt-6">
    <div class="tich-admin-table-wrap">
        <table class="tich-admin-table">
            <thead>
                <tr>
                    <th>Request</th>
                    <th>Requester</th>
                    <th>Route</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($trips as $trip)
                    <tr>
                        <td>{{ $trip->request_number }}</td>
                        <td>{{ $trip->requester?->staff?->fullName() ?? $trip->requester?->name }}</td>
                        <td>{{ $trip->origin }} → {{ $trip->destination }}</td>
                        <td>{{ $trip->statusLabel() }}</td>
                        <td><a href="{{ route('logistics.trip-requests.show', $trip) }}" class="tich-link">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="tich-table-empty">No trip requests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $trips->links() }}
</div>
@endsection