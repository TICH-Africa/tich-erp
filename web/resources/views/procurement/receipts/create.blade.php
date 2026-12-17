@extends('layouts.procurement')

@section('title', 'Add receipt')

@section('procurement-content')
    <x-page-toolbar title="Add receipt" meta="Upload, photograph, or scan the receipt">
        <x-slot:actions>
            <a href="{{ route('procurement.receipts.index') }}" class="tich-btn tich-btn-ghost">Back</a>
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

    <div class="uf-form">
        <form method="POST" action="{{ route('procurement.receipts.store') }}" enctype="multipart/form-data" data-uf="ready">
            @csrf

            <div class="uf-form-section">
                <div class="uf-section-head">Receipt images / PDF</div>
                <div class="uf-section-body">
                    <div class="uf-field" style="grid-column: 1 / -1;">
                        <label for="receipt_files">Files <span class="uf-req">*</span></label>
                        <input
                            type="file"
                            id="receipt_files"
                            name="files[]"
                            accept="image/jpeg,image/png,image/gif,image/webp,application/pdf"
                            capture="environment"
                            multiple
                            required
                        >
                        <span class="uf-hint">Take a photo, scan from your phone camera, or upload images/PDF (max {{ \App\Services\Procurement\ProcurementReceiptService::MAX_FILES }} files, 10 MB each).</span>
                    </div>
                    <div class="uf-field">
                        <label for="capture_method">How captured</label>
                        <select id="capture_method" name="capture_method">
                            <option value="upload" @selected(old('capture_method', 'upload') === 'upload')>File upload</option>
                            <option value="camera" @selected(old('capture_method') === 'camera')>Camera photo</option>
                            <option value="scan" @selected(old('capture_method') === 'scan')>Document scan</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="uf-form-section">
                <div class="uf-section-head">Details</div>
                <div class="uf-section-body">
                    <div class="uf-form-grid-2">
                        <div class="uf-field">
                            <label for="vendor_name">Vendor / shop name</label>
                            <input type="text" id="vendor_name" name="vendor_name" value="{{ old('vendor_name') }}">
                        </div>
                        <div class="uf-field">
                            <label for="supplier_id">Linked supplier</label>
                            <select id="supplier_id" name="supplier_id">
                                <option value="">None</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->supplier_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="uf-field">
                            <label for="receipt_date">Receipt date</label>
                            <input type="date" id="receipt_date" name="receipt_date" value="{{ old('receipt_date') }}">
                        </div>
                        <div class="uf-field">
                            <label for="amount">Amount</label>
                            <input type="number" id="amount" name="amount" step="0.01" min="0" value="{{ old('amount') }}">
                        </div>
                        <div class="uf-field">
                            <label for="currency">Currency</label>
                            <input type="text" id="currency" name="currency" maxlength="3" value="{{ old('currency', 'KES') }}">
                        </div>
                        <div class="uf-field">
                            <label for="payment_method">Payment method</label>
                            <select id="payment_method" name="payment_method">
                                <option value="">—</option>
                                @foreach($paymentMethods as $value => $label)
                                    <option value="{{ $value }}" @selected(old('payment_method') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="uf-field">
                            <label for="reference_number">Reference / M-Pesa code</label>
                            <input type="text" id="reference_number" name="reference_number" value="{{ old('reference_number') }}">
                        </div>
                    </div>
                    <div class="uf-field" style="grid-column: 1 / -1;">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                    </div>
                    <div class="uf-form-actions">
                        <button type="submit" class="uf-btn uf-btn-primary">Save receipt</button>
                        <a href="{{ route('procurement.receipts.index') }}" class="uf-btn uf-btn-secondary">Cancel</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection