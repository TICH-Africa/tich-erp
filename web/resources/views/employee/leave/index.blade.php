@extends('layouts.employee')

@section('employee-content')
    @php
        $editing = $editRequest !== null;
        $openModal = $editing || $errors->any();
    @endphp

    <x-page-toolbar title="My leave" meta="Balances, requests, and applications">
        <x-slot:actions>
            <a href="{{ route('employee.leave.carry-forward') }}" class="tich-btn tich-btn-secondary">Carry-forward</a>
            <button type="button" class="tich-btn tich-btn-primary" data-open-modal="leave-request-modal">
                + New leave request
            </button>
        </x-slot:actions>
    </x-page-toolbar>

    @if (($teamLeavePending ?? collect())->isNotEmpty())
        <article class="tich-card tich-mb-6">
            <h2 class="tich-h3 tich-mb-4">Team leave awaiting your approval</h2>
            <p class="tich-text tich-mb-4">These requests are from staff who report to you. Open Review to read the leave, then approve it into HR's inbox or decline it with a note the employee sees.</p>
            <div class="tich-table-wrap">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Leave</th>
                            <th>Dates</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($teamLeavePending as $teamLeave)
                            <tr>
                                <td>
                                    <strong>{{ $teamLeave->staff?->fullName() ?? '-' }}</strong>
                                    <p class="tich-caption">{{ $teamLeave->staff?->employee_number }}</p>
                                </td>
                                <td>
                                    {{ $teamLeave->leaveType?->leave_name ?? 'Leave' }}
                                    <p class="tich-caption">
                                        <a href="{{ route('employee.leave.review', $teamLeave) }}">{{ $teamLeave->leave_number }}</a>
                                    </p>
                                </td>
                                <td class="tich-caption">
                                    {{ $teamLeave->start_date->format('d M Y') }}
                                    –
                                    {{ $teamLeave->end_date->format('d M Y') }}
                                    · {{ (int) $teamLeave->days_requested }} day(s)
                                </td>
                                <td style="text-align:right;">
                                    <a href="{{ route('employee.leave.review', $teamLeave) }}" class="tich-btn tich-btn-primary">Review</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    @endif

    @if (($teamLeaveDecided ?? collect())->isNotEmpty())
        <article class="tich-card tich-mb-6">
            <h2 class="tich-h3 tich-mb-4">Your leave decisions</h2>
            <p class="tich-text tich-mb-4">Requests you have already handled. This is your copy — open any of them to read it again and see what HR did next.</p>
            <div class="tich-table-wrap">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Leave</th>
                            <th>Dates</th>
                            <th>Your decision</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($teamLeaveDecided as $teamLeave)
                            <tr>
                                <td>
                                    <strong>{{ $teamLeave->staff?->fullName() ?? '-' }}</strong>
                                    <p class="tich-caption">{{ $teamLeave->staff?->employee_number }}</p>
                                </td>
                                <td>
                                    {{ $teamLeave->leaveType?->leave_name ?? 'Leave' }}
                                    <p class="tich-caption">
                                        <a href="{{ route('employee.leave.review', $teamLeave) }}">{{ $teamLeave->leave_number }}</a>
                                    </p>
                                </td>
                                <td class="tich-caption">
                                    {{ $teamLeave->start_date->format('d M Y') }}
                                    –
                                    {{ $teamLeave->end_date->format('d M Y') }}
                                    · {{ (int) $teamLeave->days_requested }} day(s)
                                </td>
                                <td>
                                    @include('partials.leave-status-badge', [
                                        'status' => $teamLeave->hod_approval_status === 'approved' ? 'approved' : 'rejected',
                                        'label' => $teamLeave->hod_approval_status === 'approved' ? 'Approved' : 'Declined',
                                    ])
                                    <p class="tich-caption">{{ $teamLeave->statusLabel() }}</p>
                                </td>
                                <td style="text-align:right;">
                                    <a href="{{ route('employee.leave.review', $teamLeave) }}" class="tich-btn tich-btn-secondary">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    @endif

    @if (($pendingCoverages ?? collect())->isNotEmpty())
        <article id="leave-coverage-inbox" class="tich-card tich-mt-6">
            <h2 class="tich-h3 tich-mb-4">Stand-in requests awaiting your response</h2>
            <div class="tich-table-wrap">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Colleague</th>
                            <th>Leave</th>
                            <th>Department</th>
                            <th>Dates</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendingCoverages as $coverage)
                            <tr>
                                <td>
                                    <strong>{{ $coverage->leaveRequest?->staff?->fullName() ?? '-' }}</strong>
                                    <p class="tich-caption">{{ $coverage->leaveRequest?->staff?->employee_number }}</p>
                                </td>
                                <td>
                                    {{ $coverage->leaveRequest?->leaveType?->leave_name ?? 'Leave' }}
                                    <p class="tich-caption">{{ $coverage->leaveRequest?->leave_number }}</p>
                                </td>
                                <td>
                                    {{ $coverage->siblingCoverages->pluck('department.dept_name')->filter()->unique()->join(', ') ?: ($coverage->department?->dept_name ?? '-') }}
                                </td>
                                <td class="tich-caption">
                                    {{ $coverage->leaveRequest?->start_date?->format('d M Y') }}
                                    -
                                    {{ $coverage->leaveRequest?->end_date?->format('d M Y') }}
                                </td>
                                <td>
                                    <div style="display:flex;gap:0.35rem;flex-wrap:wrap;justify-content:flex-end;">
                                        <form method="POST" action="{{ route('employee.leave.coverages.accept', $coverage) }}">
                                            @csrf
                                            <button type="submit" class="tich-btn tich-btn-primary">Accept</button>
                                        </form>
                                        <form method="POST" action="{{ route('employee.leave.coverages.decline', $coverage) }}" onsubmit="return confirm('Decline this stand-in request? The applicant will be notified to appoint someone else.');">
                                            @csrf
                                            <button type="submit" class="tich-btn tich-btn-ghost">Decline</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </article>
    @endif

    @if ($leaveBalances->isNotEmpty())
        <section class="tich-mt-6">
            <h2 class="tich-h3 tich-mb-4">Leave balances ({{ now()->year }})</h2>
            <div class="tich-leave-balance-grid">
                @foreach ($leaveBalances as $balance)
                    @php
                        $entitled = max((int) $balance->entitled_days, 1);
                        $usedPct = min(100, ((int) $balance->days_taken + (int) $balance->days_pending) / $entitled * 100);
                    @endphp
                    <article class="tich-leave-balance-card">
                        <div class="tich-leave-balance-card__head">
                            <span class="tich-leave-balance-card__name">{{ $balance->leave_type_name }}</span>
                            <span class="tich-leave-balance-card__remaining">{{ (int) $balance->balance_days }} left</span>
                        </div>
                        <div class="tich-leave-balance-card__meter" aria-hidden="true">
                            <span class="tich-leave-balance-card__meter-fill" style="width: {{ $usedPct }}%;"></span>
                        </div>
                        <div class="tich-leave-balance-card__meta">
                            <span>{{ (int) $balance->days_taken }} taken</span>
                            <span>{{ (int) $balance->days_pending }} pending</span>
                            <span>{{ (int) $balance->entitled_days }} entitled</span>
                        </div>
                        @if ($balance->accrual_type === 'monthly' && $balance->accrual_rate)
                            <p class="tich-caption tich-mt-2">Monthly accrual: {{ $balance->accrual_rate }} days/month</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <article id="leave-requests-section" class="tich-card tich-mt-8">
        <div class="tich-flex tich-flex--between tich-mb-4" style="flex-wrap:wrap; gap:0.75rem;">
            <h2 class="tich-h3" style="margin:0;">Leave requests</h2>
            <span class="tich-caption">{{ $leaveRequests->count() }} total</span>
        </div>

        <p class="tich-text tich-text--secondary tich-mb-4">
            {{ $leaveApplicationNotice ?? 'Track each request below. Status updates when your line manager and HR act on it.' }}
        </p>

        @if ($leaveRequests->isEmpty())
            <div style="text-align:center; padding:2.5rem 1rem;">
                <p class="tich-text tich-text--secondary">You have not submitted any leave requests yet.</p>
                <button type="button" class="tich-btn tich-btn-primary tich-mt-4" data-open-modal="leave-request-modal">
                    Submit your first request
                </button>
            </div>
        @else
            <div class="tich-leave-request-list">
                @foreach ($leaveRequests as $request)
                    <div class="tich-leave-request-item">
                        <div>
                            <div class="tich-leave-request-item__title">
                                <strong>{{ $request->leaveType?->leave_name ?? 'Leave' }}</strong>
                                @include('partials.leave-status-badge', [
                                    'status' => $request->overall_status,
                                    'label' => $request->statusLabel(),
                                ])
                                @if ($request->is_emergency)
                                    <span class="tich-badge tich-badge--danger">Emergency</span>
                                @endif
                            </div>
                            <p class="tich-leave-request-item__meta">
                                <span>{{ $request->leave_number }}</span>
                                · {{ $request->start_date->format('d M Y') }} - {{ $request->end_date->format('d M Y') }}
                                · {{ (int) $request->days_requested }} day(s)
                            </p>
                            @if ($request->coverages->isNotEmpty())
                                <p class="tich-caption tich-mt-2">
                                    Stand-in:
                                    @foreach ($request->coverages as $coverage)
                                        {{ $coverage->coverStaff?->fullName() ?? '—' }}
                                        ({{ $coverage->department?->dept_name ?? 'Dept' }} - {{ $coverage->statusLabel() }})@if (! $loop->last); @endif
                                    @endforeach
                                </p>
                            @endif
                            @if ($request->hod_approval_status === 'rejected' && $request->cancellation_reason)
                                <div class="tich-leave-request-item__note">
                                    <strong>Line manager note:</strong> {{ $request->cancellation_reason }}
                                </div>
                            @endif
                            @if ($request->hr_review_notes && $request->overall_status === 'returned')
                                <div class="tich-leave-request-item__note">
                                    <strong>HR feedback:</strong> {{ $request->hr_review_notes }}
                                </div>
                            @endif
                        </div>
                        <div class="tich-flex tich-gap-2" style="flex-wrap:wrap; justify-content:flex-end;">
                            @if ($request->isEditableByEmployee())
                                <a href="{{ route('employee.leave.index', ['edit' => $request->id]) }}" class="tich-btn tich-btn-secondary">Edit &amp; resubmit</a>
                            @elseif ($request->isCoverageEditableByEmployee())
                                <button type="button" class="tich-btn tich-btn-secondary" data-open-modal="leave-coverage-modal-{{ $request->id }}">Change stand-in</button>
                            @endif
                            @if ($request->isCancellableByEmployee())
                                <form method="POST" action="{{ route('employee.leave.cancel', $request) }}" onsubmit="return confirm('Cancel this leave request?');">
                                    @csrf
                                    <button type="submit" class="tich-btn tich-btn-ghost">Cancel</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </article>

    @foreach ($leaveRequests as $request)
        @if ($request->isCoverageEditableByEmployee() && $request->coverages->isNotEmpty())
            @php
                $existingCovers = $request->coverages->pluck('cover_staff_id', 'department_id')->all();
            @endphp
            <dialog id="leave-coverage-modal-{{ $request->id }}" class="tich-modal">
                <form method="POST" action="{{ route('employee.leave.coverages.update', $request) }}" class="tich-modal__panel">
                    @csrf
                    <header class="tich-modal__header">
                        <h2 class="tich-h3">Change stand-in</h2>
                        <p class="tich-caption">{{ $request->leave_number }} · {{ $request->start_date->format('d M Y') }} – {{ $request->end_date->format('d M Y') }}</p>
                    </header>
                    <div class="tich-modal__body">
                        <p class="tich-text">You can change who takes over until your leave starts. The previous appointee, the new appointee, and you will be notified. The new person must accept.</p>
                        @foreach ($request->coverages as $coverage)
                            @php $dept = $coverage->department; @endphp
                            @if ($dept)
                                <div class="uf-field">
                                    <label for="cover_staff_{{ $request->id }}_{{ $dept->id }}">{{ $dept->dept_name }} <span class="uf-req">*</span></label>
                                    <select id="cover_staff_{{ $request->id }}_{{ $dept->id }}" name="cover_staff_id[{{ $dept->id }}]" required>
                                        <option value="">Select stand-in</option>
                                        @foreach ($eligibleCoverStaff as $cover)
                                            <option value="{{ $cover->id }}" @selected((int) ($existingCovers[$dept->id] ?? 0) === (int) $cover->id)>
                                                {{ $cover->fullName() }}
                                                @if ($cover->job_title) – {{ $cover->job_title }} @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <footer class="tich-modal__footer">
                        <button type="button" class="tich-btn tich-btn-ghost" data-close-modal>Cancel</button>
                        <button type="submit" class="tich-btn tich-btn-primary">Save stand-in changes</button>
                    </footer>
                </form>
            </dialog>
        @endif
    @endforeach

    @include('employee.partials.leave-request-modal', [
        'editRequest' => $editRequest,
        'leaveTypes' => $leaveTypes,
        'openModal' => $openModal,
        'familyRelations' => $familyRelations,
        'coverageDepartments' => $coverageDepartments,
        'eligibleCoverStaff' => $eligibleCoverStaff,
        'leaveTypeMeta' => $leaveTypeMeta,
        'staff' => $staff,
        'hrManagerDisplay' => $hrManagerDisplay ?? 'the HR team',
        'leaveApplicationNotice' => $leaveApplicationNotice ?? null,
    ])
@endsection
