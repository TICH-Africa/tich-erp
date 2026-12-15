@php
    $qaEvaluationForms = $qaEvaluationForms ?? collect();
@endphp

<x-page-toolbar title="Course evaluations" meta="Complete the question forms published by Quality Assurance" />

<div class="tich-mt-6">
    @forelse ($qaEvaluationForms as $evaluation)
        @php
            $submission = $evaluation['existing_submission'] ?? null;
            $isSubmitted = ($submission['status'] ?? null) === 'submitted';
            $unit = $evaluation['unit'] ?? [];
        @endphp
        <article class="tich-card tich-mb-4">
            <div class="tich-flex tich-flex--between tich-flex--wrap tich-gap-4">
                <div>
                    <h2 class="tich-h4">{{ $evaluation['form_title'] }}</h2>
                    <p class="tich-caption tich-mt-1">
                        {{ $unit['code'] ?? '' }}{{ !empty($unit['name']) ? ' · '.$unit['name'] : '' }}
                        @if (!empty($evaluation['staff']['name'])) · Lecturer: {{ $evaluation['staff']['name'] }} @endif
                    </p>
                    @if (!empty($evaluation['form_description']))
                        <p class="tich-mt-2">{{ $evaluation['form_description'] }}</p>
                    @endif
                    <p class="tich-caption tich-mt-2">
                        {{ $evaluation['total_questions'] }} questions
                        @if (!empty($evaluation['closes_at'])) · Closes {{ \Illuminate\Support\Carbon::parse($evaluation['closes_at'])->format('d M Y H:i') }} @endif
                    </p>
                </div>
                <div class="tich-flex tich-flex--items-center">
                    @if ($isSubmitted)
                        <span class="tich-badge tich-badge--success">Submitted</span>
                    @else
                        <a href="{{ route('portal.qa-evaluations.fill', ['form' => $evaluation['form_id'], 'assignment_id' => $evaluation['assignment_id']]) }}" class="tich-btn tich-btn-primary">
                            {{ ($submission['status'] ?? null) === 'in_progress' ? 'Continue evaluation' : 'Fill evaluation' }}
                        </a>
                    @endif
                </div>
            </div>
        </article>
    @empty
        @include('partials.states.empty', [
            'title' => 'No QA evaluation forms available',
            'description' => 'When Quality Assurance assigns an evaluation to one of your registered courses, it will appear here.',
            'icon' => 'clipboard-check',
        ])
    @endforelse
</div>
