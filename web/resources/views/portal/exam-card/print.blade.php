@extends('layouts.print-document')

@section('document-content')
    <table class="tich-exam-card__content">
        <tr>
            <td class="tich-exam-card__identity">
                <span class="tich-exam-card__label">Student</span>
                <strong class="tich-exam-card__name">{{ $student->applicant?->fullName() ?? $student->registration_number }}</strong>

                <table class="tich-exam-card__fields"><tr>
                    <td style="width:50%">
                        <span class="tich-exam-card__label">Registration no.</span>
                        <strong class="tich-exam-card__value">{{ $student->registration_number }}</strong>
                    </td>
                    <td style="width:50%;padding-right:0">
                        <span class="tich-exam-card__label">Examination no.</span>
                        <strong class="tich-exam-card__value">{{ $exam_card->examination_number ?? $student->registration_number }}</strong>
                    </td>
                </tr><tr>
                    <td colspan="2" style="padding-right:0">
                        <span class="tich-exam-card__label">Programme</span>
                        <strong class="tich-exam-card__value">{{ $program?->program_name ?? '-' }}</strong>
                    </td>
                </tr><tr>
                    <td colspan="2" style="padding-right:0">
                        <span class="tich-exam-card__label">Card number</span>
                        <strong class="tich-exam-card__value">{{ $exam_card->exam_card_number }}</strong>
                    </td>
                </tr></table>
                <div class="tich-exam-card__footer">
                    Present with your student ID at the exam room · Issued {{ \Illuminate\Support\Carbon::parse($exam_card->issued_at)->format('d M Y') }}
                </div>
            </td>
            <td class="tich-exam-card__verify">
                <barcode code="{{ $verificationUrl }}" type="QR" size="0.56" error="M" disableborder="1" />
                <span class="tich-exam-card__qr-label">SCAN TO VERIFY</span>
            </td>
        </tr>
    </table>
@endsection
