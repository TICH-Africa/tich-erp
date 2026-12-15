@extends('layouts.qa')

@section('title', 'Course Evaluations')

@section('qa-content')
<div class="tich-container">
    <div class="tich-page-header">
        <h1 class="tich-h2">Course Evaluations</h1>
        <p class="tich-caption tich-mt-1">Manage QA course evaluation forms, questions, respondents, and reports.</p>
    </div>

    <div class="tich-flex tich-flex--between tich-mt-4 tich-mb-4">
        <a href="{{ route('qa.course-evaluations.create') }}" class="tich-btn tich-btn-primary tich-btn--sm" style="white-space:nowrap;">
            <svg class="tich-icon tich-icon--sm" style="width:1rem;height:1rem;flex:0 0 auto;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            New Evaluation Form
        </a>
    </div>

    @if ($forms->isEmpty())
        <div class="tich-card tich-mt-4">
            @include('partials.states.empty', [
                'title' => 'No evaluation forms yet',
                'description' => 'Create your first QA course evaluation form to get started.',
                'icon' => 'clipboard-check',
                'actionUrl' => route('qa.course-evaluations.create'),
                'actionLabel' => 'Create Form',
                'inline' => true,
            ])
        </div>
    @else
        <div class="tich-card">
            <div class="tich-table-wrap">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th>Sections</th>
                            <th>Questions</th>
                            <th>Submissions</th>
                            <th>Opened / Closed</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($forms as $form)
                            <tr>
                                <td>
                                    <strong>{{ $form->title }}</strong>
                                    @if ($form->description)
                                        <span class="tich-caption tich-text-muted" style="display:block;">{{ Str::limit($form->description, 80) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @forelse ($form->semesters as $semester)
                                        @php($progressionSemester = max(1, (int) $semester->semester_number))
                                        Year {{ (int) ceil($progressionSemester / 3) }} — Semester {{ (($progressionSemester - 1) % 3) + 1 }}@if ($semester->academicYear) · {{ $semester->academicYear->year_label }}@endif{{ !$loop->last ? ', ' : '' }}
                                    @empty
                                        {{ $form->semester?->semester_label ?? '—' }}
                                    @endforelse
                                </td>
                                <td>
                                    <span class="tich-badge tich-badge--{{ $form->status === 'published' ? 'success' : ($form->status === 'closed' ? 'danger' : 'info') }}">
                                        {{ ucfirst($form->status) }}
                                    </span>
                                </td>
                                <td>{{ $form->sections_count ?? $form->sections->count() }}</td>
                                <td>{{ $form->questions_count ?? $form->getTotalQuestionsCount() }}</td>
                                <td>{{ $form->submitted_count ?? 0 }}</td>
                                <td class="tich-caption">
                                    @if ($form->opens_at)
                                        {{ $form->opens_at->format('M d, Y') }}
                                    @else
                                        —
                                    @endif
                                    @if ($form->closes_at)
                                        → {{ $form->closes_at->format('M d, Y') }}
                                    @endif
                                </td>
                                <td>
                                    <div class="tich-flex tich-flex--gap-2">
                                        <a href="{{ route('qa.course-evaluations.edit', $form) }}" class="tich-btn tich-btn-secondary tich-btn--sm" title="Edit Form">Edit</a>
                                        <a href="{{ route('qa.course-evaluations.show', $form) }}" class="tich-btn tich-btn-outline tich-btn--sm" title="View">View</a>
                                        @if ($form->isEditable())
                                            <form action="{{ route('qa.course-evaluations.publish', $form) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <button type="submit" class="tich-btn tich-btn-success tich-btn--sm" onclick="return confirm('Publish this evaluation form?')">Publish</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="tich-table-empty">No evaluation forms found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $forms->links() }}
        </div>
    @endif
</div>
@endsection
