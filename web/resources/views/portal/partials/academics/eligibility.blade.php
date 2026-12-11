@php
    $attendance = $academics['attendance'] ?? collect();
    $feeCleared = strtolower((string) ($student->fee_clearance_status ?? '')) === 'cleared'
        || strtolower((string) ($portalData['finance']['summary']['fee_clearance_status'] ?? '')) === 'cleared';
    $examPortal = $academics['exam_portal'] ?? [];
    $examSemesterId = $examPortal['semester_id'] ?? null;
    $canViewExamCard = (bool) ($examPortal['can_view_exam_card'] ?? false);
    $examCard = $examPortal['exam_card'] ?? null;
@endphp

<section class="tich-portal-panel tich-mt-6">
    <div class="tich-portal-panel__head">
        <div>
            <h2 class="tich-h3">Exam eligibility checker</h2>
            <p class="tich-caption tich-mt-1">
                Finance clearance is required for an exam card. Attendance is shown for your academic record and does not block this semester's card.
            </p>
        </div>
    </div>

    <div class="tich-grid tich-grid--2 tich-mt-4">
        <article class="tich-card">
            <h3 class="tich-h4">Fee clearance</h3>
            <p class="tich-mt-2">
                @if ($feeCleared)
                    <span class="tich-badge tich-badge--success">Cleared</span>
                @else
                    <span class="tich-badge tich-badge--warning">{{ ucfirst($student->fee_clearance_status ?? 'Pending') }}</span>
                @endif
            </p>
            <p class="tich-caption tich-mt-2">Outstanding balance: {{ number_format((float) ($portalData['finance']['summary']['outstanding_balance'] ?? 0), 2) }}</p>
        </article>
        <article class="tich-card">
            <h3 class="tich-h4">Attendance record</h3>
            <p class="tich-caption tich-mt-2">Per-unit classroom attendance remains visible here for your record.</p>
        </article>
    </div>

    @if ($canViewExamCard && $examSemesterId)
        <article class="tich-card tich-mt-4">
            <div class="tich-portal-panel__head">
                <div>
                    <h3 class="tich-h4">Your examination card</h3>
                    <p class="tich-caption tich-mt-1">
                        Finance clearance confirmed for {{ $examPortal['semester_label'] ?? 'this semester' }}. Preview, download and print this ID-size card for exam room entry.
                    </p>
                    @if ($examCard)
                        <p class="tich-caption tich-mt-1">Card no. <strong>{{ $examCard->exam_card_number }}</strong></p>
                    @endif
                </div>
                <div class="tich-portal-actions">
                    <a href="{{ route('portal.exam-card.print', ['semester' => $examSemesterId, 'card_preview' => 'front-v5']) }}" target="_blank" rel="noopener" class="tich-btn tich-btn-secondary tich-btn--compact">Preview card</a>
                    <a href="{{ route('portal.exam-card.pdf', ['semester' => $examSemesterId]) }}" class="tich-btn tich-btn-primary tich-btn--compact">Download / print</a>
                </div>
            </div>
        </article>
    @elseif ($examSemesterId && ! $feeCleared)
        <p class="tich-caption tich-mt-4">Your exam card will appear here after Finance clears your fees for this semester.</p>
    @endif

    <div class="tich-card tich-table-panel tich-mt-6">
        <div class="tich-table-panel__head">
            <h3 class="tich-table-panel__title">Unit attendance &amp; eligibility</h3>
        </div>
        <div class="tich-table-wrap">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th>Attendance</th>
                        <th>Sessions</th>
                        <th>Meets 90%</th>
                        <th>Exam status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attendance as $row)
                        @php
                            $pct = (float) ($row->attendance_percentage ?? 0);
                            $meets = $pct >= 90;
                            $present = (int) ($row->total_present ?? $row->sessions_present ?? 0);
                            $total = (int) ($row->total_sessions ?? $row->sessions_total ?? 0);
                            $eligible = $feeCleared || (bool) ($row->eligible_for_exams ?? false);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $row->unit_code ?? 'Unit' }}</strong>
                                <span class="tich-caption" style="display:block;">{{ $row->unit_name ?? '' }}</span>
                            </td>
                            <td>{{ number_format($pct, 1) }}%</td>
                            <td>{{ $present }} / {{ $total }}</td>
                            <td>
                                @if ($meets)
                                    <span class="tich-badge tich-badge--success">Yes</span>
                                @else
                                    <span class="tich-badge tich-badge--danger">No</span>
                                @endif
                            </td>
                            <td>
                                @if ($eligible)
                                    <span class="tich-badge tich-badge--success">Eligible</span>
                                @else
                                    <span class="tich-badge tich-badge--warning">Not cleared</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="tich-table-empty">No attendance summaries yet for this semester.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
