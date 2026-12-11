<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\StudentExamCardService;
use App\Services\StudentPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalExamCardController extends Controller
{
    public function __construct(
        protected StudentPortalService $portalService,
        protected StudentExamCardService $examCards,
    ) {}

    public function print(Request $request): Response
    {
        $student = $this->portalService->studentForUser($request->user());
        abort_unless($student, 404);

        $semesterId = (int) $request->integer('semester', $student->current_semester_id ?? 0);
        abort_unless($semesterId > 0, 404);

        return $this->examCards->inlinePdfResponse(
            $student,
            $semesterId,
            'exam-card-'.Str::slug($student->registration_number).'.pdf',
        );
    }

    public function pdf(Request $request): StreamedResponse
    {
        $student = $this->portalService->studentForUser($request->user());
        abort_unless($student, 404);

        $semesterId = (int) $request->integer('semester', $student->current_semester_id ?? 0);
        abort_unless($semesterId > 0, 404);

        return $this->examCards->downloadPdfResponse(
            $student,
            $semesterId,
            'exam-card-'.Str::slug($student->registration_number).'.pdf',
        );
    }

}
