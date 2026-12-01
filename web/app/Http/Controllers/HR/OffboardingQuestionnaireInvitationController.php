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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    public function createOffline(): View
    {
        return view('hr.offboarding.questionnaires.invitations.offline', [
            'staffList' => Staff::query()
                ->excludePlatformOperators()
                ->orderBy('surname')
                ->orderBy('first_name')
                ->get(['id', 'first_name', 'surname', 'employee_number', 'employment_category']),
            'templates' => OffboardingQuestionnaireTemplate::query()
                ->where('is_active', true)
                ->orderBy('title')
                ->get(),
            'categoryLabels' => config('tich-payroll.employment_categories', []),
        ]);
    }

    public function storeOffline(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'integer', 'exists:staff,id'],
            'template_id' => [
                'required',
                'integer',
                Rule::exists('offboarding_questionnaire_templates', 'id')->where('is_active', true),
            ],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $staff = Staff::query()->excludePlatformOperators()->findOrFail($validated['staff_id']);
        $template = OffboardingQuestionnaireTemplate::query()->where('is_active', true)->findOrFail($validated['template_id']);
        $this->assertTemplateMatchesStaff($template, $staff);

        $file = $validated['file'];
        $filePath = $this->storeOfflineQuestionnaireFile($file, $staff);
        try {
            $invitation = OffboardingQuestionnaireInvitation::query()->create([
                'staff_id' => $staff->id,
                'template_id' => $template->id,
                'status' => OffboardingQuestionnaireInvitation::STATUS_SUBMITTED,
                'response_source' => OffboardingQuestionnaireInvitation::SOURCE_OFFLINE_UPLOAD,
                'prefill_snapshot' => $this->questionnaires->buildPrefillSnapshot($staff),
                'offline_document_path' => $filePath,
                'offline_document_name' => $this->safeOriginalFileName($file),
                'offline_document_mime' => $file->getMimeType() ?: 'application/octet-stream',
                'sent_by_user_id' => $request->user()->id,
                'sent_at' => now(),
                'submitted_at' => now(),
                'hr_acknowledged_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($filePath);
            throw $exception;
        }

        return redirect()
            ->route('hr.offboarding.questionnaires.invitations.show', $invitation)
            ->with('success', 'Offline questionnaire uploaded.');
    }

    public function replaceOfflineDocument(Request $request, OffboardingQuestionnaireInvitation $invitation): RedirectResponse
    {
        abort_unless($invitation->response_source === OffboardingQuestionnaireInvitation::SOURCE_OFFLINE_UPLOAD, 404);
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $file = $validated['file'];
        $newPath = $this->storeOfflineQuestionnaireFile($file, $invitation->staff);
        $oldPath = $invitation->offline_document_path;

        try {
            $invitation->update([
                'offline_document_path' => $newPath,
                'offline_document_name' => $this->safeOriginalFileName($file),
                'offline_document_mime' => $file->getMimeType() ?: 'application/octet-stream',
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPath);
            throw $exception;
        }

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()
            ->route('hr.offboarding.questionnaires.invitations.show', $invitation)
            ->with('success', 'Offline questionnaire file replaced.');
    }

    public function previewOfflineDocument(OffboardingQuestionnaireInvitation $invitation): StreamedResponse
    {
        abort_unless($invitation->response_source === OffboardingQuestionnaireInvitation::SOURCE_OFFLINE_UPLOAD, 404);
        abort_unless($invitation->offline_document_path
            && Storage::disk('local')->exists($invitation->offline_document_path), 404);

        $mime = $invitation->offline_document_mime ?: 'application/octet-stream';
        abort_unless($mime === 'application/pdf' || str_starts_with($mime, 'image/'), 415);

        $filename = preg_replace('/[^\w.\-() ]+/u', '_', $invitation->offline_document_name ?: 'questionnaire') ?: 'questionnaire';

        return Storage::disk('local')->response(
            $invitation->offline_document_path,
            $filename,
            [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function show(OffboardingQuestionnaireInvitation $invitation): View
    {
        $invitation->load([
            'staff.department',
            'template.questions',
            'answers.question',
            'sender.staff',
            'contract',
        ]);

        if ($invitation->status === OffboardingQuestionnaireInvitation::STATUS_SUBMITTED
            && $invitation->hr_acknowledged_at === null) {
            $this->questionnaires->acknowledge($invitation, request()->user());
            $invitation->refresh();
        }

        return view('hr.offboarding.questionnaires.invitations.show', [
            'invitation' => $invitation,
            'prefill' => $invitation->prefill_snapshot ?? [],
            'categoryLabels' => config('tich-payroll.employment_categories', []),
        ]);
    }

    private function assertTemplateMatchesStaff(OffboardingQuestionnaireTemplate $template, Staff $staff): void
    {
        $category = \App\Support\EmploymentCategory::normalize(
            strtolower((string) $staff->employment_category)
        );
        $allowed = array_values(array_filter(array_map(
            fn ($code) => \App\Support\EmploymentCategory::normalize(strtolower((string) $code)),
            $template->employment_categories ?? []
        )));

        if ($category && $allowed !== [] && ! in_array($category, $allowed, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'template_id' => 'Selected questionnaire template does not apply to this employee category.',
            ]);
        }
    }

    private function storeOfflineQuestionnaireFile(UploadedFile $file, Staff $staff): string
    {
        $extension = match ($file->getMimeType()) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => throw new \RuntimeException('Unsupported questionnaire file type.'),
        };
        $path = $file->storeAs(
            'offboarding-questionnaires/'.$staff->id,
            Str::uuid().'.'.$extension,
            'local',
        );

        if ($path === false) {
            throw new \RuntimeException('Unable to store the uploaded questionnaire file.');
        }

        return $path;
    }

    private function safeOriginalFileName(UploadedFile $file): string
    {
        return mb_substr($file->getClientOriginalName(), 0, 255);
    }
}