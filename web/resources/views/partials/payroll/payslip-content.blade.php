@php
    $isWithholding = ($breakdown['payroll_scheme'] ?? 'employee') === 'withholding';
    $isStipend = ($breakdown['payroll_scheme'] ?? 'employee') === 'stipend';
    $activeBandLines = collect($breakdown['band_breakdown'] ?? [])->filter(
        fn ($line) => ($line['tax'] ?? 0) > 0 || ($line['taxable_amount'] ?? 0) > 0
    );
@endphp

<div class="tich-payslip">
    <div class="tich-payslip__employee">
        <div>
            <span class="tich-payslip__label">Payee</span>
            <strong>{{ $breakdown['employee_name'] ?? 'Staff member' }}</strong>
        </div>
        <div>
            <span class="tich-payslip__label">Reference no.</span>
            <strong>{{ $breakdown['employee_number'] ?? '-' }}</strong>
        </div>
        <div>
            <span class="tich-payslip__label">Pay period</span>
            <strong>{{ $payPeriod ?? now()->format('F Y') }}</strong>
        </div>
        @if ($isStipend)
            <div>
                <span class="tich-payslip__label">Scheme</span>
                <strong>Intern / stipend</strong>
            </div>
        @elseif ($isWithholding)
            <div>
                <span class="tich-payslip__label">Scheme</span>
                <strong>Withholding {{ rtrim(rtrim(number_format($breakdown['withholding_rate'] ?? 0, 2), '0'), '.') }}%</strong>
            </div>
        @endif
    </div>

    <div class="tich-payslip__grid">
        <section class="tich-payslip__panel">
            <h2 class="tich-payslip__panel-title">{{ $isWithholding ? 'Fees' : 'Earnings' }}</h2>
            <table class="tich-payslip__table">
                <tbody>
                    <tr>
                        <th>{{ $isWithholding ? 'Contract fees' : 'Basic salary' }}</th>
                        <td class="num">KES {{ number_format($breakdown['basic_salary'], 2) }}</td>
                    </tr>
                    <tr>
                        <th>Allowances</th>
                        <td class="num">KES {{ number_format($breakdown['allowances'], 2) }}</td>
                    </tr>
                    <tr class="tich-payslip__total-row">
                        <th>Gross pay</th>
                        <td class="num"><strong>KES {{ number_format($breakdown['gross_salary'], 2) }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="tich-payslip__panel">
            <h2 class="tich-payslip__panel-title">Deductions</h2>
            <table class="tich-payslip__table">
                <tbody>
                    @foreach ($breakdown['deductions'] as $row)
                        <tr>
                            <th>{{ $row['label'] }}</th>
                            <td class="num">KES {{ number_format($row['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="tich-payslip__total-row">
                        <th>Total deductions</th>
                        <td class="num"><strong>KES {{ number_format($breakdown['total_deductions'], 2) }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>

    <div class="tich-payslip__net">
        <span>Net {{ $isWithholding ? 'payment' : 'pay' }}</span>
        <strong>KES {{ number_format($breakdown['net_salary'], 2) }}</strong>
    </div>

    @if (! $isWithholding && ! $isStipend && $activeBandLines->isNotEmpty())
        <div class="tich-payslip__split">
            <section class="tich-payslip__detail">
                <h2 class="tich-payslip__detail-title">PAYE band summary</h2>
                <table class="tich-payslip__table tich-payslip__table--compact">
                    <thead>
                        <tr>
                            <th>Band</th>
                            <th class="num">Taxable</th>
                            <th class="num">Rate</th>
                            <th class="num">Tax</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activeBandLines as $line)
                            <tr>
                                <td>{{ $line['label'] }}</td>
                                <td class="num">{{ number_format($line['taxable_amount'], 2) }}</td>
                                <td class="num">{{ rtrim(rtrim(number_format($line['rate_percent'], 2), '0'), '.') }}%</td>
                                <td class="num">{{ number_format($line['tax'], 2) }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td colspan="3">Before relief</td>
                            <td class="num">{{ number_format($breakdown['paye_before_relief'], 2) }}</td>
                        </tr>
                        <tr>
                            <td colspan="3">Personal relief</td>
                            <td class="num">- {{ number_format($breakdown['personal_relief'], 2) }}</td>
                        </tr>
                        <tr class="tich-payslip__total-row">
                            <td colspan="3"><strong>PAYE payable</strong></td>
                            <td class="num"><strong>{{ number_format($breakdown['paye'], 2) }}</strong></td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <div class="tich-payslip__side-stats">
                <div class="tich-payslip__stat">
                    <span class="tich-payslip__label">Taxable income</span>
                    <strong>KES {{ number_format($breakdown['taxable_income'], 2) }}</strong>
                </div>
                <div class="tich-payslip__stat">
                    <span class="tich-payslip__label">Employer cost</span>
                    <strong>KES {{ number_format($breakdown['total_employer_cost'], 2) }}</strong>
                </div>
                @if (! empty($breakdown['employer_contributions']))
                    <div class="tich-payslip__stat">
                        <span class="tich-payslip__label">Employer contributions</span>
                        <strong class="tich-payslip__stat-lines">
                            @foreach ($breakdown['employer_contributions'] as $row)
                                <span>{{ $row['label'] }} KES {{ number_format($row['amount'], 2) }}</span>
                            @endforeach
                        </strong>
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="tich-payslip__footer-grid">
            <div class="tich-payslip__stat">
                <span class="tich-payslip__label">{{ $isWithholding ? 'Taxable fees' : 'Taxable income' }}</span>
                <strong>KES {{ number_format($breakdown['taxable_income'], 2) }}</strong>
            </div>
            <div class="tich-payslip__stat">
                <span class="tich-payslip__label">{{ $isWithholding ? 'Total payable' : 'Employer cost' }}</span>
                <strong>KES {{ number_format($breakdown['total_employer_cost'], 2) }}</strong>
            </div>
        </div>
    @endif

    <p class="tich-payslip__note">
        @if ($isWithholding)
            Computer-generated withholding payment statement. Not valid without institution payroll authorisation.
        @elseif ($isStipend)
            Stipend payment (no statutory deductions). Not valid without institution payroll authorisation.
        @else
            Computer-generated payslip per configured KRA PAYE bands and statutory rates. Not valid without institution payroll authorisation.
        @endif
    </p>
</div>