<?php

namespace App\Http\Controllers\Public;

use App\Models\Student;
use App\Services\Finance\StudentFeeBalanceService;
use App\Services\PrintDocumentService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExamCardVerificationController
{
    public function __invoke(
        int $examCard,
        PrintDocumentService $documents,
        StudentFeeBalanceService $feeBalances,
    ): View
    {
        $card = DB::table('exam_cards as ec')
            ->join('students as st', 'st.id', '=', 'ec.student_id')
            ->join('semesters as sem', 'sem.id', '=', 'ec.semester_id')
            ->leftJoin('applicants as ap', 'ap.id', '=', 'st.application_id')
            ->where('ec.id', $examCard)
            ->where('ec.is_voided', 0)
            ->where(function ($registered) {
                $registered->whereExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('student_semester_registrations as ssr')
                        ->whereColumn('ssr.student_id', 'ec.student_id')
                        ->whereColumn('ssr.semester_id', 'ec.semester_id');
                })->orWhereColumn('st.current_semester_id', 'ec.semester_id');
            })
            ->select([
                'st.id as student_id',
                'st.fee_clearance_status',
                'ec.semester_id',
                'ec.exam_card_number',
                'ec.examination_number',
                'ec.issued_at',
                'st.registration_number',
                'sem.semester_label',
                'ap.first_name',
                'ap.surname',
            ])
            ->first();

        if ($card) {
            $registrationCleared = DB::table('student_semester_registrations')
                ->where('student_id', $card->student_id)
                ->where('semester_id', $card->semester_id)
                ->where('is_fee_cleared', 1)
                ->exists();
            $statusCleared = strtolower((string) $card->fee_clearance_status) === 'cleared';
            $student = Student::query()->find($card->student_id);
            $ledgerCleared = $student
                ? (bool) ($feeBalances->position($student)['is_cleared'] ?? false)
                : false;

            if (! $registrationCleared && ! $statusCleared && ! $ledgerCleared) {
                $card = null;
            }
        }

        return view('public.exam-card-verify', [
            'card' => $card,
            'institution' => $documents->institution(),
        ]);
    }
}
