@extends('layouts.procurement')

@section('title', 'Edit '.$receipt->receipt_number)

@section('procurement-content')
    <x-page-toolbar title="Edit receipt" meta="{{ $receipt->receipt_number }}">
        <x-slot:actions>
            <a href="{{ route('procurement.receipts.show', $receipt) }}" class="tich-btn tich-btn-ghost">Back</a>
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

  @php $files = app(\App\Services\StoredFileService::class); @endphp

    <div class="uf-form">
        <form method="POST" action="{{ route('procurement.receipts.update', $receipt) }}" enctype="multipart/form-data" data-uf="ready">
            @csrf
            @method('PUT')

            <div class="uf-form-section">
                <div class="uf-section-head">Attachments</div>
                <div class="uf-section-body">
                    @if(($receipt->file_paths ?? []) !== [])
                        <p class="tich-caption">Tick files to remove when saving</p>
                        <div class="tich-flex tich-flex--wrap tich-mt-2" style="gap:0.75rem;">
                            @foreach($receipt->file_paths as $path)
                                @php $url = $files->url($path); @endphp
                                @if($url)
                                    <label class="tich-card" style="padding:0.5rem; max-width:10rem; cursor:pointer;">
                                        <input type="checkbox" name="remove_file_paths[]" value="{{ $path }}" style="margin-bottom:0.35rem;">
                                        @if(str_ends_with(strtolower($path), '.pdf'))
                                            <div style="width:9rem; height:6rem; display:flex; align-items:center; justify-content:center; background:#f3f4f6;">PDF</div>
                                        @else
                                            <img src="{{ $url }}" alt="" style="width:9rem; height:6rem; object-fit:cover; display:block; border-radius:0.25rem;">
                                        @endif
                                    </label>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <div class="uf-field tich-mt-4" style="grid-column: 1 / -1;">
                        <label for="receipt_files">Add more files</label>
                        <input type="file" id="receipt_files" name="files[]" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf" capture="environment" multiple>
                    </div>
                </div>
            </div>

            <div class="uf-form-section">
                <div class="uf-section-head">Details</div>
                <div class="uf-section-body">
                    <div class="uf-form-grid-2">
                        <div class="uf-field">
                            <label for="vendor_name">Vendor / shop name</label>
                            <input type="text" id="vendor_name" name="vendor_name" value="{{ old('vendor_name', $receipt->vendor_name) }}">
                        </div>
                        <div class="uf-field">
                            <label for="supplier_id">Linked supplier</label>
                            <select id="supplier_id" name="supplier_id">
                                <option value="">None</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $receipt->supplier_id) === (string) $supplier->id)>{{ $supplier->supplier_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="uf-field">
                            <label for="receipt_date">Receipt date</label>
                            <input type="date" id="receipt_date" name="receipt_date" value="{{ old('receipt_date', $receipt->receipt_date?->format('Y-m-d')) }}">
                        </div>
                        <div class="uf-field">
                            <label for="amount">Amount</label>
                            <input type="number" id="amount" name="amount" step="0.01" min="0" value="{{ old('amount', $receipt->amount) }}">
                        </div>
                        <div class="uf-field">
                            <label for="currency">Currency</label>
                            <input type="text" id="currency" name="currency" maxlength="3" value="{{ old('currency', $receipt->currency) }}">
                        </div>
                        <div class="uf-field">
                            <label for="payment_method">Payment method</label>
                            <select id="payment_method" name="payment_method">
                                <option value="">—</option>
                                @foreach($paymentMethods as $value => $label)
                                    <option value="{{ $value }}" @selected(old('payment_method', $receipt->payment_method) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="uf-field">
                            <label for="reference_number">Reference / M-Pesa code</label>
                            <input type="text" id="reference_number" name="reference_number" value="{{ old('reference_number', $receipt->reference_number) }}">
                        </div>
                    </div>
                    <div class="uf-field" style="grid-column: 1 / -1;">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="2">{{ old('notes', $receipt->notes) }}</textarea>
                    </div>
                    <div class="uf-form-actions">
                        <button type="submit" class="uf-btn uf-btn-primary">Save changes</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection