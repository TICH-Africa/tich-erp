@extends('layouts.qa')

@section('title', 'Edit Evaluation Form: ' . $form->title)

@push('scripts')
<script>
    // Drag and drop for sections
    let draggedSection = null;

    function enableSectionDragDrop() {
        const sections = document.querySelectorAll('.section-row');
        sections.forEach(section => {
            section.setAttribute('draggable', 'true');
            section.addEventListener('dragstart', handleSectionDragStart);
            section.addEventListener('dragover', handleSectionDragOver);
            section.addEventListener('drop', handleSectionDrop);
            section.addEventListener('dragend', handleSectionDragEnd);
        });
    }

    function handleSectionDragStart(e) {
        draggedSection = this;
        this.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    }

    function handleSectionDragOver(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        const afterElement = getDragAfterElement(this, e.clientY);
        if (afterElement == null) {
            this.parentNode.appendChild(draggedSection);
        } else {
            this.parentNode.insertBefore(draggedSection, afterElement);
        }
    }

    function handleSectionDrop(e) {
        e.preventDefault();
    }

    function handleSectionDragEnd() {
        this.classList.remove('dragging');
        draggedSection = null;
        updateSectionSortOrders();
    }

    function getDragAfterElement(container, y) {
        const draggableElements = [...container.querySelectorAll('.section-row:not(.dragging)')];
        return draggableElements.reduce((closest, child) => {
            const box = child.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            } else {
                return closest;
            }
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    function updateSectionSortOrders() {
        const sections = document.querySelectorAll('.section-row');
        const sectionIds = Array.from(sections).map((el, index) => {
            el.querySelector('.sort-order-input').value = index + 1;
            return el.dataset.sectionId;
        });
        // Send to server
        fetch('{{ route("qa.course-evaluations.sections.reorder", $form) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({ section_ids: sectionIds }),
        }).then(response => response.json())
          .then(data => console.log('Sections reordered:', data));
    }

    // Drag and drop for questions within a section
    function enableQuestionDragDrop(sectionId) {
        const questions = document.querySelectorAll(`[data-section-id="${sectionId}"] .question-row`);
        questions.forEach(question => {
            question.setAttribute('draggable', 'true');
            question.addEventListener('dragstart', handleQuestionDragStart);
            question.addEventListener('dragover', handleQuestionDragOver);
            question.addEventListener('drop', handleQuestionDrop);
            question.addEventListener('dragend', handleQuestionDragEnd);
        });
    }

    let draggedQuestion = null;

    function handleQuestionDragStart(e) {
        draggedQuestion = this;
        this.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    }

    function handleQuestionDragOver(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        const afterElement = getDragAfterElementQuestion(this, e.clientY);
        if (afterElement == null) {
            this.parentNode.appendChild(draggedQuestion);
        } else {
            this.parentNode.insertBefore(draggedQuestion, afterElement);
        }
    }

    function handleQuestionDrop(e) {
        e.preventDefault();
    }

    function handleQuestionDragEnd() {
        this.classList.remove('dragging');
        draggedQuestion = null;
        updateQuestionSortOrders(this.closest('.section-card'));
    }

    function getDragAfterElementQuestion(container, y) {
        const draggableElements = [...container.querySelectorAll('.question-row:not(.dragging)')];
        return draggableElements.reduce((closest, child) => {
            const box = child.getBoundingClientRect();
            const offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            } else {
                return closest;
            }
        }, { offset: Number.NEGATIVE_INFINITY }).element;
    }

    function updateQuestionSortOrders(sectionCard) {
        const sectionId = sectionCard.dataset.sectionId;
        const questions = sectionCard.querySelectorAll('.question-row');
        const questionIds = Array.from(questions).map((el, index) => {
            el.querySelector('.sort-order-input').value = index + 1;
            return el.dataset.questionId;
        });
        fetch(`{{ route("qa.course-evaluations.questions.reorder", [$form, ":sectionId"]) }}`.replace(':sectionId', sectionId), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({ question_ids: questionIds }),
        }).then(response => response.json())
          .then(data => console.log('Questions reordered:', data));
    }

    // Initialize on load
    document.addEventListener('DOMContentLoaded', function() {
        @if ($canEditQuestions)
        enableSectionDragDrop();
        document.querySelectorAll('.section-card').forEach(card => {
            enableQuestionDragDrop(card.dataset.sectionId);
        });
        @endif
    });

    // Add section form handling
    document.getElementById('add-section-form')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('{{ route("qa.course-evaluations.sections.store", $form) }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: formData,
        }).then(response => {
            if (response.ok) {
                window.location.reload();
            }
        });
    });

</script>
@endpush

@push('styles')
<style>
    #addSectionModal, [id^="addQuestionModal"] {
        position: fixed;
        inset: 0;
        z-index: 1060;
        display: none;
        overflow-y: auto;
        padding: 1.5rem;
        background: rgba(25, 34, 43, .55);
    }
    #addSectionModal.show, [id^="addQuestionModal"].show {
        display: flex;
        align-items: center;
        justify-content: center;
    }
    #addSectionModal .modal-dialog, [id^="addQuestionModal"] .modal-dialog {
        width: min(100%, 38rem);
        margin: auto;
    }
    [id^="addQuestionModal"] .modal-dialog.modal-lg { width: min(100%, 52rem); }
    #addSectionModal .modal-content, [id^="addQuestionModal"] .modal-content {
        overflow: hidden;
        border: 1px solid #e2e4e5;
        border-radius: 8px;
        background: #fff;
        color: #374151;
        box-shadow: 0 1rem 2.5rem rgba(0, 0, 0, .2);
    }
    #addSectionModal .modal-header, [id^="addQuestionModal"] .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1rem 1.25rem;
        background: #1669a6;
        color: #fff;
    }
    [id^="addQuestionModal"] .question-card { padding: 1rem; border: 1px solid #e2e4e5; border-radius: 6px; background: #fff; }
    [id^="addQuestionModal"] .question-cards { display: grid; gap: 1rem; }
    [id^="addQuestionModal"] .grid-preview-wrap { padding: .875rem; border: 1px solid #e2e4e5; border-radius: 6px; background: #f8f9fa; }
    [id^="addQuestionModal"] .grid-preview-table { width: 100%; min-width: 34rem; border-collapse: separate; border-spacing: 0 .35rem; }
    [id^="addQuestionModal"] .grid-preview-table th, [id^="addQuestionModal"] .grid-preview-table td { padding: .65rem .5rem; text-align: center; }
    [id^="addQuestionModal"] .grid-preview-table thead th { color: #374151; font-weight: 600; }
    [id^="addQuestionModal"] .grid-preview-table tbody th, [id^="addQuestionModal"] .grid-preview-table tbody td { background: #fff; }
    [id^="addQuestionModal"] .grid-preview-table tbody th { text-align: left; font-weight: 500; }
    .grid-preview-radio { display: inline-block; width: 1rem; height: 1rem; border: 2px solid #6b7280; border-radius: 50%; }
    .grid-preview-empty { color: #6b7280; text-align: left !important; }
    .qa-save-spinner { display:inline-block; width:.85rem; height:.85rem; margin-right:.4rem; border:2px solid rgba(255,255,255,.45); border-top-color:#fff; border-radius:50%; animation:qa-save-spin .7s linear infinite; vertical-align:-.12rem; }
    @keyframes qa-save-spin { to { transform:rotate(360deg); } }
    #addSectionModal .modal-title, [id^="addQuestionModal"] .modal-title { margin: 0; color: inherit; font-size: 1rem; }
    #addSectionModal .modal-body, [id^="addQuestionModal"] .modal-body { max-height: min(70vh, 42rem); overflow-y: auto; padding: 1.25rem; }
    #addSectionModal .modal-footer, [id^="addQuestionModal"] .modal-footer { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .5rem; padding: 0 1.25rem 1.25rem; }
    #addSectionModal .btn-close, [id^="addQuestionModal"] .btn-close { border: 0; background: transparent; color: inherit; font-size: 1.5rem; cursor: pointer; }
    #addSectionModal .btn-close::before, [id^="addQuestionModal"] .btn-close::before { content: "x"; }
    body.modal-open { overflow: hidden; }
    #addSectionModal .tich-textarea, [id^="addQuestionModal"] .tich-textarea { min-height: 5rem; background: #fff; color: #374151; border: 1px solid #d1d5db; border-radius: 4px; padding: .625rem .75rem; }
    .qa-semester-options { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.55rem; max-height:18rem; overflow-y:auto; padding:.25rem; }
    .qa-semester-option { display:flex; align-items:flex-start; gap:.65rem; padding:.7rem .8rem; border:1px solid #d9e1e8; border-radius:8px; background:#fff; cursor:pointer; }
    .qa-semester-option:hover { border-color:#6ba932; background:#f8fbf5; }
    .qa-semester-option input { flex:0 0 auto; margin:.2rem 0 0; accent-color:#68a82f; }
    .qa-semester-option span { color:#263b50; font-weight:600; line-height:1.35; }
    .qa-semester-option small { display:block; margin-top:.2rem; color:#66768a; font-weight:400; }
    @media(max-width:640px) { .qa-semester-options { grid-template-columns:1fr; } }
    @media (max-width: 640px) { #addSectionModal, [id^="addQuestionModal"] { padding: .75rem; } }
</style>
@endpush
@section('qa-content')
<div class="tich-container">
    <div class="tich-page-header tich-flex tich-flex--between tich-flex--wrap tich-gap-4">
        <div>
            <h1 class="tich-h2">Edit: {{ $form->title }}</h1>
            <p class="tich-caption tich-mt-1">Manage sections, questions, and settings for this evaluation form.</p>
        </div>
        <div class="tich-flex tich-flex--gap-2">
            @if ($form->isEditable())
                <form action="{{ route('qa.course-evaluations.publish', $form) }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="tich-btn tich-btn-success" onclick="return confirm('Publish this evaluation form?')">
                        <svg class="tich-icon tich-icon--sm" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        Publish
                    </button>
                </form>
            @endif
            <a href="{{ route('qa.course-evaluations.reports', $form) }}" class="tich-btn tich-btn-outline">
                Reports
            </a>
        </div>
    </div>

    @if ($form->isEditable() && !$canEditQuestions)
        <div class="tich-alert tich-alert-info tich-mt-4" role="status">
            Existing student responses are preserved. You can change form settings and semester targets, but question content is locked so saved answers remain valid.
        </div>
    @endif

    <!-- Form Settings -->
    <div class="tich-card tich-mt-4">
        <h3 class="tich-h4 tich-mb-4">Form Settings</h3>
        <form action="{{ route('qa.course-evaluations.update', $form) }}" method="POST" class="tich-grid tich-grid--2 tich-gap-4">
            @csrf
            @method('PUT')

            <div class="tich-form-group">
                <label for="title" class="tich-label">Title <span class="tich-text-danger">*</span></label>
                <input type="text" id="title" name="title" class="tich-input" required maxlength="200" value="{{ $form->title }}">
            </div>

            <div class="tich-form-group">
                <span class="tich-label">Semesters <span class="tich-text-danger">*</span></span>
                <div class="qa-semester-options" role="group" aria-label="Select one or more semesters">
                    @foreach ($semesters as $semester)
                        @php($progressionSemester = max(1, (int) $semester->semester_number))
                        @php($oldSemesterIds = array_map('intval', old('semester_ids', $selectedSemesterIds)))
                        <label class="qa-semester-option" for="semester-{{ $semester->id }}">
                            <input id="semester-{{ $semester->id }}" type="checkbox" name="semester_ids[]" value="{{ $semester->id }}" @checked(in_array((int) $semester->id, $oldSemesterIds, true))>
                            <span>Year {{ (int) ceil($progressionSemester / 3) }} — Semester {{ (($progressionSemester - 1) % 3) + 1 }}
                                @if ($semester->academicYear)<small>{{ $semester->academicYear->year_label }}</small>@endif
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('semester_ids')<small class="tich-text-danger">{{ $message }}</small>@enderror
            </div>

            <div class="tich-form-group tich-col-span-2">
                <label for="description" class="tich-label">Description</label>
                <textarea id="description" name="description" class="tich-textarea" rows="3" style="background-color:#fff;color:#374151;border:1px solid #d1d5db;">{{ $form->description }}</textarea>
            </div>

            <div class="tich-form-group">
                <label for="opens_at" class="tich-label">Opens At</label>
                <input type="datetime-local" id="opens_at" name="opens_at" class="tich-input" value="{{ $form->opens_at?->format('Y-m-d\TH:i') }}">
            </div>

            <div class="tich-form-group">
                <label for="closes_at" class="tich-label">Closes At</label>
                <input type="datetime-local" id="closes_at" name="closes_at" class="tich-input" value="{{ $form->closes_at?->format('Y-m-d\TH:i') }}">
            </div>

            <div class="tich-col-span-2 tich-mt-2" style="display:flex;flex-direction:column;align-items:flex-start;gap:.75rem;">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="checkbox" name="is_anonymous" value="1" {{ $form->is_anonymous ? 'checked' : '' }} class="tich-checkbox" style="flex:0 0 auto;margin:0;" {{ !$form->isEditable() ? 'disabled' : '' }}>
                    <span class="tich-label tich-mb-0">Anonymous submissions</span>
                </label>

                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="checkbox" name="allow_multiple_submissions" value="1" {{ $form->allow_multiple_submissions ? 'checked' : '' }} class="tich-checkbox" style="flex:0 0 auto;margin:0;" {{ !$form->isEditable() ? 'disabled' : '' }}>
                    <span class="tich-label tich-mb-0">Allow multiple submissions</span>
                </label>
            </div>

            <div class="tich-flex tich-flex--gap-4 tich-col-span-2 tich-mt-4 tich-border-t tich-pt-4">
                @if ($form->isEditable())
                    <button type="submit" class="tich-btn tich-btn-primary">Save Settings</button>
                @endif
                <span class="tich-caption tich-flex tich-flex--items-center tich-text-muted">
                    Status: <strong class="tich-text-{{ $form->status === 'published' ? 'success' : ($form->status === 'closed' ? 'danger' : 'info') }}">{{ ucfirst($form->status) }}</strong>
                </span>
            </div>
        </form>
    </div>

    <!-- Sections & Questions -->
    <div class="tich-mt-6">
        <div class="tich-flex tich-flex--between tich-mb-4">
            <h3 class="tich-h4">Sections & Questions</h3>
            @if ($canEditQuestions)
                <button type="button" class="tich-btn tich-btn-primary tich-btn--sm" data-bs-toggle="modal" data-bs-target="#addSectionModal">Add Section</button>
            @endif
        </div>

        @if ($form->sections->isEmpty())
            <div class="tich-card">
                @include('partials.states.empty', [
                    'title' => 'No sections yet',
                    'description' => 'Create sections to organize your evaluation questions.',
                    'icon' => 'inbox',
                    'inline' => true,
                ])
            </div>
        @else
            <div class="tich-card" id="sectionsContainer">
                <div class="tich-table-wrap">
                    <table class="tich-admin-table">
                        <thead>
                            <tr>
                                <th style="width: 60px;">Order</th>
                                <th>Section</th>
                                <th>Questions</th>
                                <th style="width: 150px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="sectionsList">
                            @foreach ($form->sections as $section)
                                <tr class="section-row" data-section-id="{{ $section->id }}" draggable="true">
                                    <td>
                                        <input type="hidden" class="sort-order-input" value="{{ $section->sort_order }}">
                                        <span class="tich-text-muted drag-handle" style="cursor: grab;">⋮⋮</span>
                                        {{ $section->sort_order }}
                                    </td>
                                    <td>
                                        <strong>{{ $section->title }}</strong>
                                        @if ($section->description)
                                            <span class="tich-caption tich-text-muted" style="display:block;">{{ Str::limit($section->description, 100) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="tich-badge tich-badge--info">{{ $section->questions->count() }} questions</span>
                                    </td>
                                    <td>
                                        <div class="tich-flex tich-flex--gap-2">
                                            @if ($canEditQuestions)
                                                <button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" data-bs-toggle="modal" data-bs-target="#addQuestionModal{{ $section->id }}">
                                                    Add Question
                                                </button>
                                                <form action="{{ route('qa.course-evaluations.sections.destroy', [$form, $section]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this section and all its questions?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="tich-btn tich-btn-danger tich-btn--sm">Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>

                                <!-- Questions for this section -->
                                @if ($section->questions->isNotEmpty())
                                    @foreach ($section->questions as $question)
                                        <tr class="question-row" data-question-id="{{ $question->id }}" data-section-id="{{ $section->id }}" style="background: #fafafa;">
                                            <td colspan="4" style="padding: 0;">
                                                <div class="question-card" style="padding: 16px; border-top: 1px solid #eee;">
                                                    <div class="tich-flex tich-flex--between tich-flex--gap-4 tich-mb-3">
                                                        <div class="tich-flex tich-flex--items-center tich-flex--gap-3 tich-flex-1">
                                                            <span class="tich-text-muted drag-handle" style="cursor: grab;">⋮⋮</span>
                                                            <span class="tich-badge tich-badge--{{ $question->type === 'grid' ? 'warning' : ($question->type === 'scale' ? 'info' : 'secondary') }}">
                                                                {{ ucfirst(str_replace('_', ' ', $question->type)) }}
                                                            </span>
                                                            <strong>{{ Str::limit($question->question_text, 80) }}</strong>
                                                            @if ($question->is_required)
                                                                <span class="tich-badge tich-badge--danger">Required</span>
                                                            @endif
                                                            @if (!$question->is_active)
                                                                <span class="tich-badge tich-badge--muted">Inactive</span>
                                                            @endif
                                                        </div>
                                                        <div class="tich-flex tich-flex--gap-2">
                                                            @if ($canEditQuestions)
                                                                <button type="button" class="tich-btn tich-btn-outline tich-btn--sm" onclick="editQuestion({{ $question->id }})">Edit</button>
                                                                <form action="{{ route('qa.course-evaluations.questions.destroy', [$form, $question]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this question?')">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="tich-btn tich-btn-danger tich-btn--sm">Delete</button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    @if ($question->help_text)
                                                        <p class="tich-caption tich-text-muted tich-mb-2">{{ $question->help_text }}</p>
                                                    @endif
                                                    <div class="tich-flex tich-flex--gap-4 tich-text-sm tich-text-muted">
                                                        @if ($question->type === 'scale')
                                                            <span>Scale: {{ $question->getScaleMin() }} – {{ $question->getScaleMax() }}</span>
                                                        @endif
                                                        @if (in_array($question->type, ['picker', 'dropdown', 'checkbox']))
                                                            <span>{{ count($question->getOptions()) }} options</span>
                                                        @endif
                                                        @if ($question->type === 'grid')
                                                            <span>{{ count($question->getGridRows()) }} rows × {{ count($question->getGridColumns()) }} cols</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @else
                                    <tr class="question-row" data-section-id="{{ $section->id }}">
                                        <td colspan="4" style="padding: 16px; text-align: center; color: #999;">
                                            No questions in this section yet.
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>

<!-- Add Section Modal -->
<div class="modal fade" id="addSectionModal" tabindex="-1" aria-hidden="true" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="add-section-form" action="{{ route('qa.course-evaluations.sections.store', $form) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Section</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="tich-form-group">
                        <label for="section_title" class="tich-label">Section title <span class="tich-text-danger">*</span></label>
                        <input type="text" id="section_title" name="title" class="tich-input" required maxlength="200" autocomplete="off">
                    </div>
                    <div class="tich-form-group">
                        <label for="section_description" class="tich-label">Section description</label>
                        <textarea id="section_description" name="description" class="tich-textarea" rows="3" autocomplete="off" style="background-color:#fff;color:#374151;border:1px solid #d1d5db;"></textarea>
                    </div>
                    <div class="tich-form-group">
                        <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                            <input type="checkbox" name="is_required" value="1" class="tich-checkbox">
                            <span class="tich-label tich-mb-0">This section is required</span>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="tich-btn tich-btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="tich-btn tich-btn-primary">Add Section</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Question dialogs, one per section -->
@foreach ($form->sections as $section)
    <div class="modal fade" id="addQuestionModal{{ $section->id }}" tabindex="-1" aria-hidden="true" role="dialog">
        <div class="modal-dialog modal-lg"><div class="modal-content">
            <form class="add-question-form" action="{{ route('qa.course-evaluations.questions.store', [$form, $section]) }}" method="POST">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Add Questions to "{{ $section->title }}"</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    <div id="questionCards{{ $section->id }}" class="question-cards" data-section-id="{{ $section->id }}">
                        <div class="question-card" data-question-index="0" data-section-id="{{ $section->id }}">
                            <div class="tich-form-group">
                                <label for="question_type{{ $section->id }}" class="tich-label">Question type <span class="tich-text-danger">*</span></label>
                                <select id="question_type{{ $section->id }}" name="questions[0][type]" class="tich-select" required>
                                    @foreach ($questionTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                                </select>
                            </div>
                            <div class="tich-form-group">
                                <label for="question_text{{ $section->id }}" class="tich-label">Question <span class="tich-text-danger">*</span></label>
                                <textarea id="question_text{{ $section->id }}" name="questions[0][question_text]" class="tich-textarea" rows="3" required placeholder="Enter your question..." style="background:#fff;color:#374151;border:1px solid #d1d5db;"></textarea>
                            </div>
                            <div class="answer-options-container" style="display:none;">
                                <h6 class="tich-h6 tich-mb-1">Answer choices</h6><p class="tich-caption tich-mb-2">Add the choices respondents can select.</p>
                                <div class="answer-options">
                                    <div class="option-row tich-flex tich-flex--gap-2 tich-mb-2" data-option-index="0"><input type="text" name="questions[0][options][0][label]" class="tich-input tich-flex-1" placeholder="Choice 1" required><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="this.closest('.option-row').remove()">Remove</button></div>
                                    <div class="option-row tich-flex tich-flex--gap-2 tich-mb-2" data-option-index="1"><input type="text" name="questions[0][options][1][label]" class="tich-input tich-flex-1" placeholder="Choice 2" required><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="this.closest('.option-row').remove()">Remove</button></div>
                                </div>
                                <button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="addOption(this)">Add choice</button>
                            </div>
                            <div class="grid-options-container" style="display:none;">
                                <h6 class="tich-h6 tich-mb-1">Statements (rows)</h6>
                                <p class="tich-caption tich-mb-2">Add one statement for each row in the student evaluation.</p>
                                <div class="grid-rows">
                                    <div class="grid-row tich-flex tich-flex--gap-2 tich-mb-2" data-row-index="0">
                                        <input type="text" name="questions[0][options][rows][0][label]" class="tich-input tich-flex-1" placeholder="e.g. The lecturer was well prepared and organized" required>
                                        <button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="removeGridItem(this, '.grid-row')">Remove</button>
                                    </div>
                                </div>
                                <button type="button" class="tich-btn tich-btn-secondary tich-btn--sm tich-mb-4" onclick="addGridRow(this)">Add statement</button>

                                <h6 class="tich-h6 tich-mb-1">Response choices (columns)</h6>
                                <p class="tich-caption tich-mb-2">Students choose one response for each statement. Edit these labels or add more.</p>
                                <div class="grid-columns">
                                    <div class="grid-col tich-flex tich-flex--gap-2 tich-mb-2" data-col-index="0"><input type="text" name="questions[0][options][columns][0][label]" class="tich-input tich-flex-1" value="Strongly Agree" required><input type="number" name="questions[0][options][columns][0][score]" class="tich-input" style="width:6rem;" value="4" aria-label="Strongly Agree score"><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="removeGridItem(this, '.grid-col')">Remove</button></div>
                                    <div class="grid-col tich-flex tich-flex--gap-2 tich-mb-2" data-col-index="1"><input type="text" name="questions[0][options][columns][1][label]" class="tich-input tich-flex-1" value="Agree" required><input type="number" name="questions[0][options][columns][1][score]" class="tich-input" style="width:6rem;" value="3" aria-label="Agree score"><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="removeGridItem(this, '.grid-col')">Remove</button></div>
                                    <div class="grid-col tich-flex tich-flex--gap-2 tich-mb-2" data-col-index="2"><input type="text" name="questions[0][options][columns][2][label]" class="tich-input tich-flex-1" value="Neutral" required><input type="number" name="questions[0][options][columns][2][score]" class="tich-input" style="width:6rem;" value="2" aria-label="Neutral score"><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="removeGridItem(this, '.grid-col')">Remove</button></div>
                                    <div class="grid-col tich-flex tich-flex--gap-2 tich-mb-2" data-col-index="3"><input type="text" name="questions[0][options][columns][3][label]" class="tich-input tich-flex-1" value="Disagree" required><input type="number" name="questions[0][options][columns][3][score]" class="tich-input" style="width:6rem;" value="1" aria-label="Disagree score"><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="removeGridItem(this, '.grid-col')">Remove</button></div>
                                </div>
                                <button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="addGridCol(this)">Add response choice</button>

                                <div class="grid-preview-wrap tich-mt-4">
                                    <h6 class="tich-h6 tich-mb-2">Student view preview</h6>
                                    <div class="tich-table-wrap">
                                        <table class="grid-preview-table"><thead></thead><tbody></tbody></table>
                                    </div>
                                </div>
                            </div>                            <div class="scale-options-container" style="display:none;">
                                <h6 class="tich-h6 tich-mb-2">Rating scale</h6>
                                <div class="tich-grid tich-grid--2 tich-gap-3">
                                    <label class="tich-form-group"><span class="tich-label">Minimum</span><input type="number" name="questions[0][options][min]" class="tich-input" value="1" min="0"></label>
                                    <label class="tich-form-group"><span class="tich-label">Maximum</span><input type="number" name="questions[0][options][max]" class="tich-input" value="5" min="1"></label>
                                </div>
                            </div>
                            <label class="tich-mt-3" style="display:flex;align-items:center;gap:.5rem;cursor:pointer;"><input type="checkbox" name="questions[0][is_required]" value="1" class="tich-checkbox" style="flex:0 0 auto;margin:0;"><span class="tich-label tich-mb-0">Required question</span></label>
                            <button type="button" class="tich-btn tich-btn-danger tich-btn--sm remove-question-button tich-mt-3" onclick="removeQuestionCard(this)" hidden>Remove question</button>
                        </div>
                    </div>
                    <button type="button" class="tich-btn tich-btn-blue tich-btn--sm tich-mt-3" onclick="addQuestionCard('{{ $section->id }}')">Add another question</button>
                </div>
                <div class="modal-footer"><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="tich-btn tich-btn-primary tich-btn--sm"><span class="save-question-label">Save questions</span></button></div>
            </form>
        </div></div>
    </div>
@endforeach
<script>
    function onQuestionTypeChange(select) {
        const card = select.closest('.question-card');
        if (!card) return;
        const show = (selector, visible) => {
            const container = card.querySelector(selector);
            if (!container) return;
            container.style.display = visible ? 'block' : 'none';
            container.querySelectorAll('input, select, textarea').forEach((input) => { input.disabled = !visible; });
        };
        show('.answer-options-container', ['picker', 'dropdown', 'checkbox'].includes(select.value));
        show('.grid-options-container', select.value === 'grid');
        show('.scale-options-container', select.value === 'scale');
        if (select.value === 'grid') renderGridPreview(card);
    }
    document.addEventListener('change', (event) => {
        if (event.target.matches('.question-card select[name$="[type]"]')) onQuestionTypeChange(event.target);
    });

    document.addEventListener('input', (event) => {
        if (event.target.matches('.grid-rows input, .grid-columns input')) renderGridPreview(event.target.closest('.question-card'));
    });
    function renderGridPreview(card) {
        const table = card.querySelector('.grid-preview-table');
        if (!table) return;
        const thead = table.querySelector('thead');
        const tbody = table.querySelector('tbody');
        thead.replaceChildren();
        tbody.replaceChildren();
        const statements = Array.from(card.querySelectorAll('.grid-rows input[type="text"]'), (input) => input.value.trim()).filter(Boolean);
        const choices = Array.from(card.querySelectorAll('.grid-columns input[type="text"]'), (input) => input.value.trim()).filter(Boolean);
        if (!statements.length || !choices.length) {
            const row = tbody.insertRow();
            const cell = row.insertCell();
            cell.colSpan = Math.max(1, choices.length + 1);
            cell.className = 'grid-preview-empty';
            cell.textContent = 'Add at least one statement and one response choice to preview the grid.';
            return;
        }
        const header = thead.insertRow();
        const statementHeader = document.createElement('th');
        statementHeader.scope = 'col';
        statementHeader.textContent = 'Statement';
        header.appendChild(statementHeader);
        choices.forEach((choice) => {
            const th = document.createElement('th');
            th.scope = 'col';
            th.textContent = choice;
            header.appendChild(th);
        });
        statements.forEach((statement) => {
            const row = tbody.insertRow();
            const label = document.createElement('th');
            label.scope = 'row';
            label.textContent = statement;
            row.appendChild(label);
            choices.forEach(() => {
                const cell = row.insertCell();
                const radio = document.createElement('span');
                radio.className = 'grid-preview-radio';
                radio.setAttribute('aria-hidden', 'true');
                cell.appendChild(radio);
            });
        });
    }

    function removeGridItem(button, selector) {
        const card = button.closest('.question-card');
        button.closest(selector)?.remove();
        renderGridPreview(card);
    }


    function setQuestionCardIndex(card, index) {
        card.dataset.questionIndex = index;
        card.querySelectorAll('[name]').forEach((input) => {
            input.name = input.name.replace(/^questions\[\d+\]/, `questions[${index}]`);
        });
        const ids = new Map();
        card.querySelectorAll('[id]').forEach((element) => {
            const previous = element.id;
            element.id = `${previous.replace(/_q\d+$/, '')}_q${index}`;
            ids.set(previous, element.id);
        });
        card.querySelectorAll('label[for]').forEach((label) => {
            if (ids.has(label.htmlFor)) label.htmlFor = ids.get(label.htmlFor);
        });
        card.querySelectorAll('.option-row').forEach((row, i) => { row.dataset.optionIndex = i; });
        card.querySelectorAll('.grid-row').forEach((row, i) => { row.dataset.rowIndex = i; });
        card.querySelectorAll('.grid-col').forEach((col, i) => { col.dataset.colIndex = i; });
    }
    function addQuestionCard(sectionId) {
        const cards = document.getElementById(`questionCards${sectionId}`);
        const source = cards.querySelector('.question-card');
        const card = source.cloneNode(true);
        const clonedSelect = card.querySelector('select[name$="[type]"]');
        const clonedWrapper = clonedSelect?.closest('.tich-dropdown');
        if (clonedWrapper) {
            clonedWrapper.parentNode.insertBefore(clonedSelect, clonedWrapper);
            clonedWrapper.remove();
            clonedSelect.classList.remove('tich-dropdown__native');
            delete clonedSelect.dataset.tichDropdownEnhanced;
        }
        const index = cards.querySelectorAll('.question-card').length;
        card.querySelectorAll('input, textarea').forEach((input) => {
            if (input.type === 'checkbox') input.checked = false;
            else input.value = input.type === 'number' ? input.defaultValue : '';
        });
        card.querySelectorAll('select').forEach((select) => { select.selectedIndex = 0; });
        setQuestionCardIndex(card, index);
        cards.appendChild(card);
        window.TichSelect?.refresh();
        cards.querySelectorAll('.remove-question-button').forEach((button) => { button.hidden = false; });
        onQuestionTypeChange(card.querySelector('select[name$="[type]"]'));
    }

    function removeQuestionCard(button) {
        const card = button.closest('.question-card');
        const cards = card.parentElement;
        card.remove();
        cards.querySelectorAll('.question-card').forEach((item, index) => setQuestionCardIndex(item, index));
        if (cards.querySelectorAll('.question-card').length === 1) {
            cards.querySelector('.remove-question-button').hidden = true;
        }
    }

    function nextRowIndex(container, selector, attribute) {
        const indices = Array.from(container.querySelectorAll(selector), (row) => Number(row.dataset[attribute]));
        return indices.length ? Math.max(...indices) + 1 : 0;
    }

    function addOption(button) {
        const card = button.closest('.question-card');
        const container = card.querySelector('.answer-options');
        const index = nextRowIndex(container, '.option-row', 'optionIndex');
        const questionIndex = card.dataset.questionIndex;
        const row = document.createElement('div');
        row.className = 'option-row tich-flex tich-flex--gap-2 tich-mb-2';
        row.dataset.optionIndex = index;
        row.innerHTML = `<input type="text" name="questions[${questionIndex}][options][${index}][label]" class="tich-input tich-flex-1" placeholder="Choice ${index + 1}" required><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="this.closest('.option-row').remove()">Remove</button>`;
        container.appendChild(row);
    }

    function addGridRow(button) {
        const card = button.closest('.question-card');
        const container = card.querySelector('.grid-rows');
        const index = nextRowIndex(container, '.grid-row', 'rowIndex');
        const questionIndex = card.dataset.questionIndex;
        const row = document.createElement('div');
        row.className = 'grid-row tich-flex tich-flex--gap-2 tich-mb-2';
        row.dataset.rowIndex = index;
        row.innerHTML = `<input type="text" name="questions[${questionIndex}][options][rows][${index}][label]" class="tich-input tich-flex-1" placeholder="Statement" required><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="removeGridItem(this, '.grid-row')">Remove</button>`;
        container.appendChild(row);
        renderGridPreview(card);
    }

    function addGridCol(button) {
        const card = button.closest('.question-card');
        const container = card.querySelector('.grid-columns');
        const index = nextRowIndex(container, '.grid-col', 'colIndex');
        const questionIndex = card.dataset.questionIndex;
        const row = document.createElement('div');
        row.className = 'grid-col tich-flex tich-flex--gap-2 tich-mb-2';
        row.dataset.colIndex = index;
        row.innerHTML = `<input type="text" name="questions[${questionIndex}][options][columns][${index}][label]" class="tich-input tich-flex-1" placeholder="Choice" required><input type="number" name="questions[${questionIndex}][options][columns][${index}][score]" class="tich-input" style="width:6rem;" placeholder="Score" value="1"><button type="button" class="tich-btn tich-btn-secondary tich-btn--sm" onclick="removeGridItem(this, '.grid-col')">Remove</button>`;
        container.appendChild(row);
        renderGridPreview(card);
    }
    function editQuestion(questionId) {
        // TODO: Implement edit question modal
        alert('Edit question functionality - to be implemented');
    }

    (() => {
        const closeModal = (modal) => {
            if (!modal) return;
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
        };
        document.addEventListener('click', (event) => {
            const opener = event.target.closest('[data-bs-toggle="modal"][data-bs-target]');
            if (opener) {
                const modal = document.querySelector(opener.getAttribute('data-bs-target'));
                if (modal) {
                    modal.classList.add('show');
                    modal.setAttribute('aria-hidden', 'false');
                    document.body.classList.add('modal-open');
                    modal.querySelectorAll('.question-card select[name$="[type]"]')?.forEach(onQuestionTypeChange);
                    modal.querySelector('input:not([type="hidden"]), select, textarea')?.focus({ preventScroll: true });
                }
                return;
            }
            const closer = event.target.closest('[data-bs-dismiss="modal"]');
            if (closer) {
                closeModal(closer.closest('.modal'));
                return;
            }
            if (event.target.matches('#addSectionModal, [id^="addQuestionModal"]')) closeModal(event.target);
        });
        document.addEventListener('submit', (event) => {
            const form = event.target.closest('.add-question-form');
            if (!form) return;
            const button = form.querySelector('button[type="submit"]');
            if (!button) return;
            button.disabled = true;
            button.innerHTML = '<span class="qa-save-spinner" aria-hidden="true"></span>Saving questions...';
        });        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            closeModal(document.querySelector('#addSectionModal.show, [id^="addQuestionModal"].show'));
        });
    })();</script>
@endsection
