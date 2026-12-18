@extends('layouts.logistics')

@section('title', 'Vehicles')

@section('logistics-content')
<x-page-toolbar title="Vehicles" meta="Institution fleet register">
    <x-slot:actions>
        @can('logistics.manage')
            <a href="{{ route('logistics.vehicles.create') }}" class="tich-btn tich-btn-primary">Add vehicle</a>
        @endcan
    </x-slot:actions>
</x-page-toolbar>

<div class="tich-card tich-mt-6">
    <div class="tich-admin-table-wrap">
        <table class="tich-admin-table">
            <thead>
                <tr>
                    <th>Plate</th>
                    <th>Make / model</th>
                    <th>Colour</th>
                    <th>Year</th>
                    <th>Driver</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vehicles as $vehicle)
                    <tr>
                        <td><strong>{{ $vehicle->plate_number }}</strong></td>
                        <td>{{ $vehicle->make }} {{ $vehicle->model }}</td>
                        <td>{{ $vehicle->color ?? '—' }}</td>
                        <td>{{ $vehicle->year_manufactured ?? '—' }}</td>
                        <td>{{ $vehicle->assignedDriver?->fullName() ?? '—' }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $vehicle->status)) }}</td>
                        <td><a href="{{ route('logistics.vehicles.show', $vehicle) }}" class="tich-link">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="tich-table-empty">No vehicles registered yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $vehicles->links() }}
</div>
@endsection