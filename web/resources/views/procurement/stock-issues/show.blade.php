@extends('layouts.procurement')

@section('title', 'Stock issue ' . $issue->id)

@section('procurement-content')
    <x-page-toolbar title="Stock issue" meta="{{ $issue->item?->item_name ?? '-' }}">
        <x-slot:actions>
            @if($issue->approval_status === 'pending')
                <form method="POST" action="{{ route('procurement.stock-issues.approve', $issue) }}" class="tich-inline-form">
                    @csrf
                    <button type="submit" class="tich-btn tich-btn-success">Approve</button>
                </form>
            @endif
            <a href="{{ route('procurement.stock-issues.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <x-procurement.show-kv-table title="Issue">
            <tr><td>Item</td><td>{{ $issue->item?->item_name ?? '-' }}</td></tr>
            <tr><td>Quantity</td><td>{{ $issue->quantity }}</td></tr>
            <tr><td>Total cost</td><td>KES {{ number_format((float) $issue->total_cost, 2) }}</td></tr>
            <tr><td>Department</td><td>{{ $issue->department?->dept_name ?? '-' }}</td></tr>
            <tr><td>Requested by</td><td>{{ $issue->requestedBy?->full_name ?? '-' }}</td></tr>
            <tr><td>Approval</td><td>{{ ucfirst($issue->approval_status) }}</td></tr>
            <tr><td>Status</td><td>{{ ucfirst($issue->status) }}</td></tr>
        </x-procurement.show-kv-table>

        <x-procurement.show-kv-table title="Details">
            <tr><td>Reason</td><td>{{ $issue->reason }}</td></tr>
            <tr><td>Notes</td><td>{{ $issue->notes ?? '-' }}</td></tr>
            <tr><td>Approved by</td><td>{{ $issue->approvedBy?->full_name ?? '-' }}</td></tr>
        </x-procurement.show-kv-table>
    </div>
@endsection