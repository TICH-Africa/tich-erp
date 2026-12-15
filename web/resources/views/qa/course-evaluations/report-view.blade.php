@extends('layouts.qa')

@section('title', 'View Report: ' . $report->report_type)

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let charts = {};

    document.addEventListener('DOMContentLoaded', function() {
        const reportData = @json($report->report_data);
        const chartsData = @json($report->charts_data);
        renderReport(reportData, chartsData);
    });

    function renderReport(report, chartsData) {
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
        renderCharts(chartsData);
    }

    function renderCharts(chartsData) {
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
<div class="tich-container qa-saved-report-print-area">
    <div class="tich-page-header tich-flex tich-flex--between tich-flex--wrap tich-gap-4">
        <div>
            <h1 class="tich-h2">Evaluation Report</h1>
            <p class="tich-caption tich-mt-1">
                {{ ucfirst($report->report_type) }} Report for "{{ $form->title }}"
                @if ($report->unit)
                    — {{ $report->unit->unit_code }} ({{ $report->unit->unit_name }})
                @endif
                @if ($report->staff)
                    — {{ $report->staff->fullName() }}
                @endif
                @if ($report->semester)
                    — {{ $report->semester->semester_label }}
                @endif
            </p>
        </div>
        <div class="qa-saved-report-actions">
        <button type="button" class="tich-btn tich-btn-primary qa-print-control" onclick="window.print()">Print report</button>
        <a href="{{ route('qa.course-evaluations.reports', $form) }}" class="tich-btn tich-btn-secondary qa-print-control">
            <svg class="tich-icon tich-icon--sm" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            Back to Reports
        </a>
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
            <p class="tich-caption tich-text-muted">Report Type</p>
            <p class="tich-h5 tich-mt-2">{{ ucfirst($report->report_type) }}</p>
        </div>
        <div class="tich-card tich-text-center">
            <p class="tich-caption tich-text-muted">Generated</p>
            <p class="tich-h5 tich-mt-2">{{ $report->generated_at?->format('M d, Y H:i') ?? 'Unknown' }}</p>
        </div>
    </div>

    <!-- Charts Row 1 -->
    <div class="tich-grid tich-grid--2 tich-gap-4 tich-mb-6">
        <div class="tich-card">
            <canvas id="ratingChart" height="300"></canvas>
        </div>
        <div class="tich-card">
            <canvas id="sectionChart" height="300"></canvas>
        </div>
    </div>

    <!-- Charts Row 2 -->
    <div class="tich-grid tich-grid--2 tich-gap-4 tich-mb-6">
        <div class="tich-card">
            <canvas id="timeChart" height="300"></canvas>
        </div>
        <div class="tich-card">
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
<style>
.qa-saved-report-actions{display:flex;gap:.6rem;align-items:center}
@media print{@page{size:auto;margin:14mm}body *{visibility:hidden!important}.qa-saved-report-print-area,.qa-saved-report-print-area *{visibility:visible!important}.qa-saved-report-print-area{position:absolute;inset:0;width:100%;max-width:none;margin:0;padding:0;color:#111;background:#fff}.qa-print-control{display:none!important}.tich-card{box-shadow:none!important;break-inside:avoid}.tich-table-wrap{overflow:visible!important}table{width:100%!important;border-collapse:collapse!important}th,td{border:1px solid #bbb!important;padding:5px!important;color:#111!important}canvas{max-height:75mm}}
</style>
@endsection
