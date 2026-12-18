@extends('layouts.employee')

@section('title', 'Logistics')

@section('employee-content')
<x-page-toolbar title="Vehicle requests" meta="Request institutional transport">
    <x-slot:actions>
        <a href="{{ route('employee.logistics.trip-requests.create') }}" class="tich-btn tich-btn-primary">New request</a>
    </x-slot:actions>
</x-page-toolbar>

<div class="tich-card tich-mt-6">
    <div class="tich-admin-table-wrap">
        <table class="tich-admin-table">
            <thead>
                <tr>
                    <th>Request</th>
                    <th>Route</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($trips as $trip)
                    <tr>
                        <td>{{ $trip->request_number }}</td>
                        <td>{{ $trip->origin }} → {{ $trip->destination }}</td>
                        <td>{{ $trip->statusLabel() }}</td>
                        <td><a href="{{ route('employee.logistics.trip-requests.show', $trip) }}" class="tich-link">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="tich-table-empty">You have not requested a vehicle yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $trips->links() }}
</div>
@endsection