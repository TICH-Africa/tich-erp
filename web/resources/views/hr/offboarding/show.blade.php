@extends('layouts.hr')

@section('title', 'Offboarding - ' . $offboarding->staff->fullName())

@section('hr-content')
    <x-page-toolbar :title="$offboarding->staff->fullName()" meta="Offboarding record" />

    <div class="tich-grid tich-grid--2 tich-mb-8">
        <article class="tich-card">
            <h3 class="tich-h3">Offboarding Details</h3>
            <div class="tich-mt-4">
                <p><strong>Staff:</strong> {{ $offboarding->staff->fullName() }}</p>
                <p><strong>Employee No:</strong> {{ $offboarding->staff->employee_number }}</p>
                <p><strong>Exit Type:</strong> {{ ucfirst(str_replace('_', ' ', $offboarding->exit_type)) }}</p>
                <p><strong>Exit Date:</strong> {{ $offboarding->exit_date?->format('Y-m-d') }}</p>
                <p><strong>Notice Period:</strong> {{ $offboarding->notice_period_days ?? 0 }} days</p>
                <p><strong>Last Working Day:</strong> {{ $offboarding->last_working_day?->format('Y-m-d') ?? '-' }}</p>
                <p><strong>Status:</strong>
                    <span class="tich-badge tich-badge--{{ $offboarding->status === 'completed' ? 'success' : ($offboarding->status === 'rejected' ? 'danger' : 'warning') }}">
                        {{ ucfirst($offboarding->status) }}
                    </span>
                </p>
                <p><strong>Initiated By:</strong> {{ $offboarding->initiator?->fullName() ?? '-' }}</p>
                @if ($offboarding->approved_at)
                    <p><strong>Approved By:</strong> {{ $offboarding->approver?->fullName() ?? '-' }} on {{ $offboarding->approved_at?->format('Y-m-d H:i') }}</p>
                @endif
            </div>
        </article>

        <article class="tich-card">
            <h3 class="tich-h3">Reason</h3>
            <div class="tich-mt-4">
                <p>{{ $offboarding->reason ?: '-' }}</p>
                @if ($offboarding->termination_reason)
                    <p class="tich-mt-2"><strong>Termination Reason:</strong> {{ $offboarding->termination_reason }}</p>
                @endif
            </div>
        </article>
    </div>

        <div class="tich-card tich-mb-8">
            <div class="tich-flex tich-flex--between tich-flex--start">
                <h3 class="tich-h3">Clearance Checklist</h3>
                @if ($offboarding->status === 'pending')
                    <div class="tich-flex tich-flex--gap tich-flex--center" style="flex-wrap: wrap;">
                        <form method="POST" action="{{ route('hr.offboarding.approve', $offboarding) }}">
                            @csrf
                            <button type="submit" class="tich-btn tich-btn-success">Approve</button>
                        </form>
                        <button type="button" onclick="document.getElementById('reject-form').style.display='block'" class="tich-btn tich-btn-danger">Reject</button>
                    </div>
                    <div id="reject-form" class="tich-mt-4" style="display: none;">
                        <form method="POST" action="{{ route('hr.offboarding.reject', $offboarding) }}">
                            @csrf
                            <textarea name="notes" placeholder="Rejection reason..." class="tich-input" rows="2" required></textarea>
                            <button type="submit" class="tich-btn tich-btn-danger tich-mt-2">Confirm</button>
                        </form>
                    </div>
                @endif

                @if ($offboarding->status === 'approved' && !$offboarding->clearanceItems->where('is_completed', false)->isEmpty())
                    <form method="POST" action="{{ route('hr.offboarding.start-clearance', $offboarding) }}">
                        @csrf
                        <button type="submit" class="tich-btn tich-btn-primary">Start Clearance</button>
                    </form>
                @endif

                @if ($offboarding->status === 'in_progress' && $offboarding->clearanceItems->where('is_completed', false)->isEmpty())
                    <form method="POST" action="{{ route('hr.offboarding.complete-clearance', $offboarding) }}" onsubmit="return confirm('Mark offboarding as completed? This will update staff status.')">
                        @csrf
                        <button type="submit" class="tich-btn tich-btn-success">Complete Clearance</button>
                    </form>
                @endif
            </div>

        <div class="tich-mt-6">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th>Department</th>
                        <th>Item</th>
                        <th>Status</th>
                        <th>Completed By</th>
                        <th>Remarks</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($offboarding->clearanceItems as $item)
                        <tr>
                            <td class="tich-caption">{{ $item->department }}</td>
                            <td>{{ $item->item }}</td>
                            <td>
                                @if ($item->is_completed)
                                    <span class="tich-badge tich-badge--success">Completed</span>
                                @else
                                    <span class="tich-badge tich-badge--warning">Pending</span>
                                @endif
                            </td>
                            <td class="tich-caption">{{ $item->completedBy?->fullName() ?? '-' }}</td>
                            <td class="tich-caption">{{ $item->remarks ?: '-' }}</td>
                            <td>
                                @if (!$item->is_completed && $offboarding->status === 'in_progress')
                                     <form method="POST" action="{{ route('hr.offboarding.complete-item', [$offboarding, $item]) }}" class="tich-flex tich-flex--gap" style="flex-wrap: wrap;">
                                        @csrf
                                        <input type="text" name="remarks" placeholder="Remarks (optional)" class="tich-input" style="width: 150px; padding: 4px 8px; font-size: 12px;">
                                        <button type="submit" class="tich-btn tich-btn-sm tich-btn-success">Complete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        @include('partials.states.table-empty', ['colspan' => 6, 'title' => 'No clearance items', 'icon' => 'inbox'])
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <article class="tich-card tich-mb-8">
        <div class="tich-flex tich-flex--between tich-flex--center" style="flex-wrap: wrap; gap: 0.75rem;">
            <h3 class="tich-h3" style="margin: 0;">Exit questionnaire</h3>
            <a href="{{ route('hr.offboarding.questionnaires.invitations.create', ['staff_id' => $offboarding->staff_id]) }}" class="tich-btn tich-btn-ghost">Send via portal</a>
        </div>
        <p class="tich-caption tich-mt-2">If the employee completed a paper form outside the platform, upload the signed copy here (PDF, Word, or image). You can also attach a file on an existing invitation if they did not use the portal.</p>

        @if (session('success'))
            <div class="tich-alert tich-alert--success tich-mt-4">{{ session('success') }}</div>
        @endif
        @error('paper')
            <div class="tich-alert tich-alert--error tich-mt-4">{{ $message }}</div>
        @enderror

        @if (($questionnaireTemplates ?? collect())->isNotEmpty())
            <form method="POST" action="{{ route('hr.offboarding.questionnaires.invitations.store-paper') }}" enctype="multipart/form-data" class="uf-form tich-mt-4" style="max-width: 36rem;">
                @csrf
                <input type="hidden" name="staff_id" value="{{ $offboarding->staff_id }}">
                <input type="hidden" name="return_offboarding_id" value="{{ $offboarding->id }}">

                <div class="uf-field">
                    <label for="ob_paper_template_id">Template <span class="uf-req">*</span></label>
                    <select name="template_id" id="ob_paper_template_id" class="tich-input" required>
                        <option value="">Select template</option>
                        @foreach ($questionnaireTemplates as $template)
                            <option value="{{ $template->id }}" @selected(old('template_id') == $template->id)>{{ $template->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="uf-field">
                    <label for="ob_paper_file">Signed questionnaire (PDF or scan) <span class="uf-req">*</span></label>
                    <input type="file" name="paper_file" id="ob_paper_file" class="tich-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp,application/pdf" required>
                    <p class="uf-hint">PDF, DOC/DOCX, or image (JPG, PNG, WebP). Max 20 MB.</p>
                </div>

                <div class="uf-field">
                    <label for="ob_paper_notes">Notes (optional)</label>
                    <textarea name="paper_notes" id="ob_paper_notes" class="tich-input" rows="2" maxlength="2000">{{ old('paper_notes') }}</textarea>
                </div>

                <button type="submit" class="tich-btn tich-btn-primary tich-mt-2">Upload paper questionnaire</button>
            </form>
        @else
            <div class="tich-alert tich-alert--warning tich-mt-4">No active questionnaire templates — <a href="{{ route('hr.offboarding.questionnaires.templates.index') }}">create one</a> before uploading.</div>
        @endif

        @if (($questionnaireInvitations ?? collect())->isNotEmpty())
            <div class="tich-table-wrap tich-mt-6">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Template</th>
                            <th>Sent</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($questionnaireInvitations as $qRow)
                            <tr>
                                <td>{{ $qRow->template?->title }}</td>
                                <td class="tich-caption">{{ $qRow->sent_at?->format('d M Y') }}</td>
                                <td>
                                    <span class="tich-badge tich-badge--{{ $qRow->statusBadgeTone() }}">{{ $qRow->statusLabel() }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('hr.offboarding.questionnaires.invitations.show', $qRow) }}" class="tich-btn tich-btn-ghost tich-btn--sm">Open</a>
                                    @if ($qRow->hasPaperFile())
                                        <a href="{{ route('hr.offboarding.questionnaires.invitations.download-paper', $qRow) }}" class="tich-btn tich-btn-ghost tich-btn--sm">Download file</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </article>
@endsection
