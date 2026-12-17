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
        <article class="tich-card tich-mt-6">
            <h2 class="tich-h3" style="margin-top:0;">Attachments</h2>
            <div class="tich-flex tich-flex--wrap" style="gap:0.75rem;">
                @foreach($fileUrls as $file)
                    <a href="{{ $file['url'] }}" target="_blank" rel="noopener noreferrer" class="tich-card" style="padding:0.5rem; max-width:12rem; text-decoration:none;">
                        @if($file['is_pdf'])
                            <div style="width:10rem; height:7rem; display:flex; align-items:center; justify-content:center; background:var(--tich-neutral-100, #f3f4f6); border-radius:0.25rem;">
                                <span class="tich-caption">PDF</span>
                            </div>
                        @else
                            <img src="{{ $file['url'] }}" alt="" style="width:10rem; height:7rem; object-fit:cover; border-radius:0.25rem; display:block;">
                        @endif
                    </a>
                @endforeach
            </div>
        </article>
    @endif

    <article class="tich-card tich-mt-6">
        <h2 class="tich-h3" style="margin-top:0;">Details</h2>
        <dl class="tich-dl">
            <dt>Vendor</dt><dd>{{ $receipt->vendor_name ?? $receipt->supplier?->supplier_name ?? '—' }}</dd>
            <dt>Supplier record</dt><dd>{{ $receipt->supplier?->supplier_name ?? '—' }}</dd>
            <dt>Date</dt><dd>{{ $receipt->receipt_date?->format('d M Y') ?? '—' }}</dd>
            <dt>Amount</dt>
            <dd>
                @if($receipt->amount !== null)
                    {{ $receipt->currency }} {{ number_format((float) $receipt->amount, 2) }}
                @else
                    —
                @endif
            </dd>
            <dt>Payment</dt><dd>{{ $receipt->payment_method ? ucfirst($receipt->payment_method) : '—' }}</dd>
            <dt>Reference</dt><dd>{{ $receipt->reference_number ?? '—' }}</dd>
            <dt>Captured via</dt><dd>{{ ucfirst($receipt->capture_method) }}</dd>
            <dt>Recorded by</dt><dd>{{ $receipt->recordedByStaff?->first_name }} {{ $receipt->recordedByStaff?->surname }}</dd>
            <dt>Notes</dt><dd>{{ $receipt->notes ?? '—' }}</dd>
        </dl>
    </article>
@endsection