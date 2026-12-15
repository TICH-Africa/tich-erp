@extends('layouts.qa')

@section('title', 'Create Evaluation Form')

@push('styles')
<style>
.qa-semester-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem;max-height:18rem;overflow-y:auto;padding:.25rem}
.qa-semester-option{display:flex;align-items:flex-start;gap:.65rem;padding:.7rem .8rem;border:1px solid #d9e1e8;border-radius:8px;background:#fff;cursor:pointer}
.qa-semester-option:hover{border-color:#6ba932;background:#f8fbf5}
.qa-semester-option input{flex:0 0 auto;margin:.2rem 0 0;accent-color:#68a82f}
.qa-semester-option span{color:#263b50;font-weight:600;line-height:1.35}
.qa-semester-option small{display:block;margin-top:.2rem;color:#66768a;font-weight:400}
@media(max-width:640px){.qa-semester-options{grid-template-columns:1fr}}
</style>
@endpush

@section('qa-content')
<div class="tich-container">
    <div class="tich-page-header">
        <h1 class="tich-h2">Create Evaluation Form</h1>
        <p class="tich-caption tich-mt-1">Create a new QA course evaluation form.</p>
    </div>

    <div class="tich-card tich-mt-4">
        <form action="{{ route('qa.course-evaluations.store') }}" method="POST">
            @csrf

            <div class="tich-grid tich-grid--2 tich-gap-4">
                <div class="tich-form-group">
                    <label for="title" class="tich-label">Title <span class="tich-text-danger">*</span></label>
                    <input type="text" id="title" name="title" class="tich-input" required maxlength="200"
                           placeholder="e.g., End of Semester Course Evaluation 2024/2025">
                </div>

                <div class="tich-form-group">
                    <span class="tich-label">Semesters <span class="tich-text-danger">*</span></span>
                    <div class="qa-semester-options" role="group" aria-label="Select one or more semesters">
                        @foreach ($semesters as $semester)
                            @php($progressionSemester = max(1, (int) $semester->semester_number))
                            <label class="qa-semester-option" for="semester-{{ $semester->id }}">
                                <input id="semester-{{ $semester->id }}" type="checkbox" name="semester_ids[]" value="{{ $semester->id }}" @checked(in_array((int) $semester->id, array_map('intval', old('semester_ids', [])), true))>
                                <span>Year {{ (int) ceil($progressionSemester / 3) }} — Semester {{ (($progressionSemester - 1) % 3) + 1 }}
                                    @if ($semester->academicYear)<small>{{ $semester->academicYear->year_label }}</small>@endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('semester_ids')<small class="tich-text-danger">{{ $message }}</small>@enderror
                </div>
            </div>

            <div class="tich-form-group tich-mt-4">
                <label for="description" class="tich-label">Description</label>
                <textarea id="description" name="description" class="tich-textarea" rows="4" style="background-color:#fff;color:#374151;border:1px solid #d1d5db;"
                          placeholder="Optional description of this evaluation form..."></textarea>
            </div>

            <div class="tich-grid tich-grid--2 tich-gap-4 tich-mt-4">
                <div class="tich-form-group">
                    <label for="opens_at" class="tich-label">Opens At</label>
                    <input type="datetime-local" id="opens_at" name="opens_at" class="tich-input">
                </div>

                <div class="tich-form-group">
                    <label for="closes_at" class="tich-label">Closes At</label>
                    <input type="datetime-local" id="closes_at" name="closes_at" class="tich-input">
                </div>
            </div>

            <div class="tich-mt-4" style="display:flex;flex-direction:column;align-items:flex-start;gap:.75rem;">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="checkbox" name="is_anonymous" value="1" checked class="tich-checkbox" style="flex:0 0 auto;margin:0;">
                    <span class="tich-label tich-mb-0">Anonymous submissions (student identity hidden from reports)</span>
                </label>

                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="checkbox" name="allow_multiple_submissions" value="1" class="tich-checkbox" style="flex:0 0 auto;margin:0;">
                    <span class="tich-label tich-mb-0">Allow multiple submissions per student</span>
                </label>
            </div>

            <div class="tich-flex tich-flex--gap-2 tich-mt-6 tich-border-t tich-pt-4">
                <button type="submit" class="tich-btn tich-btn-primary tich-btn--sm">
                    Create Form
                </button>
                <a href="{{ route('qa.course-evaluations.index') }}" class="tich-btn tich-btn-secondary tich-btn--sm">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
