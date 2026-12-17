@extends('layouts.procurement')

@section('title', $requisition->requisition_number)

@section('procurement-content')
    <x-page-toolbar title="Requisition {{ $requisition->requisition_number }}" meta="Review details, verify budget, and process approvals">
        <x-slot:actions>
            <a href="{{ route('procurement.requisitions.index') }}" class="tich-btn tich-btn-ghost">Back</a>
            @if($requisition->isDraft())
                <form method="POST" action="{{ route('procurement.requisitions.submit', $requisition) }}" class="tich-inline-form">
                    @csrf
                    <button type="submit" class="tich-btn tich-btn-primary">Submit for approval</button>
                </form>
            @endif
            @if(!$requisition->isRejected() && !$requisition->isCompleted() && !$requisition->isDraft())
                <form method="POST" action="{{ route('procurement.requisitions.cancel', $requisition) }}" class="tich-inline-form" onsubmit="return confirm('Cancel this requisition? This action cannot be undone.');">
                    @csrf
                    <button type="submit" class="tich-btn tich-btn-danger">Cancel</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-toolbar>

    @if ($errors->any())
        <div class="tich-alert tich-alert--error tich-mt-4">
            <ul style="margin:0; padding-left:1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-procurement.show-metrics-table :metrics="[
        ['label' => 'Status', 'value' => $requisition->statusLabel()],
        ['label' => 'Estimated cost', 'value' => $requisition->isPriced() ? 'KES '.number_format((float) $requisition->estimated_cost, 2) : 'Awaiting prices'],
    ]" />

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <x-procurement.show-kv-table title="Requisition details">
            <tr><td>Requisition number</td><td>{{ $requisition->requisition_number }}</td></tr>
            <tr><td>Requested item / service</td><td>{{ $requisition->requested_item ?? '-' }}</td></tr>
            <tr><td>Requesting department</td><td>{{ $requisition->department?->dept_name ?? '-' }}</td></tr>
            <tr><td>Requested by</td><td>{{ $requisition->requester?->full_name ?? '-' }}</td></tr>
            <tr><td>Request date</td><td>{{ $requisition->request_date?->format('d M Y') ?? '-' }}</td></tr>
            <tr><td>Budget code</td><td>{{ $requisition->budget_code ?? '-' }}</td></tr>
            <tr><td>Budget line</td><td>{{ $requisition->budget_line ?? '-' }}</td></tr>
            <tr><td>Unit cost</td><td>{{ $requisition->estimated_unit_cost !== null ? 'KES '.number_format((float) $requisition->estimated_unit_cost, 2) : 'Awaiting prices' }}</td></tr>
            <tr><td>Quantity</td><td>{{ $requisition->quantity ?? '-' }}</td></tr>
            <tr><td>Estimated total</td><td>{{ $requisition->isPriced() ? 'KES '.number_format((float) $requisition->estimated_cost, 2) : 'No estimate entered' }}</td></tr>
            <tr><td>Justification</td><td>{{ $requisition->justification }}</td></tr>
        </x-procurement.show-kv-table>

        <x-procurement.show-kv-table title="Approval">
            <tr><td>Current stage</td><td>{{ ucfirst($requisition->currentApprovalLevel()) }}</td></tr>
            @if($requisition->hod_approved_at)
                <tr><td>HOD approved</td><td>{{ $requisition->hod_approved_at->format('d M Y H:i') }}</td></tr>
            @endif
            @if($requisition->finance_approved_at)
                <tr><td>Finance approved</td><td>{{ $requisition->finance_approved_at->format('d M Y H:i') }}</td></tr>
            @endif
            @if($requisition->ceo_approved_at)
                <tr><td>CEO approved</td><td>{{ $requisition->ceo_approved_at->format('d M Y H:i') }}</td></tr>
            @endif
            <tr>
                <td>Budget verification</td>
                <td><span class="{{ $budgetCheck['passed'] ? 'tich-text--success' : 'tich-text--danger' }}">{{ $budgetCheck['message'] }}</span></td>
            </tr>
            @if($budgetCheck['budget'])
                <tr><td>Available budget</td><td>KES {{ number_format((float) $budgetCheck['available'], 2) }}</td></tr>
            @endif
        </x-procurement.show-kv-table>
    </div>

    @if(is_array($requisition->line_items) && count($requisition->line_items) > 0)
        @php $openToPrice = ($canPrice ?? false) && !$requisition->isRejected() && !$requisition->isCompleted(); @endphp
        <article class="tich-card tich-table-panel tich-mt-6">
            <h2 class="tich-h3" style="margin-top:0;">Line items</h2>
            @if($openToPrice)
                <p class="tich-caption">Adjust the estimated prices if needed. The items and quantities stay as the requesting department filed them.</p>
            @endif
            <div class="tich-table-wrap tich-mt-4">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Item</th>
                            <th>Qty</th>
                            <th>Description</th>
                            <th>Unit price</th>
                            <th>Unit</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requisition->line_items as $index => $line)
                            <tr>
                                <td class="tich-col-num">{{ $index + 1 }}</td>
                                <td>{{ $line['item'] ?? '-' }}</td>
                                <td>{{ $line['quantity'] ?? '-' }}</td>
                                <td>{{ $line['description'] ?: '-' }}</td>
                                <td>
                                    @if($openToPrice)
                                        <input type="number" name="lines[{{ $index }}]" form="requisition-price-form" class="tich-input" min="0" step="0.01" required placeholder="0.00" value="{{ old('lines.'.$index, $line['unit_price']) }}">
                                    @elseif(is_numeric($line['unit_price'] ?? null))
                                        KES {{ number_format((float) $line['unit_price'], 2) }}
                                    @else
                                        <span class="tich-caption">Awaiting prices</span>
                                    @endif
                                </td>
                                <td>{{ $line['unit_of_measure'] ?: '-' }}</td>
                                <td>{{ is_numeric($line['total'] ?? null) ? 'KES ' . number_format((float) $line['total'], 2) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($openToPrice)
                <form method="POST" action="{{ route('procurement.requisitions.price', $requisition) }}" class="tich-inline-form tich-mt-4">
                    @csrf
                    <button type="submit" class="tich-btn tich-btn-primary">{{ $requisition->isPriced() ? 'Update prices' : 'Save prices' }}</button>
                </form>
            @endif
        </article>
    @endif

    @if($requisition->attachments && count($requisition->attachments) > 0)
        <x-procurement.show-data-table title="Attachments">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th scope="col">File</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($requisition->attachments as $attachment)
                        <tr>
                            <td>{{ basename($attachment) }}</td>
                            <td><a href="{{ asset('storage/'.$attachment) }}" target="_blank" class="tich-link">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-procurement.show-data-table>
    @endif

    @if($requisition->audit_trail && count($requisition->audit_trail) > 0)
        <x-procurement.show-data-table title="Audit trail">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Level</th>
                        <th>Performed by</th>
                        <th>Performed at</th>
                        <th>Comments</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($requisition->audit_trail as $entry)
                        <tr>
                            <td>{{ ucfirst($entry['action'] ?? '-') }}</td>
                            <td>{{ isset($entry['level']) ? ucfirst($entry['level']) : '-' }}</td>
                            <td>{{ $entry['performed_by'] ?? '-' }}</td>
                            <td>{{ $entry['performed_at'] ?? '-' }}</td>
                            <td>{{ $entry['comments'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-procurement.show-data-table>
    @endif
@endsection
