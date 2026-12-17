@extends('layouts.ceo')

@section('title', 'Requisition '.$requisition->requisition_number)

@section('ceo-content')
    <x-page-toolbar
        :title="'Requisition '.$requisition->requisition_number"
        meta="Executive procurement decision"
    >
        <x-slot:actions>
            <a href="{{ route('ceo.procurement.index') }}" class="tich-btn tich-btn-ghost">Back</a>
        </x-slot:actions>
    </x-page-toolbar>

    @if (session('status'))
        <div class="tich-alert tich-alert--success tich-mt-4">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="tich-alert tich-alert--error tich-mt-4">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>
    @endif

    <x-procurement.show-metrics-table :metrics="[
        ['label' => 'Status', 'value' => $requisition->statusLabel()],
        ['label' => 'Estimated cost', 'value' => $requisition->isPriced() ? 'KES '.number_format((float) $requisition->estimated_cost, 2) : 'Awaiting prices'],
        ['label' => 'Department', 'value' => $requisition->department?->dept_name ?? '-'],
    ]" />

    <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
        <x-procurement.show-kv-table title="Details">
            <tr><td>Item / service</td><td>{{ $requisition->requested_item ?? '-' }}</td></tr>
            <tr><td>Requested by</td><td>{{ $requisition->requester?->fullName() ?? '-' }}</td></tr>
            <tr><td>Request date</td><td>{{ $requisition->request_date?->format('d M Y') ?? '-' }}</td></tr>
            <tr><td>Budget code</td><td>{{ $requisition->budget_code ?? '-' }}</td></tr>
            <tr><td>Justification</td><td>{{ $requisition->justification }}</td></tr>
        </x-procurement.show-kv-table>

        <x-procurement.show-kv-table title="Approval trail">
            @if ($requisition->hod_approved_at)
                <tr><td>HOD</td><td>{{ $requisition->hodApprover?->fullName() ?? '-' }} · {{ $requisition->hod_approved_at->format('d M Y H:i') }}</td></tr>
            @endif
            @if ($requisition->finance_approved_at)
                <tr><td>Finance</td><td>{{ $requisition->financeApprover?->fullName() ?? '-' }} · {{ $requisition->finance_approved_at->format('d M Y H:i') }}</td></tr>
            @endif
            @if ($requisition->ceo_approved_at)
                <tr><td>CEO</td><td>{{ $requisition->ceoApprover?->fullName() ?? '-' }} · {{ $requisition->ceo_approved_at->format('d M Y H:i') }}</td></tr>
            @endif
            <tr>
                <td>Budget verification</td>
                <td><span class="{{ $budgetCheck['passed'] ? 'tich-text--success' : 'tich-text--danger' }}">{{ $budgetCheck['message'] }}</span></td>
            </tr>
        </x-procurement.show-kv-table>
    </div>

    @if ($canDecide && ! ($executiveReadOnly ?? false))
        <div class="tich-grid tich-grid--2 tich-mt-6" style="gap:1.5rem;">
            <form method="POST" action="{{ route('ceo.procurement.approve', $requisition) }}" class="tich-card tich-form-stack">
                @csrf
                <h2 class="tich-h3">Approve</h2>
                <div class="tich-form-group">
                    <label class="tich-label" for="approve_comments">Comments</label>
                    <textarea id="approve_comments" name="comments" class="tich-input" rows="3" maxlength="1000">{{ old('comments') }}</textarea>
                </div>
                <button type="submit" class="tich-btn tich-btn-primary">Approve requisition</button>
            </form>
            <form method="POST" action="{{ route('ceo.procurement.reject', $requisition) }}" class="tich-card tich-form-stack">
                @csrf
                <h2 class="tich-h3">Reject</h2>
                <div class="tich-form-group">
                    <label class="tich-label" for="reject_comments">Reason *</label>
                    <textarea id="reject_comments" name="comments" class="tich-input" rows="3" maxlength="1000" required>{{ old('comments') }}</textarea>
                </div>
                <button type="submit" class="tich-btn tich-btn-danger">Reject requisition</button>
            </form>
        </div>
    @endif
@endsection
