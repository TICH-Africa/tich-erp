@extends('layouts.finance')

@section('title', 'Payroll')

@section('finance-content')
    @php
        $deductionAmount = function (?array $breakdown, string $code): ?float {
            if (! $breakdown) {
                return null;
            }

            foreach ($breakdown['deductions'] as $row) {
                if (($row['code'] ?? '') === $code) {
                    return (float) $row['amount'];
                }
            }

            return null;
        };
    @endphp

    <x-page-toolbar title="Payroll" meta="Monthly salary breakdown for all staff">
        <x-slot:actions>
            <a href="{{ route('finance.employee.payroll.runs.index') }}" class="tich-btn tich-btn-primary">Payroll runs</a>
            <a href="{{ route('finance.employee.payroll.settings') }}" class="tich-btn tich-btn-secondary">Tax bands &amp; rates</a>
        </x-slot:actions>
        <x-slot:filters>
            <form method="GET" action="{{ route('finance.employee.payroll.index') }}" class="tich-page-toolbar__filters-form" data-live-filter>
                @include('partials.search-field', ['placeholder' => 'Name, employee no, email...', 'value' => request('search')])
                <select id="status" name="status" class="tich-input tich-input--compact" title="Employment status" aria-label="Employment status">
                    <option value="">All statuses</option>
                    @foreach (['active', 'onboarding', 'on_leave', 'suspended', 'terminated', 'resigned'] as $status)
                        <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                    @endforeach
                </select>
                <select id="employment_category" name="employment_category" class="tich-input tich-input--compact" title="Employment type" aria-label="Employment type">
                    <option value="">All employment types</option>
                    @foreach ($employmentCategories as $code => $label)
                        <option value="{{ $code }}" {{ request('employment_category') === $code ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </x-slot:filters>
    </x-page-toolbar>

    <div class="tich-card tich-table-panel">
        <div class="tich-table-wrap" style="overflow-x: auto;">
            <table class="tich-admin-table">
                <thead>
                    <tr>
                        <th>Employee No.</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Job title</th>
                        <th>Status</th>
                        <th>Payroll</th>
                        <th>Consolidated Gross Pay (KES)</th>
                        <th>PAYE</th>
                        <th>WHT</th>
                        <th>NSSF</th>
                        <th>SHA/SHIF</th>
                        <th>AHL</th>
                        <th>Total deductions</th>
                        <th>Net (KES)</th>
                        <th>Employer cost</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php
                            $member = $row['staff'];
                            $breakdown = $row['breakdown'];
                        @endphp
                        <tr>
                            <td>{{ $member->employee_number }}</td>
                            <td>
                                <strong>{{ $member->fullName() }}</strong>
                                <p class="tich-caption">{{ $member->organisation_email }}</p>
                            </td>
                            <td>{{ $member->department->dept_name ?? '-' }}</td>
                            <td>{{ $member->job_title ?: '-' }}</td>
                            <td class="tich-caption">{{ ucfirst(str_replace('_', ' ', $member->employment_status)) }}</td>
                            @if ($breakdown)
                                <td class="tich-caption">
                                    @if ($member->usesUnpaidPayroll())
                                        Unpaid (volunteer)
                                    @elseif ($member->usesStipendPayroll())
                                        Stipend (no deductions)
                                    @elseif ($member->usesWithholdingPayroll())
                                        Withholding
                                        <span class="tich-caption">({{ rtrim(rtrim(number_format($withholdingRate, 2), '0'), '.') }}%)</span>
                                    @else
                                        Employee (PAYE + statutory)
                                    @endif
                                </td>
                                <td>{{ number_format($breakdown['gross_salary'], 2) }}</td>
                                @php $noStatutory = $member->usesStipendPayroll() || $member->usesUnpaidPayroll(); @endphp
                                <td>{{ ($member->usesWithholdingPayroll() || $noStatutory) ? '-' : number_format($deductionAmount($breakdown, 'paye') ?? 0, 2) }}</td>
                                <td>{{ $member->usesWithholdingPayroll() ? number_format($deductionAmount($breakdown, 'withholding_tax') ?? 0, 2) : '-' }}</td>
                                <td>{{ $noStatutory ? '-' : number_format($deductionAmount($breakdown, 'nssf') ?? 0, 2) }}</td>
                                <td>{{ $noStatutory ? '-' : number_format($deductionAmount($breakdown, 'sha') ?? 0, 2) }}</td>
                                <td>{{ $noStatutory ? '-' : number_format($deductionAmount($breakdown, 'ahl') ?? 0, 2) }}</td>
                                <td>{{ number_format($breakdown['total_deductions'], 2) }}</td>
                                <td><strong>{{ number_format($breakdown['net_salary'], 2) }}</strong></td>
                                <td>{{ number_format($breakdown['total_employer_cost'], 2) }}</td>
                                <td style="white-space: nowrap;">
                                    <button
                                        type="button"
                                        class="tich-btn tich-btn-ghost"
                                        data-payslip-preview-id="{{ $member->id }}"
                                        title="Preview payslip"
                                    >Preview</button>
                                    <a href="{{ route('finance.employee.payroll.report', ['staff_id' => $member->id]) }}" class="tich-btn tich-btn-ghost" target="_blank" rel="noopener" title="Open payslip externally">Open</a>
                                    <a href="{{ route('finance.employee.payroll.report.pdf', ['staff_id' => $member->id]) }}" class="tich-btn tich-btn-ghost" title="Download payslip">Download</a>
                                </td>
                            @else
                                <td colspan="9" class="tich-caption">No consolidated gross pay set</td>
                                <td></td>
                            @endif
                        </tr>
                    @empty
                        <tr>@include('partials.states.table-empty', ['colspan' => 15, 'title' => 'No staff found.', 'icon' => 'inbox'])</tr>
                    @endforelse
                </tbody>
                @if ($rows->contains(fn ($row) => $row['breakdown'] !== null))
                    <tfoot>
                        <tr>
                            <td colspan="6"><strong>Totals</strong></td>
                            <td><strong>{{ number_format($totals['gross_salary'], 2) }}</strong></td>
                            <td><strong>{{ number_format($totals['paye'], 2) }}</strong></td>
                            <td><strong>{{ number_format($totals['wht'], 2) }}</strong></td>
                            <td><strong>{{ number_format($totals['nssf'], 2) }}</strong></td>
                            <td><strong>{{ number_format($totals['sha'], 2) }}</strong></td>
                            <td><strong>{{ number_format($totals['ahl'], 2) }}</strong></td>
                            <td><strong>{{ number_format($totals['total_deductions'], 2) }}</strong></td>
                            <td><strong>{{ number_format($totals['net_salary'], 2) }}</strong></td>
                            <td><strong>{{ number_format($totals['employer_cost'], 2) }}</strong></td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    @include('hr.partials.payroll-payslip-viewer', [
        'payslipPayload' => $payslipPayload,
        'viewerId' => 'hr-payroll-payslip-viewer',
    ])
@endsection
