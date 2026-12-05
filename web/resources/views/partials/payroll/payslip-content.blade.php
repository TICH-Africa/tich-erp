@php
    $isWithholding = ($breakdown['payroll_scheme'] ?? 'employee') === 'withholding';
    $isStipend = ($breakdown['payroll_scheme'] ?? 'employee') === 'stipend';
    $payeeStaff = $payeeStaff ?? null;
    $payeePhotoSrc = $payeeStaff?->documentPhotoSrc(! empty($forPdf));
    $payslipDeductionLines = \App\Support\PayrollDeductionDisplay::payslipLines($breakdown);
    $payslipTotalDeductions = \App\Support\PayrollDeductionDisplay::payslipTotalDeductionsDisplay($breakdown);
    $payslipTaxableIncome = \App\Support\PayrollDeductionDisplay::payslipTaxableIncomeDisplay($breakdown);
    // mPDF respects inline mm/cm on images more reliably than stylesheet-only rules.
    $payeePhotoBoxStyle = ! empty($forPdf)
        ? 'width:4cm;height:4cm;min-width:4cm;min-height:4cm;max-width:4cm;max-height:4cm;'
        : '';
    $payeePhotoImgStyle = ! empty($forPdf)
        ? 'width:4cm;height:4cm;min-width:4cm;min-height:4cm;max-width:4cm;max-height:4cm;object-fit:cover;display:block;border:0.6pt solid #d1d5db;'
        : '';
    $payeePhotoPlaceholderStyle = ! empty($forPdf)
        ? 'width:4cm;height:4cm;min-width:4cm;min-height:4cm;max-width:4cm;max-height:4cm;display:block;text-align:center;line-height:4cm;font-size:14pt;font-weight:bold;color:#4b5563;background:#e5e7eb;border:0.6pt solid #d1d5db;'
        : '';
@endphp

<div class="tich-payslip">
    <div class="tich-payslip__payee">
        <div class="tich-payslip__payee-photo" aria-hidden="true"@if ($payeePhotoBoxStyle !== '') style="{{ $payeePhotoBoxStyle }}"@endif>
            @if ($payeePhotoSrc)
                <img
                    src="{{ $payeePhotoSrc }}"
                    alt=""
                    @if ($payeePhotoImgStyle !== '')
                        style="{{ $payeePhotoImgStyle }}"
                    @endif
                >
            @else
                <span
                    class="tich-payslip__payee-photo-placeholder"
                    @if ($payeePhotoPlaceholderStyle !== '')
                        style="{{ $payeePhotoPlaceholderStyle }}"
                    @endif
                >{{ $payeeStaff?->initials() ?: '—' }}</span>
            @endif
        </div>
        <div class="tich-payslip__payee-fields">
            <div>
                <span class="tich-payslip__label">PAYEE</span>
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
                    <strong>Intern</strong>
                </div>
            @elseif ($isWithholding)
                <div>
                    <span class="tich-payslip__label">Scheme</span>
                    <strong>Withholding {{ rtrim(rtrim(number_format($breakdown['withholding_rate'] ?? 0, 2), '0'), '.') }}%</strong>
                </div>
            @endif
            <div>
                <span class="tich-payslip__label">KRA PIN</span>
                <strong>{{ $payeeStaff?->kra_pin ?: '—' }}</strong>
            </div>
            <div>
                <span class="tich-payslip__label">ID no.</span>
                <strong>{{ $payeeStaff?->national_id_number ?: '—' }}</strong>
            </div>
            <div>
                <span class="tich-payslip__label">Personal email</span>
                <strong>{{ $payeeStaff?->primary_email ?: '—' }}</strong>
            </div>
            <div>
                <span class="tich-payslip__label">Phone number</span>
                <strong>{{ $payeeStaff?->phone_number ?: '—' }}</strong>
            </div>
        </div>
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
                        <th>Consolidated gross pay</th>
                        <td class="num"><strong>KES {{ number_format($breakdown['gross_salary'], 2) }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="tich-payslip__panel">
            <h2 class="tich-payslip__panel-title">Deductions</h2>
            <table class="tich-payslip__table">
                <tbody>
                    @foreach ($payslipDeductionLines as $row)
                        <tr>
                            <th>{{ $row['label'] }}</th>
                            <td class="num">{{ $row['display'] }}</td>
                        </tr>
                    @endforeach
                    <tr class="tich-payslip__total-row">
                        <th>Total deductions</th>
                        <td class="num"><strong>{{ $payslipTotalDeductions }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>

    <div class="tich-payslip__net">
        <span>Net {{ $isWithholding ? 'payment' : 'pay' }}</span>
        <strong>KES {{ number_format($breakdown['net_salary'], 2) }}</strong>
    </div>

    <div class="tich-payslip__footer-grid">
        <div class="tich-payslip__stat">
            <span class="tich-payslip__label">{{ $isWithholding ? 'Taxable fees' : 'Taxable income' }}</span>
            <strong>{{ $payslipTaxableIncome }}</strong>
        </div>
        <div class="tich-payslip__stat">
            <span class="tich-payslip__label">{{ $isWithholding ? 'Total payable' : 'Employer cost' }}</span>
            <strong>KES {{ number_format($breakdown['total_employer_cost'], 2) }}</strong>
        </div>
        @if (! $isWithholding && ! $isStipend && ! empty($breakdown['employer_contributions']))
            <div class="tich-payslip__stat tich-payslip__stat--wide">
                <span class="tich-payslip__label">Employer contributions</span>
                <strong class="tich-payslip__stat-lines">
                    @foreach ($breakdown['employer_contributions'] as $row)
                        <span>{{ $row['label'] }} KES {{ number_format($row['amount'], 2) }}</span>
                    @endforeach
                </strong>
            </div>
        @endif
    </div>

    <p class="tich-payslip__note">
        @if ($isWithholding)
            Computer-generated withholding payment statement. Not valid without institution payroll authorisation.
        @elseif ($isStipend)
            Intern payment (no deductions). Not valid without institution payroll authorisation.
        @else
            Computer-generated payslip. Not valid without institution payroll authorisation.
        @endif
    </p>
</div>