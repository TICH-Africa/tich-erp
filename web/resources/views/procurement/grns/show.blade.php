@extends('layouts.procurement')

@section('title', 'GRN ' . $grn->grn_number)

@section('procurement-content')
    <x-page-toolbar title="GRN {{ $grn->grn_number }}" meta="{{ $grn->purchaseOrder?->po_number ?? '-' }}">
        <x-slot:actions>
            @if($grn->inspection_status === 'pending')
                <form method="POST" action="{{ route('procurement.grns.complete', $grn) }}" class="tich-inline-form">
                    @csrf
                    <button type="submit" class="tich-btn tich-btn-success">Complete inspection</button>
                </form>
            @endif
            <a href="{{ route('procurement.grns.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    <x-procurement.show-metrics-table :metrics="[
        ['label' => 'Items', 'value' => $grn->items->count()],
        ['label' => 'Inspection', 'value' => ucfirst($grn->inspection_status)],
        ['label' => 'Received', 'value' => $grn->received_date?->format('d M Y') ?? '-'],
        ['label' => 'Total cost', 'value' => 'KES '.number_format((float) $grn->items->sum('total_cost'), 2)],
    ]" />

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <x-procurement.show-kv-table title="Receipt">
            <tr><td>GRN</td><td>{{ $grn->grn_number }}</td></tr>
            <tr><td>PO</td><td>{{ $grn->purchaseOrder?->po_number ?? '-' }}</td></tr>
            <tr><td>Delivery note</td><td>{{ $grn->supplier_delivery_note ?? '-' }}</td></tr>
            <tr><td>Received by</td><td>{{ $grn->receivedBy?->full_name ?? '-' }}</td></tr>
            <tr><td>Inspection notes</td><td>{{ $grn->inspection_notes ?? '-' }}</td></tr>
            <tr><td>Shortages/damages</td><td>{{ $grn->shortages_or_damages ?? '-' }}</td></tr>
        </x-procurement.show-kv-table>

        <x-procurement.show-data-table title="Received items">
            <table class="tich-admin-table">
                <thead><tr><th>Item</th><th>Classification</th><th>Received</th><th>Condition</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($grn->items as $item)
                        <tr>
                            <td>{{ $item->item_name }}</td>
                            <td>{{ ucfirst($item->classification) }}</td>
                            <td>{{ $item->quantity_received }}</td>
                            <td>{{ ucfirst($item->condition) }}</td>
                            <td>{{ ucfirst($item->status) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tich-table-empty">No items.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-procurement.show-data-table>
    </div>
@endsection