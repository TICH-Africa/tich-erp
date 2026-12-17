@extends('layouts.procurement')

@section('title', 'Verification ' . $record->id)

@section('procurement-content')
    @php
        $assetLabel = $record->asset?->asset_name ?? ('Asset #'.($record->asset_id ?: '-'));
    @endphp
    <x-page-toolbar title="Asset verification" :meta="$assetLabel">
        <x-slot:actions>
            @if($record->status !== 'reviewed')
                <form method="POST" action="{{ route('procurement.asset-audits.review', $record) }}" class="tich-inline-form">
                    @csrf
                    <input type="hidden" name="verification_status" value="{{ $record->verification_status }}">
                    <input type="hidden" name="condition" value="{{ $record->condition }}">
                    <button type="submit" class="tich-btn tich-btn-success">Mark reviewed</button>
                </form>
            @endif
            <a href="{{ route('procurement.asset-audits.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <x-procurement.show-kv-table title="Verification">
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
            <tr><td>Auditor</td><td>{{ $record->auditor?->fullName() ?? '-' }}</td></tr>
            <tr><td>Status</td><td>{{ $record->verification_status }}</td></tr>
            <tr><td>Condition</td><td>{{ $record->condition }}</td></tr>
            <tr><td>Location verified</td><td>{{ $record->location_verified ? 'Yes' : 'No' }}</td></tr>
            <tr><td>Custodian verified</td><td>{{ $record->custodian_verified ? 'Yes' : 'No' }}</td></tr>
            <tr><td>Submitted</td><td>{{ $record->submitted_at?->format('d M Y') ?? '-' }}</td></tr>
            <tr><td>Notes</td><td>{{ $record->notes ?? '-' }}</td></tr>
        </x-procurement.show-kv-table>

        @if($record->status === 'reviewed')
            <x-procurement.show-kv-table title="Review">
                <tr><td>Reviewed by</td><td>{{ $record->reviewer?->fullName() ?? '-' }}</td></tr>
                <tr><td>Reviewed</td><td>{{ $record->reviewed_at?->format('d M Y') ?? '-' }}</td></tr>
                <tr><td>Notes</td><td>{{ $record->review_notes ?? '-' }}</td></tr>
            </x-procurement.show-kv-table>
        @else
            <x-procurement.show-kv-table title="Review">
                <tr><td>Status</td><td>Pending finance/procurement review.</td></tr>
            </x-procurement.show-kv-table>
        @endif
    </div>
@endsection