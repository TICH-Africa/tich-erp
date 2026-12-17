@extends('layouts.procurement')

@section('title', 'Stock alert')

@section('procurement-content')
    <x-page-toolbar title="Low stock alert" meta="{{ $alert->inventoryItem?->item_code ?? '-' }}">
        <x-slot:actions>
            <a href="{{ route('procurement.stock-alerts.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    <x-procurement.show-metrics-table :metrics="[
        ['label' => 'Current stock', 'value' => $alert->current_stock],
        ['label' => 'Reorder level', 'value' => $alert->reorder_level],
        ['label' => 'Recommended', 'value' => $alert->recommended_quantity],
        ['label' => 'Status', 'value' => ucfirst($alert->status)],
    ]" />

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <x-procurement.show-kv-table title="Item">
            <tr><td>Name</td><td>{{ $alert->inventoryItem?->item_name ?? '-' }}</td></tr>
            <tr><td>Category</td><td>{{ $alert->inventoryItem?->category ?? '-' }}</td></tr>
            <tr><td>Unit</td><td>{{ $alert->inventoryItem?->unit_of_measure ?? '-' }}</td></tr>
            <tr><td>Supplier</td><td>{{ $alert->inventoryItem?->supplier?->supplier_name ?? '-' }}</td></tr>
            <tr><td>Location</td><td>{{ $alert->inventoryItem?->store_location ?? '-' }}</td></tr>
        </x-procurement.show-kv-table>

        <x-procurement.show-kv-table title="Alert">
            <tr><td>Triggered</td><td>{{ $alert->triggered_at?->format('d M Y H:i') ?? '-' }}</td></tr>
            <tr><td>Channels</td><td>{{ $alert->channels ? implode(', ', $alert->channels) : '-' }}</td></tr>
            <tr>
                <td>Requisition</td>
                <td>
                    @if($alert->requisition)
                        <a href="{{ route('procurement.requisitions.show', $alert->requisition_id) }}" class="tich-link">{{ $alert->requisition->requisition_number }}</a>
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr><td>Notes</td><td>{{ $alert->notes ?? '-' }}</td></tr>
        </x-procurement.show-kv-table>
    </div>

    @if($alert->status === 'active')
        <form method="POST" action="{{ route('procurement.stock-alerts.auto-reorder', $alert) }}" class="tich-mt-6">
            @csrf
            <button type="submit" class="tich-btn tich-btn-primary">Auto-draft requisition</button>
        </form>
    @endif
@endsection