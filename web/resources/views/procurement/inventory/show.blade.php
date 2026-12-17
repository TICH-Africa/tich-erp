@extends('layouts.procurement')

@section('title', 'Item ' . $item->item_name)

@section('procurement-content')
    @php
        $lowStock = $item->isLowStock();
        $activeAlerts = $item->alerts->where('status', 'active');
        $valueOnHand = (float) $item->current_stock * (float) $item->unit_cost;
        $metaParts = array_filter([
            $item->item_code,
            $item->category,
            $item->unit_of_measure,
            $lowStock ? 'Low stock' : null,
            $activeAlerts->isNotEmpty() ? $activeAlerts->count().' alert'.($activeAlerts->count() === 1 ? '' : 's') : null,
            ! $item->is_active ? 'Inactive' : null,
        ]);
    @endphp

    <x-page-toolbar title="{{ $item->item_name }}" meta="{{ implode(' · ', $metaParts) }}">
        <x-slot:actions>
            <a href="{{ route('procurement.inventory-items.edit', $item) }}" class="tich-btn tich-btn-secondary">Edit item</a>
            <a href="{{ route('procurement.inventory-items.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    @if (session('status'))
        <div class="tich-alert tich-alert--success tich-mt-4">{{ session('status') }}</div>
    @endif

    @include('procurement.partials.item-images-gallery', [
        'imagePaths' => $item->image_paths ?? [],
        'extraClass' => 'tich-mt-6',
    ])

    <article class="tich-card tich-table-panel tich-mt-6">
        <div class="tich-table-wrap">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th scope="col">Current stock</th>
                        <th scope="col">Reorder level</th>
                        <th scope="col">Unit cost</th>
                        <th scope="col">Value on hand</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ number_format((int) $item->current_stock) }}</td>
                        <td>{{ number_format((int) $item->reorder_level) }}</td>
                        <td>KES {{ number_format((float) $item->unit_cost, 2) }}</td>
                        <td>KES {{ number_format($valueOnHand, 2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </article>

    @if($lowStock)
        <div class="tich-alert tich-alert--warning tich-mt-6">
            Stock is at or below the reorder level ({{ number_format((int) $item->reorder_level) }} {{ $item->unit_of_measure }}). Consider a requisition or follow up on stock alerts.
        </div>
    @endif

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <article class="tich-card tich-table-panel">
            <h2 class="tich-h3" style="margin-top:0;">Item details</h2>
            <div class="tich-table-wrap tich-mt-4">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Field</th>
                            <th scope="col">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Item code</td>
                            <td>{{ $item->item_code }}</td>
                        </tr>
                        <tr>
                            <td>Category</td>
                            <td>{{ $item->category ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td>Unit of measure</td>
                            <td>{{ $item->unit_of_measure }}</td>
                        </tr>
                        <tr>
                            <td>Minimum stock</td>
                            <td>{{ $item->minimum_stock ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td>Maximum stock</td>
                            <td>{{ $item->maximum_stock ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td>Store location</td>
                            <td>{{ $item->store_location ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td>Status</td>
                            <td>{{ $item->is_active ? 'Active' : 'Inactive' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="tich-card tich-table-panel">
            <h2 class="tich-h3" style="margin-top:0;">Replenishment</h2>
            <div class="tich-table-wrap tich-mt-4">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Field</th>
                            <th scope="col">Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>On hand</td>
                            <td>{{ number_format((int) $item->current_stock) }} {{ $item->unit_of_measure }}</td>
                        </tr>
                        <tr>
                            <td>Reorder point</td>
                            <td>{{ number_format((int) $item->reorder_level) }}</td>
                        </tr>
                        <tr>
                            <td>Active alerts</td>
                            <td>{{ $activeAlerts->count() }}</td>
                        </tr>
                        <tr>
                            <td>Supplier</td>
                            <td>
                                @if($item->supplier)
                                    <a href="{{ route('procurement.suppliers.show', $item->supplier) }}" class="tich-link">{{ $item->supplier->supplier_name }}</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </article>
    </div>

    <article class="tich-card tich-table-panel tich-mt-6">
        <h2 class="tich-h3" style="margin-top:0;">Stock ledger</h2>
        <div class="tich-table-wrap tich-mt-4">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Qty</th>
                        <th>Cost</th>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Recorded by</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($item->transactions as $t)
                        <tr>
                            <td>{{ ucfirst(str_replace('_', ' ', $t->transaction_type)) }}</td>
                            <td>{{ $t->quantity }}</td>
                            <td>KES {{ number_format((float) $t->total_cost, 2) }}</td>
                            <td>{{ $t->transaction_date?->format('d M Y') ?? '—' }}</td>
                            <td>{{ $t->reference_table ? $t->reference_table.' #'.$t->reference_id : '—' }}</td>
                            <td>{{ $t->recordedBy?->full_name ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="tich-table-empty">No stock movements recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    @if($activeAlerts->isNotEmpty())
        <article class="tich-card tich-table-panel tich-mt-6">
            <h2 class="tich-h3" style="margin-top:0;">Active alerts</h2>
            <div class="tich-table-wrap tich-mt-4">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Triggered</th>
                            <th>Current</th>
                            <th>Recommended qty</th>
                            <th>Requisition</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activeAlerts as $alert)
                            <tr>
                                <td>{{ $alert->triggered_at?->format('d M Y') ?? '—' }}</td>
                                <td>{{ $alert->current_stock }}</td>
                                <td>{{ $alert->recommended_quantity }}</td>
                                <td>
                                    @if($alert->requisition_id)
                                        @php $req = \App\Models\ProcurementRequisition::find($alert->requisition_id); @endphp
                                        @if($req)
                                            <a href="{{ route('procurement.requisitions.show', $req) }}" class="tich-link">{{ $req->requisition_number }}</a>
                                        @else
                                            —
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    @endif
@endsection