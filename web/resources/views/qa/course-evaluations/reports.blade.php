@extends('layouts.qa')

@section('title', 'Reports: ' . $form->title)

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let charts = {};

    function generateReport() {
        const form = document.getElementById('reportForm');
        const formData = new FormData(form);
        const generateButton = form.querySelector('.qa-generate-button');

        generateButton.disabled = true;
        document.getElementById('reportLoading').style.display = 'block';
        document.getElementById('reportResults').style.display = 'none';
        document.getElementById('reportError').style.display = 'none';

        fetch('{{ route("qa.course-evaluations.reports.generate", $form) }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: formData,
        })
        .then(async response => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.message || 'The report could not be generated. Check your filters and try again.');
            }
            return data;
        })
        .then(data => {
            generateButton.disabled = false;
            document.getElementById('reportLoading').style.display = 'none';
            if (data.report) {
                document.getElementById('reportResults').style.display = 'block';
                renderReport(data.report);
                const savedReportLink = document.getElementById('savedReportLink');
                if (savedReportLink && data.report_id) {
                    savedReportLink.href = '{{ route("qa.course-evaluations.reports.view", [$form, "REPORT_ID"]) }}'.replace('REPORT_ID', data.report_id);
                    savedReportLink.style.display = 'inline-flex';
                }
            } else {
                document.getElementById('reportError').style.display = 'block';
                document.getElementById('reportError').textContent = data.message || 'Failed to generate report';
            }
        })
        .catch(error => {
            generateButton.disabled = false;
            document.getElementById('reportLoading').style.display = 'none';
            document.getElementById('reportError').style.display = 'block';
            document.getElementById('reportError').textContent = error.message;
        });
    }

    function renderReport(report) {
        // Summary cards
        document.getElementById('totalSubmissions').textContent = report.total_submissions;
        document.getElementById('overallRating').textContent = report.overall_rating !== null && report.overall_rating !== undefined ? Number(report.overall_rating).toFixed(1) + '%' : 'N/A';

        // Sections table
        const sectionsTbody = document.getElementById('sectionsTableBody');
        sectionsTbody.innerHTML = '';
        report.sections.forEach(section => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><strong>${section.section_title}</strong></td>
                <td>${section.avg_percentage !== null ? section.avg_percentage.toFixed(1) + '%' : 'N/A'}</td>
                <td>${section.questions_count}</td>
            `;
            sectionsTbody.appendChild(row);
        });

        // Questions table
        const questionsTbody = document.getElementById('questionsTableBody');
        questionsTbody.innerHTML = '';
        report.questions.forEach(q => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${q.question_text}</td>
                <td>${ucfirst(q.type.replace('_', ' '))}</td>
                <td>${q.responses_count}</td>
                <td>${q.avg_score !== null ? q.avg_score.toFixed(2) : 'N/A'}</td>
                <td>${q.avg_percentage !== null ? q.avg_percentage.toFixed(1) + '%' : 'N/A'}</td>
            `;
            questionsTbody.appendChild(row);
        });

        // Charts
        renderCharts(report.charts);
    }

    function renderCharts(chartsData) {
        if (typeof Chart === 'undefined') return;
        // Overall Rating Distribution
        if (chartsData.overall_rating_distribution) {
            const ctx = document.getElementById('ratingChart').getContext('2d');
            if (charts.rating) charts.rating.destroy();
            charts.rating = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: Object.keys(chartsData.overall_rating_distribution),
                    datasets: [{
                        label: 'Number of Submissions',
                        data: Object.values(chartsData.overall_rating_distribution),
                        backgroundColor: 'rgba(59, 130, 246, 0.8)',
                        borderColor: 'rgb(59, 130, 246)',
                        borderWidth: 1,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { title: { display: true, text: 'Overall Rating Distribution' } },
                    scales: { y: { beginAtZero: true, title: { display: true, text: 'Count' } } }
                }
            });
        }

        // Section Averages
        if (chartsData.section_averages) {
            const ctx = document.getElementById('sectionChart').getContext('2d');
            if (charts.section) charts.section.destroy();
            charts.section = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: Object.keys(chartsData.section_averages),
                    datasets: [{
                        label: 'Average Score (%)',
                        data: Object.values(chartsData.section_averages),
                        backgroundColor: 'rgba(16, 185, 129, 0.8)',
                        borderColor: 'rgb(16, 185, 129)',
                        borderWidth: 1,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    plugins: { title: { display: true, text: 'Section Averages' } },
                    scales: { x: { beginAtZero: true, max: 100, title: { display: true, text: 'Percentage' } } }
                }
            });
        }

        // Submissions Over Time
        if (chartsData.submissions_over_time) {
            const ctx = document.getElementById('timeChart').getContext('2d');
            if (charts.time) charts.time.destroy();
            charts.time = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: Object.keys(chartsData.submissions_over_time),
                    datasets: [{
                        label: 'Submissions',
                        data: Object.values(chartsData.submissions_over_time),
                        fill: false,
                        borderColor: 'rgb(249, 115, 22)',
                        tension: 0.1,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { title: { display: true, text: 'Submissions Over Time' } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        // Question Type Breakdown
        if (chartsData.question_type_breakdown) {
            const ctx = document.getElementById('typeChart').getContext('2d');
            if (charts.type) charts.type.destroy();
            charts.type = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: Object.keys(chartsData.question_type_breakdown),
                    datasets: [{
                        label: 'Avg Percentage',
                        data: Object.values(chartsData.question_type_breakdown).map(v => v.avg_percentage),
                        backgroundColor: [
                            'rgba(59, 130, 246, 0.8)',
                            'rgba(16, 185, 129, 0.8)',
                            'rgba(249, 115, 22, 0.8)',
                            'rgba(168, 85, 247, 0.8)',
                            'rgba(236, 72, 153, 0.8)',
                        ],
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { title: { display: true, text: 'Question Type Performance' } }
                }
            });
        }
    }

    function ucfirst(str) {
        return str.charAt(0).toUpperCase() + str.slice(1);
    }
</script>
@endpush

@section('qa-content')
<main class="qa-report-page">
    <header class="qa-report-page-header">
        <div>
            <span class="qa-report-eyebrow">Quality assurance</span>
            <h1>Evaluation reports</h1>
            <p>{{ $form->title }} · Generate summaries and review lecturer feedback.</p>
        </div>
        <a href="{{ route('qa.course-evaluations.show', $form) }}" class="tich-btn tich-btn-secondary qa-report-back">&larr; Back to form</a>
    </header>

    <!-- Report Generation Form -->
    <section class="qa-report-generator">
        <div class="qa-report-section-heading"><div><h2>Generate a report</h2><p>Choose a report type and optional filters.</p></div><span class="qa-report-step">REPORT BUILDER</span></div>
        <form id="reportForm" class="qa-report-form-grid" onsubmit="event.preventDefault(); generateReport();">
            <div class="tich-form-group">
                <label for="report_type" class="tich-label">Report Type <span class="tich-text-danger">*</span></label>
                <select id="report_type" name="report_type" class="tich-select" required>
                    <option value="summary">Summary Report</option>
                    <option value="detailed">Detailed Report</option>
                    <option value="lecturer">Lecturer Report</option>
                    <option value="unit">Unit Report</option>
                    <option value="institutional">Institutional Report</option>
                </select>
            </div>

            <div class="tich-form-group">
                <label for="unit_id" class="tich-label">Filter by Unit</label>
                <select id="unit_id" name="unit_id" class="tich-select">
                    <option value="">— All Units —</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->unit_code }} - {{ $unit->unit_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="tich-form-group">
                <label for="staff_id" class="tich-label">Filter by Lecturer</label>
                <select id="staff_id" name="staff_id" class="tich-select">
                    <option value="">— All Lecturers —</option>
                    @foreach ($staff as $s)
                        <option value="{{ $s->id }}">{{ $s->fullName() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="tich-form-group">
                <label for="semester_id" class="tich-label">Filter by Semester</label>
                <select id="semester_id" name="semester_id" class="tich-select" required>
                    @foreach ($semesters as $semester)
                        @php($progressionSemester = max(1, (int) $semester->semester_number))
                        <option value="{{ $semester->id }}" @selected((int)$semester->id === (int)$form->semester_id)>Year {{ (int) ceil($progressionSemester / 3) }} — Semester {{ (($progressionSemester - 1) % 3) + 1 }}@if ($semester->academicYear) — {{ $semester->academicYear->year_label }}@endif</option>
                    @endforeach
                </select>
            </div>

            <div class="qa-report-form-actions">
                <button type="submit" class="tich-btn tich-btn-primary qa-generate-button">
                    <svg class="tich-icon tich-icon--sm" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Generate Report
                </button>
            </div>
        </form>

        <div id="reportLoading" class="tich-text-center tich-py-8" style="display: none;">
            <div class="tich-spinner tich-mx-auto tich-mb-4"></div>
            <p class="tich-caption">Generating report...</p>
        </div>

        <div id="reportError" class="tich-alert tich-alert--danger" style="display: none;"></div>
    </section>

    <!-- Report Results -->
    <div id="reportResults" style="display: none;">
        <div class="qa-report-results-toolbar">
            <div><h2>Evaluation report</h2><p>{{ $form->title }}</p></div>
            <div class="qa-report-result-actions">
                <a id="savedReportLink" href="#" class="tich-btn tich-btn-secondary" style="display:none;">View saved report</a>
                <button type="button" class="tich-btn tich-btn-primary qa-print-control" onclick="window.print()">Print report</button>
            </div>
        </div>
        <!-- Summary Cards -->
        <div class="tich-grid tich-grid--4 tich-gap-4 tich-mb-6">
            <div class="tich-card tich-text-center">
                <p class="tich-caption tich-text-muted">Total Submissions</p>
                <p class="tich-h2 tich-mt-2" id="totalSubmissions">0</p>
            </div>
            <div class="tich-card tich-text-center">
                <p class="tich-caption tich-text-muted">Overall Rating</p>
                <p class="tich-h2 tich-mt-2 tich-text-primary" id="overallRating">N/A</p>
            </div>
            <div class="tich-card tich-text-center">
                <p class="tich-caption tich-text-muted">Form</p>
                <p class="tich-h5 tich-mt-2">{{ $form->title }}</p>
            </div>
            <div class="tich-card tich-text-center">
                <p class="tich-caption tich-text-muted">Generated</p>
                <p class="tich-h5 tich-mt-2">{{ now()->format('M d, Y H:i') }}</p>
            </div>
        </div>

        <!-- Charts Row 1 -->
        <div class="tich-grid tich-grid--2 tich-gap-4 tich-mb-6">
            <div class="tich-card qa-report-chart">
                <canvas id="ratingChart" height="300"></canvas>
            </div>
            <div class="tich-card qa-report-chart">
                <canvas id="sectionChart" height="300"></canvas>
            </div>
        </div>

        <!-- Charts Row 2 -->
        <div class="tich-grid tich-grid--2 tich-gap-4 tich-mb-6">
            <div class="tich-card qa-report-chart">
                <canvas id="timeChart" height="300"></canvas>
            </div>
            <div class="tich-card qa-report-chart">
                <canvas id="typeChart" height="300"></canvas>
            </div>
        </div>

        <!-- Sections Table -->
        <div class="tich-card tich-mb-6">
            <h3 class="tich-h4 tich-mb-4">Section Averages</h3>
            <div class="tich-table-wrap">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Section</th>
                            <th>Average Score</th>
                            <th>Questions</th>
                        </tr>
                    </thead>
                    <tbody id="sectionsTableBody">
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Questions Table -->
        <div class="tich-card">
            <h3 class="tich-h4 tich-mb-4">Question Details</h3>
            <div class="tich-table-wrap">
                <table class="tich-admin-table">
                    <thead>
                        <tr>
                            <th>Question</th>
                            <th>Type</th>
                            <th>Responses</th>
                            <th>Avg Score</th>
                            <th>Avg %</th>
                        </tr>
                    </thead>
                    <tbody id="questionsTableBody">
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @if ($savedReports->isNotEmpty())
        <section class="qa-report-history">
            <div class="qa-report-section-heading"><div><h2>Previously generated</h2><p>Open a report generated earlier.</p></div></div>
            <div class="tich-table-wrap"><table class="tich-admin-table">
                <thead><tr><th>Report</th><th>Filters</th><th>Generated</th><th></th></tr></thead>
                <tbody>
                @foreach ($savedReports as $savedReport)
                    <tr>
                        <td><strong>{{ ucfirst($savedReport->report_type) }} report</strong></td>
                        <td>{{ $savedReport->unit?->unit_code ?? 'All units' }} · {{ $savedReport->staff?->fullName() ?? 'All lecturers' }} · {{ $savedReport->semester?->semester_label ?? 'All semesters' }}</td>
                        <td>{{ $savedReport->generated_at?->format('d M Y, H:i') ?? '—' }}</td>
                        <td><a class="tich-btn tich-btn-outline tich-btn--sm" href="{{ route('qa.course-evaluations.reports.view', [$form, $savedReport]) }}">Open report</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </section>
    @endif
</main>
<style>
.qa-report-page{width:min(1180px,100%);margin:0 auto;padding:1.25rem clamp(1rem,2vw,1.75rem) 3rem;color:#253448}.qa-report-page-header{display:flex;align-items:center;justify-content:space-between;gap:1.5rem;margin-bottom:1.25rem;padding:1.35rem 1.5rem;background:#fff;border:1px solid #e1e6eb;border-radius:12px;box-shadow:0 2px 8px rgba(20,35,50,.035)}.qa-report-eyebrow{color:#39804a;font-size:.75rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase}.qa-report-page-header h1{margin:.3rem 0;color:#173b5e;font-size:clamp(1.55rem,2.5vw,2rem)}.qa-report-page-header p{margin:0;color:#657386;line-height:1.5}.qa-report-back{white-space:nowrap}.qa-report-generator,.qa-report-history{margin-bottom:1.25rem;padding:1.35rem 1.5rem;background:#fff;border:1px solid #e1e6eb;border-radius:12px;box-shadow:0 2px 8px rgba(20,35,50,.035)}.qa-report-section-heading{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-bottom:1rem}.qa-report-section-heading h2{margin:0;color:#173b5e;font-size:1.2rem}.qa-report-section-heading p{margin:.3rem 0 0;color:#6b7888}.qa-report-step{padding:.35rem .65rem;border-radius:999px;background:#edf5fb;color:#235c88;font-size:.7rem;font-weight:700;letter-spacing:.05em}.qa-report-form-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem 1.15rem}.qa-report-form-grid .tich-form-group{min-width:0}.qa-report-form-grid .tich-label{display:block;margin-bottom:.4rem;color:#344b61;font-size:.88rem;font-weight:650}.qa-report-form-grid .tich-select{box-sizing:border-box;width:100%;min-height:44px;padding:.65rem .8rem;background:#fff!important;color:#26384b;border:1px solid #cbd5df;border-radius:7px;font:inherit}.qa-report-form-actions{grid-column:1/-1;display:flex;justify-content:flex-start;padding-top:.25rem}.qa-generate-button{min-height:44px;padding-inline:1.25rem}.qa-generate-button:disabled{opacity:.65;cursor:wait}.qa-report-results-toolbar{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin:1.5rem 0 1rem;padding:.9rem 0;border-bottom:1px solid #dce3e9}.qa-report-results-toolbar h2{margin:0;color:#173b5e;font-size:1.35rem}.qa-report-results-toolbar p{margin:.25rem 0 0;color:#68788a}.qa-report-result-actions{display:flex;gap:.6rem;align-items:center}.qa-report-chart{height:340px;min-width:0}.qa-report-history .tich-table-wrap{margin-top:.5rem}.qa-report-history .tich-admin-table td{vertical-align:middle}
@media(max-width:850px){.qa-report-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.qa-report-page{padding-inline:.75rem}.qa-report-page-header{align-items:flex-start;flex-direction:column;padding:1rem}.qa-report-generator,.qa-report-history{padding:1rem}.qa-report-form-grid{grid-template-columns:1fr}.qa-report-results-toolbar{align-items:flex-start;flex-direction:column}.qa-report-result-actions{width:100%;flex-wrap:wrap}.qa-report-result-actions .tich-btn{flex:1;text-align:center}}
@media print{@page{size:auto;margin:14mm}body *{visibility:hidden!important}#reportResults,#reportResults *{visibility:visible!important}#reportResults{display:block!important;position:absolute;inset:0;width:100%;margin:0;padding:0;background:#fff;color:#111}.qa-report-generator,.qa-print-control{display:none!important}.qa-report-results-toolbar{margin:0 0 8mm;padding-bottom:4mm;border-bottom:1px solid #999}.qa-report-chart{height:75mm;break-inside:avoid}.qa-report-chart canvas{max-height:70mm}.tich-card{box-shadow:none!important;break-inside:avoid}.tich-table-wrap{overflow:visible!important}table{width:100%!important;border-collapse:collapse!important}th,td{border:1px solid #bbb!important;padding:5px!important;color:#111!important}}
</style>
@endsection
