@extends('layouts.hr')

@section('title', 'Master Payroll — '.$run->periodLabel())

@section('hr-content')
    @include('partials.financial-privacy')

    <x-page-toolbar :title="'Master Payroll — '.$run->periodLabel()" :meta="$run->run_number.' · '.ucfirst($run->status).' · '.$run->staff_count.' staff'">
        <x-slot:actions>
            <a href="{{ route('hr.payroll.master-payroll.index') }}" class="tich-btn tich-btn-secondary">&larr; All master payrolls</a>
            <a href="{{ $downloadUrl }}" class="tich-btn tich-btn-primary">Download Excel</a>
            <a href="{{ route('hr.payroll.runs.show', $run) }}" class="tich-btn tich-btn-ghost">Payroll run</a>
        </x-slot:actions>
    </x-page-toolbar>

    <p class="tich-caption tich-mt-4">
        Full payroll register for {{ $run->periodLabel() }} including earnings, statutory deductions, net pay, bank details, and employer cost per employee.
        File: <span class="tich-text">{{ $filename }}</span>
    </p>

    <section class="tich-dept-panel tich-mt-8">
        <div class="tich-dept-panel__head">
            <h2 class="tich-h2 tich-dept-panel__title">Excel preview</h2>
        </div>

        @if ($previewHtml)
            <div class="doc-viewer doc-viewer--single doc-viewer--timetable">
                <div class="doc-viewer__panel doc-viewer__panel--full">
                    <div class="doc-viewer__stage doc-viewer__stage--document">
                        <p class="tich-caption doc-viewer__swipe-hint">Swipe the sheet sideways to see all columns.</p>
                        <div class="doc-viewer__paper">
                            {!! $previewHtml !!}
                        </div>
                    </div>
                </div>
            </div>
            <p class="tich-caption tich-mt-4">
                <a href="{{ $downloadUrl }}" class="tich-link">Download {{ $filename }}</a>
            </p>
        @else
            <article class="tich-card">
                <p class="tich-text tich-mb-4">In-browser preview is not available on this server. Download the Excel file to open it locally.</p>
                <a href="{{ $downloadUrl }}" class="tich-btn tich-btn-primary">Download Excel</a>
            </article>
        @endif
    </section>
@endsection