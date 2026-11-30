<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Student Recruitment and Enrollment Analytics</title>
    <style>
        body { font-family: sans-serif; color: #1f2937; font-size: 10pt; }
        h1 { color: #123b52; font-size: 21pt; margin: 0 0 4pt; }
        h2 { color: #123b52; font-size: 14pt; margin: 18pt 0 8pt; }
        .meta { color: #64748b; font-size: 9pt; }
        .metrics { width: 100%; border-collapse: separate; border-spacing: 7pt; margin: 12pt 0; }
        .metric { background: #f1f5f9; border: 1px solid #dbe3eb; padding: 11pt; }
        .metric-label { color: #475569; font-size: 9pt; }
        .metric-value { color: #123b52; font-size: 20pt; font-weight: bold; margin-top: 4pt; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #123b52; color: #fff; text-align: left; padding: 6pt; }
        table.data td { border-bottom: 1px solid #dbe3eb; padding: 5pt 6pt; vertical-align: middle; }
        .bar-table { width: 100%; border-collapse: collapse; }
        table.data .bar-table td { border: 0; padding: 0; height: 8pt; line-height: 8pt; font-size: 1pt; }
        .bar-applications { background: #277da1; }
        .bar-enrollments { background: #43aa8b; }
        .bar-remaining { background: #e2e8f0; }
        .legend { color: #475569; font-size: 8pt; margin: 6pt 0; }
        .note { color: #64748b; font-size: 8pt; margin-top: 12pt; }
    </style>
</head>
<body>
    <h1>Student Recruitment and Enrollment Analytics</h1>
    <div class="meta">Generated {{ now()->format('d M Y, H:i') }} · Reporting period: {{ now()->startOfMonth()->subMonths(11)->format('M Y') }} – {{ now()->format('M Y') }}</div>

    <table class="metrics">
        <tr>
            <td class="metric" width="25%">
                <div class="metric-label">All applications</div>
                <div class="metric-value">{{ number_format($totalApplications) }}</div>
            </td>
            <td class="metric" width="25%">
                <div class="metric-label">Submitted applications</div>
                <div class="metric-value">{{ number_format($submittedApplications) }}</div>
            </td>
            <td class="metric" width="25%">
                <div class="metric-label">Under review</div>
                <div class="metric-value">{{ number_format($underReview) }}</div>
            </td>
            <td class="metric" width="25%">
                <div class="metric-label">Active enrolled students</div>
                <div class="metric-value">{{ number_format($activeStudents) }}</div>
            </td>
        </tr>
    </table>

    <h2>Applications and enrolment by programme</h2>
    <div class="legend">
        <span style="color:#277da1;">■</span> Submitted applications
        &nbsp;&nbsp; <span style="color:#43aa8b;">■</span> Active enrolled students
    </div>
    <table class="data">
        <thead>
            <tr>
                <th width="42%">Programme</th>
                <th width="14%">Applications</th>
                <th width="14%">Enrolled</th>
                <th width="30%">Relative volume</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($programBreakdown as $row)
                @php
                    $applicationsWidth = (int) ceil(min(100, $row['applications'] / $maxProgramCount * 100));
                    $enrolledWidth = (int) ceil(min(100, $row['enrolled'] / $maxProgramCount * 100));
                @endphp
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ number_format($row['applications']) }}</td>
                    <td>{{ number_format($row['enrolled']) }}</td>
                    <td>
                        <table class="bar-table" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="bar-applications" width="{{ $applicationsWidth }}%">&nbsp;</td>
                                <td class="bar-remaining" width="{{ 100 - $applicationsWidth }}%">&nbsp;</td>
                            </tr>
                            <tr><td colspan="2" style="height:2pt;line-height:2pt;">&nbsp;</td></tr>
                            <tr>
                                <td class="bar-enrollments" width="{{ $enrolledWidth }}%">&nbsp;</td>
                                <td class="bar-remaining" width="{{ 100 - $enrolledWidth }}%">&nbsp;</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No programme data is available.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Monthly application and enrolment trends</h2>
    <table class="data">
        <thead>
            <tr>
                <th width="18%">Month</th>
                <th width="14%">Applications</th>
                <th width="14%">Enrolments</th>
                <th width="54%">Trend (relative volume)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($trend as $row)
                @php
                    $applicationsWidth = (int) ceil(min(100, $row['applications'] / $maxTrendCount * 100));
                    $enrollmentsWidth = (int) ceil(min(100, $row['enrollments'] / $maxTrendCount * 100));
                @endphp
                <tr>
                    <td>{{ $row['month'] }}</td>
                    <td>{{ number_format($row['applications']) }}</td>
                    <td>{{ number_format($row['enrollments']) }}</td>
                    <td>
                        <table class="bar-table" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="bar-applications" width="{{ $applicationsWidth }}%">&nbsp;</td>
                                <td class="bar-remaining" width="{{ 100 - $applicationsWidth }}%">&nbsp;</td>
                            </tr>
                            <tr><td colspan="2" style="height:2pt;line-height:2pt;">&nbsp;</td></tr>
                            <tr>
                                <td class="bar-enrollments" width="{{ $enrollmentsWidth }}%">&nbsp;</td>
                                <td class="bar-remaining" width="{{ 100 - $enrollmentsWidth }}%">&nbsp;</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="note">Submitted applications exclude drafts. Under review includes submitted, submitted to administration, or academic-review applications that have not been approved or rejected. Enrolments count active student records by programme and date of admission.</p>
</body>
</html>
