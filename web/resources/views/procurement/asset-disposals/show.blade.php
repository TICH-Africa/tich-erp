@extends('layouts.procurement')

@section('title', 'Disposal ' . $record->id)

@section('procurement-content')
    @php
        $assetLabel = $record->asset?->asset_name ?? ('Asset #'.($record->asset_id ?: '-'));
    @endphp
    <x-page-toolbar title="Disposal request" :meta="$assetLabel">
        <x-slot:actions>
            @if($record->approval_status === 'pending')
                <form method="POST" action="{{ route('procurement.asset-disposals.approve', $record) }}" class="tich-inline-form">
                    @csrf
                    <button type="submit" class="tich-btn tich-btn-success">Approve</button>
                </form>
            @endif
            <a href="{{ route('procurement.asset-disposals.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <x-procurement.show-kv-table title="Request">
            <tr>
                <td>Asset</td>
                <td>
                    @if ($record->asset)
                        <a href="{{ route('procurement.assets.show', $record->asset) }}" class="tich-link">{{ $record->asset->asset_name }}</a>
                    @else
                        <span class="tich-caption">Asset missing (id {{ $record->asset_id ?? '-' }})</span>
                    @endif
                </td>
            </tr>
            <tr><td>Type</td><td>{{ $record->disposal_type }}</td></tr>
            <tr><td>Value</td><td>KES {{ number_format((float) $record->disposed_value, 2) }}</td></tr>
            <tr><td>Reason</td><td>{{ $record->reason }}</td></tr>
            <tr><td>Requested by</td><td>{{ $record->requestedBy?->fullName() ?? '-' }}</td></tr>
            <tr><td>Approval</td><td>{{ ucfirst($record->approval_status) }}</td></tr>
            <tr><td>Status</td><td>{{ ucfirst($record->status) }}</td></tr>
        </x-procurement.show-kv-table>

        <x-procurement.show-kv-table title="Details">
            <tr><td>Disposal date</td><td>{{ $record->disposal_date?->format('d M Y') ?? '-' }}</td></tr>
            <tr><td>Details</td><td>{{ $record->disposal_details ?? '-' }}</td></tr>
            <tr><td>Approved by</td><td>{{ $record->approvedBy?->fullName() ?? '-' }}</td></tr>
        </x-procurement.show-kv-table>
    </div>
@endsection