@extends('layouts.procurement')

@section('title', 'Receipts')

@section('procurement-content')
    <x-page-toolbar title="Receipts" meta="Upload, capture, or scan purchase receipts">
        <x-slot:actions>
            <a href="{{ route('procurement.receipts.create') }}" class="tich-btn tich-btn-primary">+ Add receipt</a>
        </x-slot:actions>
    </x-page-toolbar>

    <form method="GET" action="{{ route('procurement.receipts.index') }}" class="tich-mt-4" style="max-width:24rem;">
        <label class="tich-caption" for="search">Search</label>
        <input type="search" id="search" name="search" class="tich-input" value="{{ request('search') }}" placeholder="Receipt no., vendor, reference">
    </form>

    <div class="tich-card tich-table-panel tich-mt-6">
        <div class="tich-table-wrap">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th class="tich-col-num">#</th>
                        <th>Receipt</th>
                        <th>Vendor</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Recorded</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receipts as $receipt)
                        <tr>
                            <td class="tich-col-num">{{ $receipts->firstItem() + $loop->index }}</td>
                            <td>
                                <a href="{{ route('procurement.receipts.show', $receipt) }}" class="tich-link">
                                    {{ $receipt->receipt_number }}
                                </a>
                            </td>
                            <td>{{ $receipt->vendor_name ?? $receipt->supplier?->supplier_name ?? '—' }}</td>
                            <td>{{ $receipt->receipt_date?->format('d M Y') ?? '—' }}</td>
                            <td>
                                @if($receipt->amount !== null)
                                    {{ $receipt->currency }} {{ number_format((float) $receipt->amount, 2) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $receipt->payment_method ? ucfirst($receipt->payment_method) : '—' }}</td>
                            <td>{{ $receipt->created_at?->format('d M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="tich-table-empty">No receipts yet. Add one to store a scanned or uploaded slip.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('partials.pagination-footer', ['paginator' => $receipts])
@endsection