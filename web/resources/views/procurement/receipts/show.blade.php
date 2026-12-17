@extends('layouts.procurement')

@section('title', $receipt->receipt_number)

@section('procurement-content')
    <x-page-toolbar title="{{ $receipt->receipt_number }}" meta="Procurement receipt">
        <x-slot:actions>
            <a href="{{ route('procurement.receipts.edit', $receipt) }}" class="tich-btn tich-btn-secondary">Edit</a>
            <a href="{{ route('procurement.receipts.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    @if($fileUrls !== [])
        <x-procurement.show-data-table title="Attachments">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th scope="col">Type</th>
                        <th scope="col">Preview</th>
                        <th scope="col">Open</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($fileUrls as $file)
                        <tr>
                            <td>{{ $file['is_pdf'] ? 'PDF' : 'Image' }}</td>
                            <td>
                                @if($file['is_pdf'])
                                    <span class="tich-caption">PDF document</span>
                                @else
                                    <img src="{{ $file['url'] }}" alt="" style="max-width:min(100%, 10rem); max-height:6rem; width:auto; height:auto; object-fit:contain; display:block;">
                                @endif
                            </td>
                            <td><a href="{{ $file['url'] }}" target="_blank" rel="noopener noreferrer" class="tich-link">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-procurement.show-data-table>
    @endif

    <x-procurement.show-kv-table title="Details" class="tich-mt-6">
        <tr><td>Vendor</td><td>{{ $receipt->vendor_name ?? $receipt->supplier?->supplier_name ?? '—' }}</td></tr>
        <tr><td>Supplier record</td><td>{{ $receipt->supplier?->supplier_name ?? '—' }}</td></tr>
        <tr><td>Date</td><td>{{ $receipt->receipt_date?->format('d M Y') ?? '—' }}</td></tr>
        <tr>
            <td>Amount</td>
            <td>
                @if($receipt->amount !== null)
                    {{ $receipt->currency }} {{ number_format((float) $receipt->amount, 2) }}
                @else
                    —
                @endif
            </td>
        </tr>
        <tr><td>Payment</td><td>{{ $receipt->payment_method ? ucfirst($receipt->payment_method) : '—' }}</td></tr>
        <tr><td>Reference</td><td>{{ $receipt->reference_number ?? '—' }}</td></tr>
        <tr><td>Captured via</td><td>{{ ucfirst($receipt->capture_method) }}</td></tr>
        <tr><td>Recorded by</td><td>{{ $receipt->recordedByStaff?->first_name }} {{ $receipt->recordedByStaff?->surname }}</td></tr>
        <tr><td>Notes</td><td>{{ $receipt->notes ?? '—' }}</td></tr>
    </x-procurement.show-kv-table>
@endsection