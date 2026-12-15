@extends('layouts.qa')

@section('title', 'Create Evaluation Form')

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
                    <label for="semester_id" class="tich-label">Semester <span class="tich-text-danger">*</span></label>
                    <select id="semester_id" name="semester_id" class="tich-select" required>
                        <option value="">— Select Semester —</option>
                        @foreach ($semesters as $semester)
                            @php($progressionSemester = max(1, (int) $semester->semester_number))
                            <option value="{{ $semester->id }}">Year {{ (int) ceil($progressionSemester / 3) }} — Semester {{ (($progressionSemester - 1) % 3) + 1 }}@if ($semester->academicYear) — {{ $semester->academicYear->year_label }}@endif</option>
                        @endforeach
                    </select>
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
