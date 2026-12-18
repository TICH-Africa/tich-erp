@extends('layouts.logistics')

@section('title', 'Logistics dashboard')

@section('logistics-content')
<div class="tich-mod-dash">
    <header class="tich-mod-dash__hero">
        <div class="tich-mod-dash__hero-copy">
            <p class="tich-mod-dash__eyebrow">Fleet &amp; transport</p>
            <h1 class="tich-mod-dash__title">Logistics dashboard</h1>
            <p class="tich-mod-dash__lede">Institution vehicles, trip requests, and live trips.</p>
        </div>
    </header>

    <section class="tich-mod-dash__metrics tich-mb-8" aria-label="Fleet metrics">
        <article class="tich-mod-dash__metric">
            <p class="tich-mod-dash__metric-label">Vehicles</p>
            <p class="tich-mod-dash__metric-value">{{ $stats['vehicles_total'] }}</p>
        </article>
        <article class="tich-mod-dash__metric tich-mod-dash__metric--ok">
            <p class="tich-mod-dash__metric-label">Available</p>
            <p class="tich-mod-dash__metric-value">{{ $stats['vehicles_available'] }}</p>
        </article>
        <article class="tich-mod-dash__metric tich-mod-dash__metric--info">
            <p class="tich-mod-dash__metric-label">On trip</p>
            <p class="tich-mod-dash__metric-value">{{ $stats['vehicles_on_trip'] }}</p>
        </article>
        <article class="tich-mod-dash__metric">
            <p class="tich-mod-dash__metric-label">Awaiting admin</p>
            <p class="tich-mod-dash__metric-value">{{ $stats['pending_admin'] }}</p>
        </article>
        <article class="tich-mod-dash__metric">
            <p class="tich-mod-dash__metric-label">Awaiting driver</p>
            <p class="tich-mod-dash__metric-value">{{ $stats['pending_driver'] }}</p>
        </article>
    </section>

    @if ($activeTrips->isNotEmpty())
        <article class="tich-card">
            <h2 class="tich-h3">Active trips</h2>
            <div class="tich-admin-table-wrap tich-mt-4">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Request</th>
                            <th>Route</th>
                            <th>Vehicle</th>
                            <th>Driver</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeTrips as $trip)
                            <tr>
                                <td>{{ $trip->request_number }}</td>
                                <td>{{ $trip->origin }} → {{ $trip->destination }}</td>
                                <td>{{ $trip->vehicle?->plate_number ?? '—' }}</td>
                                <td>{{ $trip->driver?->fullName() ?? '—' }}</td>
                                <td><a href="{{ route('logistics.trip-requests.show', $trip) }}" class="tich-link">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    @endif
</div>
@endsection