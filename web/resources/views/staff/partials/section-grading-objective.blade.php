@if ($gradingTerminal && $objectiveTerminal)
    @php
        $allocation = $gradingTerminal['allocation'];
        $selected = $objectiveTerminal['selected'];
    @endphp

    <div class="tich-tabs__panel" data-panel="objective">
        @if ($selected)
            <article class="tich-card tich-mb-6">
                <div class="tich-flex tich-flex--between tich-flex--start" style="gap:1rem; flex-wrap:wrap;">
                    <div>
                        <h2 class="tich-h3">{{ $selected->name }}</h2>
                        <p class="tich-caption tich-mt-1">
                            {{ $allocation->year_of_study ? 'Year '.$allocation->year_of_study.' · ' : '' }}{{ $allocation->period_label }} · {{ $allocation->unit?->unit_code }}
                        </p>
                        <p class="tich-caption tich-mt-1">
                            {{ $objectiveTerminal['question_types'][$selected->assessment_type] ?? $selected->assessment_type }}
                            · Max {{ number_format($selected->max_score, 0) }} marks
                            · {{ $selected->questions->count() }} questions
                            · {{ $selected->submissions->where('student_submitted_at', '!=', null)->count() }}/{{ $objectiveTerminal['roster']->count() }} students submitted
                        </p>
                        @if ($selected->status === 'graded')
                            <p class="tich-text tich-mt-2" style="color:#059669;">
                                Auto-graded {{ $selected->auto_graded_at?->format('d M Y H:i') }}. Scores synced to cumulative sheet.
                            </p>
                        @endif
                    </div>
                    <div style="text-align:right;">
                        @if ($selected->status === 'draft')
                            <span class="tich-badge tich-badge--warning">Draft</span>
                            <form method="POST" action="{{ route('staff.grading.objective.publish', $selected) }}" class="tich-mt-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="allocation_id" value="{{ $allocation->id }}">
                                <button type="submit" class="tich-btn tich-btn-primary">Publish to students</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('staff.grading.objective.grade') }}" class="tich-mt-2">
                                @csrf
                                <input type="hidden" name="allocation_id" value="{{ $allocation->id }}">
                                <input type="hidden" name="objective_assessment_id" value="{{ $selected->id }}">
                                <button type="submit" class="tich-btn tich-btn-primary" onclick="return confirm('Mark all submitted responses now? This will overwrite existing scores.')">{{ $selected->status === 'graded' ? 'Re-mark submissions' : 'Mark submissions' }}</button>
                            </form>
                        @endif
                        <div class="tich-flex tich-flex--center tich-flex--wrap" style="gap:0.5rem; justify-content:flex-end; margin-top:0.75rem;">
                            <a href="{{ route('staff.dashboard', ['section' => 'grading', 'allocation' => $allocation->id, 'objective_assessment' => 'new', 'grading_tab' => 'objective']) }}"
                               class="tich-btn tich-btn-ghost">+ New objective paper</a>
                            <a href="{{ route('staff.grading.objective.print', ['assessment' => $selected]) }}"
                               target="_blank" rel="noopener"
                               class="tich-btn tich-btn-secondary">Preview CAT</a>
                            <a href="#objective-student-responses" class="tich-btn tich-btn-secondary">View students</a>
                            <a href="{{ route('staff.grading.objective.print', ['assessment' => $selected, 'copy' => 'marker']) }}"
                               target="_blank" rel="noopener"
                               class="tich-btn tich-btn-secondary tich-btn--danger">Marker's copy</a>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('staff.grading.objective.availability', $selected) }}" class="tich-mt-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="allocation_id" value="{{ $allocation->id }}">
                    <div class="tich-grid tich-grid--3" style="gap:1rem;">
                        <div class="tich-form-group" style="margin:0;">
                            <label class="tich-label">Available from (date & time)</label>
                            <input type="datetime-local" name="available_from" class="tich-input" value="{{ $selected->available_from?->format('Y-m-d\TH:i') }}">
                        </div>
                        <div class="tich-form-group" style="margin:0;">
                            <label class="tich-label">Available until (date & time)</label>
                            <input type="datetime-local" name="available_until" class="tich-input" value="{{ $selected->available_until?->format('Y-m-d\TH:i') }}">
                        </div>
                        <div class="tich-form-group" style="margin:0;">
                            <label class="tich-label">Time limit (minutes)</label>
                            <input type="number" name="time_limit_minutes" class="tich-input" value="{{ old('time_limit_minutes', $selected->time_limit_minutes) }}" min="1" max="480">
                        </div>
                    </div>
                    <div class="tich-grading-availability-foot">
                        <div class="tich-grading-availability-flags">
                            <label class="tich-label" style="display:flex; gap:0.5rem; align-items:center; margin:0;">
                                <input type="hidden" name="show_results_immediately" value="0">
                                <input type="checkbox" name="show_results_immediately" value="1" @checked($selected->show_results_immediately)>
                                Allow students to review the questions and correct answers
                            </label>
                            <label class="tich-label" style="display:flex; gap:0.5rem; align-items:center; margin:0;">
                                <input type="hidden" name="shuffle_questions" value="0">
                                <input type="checkbox" name="shuffle_questions" value="1" @checked($selected->shuffle_questions)>
                                Shuffle the question and answer order for every student
                            </label>
                        </div>
                        <button type="submit" class="tich-btn tich-btn-secondary">Update assessment settings</button>
                    </div>
                    <p class="tich-caption tich-mt-4">
                        Marks are calculated automatically from the answer key
                        @if ($selected->available_until)
                            at {{ $selected->available_until->format('d M Y H:i') }}, when the assessment closes.
                        @else
                            once you set an "Available until" time and it passes.
                        @endif
                        Until then students see only the assessment name and "Awaiting marks". Recorded marks appear in the CAT grid, where you can still edit them.
                        Shuffling gives each student their own question and answer order, so nobody can copy another paper.
                    </p>
                </form>
            </article>

            @if ($selected->status === 'draft')
                <article class="tich-card tich-mb-6">
                    <h3 class="tich-h3">Draft questions</h3>
                    <p class="tich-caption tich-mt-1">
                        Only you see this paper. Keep adding or fixing questions over as many sittings as you need,
                        then publish it from the top of this page. Saving here replaces the questions on the draft,
                        so keep the whole paper in this one list.
                    </p>
                    <form method="POST" action="{{ route('staff.grading.objective.questions', $selected) }}" class="tich-mt-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="allocation_id" value="{{ $allocation->id }}">
                        @include('staff.partials.grading-objective-question-editor', ['rows' => $selected->questions->values()->all()])
                        <div class="tich-flex tich-flex--start" style="gap:0.75rem; margin-top:1rem; flex-wrap:wrap;">
                            <button type="submit" class="tich-btn tich-btn-primary">Save as draft</button>
                        </div>
                    </form>
                </article>
            @endif

            <article class="tich-card tich-mb-6">
                <h3 class="tich-h3">Missed or rescheduled sitting</h3>
                <p class="tich-caption tich-mt-1">
                    Open this paper again for a student on their own dates, even after the class has been marked.
                    Their sitting marks itself from the answer key when their window closes and the mark lands in the CAT grid.
                    A fresh order is drawn for each make-up sitting, so nobody sits the copy the class already had.
                    A student who already submitted keeps that attempt unless you tick clearing their attempt.
                </p>

                <div class="tich-mt-4">
                    @foreach ($objectiveTerminal['roster'] as $student)
                        @php
                            $submission = $selected->submissions->firstWhere('student_id', $student->student_id);
                            $hasSat = $submission && $submission->student_submitted_at;
                            $isOpen = $submission && ($submission->open_from || $submission->open_until);
                        @endphp
                        <div class="tich-makeup-row">
                            <div class="tich-makeup-row__who">
                                <div>{{ trim($student->student_name) }}</div>
                                <div class="tich-caption">{{ $student->registration_number }}</div>
                                <div>
                                    @if ($hasSat)
                                        <span class="tich-badge tich-badge--success">Taken</span>
                                    @elseif ($isOpen)
                                        <span class="tich-badge tich-badge--info">Open</span>
                                    @else
                                        <span class="tich-badge tich-badge--warning">Not taken</span>
                                    @endif
                                </div>
                                @if ($isOpen && ! $hasSat && $submission->open_until)
                                    <div class="tich-caption">until {{ $submission->open_until->format('d M H:i') }}</div>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('staff.grading.objective.makeup', $selected) }}" class="tich-makeup-form">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="allocation_id" value="{{ $allocation->id }}">
                                <input type="hidden" name="student_id" value="{{ $student->student_id }}">
                                <label class="tich-caption">
                                    From
                                    <input type="datetime-local" name="open_from" class="tich-input" value="{{ $submission?->open_from?->format('Y-m-d\TH:i') }}">
                                </label>
                                <label class="tich-caption">
                                    Until
                                    <input type="datetime-local" name="open_until" class="tich-input" value="{{ $submission?->open_until?->format('Y-m-d\TH:i') }}">
                                </label>
                                <label class="tich-label" style="display:flex; gap:0.4rem; align-items:center; margin:0;">
                                    <input type="hidden" name="reshuffle" value="0">
                                    <input type="checkbox" name="reshuffle" value="1" checked>
                                    Fresh question order
                                </label>
                                @if ($hasSat)
                                    <label class="tich-label" style="display:flex; gap:0.4rem; align-items:center; margin:0;">
                                        <input type="hidden" name="retake" value="0">
                                        <input type="checkbox" name="retake" value="1">
                                        Clear their attempt and the mark on file, so they sit again
                                    </label>
                                @endif
                                <button type="submit" class="tich-btn tich-btn-secondary">{{ $isOpen ? 'Update window' : ($hasSat ? 'Open resit for this student' : 'Open for this student') }}</button>
                                @if ($isOpen)
                                    <button type="submit" name="close" value="1" class="tich-btn tich-btn-ghost">Close</button>
                                @endif
                            </form>
                        </div>
                    @endforeach
                </div>
            </article>

            <article class="tich-card tich-mb-6">
                <h3 class="tich-h3">Answer key</h3>
                <p class="tich-caption tich-mt-1">For short and long answers, enter one correct marking point per line. Students receive proportional credit for the points found in their answers. Save the answer key, then mark or re-mark submissions to update their scores.</p>
                <form method="POST" action="{{ route('staff.grading.objective.answers.update', $selected) }}" class="tich-mt-4" id="answer-key-form">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="allocation_id" value="{{ $allocation->id }}">
                    <input type="hidden" name="objective_assessment_id" value="{{ $selected->id }}">
                    <div class="tich-answer-key">
                        <table class="tich-admin-table tich-answer-key-grid">
                            <thead>
                                <tr>
                                    <th class="tich-answer-key-grid__number">Q</th>
                                    <th class="tich-answer-key-grid__question">Question</th>
                                    <th class="tich-answer-key-grid__answer">Correct answer / marking points</th>
                                    <th class="tich-answer-key-grid__points">Points</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($selected->questions as $question)
                                    <tr>
                                        <td class="tich-answer-key-grid__number">{{ $question->sort_order }}</td>
                                        <td class="tich-answer-key-grid__question">{{ $question->question_text }}</td>
                                        <td>
                                            @if ($question->question_type === 'mcq' && is_array($question->options) && $question->options !== [])
                                                <select name="correct_answers[{{ $question->id }}]" class="tich-input">
                                                    <option value="">Select correct answer</option>
                                                    @foreach ($question->options as $option)
                                                        <option value="{{ $option }}" @selected((string) $question->correct_answer === (string) $option)>{{ $option }}</option>
                                                    @endforeach
                                                </select>
                                            @elseif ($question->question_type === 'true_false')
                                                <select name="correct_answers[{{ $question->id }}]" class="tich-input">
                                                    <option value="">Select correct answer</option>
                                                    <option value="true" @selected((string) $question->correct_answer === 'true')>True</option>
                                                    <option value="false" @selected((string) $question->correct_answer === 'false')>False</option>
                                                </select>
                                            @else
                                                <textarea name="correct_answers[{{ $question->id }}]"
                                                          class="tich-input tich-textarea tich-answer-key-grid__textarea"
                                                          rows="6"
                                                          placeholder="Enter one correct marking point per line">{{ old('correct_answers.'.$question->id, $question->correct_answer) }}</textarea>
                                            @endif
                                        </td>
                                        <td class="tich-answer-key-grid__points">{{ $question->points }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="tich-flex tich-flex--between tich-mt-4" style="align-items:center;">
                        <span class="tich-caption">Save the answer key before marking.</span>
                        <button type="submit" class="tich-btn tich-btn-secondary">Save answer key</button>
                    </div>
                </form>
            </article>
            <style>
                .tich-answer-key {
                    max-width: 100%;
                    overflow-x: auto;
                }

                .tich-answer-key-grid {
                    width: 100%;
                    min-width: 78rem;
                    table-layout: fixed;
                }

                .tich-answer-key-grid th,
                .tich-answer-key-grid td {
                    padding: 0.9rem;
                    vertical-align: top;
                    white-space: normal;
                    overflow-wrap: anywhere;
                }

                .tich-answer-key-grid__number {
                    width: 4rem;
                }

                .tich-answer-key-grid__question {
                    width: 34%;
                    line-height: 1.55;
                }

                .tich-answer-key-grid__answer {
                    width: 56%;
                }

                .tich-answer-key-grid__points {
                    width: 6rem;
                    text-align: center;
                }

                .tich-answer-key-grid select,
                .tich-answer-key-grid__textarea {
                    box-sizing: border-box;
                    width: 100%;
                    min-width: 0;
                }

                .tich-answer-key-grid__textarea {
                    min-height: 10rem;
                    line-height: 1.55;
                    white-space: pre-wrap;
                    resize: vertical;
                }
            </style>

            <article class="tich-card" id="objective-student-responses">
                <h3 class="tich-h3">Student responses</h3>
                <p class="tich-caption tich-mt-1">Students registered on this unit are listed below with their sitting status. Review and edit responses before marking; changes save automatically.</p>

                <form method="POST" action="{{ route('staff.grading.objective.responses') }}" class="tich-mt-4" data-autosave="grading-objective-responses">
                    @csrf
                    <input type="hidden" name="allocation_id" value="{{ $allocation->id }}">
                    <input type="hidden" name="objective_assessment_id" value="{{ $selected->id }}">

                    <div class="tich-form-toolbar tich-mb-4">
                        <span class="tich-autosave-status" data-autosave-status="grading-objective-responses" data-state="idle" aria-live="polite">Changes save automatically</span>
                    </div>

                    <div class="tich-competency-grid-wrap tich-objective-responses-wrap">
                        <table class="tich-competency-grid tich-objective-responses-grid">
                            <thead>
                                <tr>
                                    <th class="tich-competency-grid__sticky" style="width:6rem;">Reg. no.</th>
                                    <th class="tich-competency-grid__sticky" style="width:14rem;">Student</th>
                                    <th class="tich-competency-grid__sticky" style="width:5rem;">Status</th>
                                    @foreach ($selected->questions as $question)
                                        <th
                                            title="{{ $question->question_text }}"
                                            @class([
                                                'tich-objective-responses-grid__long-answer' => in_array($question->question_type, ['essay', 'long_answer'], true),
                                                'tich-objective-responses-grid__short-answer' => $question->question_type === 'short_answer',
                                                'tich-objective-responses-grid__choice' => in_array($question->question_type, ['mcq', 'true_false'], true),
                                            ])
                                        >
                                            Q{{ $question->sort_order }}
                                            <span class="tich-caption">({{ $question->points }}pt)</span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($objectiveTerminal['roster'] as $student)
                                    @php
                                        $responses = $objectiveTerminal['response_matrix'][$student->student_id] ?? [];
                                        $submission = $selected->submissions->firstWhere('student_id', $student->student_id);
                                        $hasSubmitted = $submission && $submission->student_submitted_at;
                                    @endphp
                                    <tr>
                                        <td class="tich-competency-grid__sticky">{{ $student->registration_number }}</td>
                                        <td class="tich-competency-grid__sticky">
                                            {{ trim($student->student_name) }}
                                            @if ($hasSubmitted && $selected->isMarkedFor($submission))
                                                <br><span class="tich-caption">{{ number_format($submission->score_obtained, 1) }}/{{ number_format($selected->max_score, 0) }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($hasSubmitted)
                                                <span class="tich-badge tich-badge--{{ $selected->isMarkedFor($submission) ? 'success' : 'warning' }}">
                                                    {{ $selected->isMarkedFor($submission) ? 'Submitted' : 'Submitted · awaiting marks' }}
                                                </span>
                                            @else
                                                <span class="tich-badge tich-badge--warning">Pending</span>
                                            @endif
                                        </td>
                                        @foreach ($selected->questions as $question)
                                            @php
                                                $value = $responses[(string) $question->id] ?? $responses[$question->id] ?? '';
                                            @endphp
                                            <td @class([
                                                'tich-objective-responses-grid__long-answer' => in_array($question->question_type, ['essay', 'long_answer'], true),
                                                'tich-objective-responses-grid__short-answer' => $question->question_type === 'short_answer',
                                                'tich-objective-responses-grid__choice' => in_array($question->question_type, ['mcq', 'true_false'], true),
                                            ])>
                                                @if ($question->question_type === 'true_false')
                                                    <select name="responses[{{ $student->student_id }}][{{ $question->id }}]" class="tich-competency-grid__input">
                                                        <option value="">-</option>
                                                        <option value="true" @selected(strtolower((string) $value) === 'true')>True</option>
                                                        <option value="false" @selected(strtolower((string) $value) === 'false')>False</option>
                                                    </select>
                                                @elseif ($question->question_type === 'mcq' && is_array($question->options))
                                                    <select name="responses[{{ $student->student_id }}][{{ $question->id }}]" class="tich-competency-grid__input">
                                                        <option value="">-</option>
                                                        @foreach ($question->options as $option)
                                                            <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $option }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <textarea rows="5"
                                                           name="responses[{{ $student->student_id }}][{{ $question->id }}]"
                                                           class="tich-competency-grid__input tich-objective-responses-grid__answer">{{ $value }}</textarea>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($objectiveTerminal['roster']->isNotEmpty())
                        <div style="display:flex; gap:1rem; flex-wrap:wrap; margin-top:1rem; align-items:center;">
                            <button type="submit" class="tich-btn tich-btn-secondary">Save responses</button>
                            <span class="tich-caption">Edit any response above, then save before marking.</span>
                        </div>
                    @endif
                </form>
            </article>
            <style>
                .tich-objective-responses-wrap {
                    max-width: 100%;
                }

                .tich-objective-responses-grid {
                    width: max-content;
                    min-width: 100%;
                    table-layout: fixed;
                }

                .tich-objective-responses-grid th,
                .tich-objective-responses-grid td {
                    white-space: normal;
                    overflow-wrap: anywhere;
                    vertical-align: top;
                }

                .tich-objective-responses-grid .tich-objective-responses-grid__long-answer {
                    width: 28rem;
                    min-width: 28rem;
                }

                .tich-objective-responses-grid .tich-objective-responses-grid__short-answer {
                    width: 18rem;
                    min-width: 18rem;
                }

                .tich-objective-responses-grid .tich-objective-responses-grid__choice {
                    width: 12rem;
                    min-width: 12rem;
                }

                .tich-objective-responses-grid .tich-objective-responses-grid__answer,
                .tich-objective-responses-grid select.tich-competency-grid__input {
                    box-sizing: border-box;
                    width: 100%;
                    min-width: 0;
                }

                .tich-objective-responses-grid .tich-objective-responses-grid__answer {
                    min-height: 8rem;
                    line-height: 1.5;
                    white-space: pre-wrap;
                    overflow-wrap: anywhere;
                    resize: vertical;
                }

                @media (max-width: 767px) {
                    .tich-objective-responses-grid .tich-objective-responses-grid__long-answer {
                        width: 22rem;
                        min-width: 22rem;
                    }

                    .tich-objective-responses-grid .tich-objective-responses-grid__short-answer {
                        width: 16rem;
                        min-width: 16rem;
                    }
                }
            </style>

            @php
                $hasSubjective = $selected->questions->contains(fn ($q) => in_array($q->question_type, ['short_answer', 'essay', 'long_answer']));
            @endphp

            @if ($hasSubjective && $objectiveTerminal['roster']->isNotEmpty())
                <article class="tich-card tich-mt-6">
                    <h3 class="tich-h3">Manual grading</h3>
                    <p class="tich-caption">Manually award marks for short and long answers. Your marks replace automatic phrase matching for those questions; objective questions remain auto-graded.</p>

                    <form method="GET" action="{{ route('staff.dashboard') }}" class="tich-mt-4">
                        <input type="hidden" name="section" value="grading">
                        <input type="hidden" name="allocation" value="{{ $allocation->id }}">
                        <input type="hidden" name="objective_assessment" value="{{ $selected->id }}">
                        <input type="hidden" name="grading_tab" value="objective">

                        <div class="tich-form-group">
                            <label class="tich-label">Select student</label>
                            <select name="student_id" class="tich-input" required onchange="this.form.submit()">
                                <option value="">Choose student…</option>
                                @foreach ($objectiveTerminal['roster'] as $student)
                                    @php
                                        $submission = $selected->submissions->firstWhere('student_id', $student->student_id);
                                    @endphp
                                    <option value="{{ $student->student_id }}"
                                            @selected(request()->integer('student_id') === (int) $student->student_id)
                                            @disabled(! $submission || ! $submission->student_submitted_at)>
                                        {{ trim($student->student_name) }} ({{ $student->registration_number }})
                                        @if ($submission && $submission->student_submitted_at)
                                            - {{ $submission->percentage_score }}%
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>

                    @if ($selectedStudent = $objectiveTerminal['roster']->firstWhere('student_id', request()->integer('student_id')))
                        @php
                            $selectedSubmission = $selected->submissions->firstWhere('student_id', $selectedStudent->student_id);
                        @endphp
                        @if ($selectedSubmission && $selectedSubmission->student_submitted_at)
                            <form method="POST" action="{{ route('staff.grading.objective.manual-grade') }}" class="tich-mt-4">
                                @csrf
                                <input type="hidden" name="allocation_id" value="{{ $allocation->id }}">
                                <input type="hidden" name="objective_assessment_id" value="{{ $selected->id }}">
                                <input type="hidden" name="grading_tab" value="objective">
                                <input type="hidden" name="submission_id" value="{{ $selectedSubmission->id }}">
                                <input type="hidden" name="student_id" value="{{ $selectedStudent->student_id }}">

                                <div class="tich-mt-4">
                                    <h4 class="tich-h4">{{ trim($selectedStudent->student_name) }} - {{ $selectedStudent->registration_number }}</h4>

                                    @foreach ($selected->questions as $question)
                                        @if (in_array($question->question_type, ['short_answer', 'essay', 'long_answer']))
                                            @php
                                                $answer = $selectedSubmission->responses[$question->id] ?? $selectedSubmission->responses[(string) $question->id] ?? '';
                                            @endphp
                                            <div class="tich-card tich-mt-4">
                                                <p class="tich-h4">{{ $question->question_text }}</p>
                                                <p class="tich-caption tich-mt-2">Correct marking points</p>
                                                <div class="tich-card__body" style="background:#f8f9fa; padding:1rem; border-radius:0.5rem; margin-top:0.5rem;">
                                                    <p style="white-space:pre-wrap;">{{ $question->correct_answer ?: 'No answer key provided' }}</p>
                                                </div>
                                                <p class="tich-caption tich-mt-2">Student answer</p>
                                                <div class="tich-card__body" style="background: #f8f9fa; padding: 1rem; border-radius: 0.5rem; margin-top: 0.5rem;">
                                                    <p style="white-space: pre-wrap;">{{ $answer ?: 'No answer provided' }}</p>
                                                </div>
                                                <div class="tich-form-group tich-mt-4">
                                                    <label class="tich-label">Lecturer's mark (max {{ $question->points }})</label>
                                                    <input type="number" name="marks[{{ $question->id }}]" class="tich-input" value="{{ old('marks.'.$question->id, $selectedSubmission->manual_question_marks[$question->id] ?? $selectedSubmission->manual_question_marks[(string) $question->id] ?? '') }}" min="0" max="{{ $question->points }}" step="0.01" style="max-width: 10rem;" required>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach

                                    <div class="tich-form-group tich-mt-4">
                                        <span class="tich-label">Current total</span>
                                        <p class="tich-text">{{ number_format((float) ($selectedSubmission->score_obtained ?? 0), 2) }} / {{ number_format((float) $selected->max_score, 2) }}</p>
                                        <p class="tich-caption">The saved total is recalculated from your written-answer marks and the objective-question marks.</p>
                                    </div>

                                    <button type="submit" class="tich-btn tich-btn-primary tich-mt-4">Save grade</button>
                                </div>
                            </form>
                        @else
                            <p class="tich-text tich-mt-4">This student has not submitted yet.</p>
                        @endif
                    @endif
                </article>
            @endif
        @else
            <article class="tich-card">
                <h2 class="tich-h3">Objective auto-grading</h2>
                <p class="tich-caption">Build MCQ, true/false, or matching assessments with answer keys. Enter student responses, then run auto-grade to push scores into the competency spreadsheet.</p>

                <form method="GET" action="{{ route('staff.dashboard') }}" class="tich-mt-4" style="display:flex; flex-wrap:wrap; gap:1rem; align-items:end;">
                    <input type="hidden" name="section" value="grading">
                    <input type="hidden" name="allocation" value="{{ $allocation->id }}">
                    <input type="hidden" name="grading_tab" value="objective">
                    <div class="tich-form-group" style="margin:0;">
                        <label class="tich-label">Existing assessment</label>
                        <select name="objective_assessment" class="tich-input" data-tich-dropdown="skip" onchange="this.form.submit()">
                            <option value="new" @selected(! $selected)>Create new…</option>
                            @foreach ($objectiveTerminal['assessments'] as $assessment)
                                <option value="{{ $assessment->id }}" @selected($selected?->id === $assessment->id)>
                                    {{ $assessment->name }} ({{ ucfirst($assessment->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </article>

            <article class="tich-card tich-mt-6">
                <h3 class="tich-h3">New objective assessment</h3>
                <form method="POST" action="{{ route('staff.grading.objective.store') }}" class="tich-mt-4">
                    @csrf
                    <input type="hidden" name="allocation_id" value="{{ $allocation->id }}">
                    <div class="tich-grid tich-grid--3" style="gap:1rem;">
                        <div class="tich-form-group">
                            <label class="tich-label">Assessment name</label>
                            <input type="text" name="name" class="tich-input" required placeholder="CAT 1 - Objective section">
                        </div>
                        <div class="tich-form-group">
                            <label class="tich-label">Type</label>
                            <select name="assessment_type" class="tich-input">
                                @foreach ($objectiveTerminal['question_types'] as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="tich-form-group">
                            <label class="tich-label">Max score</label>
                            <input type="number" name="max_score" class="tich-input" value="30" min="1" step="0.01">
                        </div>
                    </div>

                    <div class="tich-grid tich-grid--3" style="gap:1rem; margin-top:1rem;">
                        <div class="tich-form-group">
                            <label class="tich-label">Available from (date & time)</label>
                            <input type="datetime-local" name="available_from" class="tich-input">
                        </div>
                        <div class="tich-form-group">
                            <label class="tich-label">Available until (date & time)</label>
                            <input type="datetime-local" name="available_until" class="tich-input">
                        </div>
                        <div class="tich-form-group">
                            <label class="tich-label">Time limit (minutes)</label>
                            <input type="number" name="time_limit_minutes" class="tich-input" value="30" min="1" max="480">
                        </div>
                        <div class="tich-form-group">
                            <label class="tich-label">Student review</label>
                            <label class="tich-label" style="display:flex; gap:0.5rem; align-items:center; margin:0;">
                                <input type="hidden" name="show_results_immediately" value="0">
                                <input type="checkbox" name="show_results_immediately" value="1">
                                Allow review of questions and answers after marking
                            </label>
                        </div>
                        <div class="tich-form-group">
                            <label class="tich-label">Question order</label>
                            <label class="tich-label" style="display:flex; gap:0.5rem; align-items:center; margin:0;">
                                <input type="hidden" name="shuffle_questions" value="0">
                                <input type="checkbox" name="shuffle_questions" value="1">
                                Shuffle the order for every student
                            </label>
                        </div>
                    </div>

                    <p class="tich-caption tich-mt-2">The paper marks itself from the answer key when "Available until" passes, and each student's mark is recorded in the CAT section automatically. Students see the assessment name and their marks only - the questions stay hidden unless you allow review.</p>
                    <p class="tich-caption tich-mt-1">Saving as a draft keeps the paper to yourself: it stays out of the students' portal until you publish it.</p>

                    @include('staff.partials.grading-objective-question-editor', ['rows' => []])

                    <div class="tich-flex tich-flex--start" style="gap:0.75rem; margin-top:1rem; flex-wrap:wrap;">
                        <button type="submit" name="intent" value="publish" class="tich-btn tich-btn-primary">Publish to students</button>
                        <button type="submit" name="intent" value="draft" class="tich-btn tich-btn-secondary">Save as draft</button>
                    </div>
                </form>
            </article>
        @endif
    </div>
@endif
