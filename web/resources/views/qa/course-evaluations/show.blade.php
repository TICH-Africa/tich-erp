@extends('layouts.qa')

@section('title', 'Evaluation Form: ' . $form->title)

@section('qa-content')
<main class="qa-evaluation-show">
    <a class="qa-show-back" href="{{ route('qa.course-evaluations.index') }}">&larr; Course evaluations</a>

    <header class="qa-show-header">
        <div class="qa-show-heading-copy">
            <div class="qa-show-eyebrow">Course evaluation form</div>
            <h1>{{ $form->title }}</h1>
            @if ($form->description)
                <p>{{ $form->description }}</p>
            @else
                <p class="qa-show-muted">No description provided.</p>
            @endif
        </div>
        <nav class="qa-show-actions" aria-label="Evaluation actions">
            @if ($form->isEditable())
                <a href="{{ route('qa.course-evaluations.edit', $form) }}" class="tich-btn tich-btn-primary">Edit form</a>
            @elseif (in_array($form->status, ['published', 'closed'], true))
                <form action="{{ route('qa.course-evaluations.reopen', $form) }}" method="POST" onsubmit="return confirm('Reopen this form for editing? It will stop appearing for students until you publish it again.');">
                    @csrf
                    <button type="submit" class="tich-btn tich-btn-primary">Reopen to edit</button>
                </form>
            @endif
            <a href="{{ route('qa.course-evaluations.respondents', $form) }}" class="tich-btn tich-btn-primary">Respondents</a>
            <a href="{{ route('qa.course-evaluations.reports', $form) }}" class="tich-btn tich-btn-outline">Reports</a>
        </nav>
    </header>

    @if ($errors->has('reopen'))
        <div class="tich-alert tich-alert-danger" role="alert">{{ $errors->first('reopen') }}</div>
    @endif

    @php
        $submittedCount = $form->submitted_count ?? $form->submissions()->where('status', 'submitted')->count();
    @endphp
    <section class="qa-show-stats" aria-label="Evaluation summary">
        <article class="qa-show-stat">
            <span class="qa-show-stat-label">Status</span>
            <span class="tich-badge tich-badge--{{ $form->status === 'published' ? 'success' : ($form->status === 'closed' ? 'danger' : 'info') }}">{{ ucfirst($form->status) }}</span>
        </article>
        <article class="qa-show-stat">
            <span class="qa-show-stat-label">Target semesters</span>
            <strong>
                @forelse ($form->semesters as $semester)
                    @php($progressionSemester = max(1, (int) $semester->semester_number))
                    Year {{ (int) ceil($progressionSemester / 3) }} — Semester {{ (($progressionSemester - 1) % 3) + 1 }}@if ($semester->academicYear) · {{ $semester->academicYear->year_label }}@endif{{ !$loop->last ? ', ' : '' }}
                @empty
                    {{ $form->semester?->semester_label ?? 'Not set' }}
                @endforelse
            </strong>
        </article>
        <article class="qa-show-stat">
            <span class="qa-show-stat-label">Evaluation window</span>
            <strong>
                @if ($form->opens_at || $form->closes_at)
                    {{ $form->opens_at?->format('d M Y, H:i') ?? 'Open now' }}
                    @if ($form->closes_at) <span class="qa-show-muted">to</span> {{ $form->closes_at->format('d M Y, H:i') }} @endif
                @else
                    Always open
                @endif
            </strong>
        </article>
        <article class="qa-show-stat">
            <span class="qa-show-stat-label">Responses received</span>
            <strong class="qa-show-stat-number">{{ $submittedCount }}</strong>
        </article>
    </section>

    <section class="qa-show-panel">
        <div class="qa-show-panel-heading">
            <div>
                <h2>Form structure</h2>
                <p>Review the sections and questions students will answer.</p>
            </div>
            <span class="qa-show-total">{{ $form->getTotalQuestionsCount() }} {{ \Illuminate\Support\Str::plural('question', $form->getTotalQuestionsCount()) }}</span>
        </div>

        @if ($form->sections->isEmpty())
            <div class="qa-show-empty">
                <strong>No sections yet</strong>
                <p>Add sections and questions to complete this evaluation form.</p>
                <a href="{{ route('qa.course-evaluations.edit', $form) }}" class="tich-btn tich-btn-primary">Edit form</a>
            </div>
        @else
            <div class="qa-show-sections">
                @foreach ($form->sections as $section)
                    <article class="qa-show-section">
                        <div class="qa-show-section-heading">
                            <div>
                                <span class="qa-show-section-index">Section {{ $loop->iteration }}</span>
                                <h3>{{ $section->title }}</h3>
                                @if ($section->description)<p>{{ $section->description }}</p>@endif
                            </div>
                            <span class="qa-show-total">{{ $section->questions->count() }} {{ \Illuminate\Support\Str::plural('question', $section->questions->count()) }}</span>
                        </div>

                        @if ($section->questions->isEmpty())
                            <p class="qa-show-no-questions">No questions in this section.</p>
                        @else
                            <ol class="qa-show-question-list">
                                @foreach ($section->questions as $question)
                                    <li class="qa-show-question">
                                        <div class="qa-show-question-topline">
                                            <span class="qa-show-type">{{ ucfirst(str_replace('_', ' ', $question->type)) }}</span>
                                            @if ($question->is_required)<span class="qa-show-required">Required</span>@endif
                                        </div>
                                        <h4>{{ $question->question_text }}</h4>
                                        @if ($question->help_text)<p class="qa-show-question-help">{{ $question->help_text }}</p>@endif
                                        <div class="qa-show-question-meta">
                                            @if ($question->type === 'scale')
                                                <span>Scale: {{ $question->getScaleMin() }} to {{ $question->getScaleMax() }}</span>
                                            @endif
                                            @if (in_array($question->type, ['picker', 'dropdown', 'checkbox']))
                                                <span>{{ count($question->getOptions()) }} answer choices</span>
                                            @endif
                                            @if ($question->type === 'grid')
                                                <span>{{ count($question->getGridRows()) }} rows</span>
                                                <span>{{ count($question->getGridColumns()) }} rating choices</span>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

</main>

<style>
.qa-evaluation-show{width:min(1180px,100%);margin:0 auto;padding:1.25rem clamp(1rem,2vw,1.75rem) 3rem;color:#253448}.qa-show-back{display:inline-block;margin:0 0 1rem;color:#1769aa;text-decoration:none;font-size:.9rem}.qa-show-back:hover,.qa-show-inline-link:hover{text-decoration:underline}.qa-show-header{display:flex;align-items:flex-start;justify-content:space-between;gap:1.5rem;padding:1.5rem;background:#fff;border:1px solid #e1e6eb;border-radius:12px;box-shadow:0 2px 8px rgba(20,35,50,.04)}.qa-show-heading-copy{max-width:760px}.qa-show-eyebrow,.qa-show-stat-label,.qa-show-section-index{display:block;color:#66768a;font-size:.78rem;font-weight:650;letter-spacing:.035em;text-transform:uppercase}.qa-show-heading-copy h1{margin:.35rem 0 .6rem;font-size:clamp(1.5rem,2.5vw,2.1rem);line-height:1.2;color:#173b5e}.qa-show-heading-copy p{margin:0;color:#556579;line-height:1.6}.qa-show-actions{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:.55rem}.qa-show-actions .tich-btn{white-space:nowrap}.qa-show-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin:1rem 0 1.25rem}.qa-show-stat{display:flex;min-height:100px;flex-direction:column;justify-content:center;align-items:flex-start;gap:.55rem;padding:1rem 1.15rem;background:#fff;border:1px solid #e1e6eb;border-radius:10px}.qa-show-stat strong{color:#213b55;font-size:1rem;font-weight:650;line-height:1.4}.qa-show-stat .qa-show-stat-number{font-size:1.65rem;line-height:1}.qa-show-muted{color:#718096;font-weight:400}.qa-show-panel{padding:1.35rem;background:#fff;border:1px solid #e1e6eb;border-radius:12px;box-shadow:0 2px 8px rgba(20,35,50,.035)}.qa-show-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1rem}.qa-show-panel-heading h2{margin:0;color:#173b5e;font-size:1.25rem}.qa-show-panel-heading p{margin:.3rem 0 0;color:#6b7888;font-size:.9rem}.qa-show-total{display:inline-flex;align-items:center;justify-content:center;padding:.35rem .65rem;border-radius:999px;background:#eef5fb;color:#235c88;font-size:.82rem;font-weight:650;white-space:nowrap}.qa-show-sections{display:grid;gap:1rem}.qa-show-section{overflow:hidden;border:1px solid #e2e8ee;border-radius:10px}.qa-show-section-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;padding:1rem 1.1rem;background:#f7f9fb;border-bottom:1px solid #e7edf2}.qa-show-section-index{margin-bottom:.25rem;color:#39804a;font-size:.7rem}.qa-show-section-heading h3{margin:0;color:#263d53;font-size:1.05rem;line-height:1.4}.qa-show-section-heading p{margin:.35rem 0 0;color:#6b7888;font-size:.88rem;line-height:1.5}.qa-show-question-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem;margin:0;padding:1rem;list-style:none}.qa-show-question{min-width:0;padding:.95rem 1rem;border:1px solid #e5eaf0;border-radius:8px;background:#fff}.qa-show-question-topline{display:flex;flex-wrap:wrap;gap:.45rem;margin-bottom:.6rem}.qa-show-type,.qa-show-required{display:inline-flex;align-items:center;padding:.22rem .55rem;border-radius:999px;background:#eef3f7;color:#52657a;font-size:.72rem;font-weight:650}.qa-show-required{background:#fff1ef;color:#a64239}.qa-show-question h4{margin:0;color:#26384b;font-size:.95rem;line-height:1.5;font-weight:650}.qa-show-question-help{margin:.35rem 0 0;color:#718096;font-size:.83rem;line-height:1.45}.qa-show-question-meta{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.75rem}.qa-show-question-meta span{padding:.25rem .5rem;border-radius:5px;background:#f4f6f8;color:#637286;font-size:.75rem}.qa-show-no-questions{margin:0;padding:1rem;color:#718096;font-size:.9rem}.qa-show-empty{padding:3rem 1rem;text-align:center;background:#f8fafc;border:1px dashed #ccd6df;border-radius:8px}.qa-show-empty strong{color:#29445f}.qa-show-empty p{margin:.35rem 0 1rem;color:#6c7a89}.qa-show-assignment-panel{margin-top:1.25rem}.qa-show-inline-link{color:#1769aa;font-size:.88rem;text-decoration:none;white-space:nowrap}.qa-show-table-sub{display:block;margin-top:.2rem;color:#718096;font-size:.82rem}@media(max-width:900px){.qa-show-header{flex-direction:column}.qa-show-actions{justify-content:flex-start}.qa-show-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:600px){.qa-evaluation-show{padding-inline:.75rem}.qa-show-header,.qa-show-panel{padding:1rem}.qa-show-stats{gap:.65rem}.qa-show-stat{min-height:88px;padding:.8rem}.qa-show-question-list{grid-template-columns:1fr;padding:.75rem}.qa-show-panel-heading{align-items:flex-start}.qa-show-section-heading{padding:.85rem}.qa-show-actions{width:100%}.qa-show-actions .tich-btn{flex:1;text-align:center}}
</style>
@endsection
