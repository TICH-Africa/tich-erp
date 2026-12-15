@extends('layouts.portal')

@section('portal-content')
<div class="qa-student-evaluation">
    <a class="qa-back-link" href="{{ route('portal.dashboard', ['section' => 'evaluations']) }}">&larr; Course evaluations</a>
    <header class="qa-form-heading">
        <p class="qa-eyebrow">{{ $assignment->unit?->unit_code }}{{ $assignment->unit?->unit_name ? ' · '.$assignment->unit->unit_name : '' }}</p>
        <h1>{{ $form->title }}</h1>
        @if ($assignment->staff)<p>Lecturer: {{ $assignment->staff->fullName() }}</p>@endif
        @if ($form->description)<p class="qa-form-description">{{ $form->description }}</p>@endif
    </header>

    @if ($errors->any())
        <div class="qa-alert" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ route('portal.qa-evaluations.fill.submit', $form->id) }}" class="qa-response-form">
        @csrf
        <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">
        @foreach ($form->sections as $section)
            <section class="qa-section-card">
                <h2>{{ $section->title }}</h2>
                @if ($section->description)<p class="qa-section-description">{{ $section->description }}</p>@endif
                @foreach ($section->questions as $question)
                    @php
                        $saved = $responses->get($question->id);
                        $base = 'responses.'.$question->id;
                        $oldText = old($base.'.answer_text', $saved?->answer_text ?? '');
                        $oldValue = old($base.'.answer_value', $saved?->answer_value ?? []);
                        $options = $question->getOptions();
                    @endphp
                    <fieldset class="qa-question">
                        <legend>{{ $question->question_text }} @if ($question->is_required)<span class="qa-required">*</span>@endif</legend>
                        @if ($question->help_text)<p class="qa-help">{{ $question->help_text }}</p>@endif

                        @switch($question->type)
                            @case('short_answer')
                                <input class="qa-input" type="text" name="responses[{{ $question->id }}][answer_text]" value="{{ $oldText }}" @required($question->is_required)>
                                @break
                            @case('long_answer')
                                <textarea class="qa-input qa-textarea" name="responses[{{ $question->id }}][answer_text]" rows="4" @required($question->is_required)>{{ $oldText }}</textarea>
                                @break
                            @case('picker')
                                <div class="qa-options">
                                    @foreach ($options as $index => $option)
                                        @php $optionId = $option['id'] ?? $option['value'] ?? $index; @endphp
                                        <label><input type="radio" name="responses[{{ $question->id }}][answer_value][option_id]" value="{{ $optionId }}" @checked((string)($oldValue['option_id'] ?? '') === (string)$optionId) @required($question->is_required && $loop->first)> {{ $option['label'] ?? $option['text'] ?? $optionId }}</label>
                                    @endforeach
                                </div>
                                @break
                            @case('dropdown')
                                <select class="qa-input" name="responses[{{ $question->id }}][answer_value][option_id]" @required($question->is_required)>
                                    <option value="">Select an answer</option>
                                    @foreach ($options as $index => $option)
                                        @php $optionId = $option['id'] ?? $option['value'] ?? $index; @endphp
                                        <option value="{{ $optionId }}" @selected((string)($oldValue['option_id'] ?? '') === (string)$optionId)>{{ $option['label'] ?? $option['text'] ?? $optionId }}</option>
                                    @endforeach
                                </select>
                                @break
                            @case('checkbox')
                                <div class="qa-options">
                                    @foreach ($options as $index => $option)
                                        @php $optionId = $option['id'] ?? $option['value'] ?? $index; $selected = $oldValue['selected'] ?? []; @endphp
                                        <label><input type="checkbox" name="responses[{{ $question->id }}][answer_value][selected][]" value="{{ $optionId }}" @checked(in_array((string)$optionId, array_map('strval', $selected), true))> {{ $option['label'] ?? $option['text'] ?? $optionId }}</label>
                                    @endforeach
                                </div>
                                @break
                            @case('scale')
                                <div class="qa-options qa-scale">
                                    @for ($score = $question->getScaleMin(); $score <= $question->getScaleMax(); $score++)
                                        <label><input type="radio" name="responses[{{ $question->id }}][answer_value][value]" value="{{ $score }}" @checked((string)($oldValue['value'] ?? '') === (string)$score) @required($question->is_required && $loop->first)> {{ $score }}@if(isset($question->getScaleLabels()[$score])) <small>{{ $question->getScaleLabels()[$score] }}</small>@endif</label>
                                    @endfor
                                </div>
                                @break
                            @case('yes_no')
                                <div class="qa-options">
                                    @foreach (['Yes', 'No'] as $choice)
                                        <label><input type="radio" name="responses[{{ $question->id }}][answer_value][value]" value="{{ $choice }}" @checked(($oldValue['value'] ?? '') === $choice) @required($question->is_required && $loop->first)> {{ $choice }}</label>
                                    @endforeach
                                </div>
                                @break
                            @case('grid')
                                @php $rows = $question->getGridRows(); $columns = $question->getGridColumns(); @endphp
                                <div class="qa-grid-wrap"><table class="qa-grid">
                                    <thead><tr><th></th>@foreach ($columns as $index => $column)<th>{{ $column['label'] ?? $column['text'] ?? ('Option '.($index + 1)) }}</th>@endforeach</tr></thead>
                                    <tbody>
                                    @foreach ($rows as $rowIndex => $row)
                                        @php $rowId = $row['id'] ?? $row['value'] ?? $rowIndex; @endphp
                                        <tr><th scope="row">{{ $row['label'] ?? $row['text'] ?? ('Statement '.($rowIndex + 1)) }}</th>
                                            @foreach ($columns as $columnIndex => $column)
                                                @php $columnId = $column['id'] ?? $column['value'] ?? $columnIndex; @endphp
                                                <td><label class="qa-grid-choice"><input type="radio" aria-label="{{ ($row['label'] ?? $row['text'] ?? 'Statement').' — '.($column['label'] ?? $column['text'] ?? 'Option') }}" name="responses[{{ $question->id }}][answer_value][{{ $rowId }}]" value="{{ $columnId }}" @checked((string)($oldValue[$rowId] ?? '') === (string)$columnId) @required($question->is_required && $loop->first)></label></td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table></div>
                                @break
                            @case('file_upload')
                                <input class="qa-input" type="file" name="responses[{{ $question->id }}][file]" @required($question->is_required)>
                                @break
                            @default
                                <textarea class="qa-input qa-textarea" name="responses[{{ $question->id }}][answer_text]" rows="3" @required($question->is_required)>{{ $oldText }}</textarea>
                        @endswitch
                    </fieldset>
                @endforeach
            </section>
        @endforeach
        <div class="qa-form-actions"><a href="{{ route('portal.dashboard', ['section' => 'evaluations']) }}">Cancel</a><button type="submit" class="tich-btn tich-btn-primary">Submit evaluation</button></div>
    </form>
</div>

<style>
.qa-student-evaluation{max-width:1050px;margin:0 auto;padding:1.5rem 1rem 3rem;color:#243449}.qa-back-link{display:inline-block;margin-bottom:1rem;color:#1769aa;text-decoration:none}.qa-form-heading{margin-bottom:1.5rem}.qa-form-heading h1{margin:.25rem 0;font-size:clamp(1.6rem,3vw,2.25rem)}.qa-eyebrow,.qa-help,.qa-section-description{color:#657386}.qa-response-form{display:grid;gap:1.25rem}.qa-section-card{padding:1.5rem;background:#fff;border:1px solid #dce2e8;border-radius:10px}.qa-section-card h2{margin:0 0 .5rem;font-size:1.25rem}.qa-question{min-width:0;margin:1.5rem 0 0;padding:0;border:0}.qa-question legend{width:100%;font-weight:650;line-height:1.5}.qa-required{color:#c62828}.qa-help{margin:.35rem 0 .75rem}.qa-input{box-sizing:border-box;width:100%;margin-top:.65rem;padding:.75rem .85rem;background:#fff!important;color:#233044;border:1px solid #cbd5df;border-radius:6px;font:inherit}.qa-textarea{resize:vertical}.qa-options{display:flex;flex-wrap:wrap;gap:.8rem 1.5rem;margin-top:.85rem}.qa-options label{display:inline-flex;align-items:center;gap:.45rem}.qa-options input,.qa-grid input{width:18px;height:18px;accent-color:#1769aa}.qa-scale small{display:block;color:#657386}.qa-grid-wrap{max-width:100%;overflow-x:auto;margin-top:.8rem}.qa-grid{width:100%;min-width:560px;border-collapse:separate;border-spacing:0 5px}.qa-grid th,.qa-grid td{padding:.8rem .65rem;text-align:center;background:#f7f8fa}.qa-grid thead th{background:#fff;font-weight:600}.qa-grid th:first-child{min-width:190px;text-align:left}.qa-grid tbody th{font-weight:500;border-radius:6px 0 0 6px}.qa-grid tbody td:last-child{border-radius:0 6px 6px 0}.qa-grid-choice{display:flex;justify-content:center}.qa-form-actions{display:flex;justify-content:flex-end;align-items:center;gap:1rem}.qa-form-actions>a{color:#1769aa;text-decoration:none}.qa-alert{margin:1rem 0;padding:.85rem 1rem;color:#842029;background:#f8d7da;border-radius:6px}@media(max-width:600px){.qa-section-card{padding:1rem}.qa-form-actions{justify-content:space-between}}
</style>
<style>
.qa-student-evaluation,.qa-response-form{color-scheme:light}
.qa-response-form input[type="checkbox"],.qa-response-form input[type="radio"]{appearance:none;-webkit-appearance:none;box-sizing:border-box;width:18px;height:18px;flex:0 0 18px;margin:0;border:2px solid #9aa7b3;border-radius:4px;background:#fff!important;background-color:#fff!important;box-shadow:none;cursor:pointer}
.qa-response-form input[type="radio"]{border-radius:50%}
.qa-response-form input[type="radio"]:checked{border-color:#1769aa;background:radial-gradient(circle,#1769aa 0 4px,#fff 4.5px)!important}
.qa-response-form input[type="checkbox"]:checked{border-color:#1769aa;background:#1769aa!important;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='white' stroke-width='2.5' d='m3 8 3.2 3.2L13 4.5'/%3E%3C/svg%3E")!important;background-position:center!important;background-repeat:no-repeat!important;background-size:13px!important}
.qa-response-form input[type="checkbox"]:focus-visible,.qa-response-form input[type="radio"]:focus-visible{outline:3px solid rgba(23,105,170,.28);outline-offset:2px}
</style>
@endsection
