<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\OffboardingQuestionnaireInvitation;
use App\Models\OffboardingQuestionnaireTemplate;
use App\Models\Staff;
use App\Models\StaffContract;
use App\Services\OffboardingQuestionnaireService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OffboardingQuestionnaireInvitationController extends Controller
{
    public function __construct(
        protected OffboardingQuestionnaireService $questionnaires,
    ) {}

    public function index(): View
    {
        $invitations = OffboardingQuestionnaireInvitation::query()
            ->with(['staff', 'template', 'sender'])
            ->orderByDesc('sent_at')
            ->paginate(25);

        return view('hr.offboarding.questionnaires.invitations.index', [
            'invitations' => $invitations,
        ]);
    }

    public function create(Request $request): View
    {
        $staff = Staff::query()
            ->excludePlatformOperators()
            ->with([
                'department',
                'contracts' => fn ($query) => $query
                    ->active()
                    ->whereNotNull('end_date')
                    ->orderBy('end_date'),
            ])
            ->orderBy('surname')
            ->get();

        $templates = OffboardingQuestionnaireTemplate::query()
            ->where('is_active', true)
            ->orderBy('title')
            ->get();

        $expiringContracts = StaffContract::query()
            ->with(['staff.department'])
            ->active()
            ->whereNotNull('end_date')
            ->where('end_date', '<=', now()->addDays(60))
            ->where('end_date', '>=', now())
            ->orderBy('end_date')
            ->limit(50)
            ->get();

        $preselectedStaffId = $request->integer('staff_id') ?: null;

        return view('hr.offboarding.questionnaires.invitations.create', [
            'staffList' => $staff,
            'templates' => $templates,
            'expiringContracts' => $expiringContracts,
            'preselectedStaffId' => $preselectedStaffId,
            'categoryLabels' => config('tich-payroll.employment_categories', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'template_id' => [
                'required',
                'integer',
                Rule::exists('offboarding_questionnaire_templates', 'id')->where('is_active', true),
            ],
            'staff_contract_id' => ['nullable', 'integer', 'exists:staff_contracts,id'],
        ]);

        $staff = Staff::query()->findOrFail($validated['staff_id']);

        try {
            $invitation = $this->questionnaires->sendToStaff(
                $staff,
                $request->user(),
                (int) $validated['template_id'],
                $validated['staff_contract_id'] ?? null,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['send' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('hr.offboarding.questionnaires.invitations.show', $invitation)
            ->with('success', 'Questionnaire sent to '.$staff->fullName().'.');
    }

    public function show(OffboardingQuestionnaireInvitation $invitation): View
    {
        $invitation->load([
            'staff.department',
            'template.questions',
            'answers.question',
            'sender.staff',
            'paperUploader',
            'contract',
        ]);
        $paperPreviewMime = null;
        if ($invitation->hasPaperFile()) {
            $disk = Storage::disk('local');
            if ($disk->exists($invitation->paper_file_path)) {
                $paperPreviewMime = $disk->mimeType($invitation->paper_file_path) ?: 'application/octet-stream';
            }
        }

        if ($invitation->status === OffboardingQuestionnaireInvitation::STATUS_SUBMITTED
            && $invitation->hr_acknowledged_at === null) {
            $this->questionnaires->acknowledge($invitation, request()->user());
            $invitation->refresh();
        }

        return view('hr.offboarding.questionnaires.invitations.show', [
            'invitation' => $invitation,
            'prefill' => $invitation->prefill_snapshot ?? [],
            'categoryLabels' => config('tich-payroll.employment_categories', []),
            'paperPreviewMime' => $paperPreviewMime,
        ]);
    }

    public function storePaper(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'template_id' => [
                'required',
                'integer',
                Rule::exists('offboarding_questionnaire_templates', 'id')->where('is_active', true),
            ],
            'staff_contract_id' => ['nullable', 'integer', 'exists:staff_contracts,id'],
            'paper_file' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp'],
            'paper_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $staff = Staff::query()->findOrFail($validated['staff_id']);

        try {
            $invitation = $this->questionnaires->registerPaperSubmission(
                $staff,
                $request->user(),
                (int) $validated['template_id'],
                $request->file('paper_file'),
                $validated['staff_contract_id'] ?? null,
                $validated['paper_notes'] ?? null,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['paper' => $e->getMessage()])->withInput();
        }

        if ($request->filled('return_offboarding_id')) {
            return redirect()
                ->route('hr.offboarding.show', (int) $request->input('return_offboarding_id'))
                ->with('success', 'Paper questionnaire uploaded for '.$staff->fullName().'.');
        }

        return redirect()
            ->route('hr.offboarding.questionnaires.invitations.show', $invitation)
            ->with('success', 'Paper questionnaire uploaded for '.$staff->fullName().'.');
    }

    public function uploadPaper(Request $request, OffboardingQuestionnaireInvitation $invitation): RedirectResponse
    {
        $validated = $request->validate([
            'paper_file' => ['required', 'file', 'max:20480', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp'],
            'paper_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->questionnaires->attachPaperUpload(
                $invitation,
                $request->user(),
                $request->file('paper_file'),
                $validated['paper_notes'] ?? null,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['paper' => $e->getMessage()]);
        }

        return redirect()
            ->route('hr.offboarding.questionnaires.invitations.show', $invitation)
            ->with('success', 'Paper questionnaire saved on file.');
    }

    public function downloadPaper(OffboardingQuestionnaireInvitation $invitation): StreamedResponse
    {
        abort_unless($invitation->hasPaperFile(), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($invitation->paper_file_path), 404);

        $filename = $invitation->paperFileDisplayName() ?? 'offboarding-questionnaire.pdf';

        return $disk->download($invitation->paper_file_path, $filename);
    }

    public function previewPaper(OffboardingQuestionnaireInvitation $invitation): StreamedResponse
    {
        abort_unless($invitation->hasPaperFile(), 404);

        $disk = Storage::disk('local');
        $path = $invitation->paper_file_path;
        abort_unless($disk->exists($path), 404);

        $mime = $disk->mimeType($path) ?: 'application/octet-stream';
        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 415);

        $filename = preg_replace(
            '/[^\w.\-() ]+/u',
            '_',
            $invitation->paperFileDisplayName() ?: 'questionnaire',
        ) ?: 'questionnaire';

        return $disk->response(
            $path,
            $filename,
            [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}