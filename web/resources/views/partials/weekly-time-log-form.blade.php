{{-- Shared weekly time sheet grid. Expects: $log, $departments, $editable (bool), $clockDays (date => ['in','out']) --}}
@php
    $deptMap = $departments->keyBy('id');
    $clockDays = $clockDays ?? [];
@endphp

<div class="tich-card tich-mt-4">
    <div class="tich-grid tich-grid--3" style="gap:1rem;">
        <div>
            <p class="tich-caption">Names</p>
            <p><strong>{{ $log->staff?->fullName() }}</strong></p>
            <p class="tich-caption">{{ $log->staff?->employee_number }}</p>
        </div>
        <div>
            <p class="tich-caption">Month</p>
            <p><strong>{{ $log->monthLabel() }}</strong></p>
        </div>
        <div>
            <p class="tich-caption">Week No. G/REF</p>
            <p><strong>{{ $log->week_ref }}</strong></p>
            <p class="tich-caption">{{ $log->period_start?->format('d M') }} – {{ $log->period_end?->format('d M Y') }}</p>
        </div>
    </div>
</div>

<div class="tich-card tich-table-panel tich-mt-4">
    <div class="tich-table-wrap">
        <table class="tich-admin-table wtl-table">
            <thead>
                <tr>
                    <th>DAY/DATE</th>
                    <th>TIME IN</th>
                    <th>TIME OUT</th>
                    <th style="min-width:14rem;">TASKS ACCOMPLISHED</th>
                    <th>INITIALS</th>
                    <th style="min-width:10rem;">DEPT</th>
                    <th>APPROVAL SIGN</th>
                    <th>TOTAL HOURS</th>
                    <th>TOTAL UNITS</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($log->days as $day)
                    @php
                        $dateKey = $day->work_date->toDateString();
                        $disabled = ! $editable || ! $day->in_month;
                        $clockIn = $clockDays[$dateKey]['in'] ?? null;
                        $clockOut = $clockDays[$dateKey]['out'] ?? null;
                        $inLocked = $disabled || $clockIn !== null;
                        $outLocked = $disabled || $clockOut !== null;
                        $selectedDepts = is_array($day->department_ids) ? $day->department_ids : [];
                    @endphp
                    <tr class="{{ $day->in_month ? '' : 'wtl-row--outside' }}"
                        data-clock-in="{{ $clockIn ?: '' }}"
                        data-clock-out="{{ $clockOut ?: '' }}">
                        <td>
                            <strong>{{ $day->day_label }}</strong>
                            <div class="tich-caption">{{ $day->work_date->format('d/m/Y') }}</div>
                            @unless ($day->in_month)
                                <span class="tich-caption">Outside period</span>
                            @endunless
                        </td>
                        <td>
                            @if ($inLocked)
                                {{ $day->time_in ? \Illuminate\Support\Str::substr((string) $day->time_in, 0, 5) : '-' }}
                            @else
                                <input type="time" class="tich-input js-wtl-in" name="days[{{ $dateKey }}][time_in]" value="{{ $day->time_in ? \Illuminate\Support\Str::substr((string) $day->time_in, 0, 5) : '' }}">
                            @endif
                        </td>
                        <td>
                            @if ($outLocked)
                                {{ $day->time_out ? \Illuminate\Support\Str::substr((string) $day->time_out, 0, 5) : '-' }}
                            @else
                                <input type="time" class="tich-input js-wtl-out" name="days[{{ $dateKey }}][time_out]" value="{{ $day->time_out ? \Illuminate\Support\Str::substr((string) $day->time_out, 0, 5) : '' }}">
                            @endif
                        </td>
                        <td>
                            @if ($disabled)
                                <span class="tich-caption" style="white-space:pre-wrap;">{{ $day->tasks_accomplished ?: '-' }}</span>
                            @else
                                <textarea class="tich-input" name="days[{{ $dateKey }}][tasks_accomplished]" rows="2" maxlength="5000">{{ $day->tasks_accomplished }}</textarea>
                            @endif
                        </td>
                        <td>
                            @if ($disabled)
                                {{ $day->initials ?: '-' }}
                            @else
                                <input type="text" class="tich-input" name="days[{{ $dateKey }}][initials]" value="{{ $day->initials }}" maxlength="20">
                            @endif
                        </td>
                        <td>
                            @if ($disabled)
                                @php
                                    $labels = collect($selectedDepts)->map(fn ($id) => $deptMap->get((int) $id)?->dept_code ?? $deptMap->get((int) $id)?->dept_name)->filter()->implode(', ');
                                    $labels = $labels !== '' ? $labels : ((string) ($log->staff?->department?->dept_code ?: $log->staff?->department?->dept_name));
                                @endphp
                                {{ $labels !== '' ? $labels : '-' }}
                            @else
                                <div class="wtl-dept-pick">
                                    @foreach ($departments as $dept)
                                        <label class="wtl-dept-option">
                                            <input type="checkbox" name="days[{{ $dateKey }}][department_ids][]" value="{{ $dept->id }}" @checked(in_array($dept->id, $selectedDepts, false))>
                                            <span>{{ $dept->dept_code ?: $dept->dept_name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td>{{ $day->approval_sign ?: '-' }}</td>
                        <td>
                            @if ($disabled)
                                {{ $day->total_hours !== null ? number_format((float) $day->total_hours, 2) : '-' }}
                            @else
                                <input type="text" class="tich-input js-wtl-hours" inputmode="decimal" value="{{ $day->total_hours !== null ? number_format((float) $day->total_hours, 2) : '' }}" readonly tabindex="-1" aria-label="Total hours, calculated">
                            @endif
                        </td>
                        <td>
                            @if ($disabled)
                                {{ $day->total_units !== null ? number_format((float) $day->total_units, 2) : '-' }}
                            @else
                                <input type="text" class="tich-input js-wtl-units" inputmode="decimal" value="{{ $day->total_units !== null ? number_format((float) $day->total_units, 2) : '' }}" readonly tabindex="-1" aria-label="Total unit time, calculated">
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="7" style="text-align:right; font-weight:700;">TOTALS</td>
                    <td><strong class="js-wtl-total-hours">{{ number_format((float) $log->total_hours, 2) }}</strong></td>
                    <td><strong class="js-wtl-total-units">{{ number_format((float) ($log->total_units ?? 0), 2) }}</strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @if ($editable && $departments->count() > 1)
        <p class="tich-caption tich-mt-3">DEPT: tick the department you worked in on each day. A day you leave unticked stays with your own department.</p>
    @endif
    <p class="tich-caption tich-mt-3">TOTAL HOURS is worked out from time in to time out less one hour for lunch. TOTAL UNITS is double those hours. Both count only days inside the month, including any Saturday or Sunday worked.</p>
    <p class="tich-caption tich-mt-1">NOTE: To be filled on a daily basis. A Saturday or Sunday is only needed when you worked that day. Submit each month through the week of the 20th; weeks after that are optional until the next compliance cycle.</p>
</div>

<div class="tich-card tich-mt-4">
    <div class="tich-grid tich-grid--2" style="gap:1.25rem;">
        <div>
            <p class="tich-caption">Signed (Employee)</p>
            <p><strong>{{ $log->employee_signed_name ?: '-' }}</strong></p>
            <p class="tich-caption">Date: {{ $log->employee_signed_at?->format('d M Y H:i') ?? '-' }}</p>
        </div>
        <div>
            <p class="tich-caption">Endorsed by (Line manager / HOD)</p>
            <p><strong>{{ $log->manager_signed_name ?: '-' }}</strong>
                @if ($log->manager_self_endorsed)
                    <span class="tich-caption">(self-endorsed)</span>
                @endif
            </p>
            <p class="tich-caption">Sign: {{ $log->manager_signature ?: '-' }}</p>
            <p class="tich-caption">Date: {{ $log->manager_signed_at?->format('d M Y H:i') ?? '-' }}</p>
        </div>
    </div>
</div>

@if ($editable)
<script>
(function () {
    var LUNCH_HOURS = 1;
    var UNIT_MULTIPLIER = 2;

    function workedHours(a, b) {
        if (!a || !b) return null;
        var p = function (t) { var x = t.split(':'); return (+x[0]) * 60 + (+x[1]); };
        var d = p(b) - p(a);
        if (d < 0) d += 24 * 60;
        return Math.max(0, Math.round(((d / 60) - LUNCH_HOURS) * 100) / 100);
    }

    function plain(value) {
        return parseFloat(String(value).replace(/,/g, '')) || 0;
    }

    function syncTotals(table) {
        var hours = 0, units = 0;
        table.querySelectorAll('tbody tr').forEach(function (row) {
            var hrs = row.querySelector('.js-wtl-hours');
            var un = row.querySelector('.js-wtl-units');
            if (!hrs || !un) return;
            if (row.classList.contains('wtl-row--outside')) return;
            hours += plain(hrs.value);
            units += plain(un.value);
        });
        var totalHours = table.querySelector('.js-wtl-total-hours');
        var totalUnits = table.querySelector('.js-wtl-total-units');
        if (totalHours) totalHours.textContent = hours.toFixed(2);
        if (totalUnits) totalUnits.textContent = units.toFixed(2);
    }

    document.querySelectorAll('.wtl-table').forEach(function (table) {
        table.querySelectorAll('tbody tr').forEach(function (row) {
            var inn = row.querySelector('.js-wtl-in');
            var out = row.querySelector('.js-wtl-out');
            var hrs = row.querySelector('.js-wtl-hours');
            var un = row.querySelector('.js-wtl-units');
            if (!hrs || !un) return;
            if (!inn && !out) return;

            // A clocked half has no input to read, so the row carries its value.
            var fixedIn = row.getAttribute('data-clock-in') || '';
            var fixedOut = row.getAttribute('data-clock-out') || '';

            function sync() {
                var h = workedHours(inn ? inn.value : fixedIn, out ? out.value : fixedOut);
                hrs.value = h === null ? '' : h.toFixed(2);
                un.value = h === null ? '' : (h * UNIT_MULTIPLIER).toFixed(2);
                syncTotals(table);
            }
            if (inn) inn.addEventListener('change', sync);
            if (out) out.addEventListener('change', sync);
        });
    });
})();
</script>
@endif
