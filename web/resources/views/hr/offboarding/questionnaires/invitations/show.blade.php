@extends('layouts.hr')

@section('title', 'Offboarding questionnaire response')

@section('hr-content')
    <x-page-toolbar :title="$invitation->staff?->fullName() ?? 'Questionnaire'" meta="Offboarding exit feedback">
        <x-slot:actions>
            <a href="{{ route('hr.offboarding.questionnaires.invitations.index') }}" class="tich-btn tich-btn-ghost">← All sent</a>
            @if ($invitation->staff)
                <a href="{{ route('hr.staff.show', $invitation->staff) }}" class="tich-btn tich-btn-ghost">Staff profile</a>
            @endif
        </x-slot:actions>
    </x-page-toolbar>

    <section class="tich-leave-hero tich-mt-6 tich-mb-6">
        <div>
            <p class="tich-caption">Exit questionnaire</p>
            <h1 class="tich-leave-hero__title">{{ $invitation->template?->title ?? 'Questionnaire' }}</h1>
            <div class="tich-leave-hero__meta">
                <span class="tich-badge tich-badge--secondary">
                    {{ $invitation->isPaperSubmission() ? 'Offline upload' : 'Employee portal' }}
                </span>
                <span class="tich-badge tich-badge--{{ $invitation->statusBadgeTone() }}">
                    {{ $invitation->statusLabel() }}
                </span>
                @if ($invitation->staff?->employee_number)
                    <span class="tich-caption">{{ $invitation->staff->employee_number }}</span>
                @endif
                @if ($invitation->staff?->employment_category)
                    <span class="tich-caption">{{ $categoryLabels[$invitation->staff->employment_category] ?? \App\Support\EmploymentCategory::label($invitation->staff->employment_category) }}</span>
                @endif
            </div>
        </div>
        <div class="tich-leave-hero__stat">
            <span class="tich-caption">Expected departure</span>
            <span class="tich-leave-hero__stat-value" style="font-size:1.125rem;">
                {{ $prefill['expected_departure_date'] ?? ($invitation->contract?->end_date?->format('d M Y') ?? '-') }}
            </span>
        </div>
    </section>

    @if (session('success'))
        <div class="tich-alert tich-alert--success tich-mt-4">{{ session('success') }}</div>
    @endif
    @error('paper')
        <div class="tich-alert tich-alert--error tich-mt-4">{{ $message }}</div>
    @enderror
    @error('paper_file')
        <div class="tich-alert tich-alert--error tich-mt-4">{{ $message }}</div>
    @enderror

    <div class="tich-grid tich-grid--2 tich-mb-6" style="align-items: start; gap: 1.25rem;">
        <article class="tich-card tich-card--flush">
            <div class="tich-card__head">
                <h2 class="tich-h3">Employee snapshot</h2>
                <p class="tich-caption">Values copied when HR sent the form</p>
            </div>
            <div class="tich-card__body">
                <div class="tich-kv-grid">
                    <div>
                        <span class="tich-kv-grid__label">Name</span>
                        <span class="tich-kv-grid__value">{{ $prefill['employee_name'] ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="tich-kv-grid__label">Employee ID</span>
                        <span class="tich-kv-grid__value">{{ $prefill['employee_number'] ?? '-' }}</span>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <span class="tich-kv-grid__label">Position(s)</span>
                        <span class="tich-kv-grid__value tich-kv-grid__value--block">{{ implode(', ', $prefill['positions'] ?? []) ?: '-' }}</span>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <span class="tich-kv-grid__label">Department(s)</span>
                        <span class="tich-kv-grid__value tich-kv-grid__value--block">{{ implode(', ', $prefill['departments'] ?? []) ?: '-' }}</span>
                    </div>
                    <div>
                        <span class="tich-kv-grid__label">Date joined</span>
                        <span class="tich-kv-grid__value">{{ $prefill['date_joined'] ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="tich-kv-grid__label">Expected departure</span>
                        <span class="tich-kv-grid__value">{{ $prefill['expected_departure_date'] ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </article>

        <article class="tich-card tich-card--flush">
            <div class="tich-card__head">
                <h2 class="tich-h3">Send &amp; workflow</h2>
            </div>
            <div class="tich-card__body">
                <div class="tich-kv-grid">
                    <div>
                        <span class="tich-kv-grid__label">{{ $invitation->isPaperSubmission() ? 'Uploaded by HR' : 'Sent to employee' }}</span>
                        <span class="tich-kv-grid__value">{{ $invitation->sent_at?->format('d M Y, H:i') ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="tich-kv-grid__label">Sent by</span>
                        <span class="tich-kv-grid__value">{{ $invitation->sender?->displayName() ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="tich-kv-grid__label">Submitted</span>
                        <span class="tich-kv-grid__value">
                            @if ($invitation->submitted_at)
                                {{ $invitation->submitted_at->format('d M Y, H:i') }}
                            @else
                                <span class="tich-caption">Not yet</span>
                            @endif
                        </span>
                    </div>
                    @if ($invitation->submission_channel)
                        <div>
                            <span class="tich-kv-grid__label">Channel</span>
                            <span class="tich-kv-grid__value">{{ $invitation->isPaperSubmission() ? 'Paper form (HR upload)' : 'Employee portal' }}</span>
                        </div>
                    @endif
                    <div>
                        <span class="tich-kv-grid__label">{{ $invitation->isPaperSubmission() ? 'Recorded in HR' : 'HR seen' }}</span>
                        <span class="tich-kv-grid__value">
                            @if ($invitation->hr_acknowledged_at)
                                {{ $invitation->hr_acknowledged_at->format('d M Y, H:i') }}
                            @else
                                <span class="tich-caption">Pending first view</span>
                            @endif
                        </span>
                    </div>
                    @if ($invitation->contract)
                        <div style="grid-column: 1 / -1;">
                            <span class="tich-kv-grid__label">Linked contract</span>
                            <span class="tich-kv-grid__value">
                                {{ \App\Support\EmploymentCategory::label($invitation->contract->contract_type) }}
                                @if ($invitation->contract->end_date)
                                    · ends {{ $invitation->contract->end_date->format('d M Y') }}
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </article>
    </div>

    @if ($invitation->hasPaperFile())
        <article class="tich-card tich-mb-6">
            <div class="tich-card__head">
                <h2 class="tich-h3">Paper form on file</h2>
            </div>
            <div class="tich-card__body">
                <p class="tich-caption">
                    {{ $invitation->paperFileDisplayName() }}
                    @if ($invitation->paperUploader)
                        · uploaded by {{ $invitation->paperUploader->displayName() }}
                    @endif
                    @if ($invitation->submitted_at)
                        · {{ $invitation->submitted_at->format('d M Y, H:i') }}
                    @endif
                </p>
                @if ($invitation->paper_upload_notes)
                    <p class="tich-mt-2"><strong>Notes:</strong> {{ $invitation->paper_upload_notes }}</p>
                @endif
                @if (in_array($paperPreviewMime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true))
                    <div class="tich-mt-4" style="border:1px solid var(--tich-border,#e2e6ea);border-radius:4px;overflow:hidden;background:#f8fafc;">
                        @if ($paperPreviewMime === 'application/pdf')
                            <iframe
                                src="{{ route('hr.offboarding.questionnaires.invitations.preview-paper', $invitation) }}"
                                title="Paper questionnaire preview"
                                style="width:100%;height:75vh;border:0;"
                            ></iframe>
                        @else
                            <img
                                src="{{ route('hr.offboarding.questionnaires.invitations.preview-paper', $invitation) }}"
                                alt="Paper questionnaire"
                                style="display:block;max-width:100%;max-height:75vh;margin:auto;object-fit:contain;"
                            >
                        @endif
                    </div>
                @else
                    <p class="tich-caption tich-mt-4">
                        {{ $paperPreviewMime ? 'Preview is unavailable for this file type.' : 'The uploaded file is missing.' }}
                    </p>
                @endif
                <a href="{{ route('hr.offboarding.questionnaires.invitations.download-paper', $invitation) }}" class="tich-btn tich-btn-primary tich-mt-4">Download document</a>
                <form method="POST" action="{{ route('hr.offboarding.questionnaires.invitations.upload-paper', $invitation) }}" enctype="multipart/form-data" class="uf-form tich-mt-4" style="max-width:32rem;">
                    @csrf
                    <div class="uf-field">
                        <label for="replacement-paper-file">Edit uploaded file</label>
                        <input type="file" name="paper_file" id="replacement-paper-file" class="tich-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" required>
                        <p class="uf-hint">Choose a replacement PDF, DOC/DOCX, or image (JPG, PNG, WebP), up to 20 MB.</p>
                        @error('paper_file') <span class="uf-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="uf-field">
                        <label for="replacement-paper-notes">Notes (optional)</label>
                        <textarea name="paper_notes" id="replacement-paper-notes" class="tich-input" rows="2" maxlength="2000">{{ old('paper_notes', $invitation->paper_upload_notes) }}</textarea>
                    </div>
                    <button type="submit" class="tich-btn tich-btn-secondary">Replace questionnaire file</button>
                </form>
            </div>
        </article>
    @elseif ($invitation->isPending())
        <article class="tich-card tich-mb-6">
            <div class="tich-card__head">
                <h2 class="tich-h3">Upload paper form instead</h2>
                <p class="tich-caption">Employee did not use the portal — attach their completed paper questionnaire.</p>
            </div>
            <div class="tich-card__body">
                <form method="POST" action="{{ route('hr.offboarding.questionnaires.invitations.upload-paper', $invitation) }}" enctype="multipart/form-data" class="uf-form" style="max-width: 32rem;">
                    @csrf
                    <div class="uf-field">
                        <label for="pending_paper_file">Document <span class="uf-req">*</span></label>
                        <input type="file" name="paper_file" id="pending_paper_file" class="tich-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp,application/pdf" required>
                        <p class="uf-hint">PDF, DOC/DOCX, or image. Max 20 MB.</p>
                    </div>
                    <div class="uf-field">
                        <label for="pending_paper_notes">Notes (optional)</label>
                        <textarea name="paper_notes" id="pending_paper_notes" class="tich-input" rows="2" maxlength="2000"></textarea>
                    </div>
                    <button type="submit" class="tich-btn tich-btn-secondary">Save paper submission</button>
                </form>
            </div>
        </article>
    @endif

    <article class="tich-card tich-card--flush ob-q-responses-panel">
        <div class="tich-card__head tich-flex tich-flex--between tich-flex--center" style="flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h2 class="tich-h3" style="margin: 0;">Responses</h2>
                <p class="tich-caption">
                    @if ($invitation->isPaperSubmission())
                        Answers are on the uploaded document
                    @elseif ($invitation->status === 'submitted')
                        {{ $invitation->answers->count() }} answer(s) recorded
                    @else
                        Employee has not submitted yet
                    @endif
                </p>
            </div>
            @if ($invitation->isPending())
                <span class="tich-badge tich-badge--warning">Action required from employee</span>
            @endif
        </div>
        <div class="tich-card__body">
            @if ($invitation->isPaperSubmission())
                <div class="ob-q-empty">
                    <p class="tich-h4" style="margin: 0 0 0.35rem;">Recorded as paper submission</p>
                    <p class="tich-caption">HR filed this questionnaire as a document — there are no typed portal answers.</p>
                </div>
            @elseif ($invitation->status !== 'submitted')
                <div class="ob-q-empty">
                    <p class="tich-h4" style="margin: 0 0 0.35rem;">Waiting for submission</p>
                    <p class="tich-caption">The employee will see this questionnaire in their portal. You will be notified when they submit, or upload a paper form above.</p>
                </div>
            @else
                <div class="ob-q-response-list">
                    @foreach ($invitation->template?->questions ?? [] as $question)
                        @php $answer = $invitation->answers->firstWhere('question_id', $question->id); @endphp
                        <div class="ob-q-response-item">
                            <div class="ob-q-response-item__head">
                                <span class="ob-q-response-item__num">{{ $loop->iteration }}</span>
                                <p class="ob-q-response-item__question">{{ $question->question_text }}</p>
                            </div>
                            <div class="ob-q-response-item__answer">
                                {{ $answer?->answer_text ? trim($answer->answer_text) : '—' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </article>

    <style>
        .tich-card--flush .tich-card__head {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--tich-border, #e2e6ea);
        }

        .tich-card--flush .tich-card__body {
            padding: 1.25rem;
        }

        .ob-q-responses-panel.tich-card {
            border: none;
            box-shadow: none;
            background: transparent;
        }

        .ob-q-responses-panel .tich-card__head {
            border-bottom: none;
            padding: 1rem 0 0.75rem;
        }

        .ob-q-responses-panel .tich-card__body {
            padding: 0;
        }

        .ob-q-empty {
            text-align: center;
            padding: 2rem 1rem;
            background: var(--tich-surface-muted, #f0f2f5);
            border-radius: 4px;
            border: 1px dashed var(--tich-border, #c4cad2);
        }

        .ob-q-response-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .ob-q-response-item {
            border: none;
            border-radius: 4px;
            overflow: hidden;
            background: var(--tich-white, #fff);
        }

        .ob-q-response-item__head {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            background: var(--tich-surface-muted, #f8f9fa);
            border-bottom: 1px solid var(--tich-border, #e2e6ea);
        }

        .ob-q-response-item__num {
            flex-shrink: 0;
            width: 1.75rem;
            height: 1.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            border-radius: 4px;
            background: #1565c0;
            color: #fff;
        }

        .ob-q-response-item__question {
            margin: 0;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1.4;
        }

        .ob-q-response-item__answer {
            display: block;
            padding: 1rem;
            font-size: 0.9375rem;
            line-height: 1.5;
            white-space: pre-wrap;
        }

        [data-theme="dark"] .ob-q-empty {
            background: #454b54;
        }

        [data-theme="dark"] .ob-q-response-item {
            background: #2d3239;
        }

        [data-theme="dark"] .ob-q-response-item__head {
            background: #454b54;
        }
    </style>
@endsection