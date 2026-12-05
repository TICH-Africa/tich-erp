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
        ? 'width:3.5cm;height:3.5cm;min-width:3.5cm;min-height:3.5cm;max-width:3.5cm;max-height:3.5cm;'
        : '';
    $payeePhotoImgStyle = ! empty($forPdf)
        ? 'width:3.5cm;height:3.5cm;min-width:3.5cm;min-height:3.5cm;max-width:3.5cm;max-height:3.5cm;object-fit:cover;display:block;border:0.6pt solid #d1d5db;'
        : '';
    $payeePhotoPlaceholderStyle = ! empty($forPdf)
        ? 'width:3.5cm;height:3.5cm;min-width:3.5cm;min-height:3.5cm;max-width:3.5cm;max-height:3.5cm;display:block;text-align:center;line-height:3.5cm;font-size:13pt;font-weight:bold;color:#4b5563;background:#e5e7eb;border:0.6pt solid #d1d5db;'
        : '';

    $payeeFields = [
        ['label' => 'PAYEE', 'value' => $breakdown['employee_name'] ?? 'Staff member'],
        ['label' => 'Reference no.', 'value' => $breakdown['employee_number'] ?? '-'],
        ['label' => 'Pay period', 'value' => $payPeriod ?? now()->format('F Y')],
    ];
    if ($isStipend) {
        $payeeFields[] = ['label' => 'Scheme', 'value' => 'Intern'];
    } elseif ($isWithholding) {
        $withholdingRateLabel = rtrim(rtrim(number_format($breakdown['withholding_rate'] ?? 0, 2), '0'), '.');
        $payeeFields[] = ['label' => 'Scheme', 'value' => 'Withholding '.$withholdingRateLabel.'%'];
    }
    $payeeFields[] = ['label' => 'KRA PIN', 'value' => $payeeStaff?->kra_pin ?: '—'];
    $payeeFields[] = ['label' => 'ID no.', 'value' => $payeeStaff?->national_id_number ?: '—'];
    $payeeFields[] = ['label' => 'Personal email', 'value' => $payeeStaff?->primary_email ?: '—'];
    $payeeFields[] = ['label' => 'Phone number', 'value' => $payeeStaff?->phone_number ?: '—'];

    // Same 3-column flow as web preview (.tich-payslip__payee-fields grid).
    $payeeFieldRows = array_chunk($payeeFields, 3);
    foreach ($payeeFieldRows as $rowIndex => $row) {
        while (count($payeeFieldRows[$rowIndex]) < 3) {
            $payeeFieldRows[$rowIndex][] = null;
        }
    }
@endphp

<div class="tich-payslip">
    @if (! empty($forPdf))
        <table class="tich-payslip__payee tich-payslip__payee--pdf" width="100%" cellspacing="0" cellpadding="0">
            <tr>
                <td class="tich-payslip__payee-photo-cell" width="35mm" style="width:3.5cm;vertical-align:top;padding:5pt 6pt 5pt 7pt;">
                    @include('partials.payroll.payslip-payee-photo')
                </td>
                <td class="tich-payslip__payee-fields-cell" style="vertical-align:top;padding:5pt 7pt 5pt 4pt;">
                    @include('partials.payroll.payslip-payee-fields')
                </td>
            </tr>
        </table>
    @else
        <div class="tich-payslip__payee">
            @include('partials.payroll.payslip-payee-photo')
            @include('partials.payroll.payslip-payee-fields')
        </div>
    @endif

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