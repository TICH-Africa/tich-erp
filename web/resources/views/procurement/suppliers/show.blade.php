@extends('layouts.procurement')

@section('title', $supplier->supplier_name)

@section('procurement-content')
    <x-page-toolbar title="{{ $supplier->supplier_name }}" meta="{{ $supplier->supplier_code }}">
        <x-slot:actions>
            <a href="{{ route('procurement.suppliers.edit', $supplier) }}" class="tich-btn tich-btn-secondary">Edit</a>
            @if(!$supplier->isBlacklisted())
                <form method="POST" action="{{ route('procurement.suppliers.blacklist', $supplier) }}" class="tich-inline-form" onsubmit="return confirm('Blacklist this supplier? This will exclude them from future RFQs.');">
                    @csrf
                    <input type="hidden" name="reason" value="Marked as blacklisted from supplier registry.">
                    <button type="submit" class="tich-btn tich-btn-danger">Blacklist</button>
                </form>
            @else
                <form method="POST" action="{{ route('procurement.suppliers.remove-blacklist', $supplier) }}" class="tich-inline-form">
                    @csrf
                    <button type="submit" class="tich-btn tich-btn-success">Remove blacklist</button>
                </form>
            @endif
            <a href="{{ route('procurement.suppliers.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    @if (session('status'))
        <div class="tich-alert tich-alert--success tich-mt-4">{{ session('status') }}</div>
    @endif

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
        ['label' => 'Performance score', 'value' => number_format((float) $supplier->performance_score, 2)],
        ['label' => 'Risk rating', 'value' => ucfirst($supplier->risk_rating ?? 'medium')],
        ['label' => 'Compliance', 'value' => ucfirst(str_replace('_', ' ', $supplier->compliance_status))],
        ['label' => 'Status', 'value' => $supplier->isBlacklisted() ? 'Blacklisted' : ($supplier->isActive() ? 'Active' : 'Inactive')],
    ]" />

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <x-procurement.show-kv-table title="Business details">
            <tr><td>Supplier code</td><td>{{ $supplier->supplier_code }}</td></tr>
            <tr><td>Company name</td><td>{{ $supplier->supplier_name }}</td></tr>
            <tr><td>Registration number</td><td>{{ $supplier->registration_number ?? '-' }}</td></tr>
            <tr><td>Contact person</td><td>{{ $supplier->contact_person ?? '-' }}</td></tr>
            <tr><td>Email</td><td>{{ $supplier->email }}</td></tr>
            <tr><td>Phone</td><td>{{ $supplier->phone }}</td></tr>
            <tr><td>Postal address</td><td>{{ $supplier->postal_address ?? '-' }}</td></tr>
            <tr><td>Physical address</td><td>{{ $supplier->physical_address ?? '-' }}</td></tr>
            <tr><td>KRA PIN</td><td>{{ $supplier->kra_pin ?? '-' }}</td></tr>
            <tr>
                <td>Category</td>
                <td>{{ ucfirst($supplier->supplier_category ?? '-') }}@if($supplier->sub_category) ({{ $supplier->sub_category }})@endif</td>
            </tr>
            <tr><td>Staff count</td><td>{{ $supplier->staff_count ?? '-' }}</td></tr>
            <tr><td>Notes</td><td>{{ $supplier->notes ?? '-' }}</td></tr>
        </x-procurement.show-kv-table>

        <div>
            <x-procurement.show-kv-table title="Bank details">
                <tr><td>Bank</td><td>{{ $supplier->bank_name ?? '-' }}</td></tr>
                <tr><td>Account name</td><td>{{ $supplier->bank_account_name ?? '-' }}</td></tr>
                <tr><td>Account number</td><td>{{ $supplier->bank_account_number ?? '-' }}</td></tr>
                <tr><td>Branch</td><td>{{ $supplier->bank_branch ?? '-' }}</td></tr>
            </x-procurement.show-kv-table>

            <article class="tich-card tich-mt-6">
            <h2 class="tich-h3" style="margin-top:0;">Verification</h2>
            <form method="POST" action="{{ route('procurement.suppliers.verify', $supplier) }}" class="tich-form-stack tich-mt-4">
                @csrf
                <div class="tich-grid tich-grid--2" style="gap:1rem;">
                    <div class="tich-form-group">
                        <label class="tich-label" for="compliance_status">Compliance status</label>
                        <select id="compliance_status" name="compliance_status" class="tich-input">
                            <option value="pending" @selected($supplier->compliance_status === 'pending')>Pending</option>
                            <option value="approved" @selected($supplier->compliance_status === 'approved')>Approved</option>
                            <option value="under_review" @selected($supplier->compliance_status === 'under_review')>Under review</option>
                            <option value="rejected" @selected($supplier->compliance_status === 'rejected')>Rejected</option>
                        </select>
                    </div>
                    <div class="tich-form-group">
                        <label class="tich-label" for="risk_rating">Risk rating</label>
                        <select id="risk_rating" name="risk_rating" class="tich-input">
                            <option value="low" @selected($supplier->risk_rating === 'low')>Low</option>
                            <option value="medium" @selected($supplier->risk_rating === 'medium')>Medium</option>
                            <option value="high" @selected($supplier->risk_rating === 'high')>High</option>
                        </select>
                    </div>
                </div>
                <div class="tich-grid tich-grid--2" style="gap:1rem;">
                    <div class="tich-form-group">
                        <label class="tich-label" for="supplier_category">Category</label>
                        <select id="supplier_category" name="supplier_category" class="tich-input">
                            <option value="">None</option>
                            <option value="goods" @selected($supplier->supplier_category === 'goods')>Goods</option>
                            <option value="services" @selected($supplier->supplier_category === 'services')>Services</option>
                            <option value="works" @selected($supplier->supplier_category === 'works')>Works</option>
                        </select>
                    </div>
                    <div class="tich-form-group">
                        <label class="tich-label" for="sub_category">Sub-category</label>
                        <input type="text" id="sub_category" name="sub_category" class="tich-input" value="{{ old('sub_category', $supplier->sub_category ?? '') }}">
                    </div>
                </div>
                <button type="submit" class="tich-btn tich-btn-primary tich-mt-2">Save verification</button>
            </form>
            </article>
        </div>
    </div>

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <x-procurement.show-kv-table title="Compliance documents">
            <tr>
                <td>Compliance certificate</td>
                <td>
                    @if ($supplier->compliance_doc_path)
                        <a href="{{ asset('storage/'.$supplier->compliance_doc_path) }}" class="tich-link" target="_blank" rel="noopener noreferrer">View</a>
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td>PIN certificate</td>
                <td>
                    @if ($supplier->pin_certificate_path)
                        <a href="{{ asset('storage/'.$supplier->pin_certificate_path) }}" class="tich-link" target="_blank" rel="noopener noreferrer">View</a>
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td>CR12</td>
                <td>
                    @if ($supplier->cr12_path)
                        <a href="{{ asset('storage/'.$supplier->cr12_path) }}" class="tich-link" target="_blank" rel="noopener noreferrer">View</a>
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td>Audited financial statements</td>
                <td>
                    @if ($supplier->audited_financial_statements_path)
                        <a href="{{ asset('storage/'.$supplier->audited_financial_statements_path) }}" class="tich-link" target="_blank" rel="noopener noreferrer">View</a>
                    @else
                        -
                    @endif
                </td>
            </tr>
        </x-procurement.show-kv-table>

        @if($supplier->past_contracts && count($supplier->past_contracts) > 0)
            <x-procurement.show-data-table title="Performance history">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Score</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($supplier->past_contracts as $entry)
                            <tr>
                                <td>{{ $entry['updated_at'] ?? '-' }}</td>
                                <td>{{ $entry['score'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-procurement.show-data-table>
        @else
            <x-procurement.show-kv-table title="Performance history">
                <tr><td>Evaluations</td><td>No performance evaluations yet.</td></tr>
            </x-procurement.show-kv-table>
        @endif
    </div>

    @if($supplier->rfqs->isNotEmpty())
        <x-procurement.show-data-table title="Awarded RFQs" class="tich-mt-6">
            <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>RFQ #</th>
                            <th>Item</th>
                            <th>Award date</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($supplier->rfqs as $rfq)
                            <tr>
                                <td><a href="{{ route('procurement.rfqs.show', $rfq) }}" class="tich-link">{{ $rfq->rfq_number }}</a></td>
                                <td>{{ Str::limit($rfq->item_description, 80) }}</td>
                                <td>{{ $rfq->closed_at?->format('d M Y') ?? '-' }}</td>
                                <td>KES {{ number_format((float) $rfq->awarded_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="tich-table-empty">No awarded RFQs.</td></tr>
                        @endforelse
                    </tbody>
                </table>
        </x-procurement.show-data-table>
    @endif
@endsection
