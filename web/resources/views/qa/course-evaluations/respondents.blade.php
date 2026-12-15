@extends('layouts.qa')

@section('title', 'Respondents: '.$form->title)

@section('qa-content')
<main class="qa-respondents-page">
    <a class="qa-responses-back" href="{{ route('qa.course-evaluations.show', $form) }}">&larr; Back to evaluation</a>
    <header class="qa-responses-header">
        <div>
            <span class="qa-responses-eyebrow">{{ $form->title }}</span>
            <h1>Respondents</h1>
            <p>{{ $form->is_anonymous ? 'Student identities are hidden because this evaluation is anonymous.' : 'Submitted student responses for this evaluation.' }}</p>
        </div>
        <div class="qa-responses-header-actions">
            <div class="qa-responses-count">{{ $submissions->count() }} {{ \Illuminate\Support\Str::plural('response', $submissions->count()) }}</div>
            <button type="button" class="tich-btn tich-btn-primary qa-print-control" onclick="window.print()">Print responses</button>
        </div>
    </header>

    @if ($submissions->isEmpty())
        <section class="qa-responses-empty">
            <h2>No submitted responses yet</h2>
            <p>Student submissions will appear here once they complete the evaluation.</p>
        </section>
    @else
        <div class="qa-respondent-list">
            @foreach ($submissions as $submission)
                <article class="qa-respondent-card">
                    <header class="qa-respondent-heading">
                        <div>
                            <h2>{{ $submission->respondent_label }}</h2>
                            <p>
                                {{ $submission->assignment?->unit?->unit_code ?? 'Course' }}
                                @if ($submission->assignment?->unit?->unit_name) · {{ $submission->assignment->unit->unit_name }} @endif
                                @if ($submission->assignment?->staff) · Lecturer: {{ $submission->assignment->staff->fullName() }} @endif
                            </p>
                        </div>
                        <div class="qa-respondent-meta">
                            @if ($submission->overall_rating !== null)<span class="qa-respondent-rating">Rating {{ number_format((float)$submission->overall_rating, 1) }}%</span>@endif
                            <time datetime="{{ $submission->submitted_at?->toIso8601String() }}">{{ $submission->submitted_at?->format('d M Y, H:i') ?? 'Submitted' }}</time>
                        </div>
                    </header>
                    @if ($submission->display_responses->isEmpty())
                        <p class="qa-respondent-no-answers">No answer details were saved for this submission.</p>
                    @else
                        <dl class="qa-answer-list">
                            @foreach ($submission->display_responses as $response)
                                <div class="qa-answer-row">
                                    <dt>{{ $response['question'] }}</dt>
                                    <dd>
                                        @if (is_array($response['answer']) && isset($response['answer'][0]['row']))
                                            <div class="qa-grid-answer-list">
                                                @foreach ($response['answer'] as $gridAnswer)
                                                    <div><span>{{ $gridAnswer['row'] }}</span><strong>{{ $gridAnswer['answer'] }}</strong></div>
                                                @endforeach
                                            </div>
                                        @elseif (is_array($response['answer']))
                                            @if (count($response['answer']))
                                                <div class="qa-answer-chips">@foreach ($response['answer'] as $answer)<span>{{ $answer }}</span>@endforeach</div>
                                            @else
                                                <span class="qa-response-muted">No answer</span>
                                            @endif
                                        @else
                                            {{ filled($response['answer']) ? $response['answer'] : 'No answer' }}
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</main>

<style>
.qa-respondents-page{width:min(1100px,100%);margin:0 auto;padding:1.25rem clamp(1rem,2vw,1.75rem) 3rem;color:#253448}.qa-responses-back{display:inline-block;margin-bottom:1rem;color:#1769aa;text-decoration:none;font-size:.9rem}.qa-responses-header{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1.25rem;padding:1.4rem 1.5rem;background:#fff;border:1px solid #e1e6eb;border-radius:12px}.qa-responses-eyebrow{color:#63768a;font-size:.78rem;font-weight:650;letter-spacing:.04em;text-transform:uppercase}.qa-responses-header h1{margin:.3rem 0;color:#173b5e;font-size:1.8rem}.qa-responses-header p{margin:0;color:#657386}.qa-responses-count{flex:0 0 auto;padding:.5rem .8rem;border-radius:999px;background:#edf5fb;color:#235c88;font-weight:650}.qa-respondent-list{display:grid;gap:1rem}.qa-respondent-card{overflow:hidden;background:#fff;border:1px solid #e0e6ec;border-radius:11px;box-shadow:0 2px 8px rgba(20,35,50,.035)}.qa-respondent-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;padding:1.1rem 1.25rem;background:#f7f9fb;border-bottom:1px solid #e6ebf0}.qa-respondent-heading h2{margin:0;color:#243c54;font-size:1.05rem}.qa-respondent-heading p{margin:.35rem 0 0;color:#69788a;font-size:.86rem}.qa-respondent-meta{display:flex;flex-direction:column;align-items:flex-end;gap:.35rem;color:#69788a;font-size:.8rem;white-space:nowrap}.qa-respondent-rating{color:#347746;font-weight:700}.qa-answer-list{margin:0;padding:0 1.25rem}.qa-answer-row{display:grid;grid-template-columns:minmax(220px,.8fr) minmax(0,1.2fr);gap:1.25rem;padding:1rem 0;border-bottom:1px solid #edf0f3}.qa-answer-row:last-child{border-bottom:0}.qa-answer-row dt{color:#394e63;font-weight:650;line-height:1.5}.qa-answer-row dd{margin:0;color:#26384b;line-height:1.55;overflow-wrap:anywhere}.qa-answer-chips{display:flex;flex-wrap:wrap;gap:.4rem}.qa-answer-chips span{padding:.25rem .55rem;border-radius:999px;background:#eef4f8;color:#365c77;font-size:.84rem}.qa-grid-answer-list{display:grid;gap:.35rem}.qa-grid-answer-list div{display:flex;justify-content:space-between;gap:1rem;padding:.45rem .6rem;background:#f7f9fb;border-radius:5px}.qa-grid-answer-list span{color:#637286}.qa-grid-answer-list strong{color:#263f58}.qa-response-muted,.qa-respondent-no-answers{color:#7a8795}.qa-respondent-no-answers{margin:0;padding:1rem 1.25rem}.qa-responses-empty{padding:3.5rem 1rem;text-align:center;background:#fff;border:1px dashed #ccd6df;border-radius:11px}.qa-responses-empty h2{margin:0;color:#29445f;font-size:1.1rem}.qa-responses-empty p{margin:.4rem 0 0;color:#6c7a89}@media(max-width:680px){.qa-responses-header,.qa-respondent-heading{align-items:flex-start;flex-direction:column}.qa-respondent-meta{align-items:flex-start}.qa-answer-list{padding:0 .9rem}.qa-answer-row{grid-template-columns:1fr;gap:.4rem}.qa-responses-count{white-space:nowrap}}
.qa-responses-header-actions{display:flex;align-items:center;gap:.65rem}
@media print{@page{size:auto;margin:14mm}body *{visibility:hidden!important}.qa-respondents-page,.qa-respondents-page *{visibility:visible!important}.qa-respondents-page{position:absolute;inset:0;width:100%;max-width:none;margin:0;padding:0;color:#111}.qa-responses-back,.qa-print-control{display:none!important}.qa-responses-header,.qa-respondent-card{box-shadow:none!important;border:1px solid #bbb!important;break-inside:avoid}.qa-respondent-list{gap:8mm}.qa-respondent-heading,.qa-grid-answer-list div,.qa-answer-chips span{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style>
@endsection
