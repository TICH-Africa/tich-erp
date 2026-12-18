<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CampusController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\DepartmentGroupController;
use App\Http\Controllers\Admin\ProgramController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\Admin\RoleCategoryController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuditVerifyController;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\Auth\ErpRegistrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentDashboardController;
    use App\Http\Controllers\Module\BudgetingController as ModuleBudgetingController;
use App\Http\Controllers\Module\TechnicalPlanController as ModuleTechnicalPlanController;
use App\Http\Controllers\Public\ApplicationController;
use App\Http\Controllers\Public\ApplicationPaymentController;
use App\Http\Controllers\Public\FaviconController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ProgramsController;
use App\Http\Controllers\Academics\AttendanceLedgerController;
use App\Http\Controllers\Academics\LessonPlanController;
use App\Http\Controllers\Staff\AttendanceSheetController;
use App\Http\Controllers\Staff\StaffLessonPlanDocumentController;
use App\Http\Controllers\Staff\StaffPortalActionController;
use App\Http\Controllers\Staff\StaffPortalDashboardController;
use App\Http\Controllers\Staff\StaffPortalTimetableController;
use App\Http\Controllers\Staff\StaffUnitAllocationController;
use App\Http\Controllers\ApplicationDocumentController;
use App\Http\Controllers\HR\RecruitmentApplicationDocumentController;
use App\Http\Controllers\HR\EssOnboardingController;
use Illuminate\Support\Facades\Route;

Route::get('/favicon.ico', FaviconController::class)->name('favicon');
Route::get('/sitemap.xml', \App\Http\Controllers\SitemapController::class)->name('sitemap');
Route::get('/exam-cards/verify/{examCard}', \App\Http\Controllers\Public\ExamCardVerificationController::class)
    ->whereNumber('examCard')
    ->middleware('signed')
    ->name('public.exam-cards.verify');
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/research', [HomeController::class, 'research'])->name('research');
Route::post('/research/partnerships', [\App\Http\Controllers\Public\PartnershipInquiryController::class, 'store'])->name('research.partnerships.store');
Route::get('/research/activity/{slug}', [\App\Http\Controllers\Public\ResearchPortalController::class, 'show'])->name('research.show');
Route::get('/research/documents/{document}/view', [\App\Http\Controllers\Public\ResearchPortalController::class, 'documentViewer'])->name('research.documents.view');
Route::get('/research/documents/{document}/stream', [\App\Http\Controllers\Public\ResearchPortalController::class, 'documentStream'])->name('research.documents.stream');
Route::get('/research/resources/{resource}/download', [\App\Http\Controllers\Public\ResearchPortalController::class, 'resourceDownload'])->name('research.resource.download');
Route::get('/support', [HomeController::class, 'support'])->name('support');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');
Route::get('/events', [HomeController::class, 'events'])->name('events');
Route::get('/events/{event}', [HomeController::class, 'eventShow'])->name('events.show');
Route::get('/blog', [HomeController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}/pdf', [HomeController::class, 'blogPdf'])->name('blog.pdf');
Route::get('/blog/{slug}', [HomeController::class, 'blogShow'])->name('blog.show');

Route::get('/financial-aid', [\App\Http\Controllers\Public\FinancialAidController::class, 'index'])->name('financial-aid.index');
Route::get('/financial-aid/{slug}', [\App\Http\Controllers\Public\FinancialAidController::class, 'show'])->name('financial-aid.show');
Route::get('/financial-aid/{slug}/apply', [\App\Http\Controllers\Public\FinancialAidController::class, 'apply'])->name('financial-aid.apply');
Route::post('/financial-aid/{slug}/apply', [\App\Http\Controllers\Public\FinancialAidController::class, 'submitApplication'])->name('financial-aid.submit');

Route::get('/donate', [\App\Http\Controllers\Public\DonationController::class, 'index'])->name('donate');
Route::post('/donate', [\App\Http\Controllers\Public\DonationController::class, 'store'])->name('donate.store');
Route::get('/sponsor', [\App\Http\Controllers\Public\DonationController::class, 'sponsor'])->name('sponsor');
Route::post('/sponsor', [\App\Http\Controllers\Public\DonationController::class, 'storeSponsorship'])->name('sponsor.store');

Route::get('/privacy', [HomeController::class, 'privacy'])->name('privacy');
Route::get('/privacy/data-request', [\App\Http\Controllers\Public\DataSubjectRequestController::class, 'create'])
    ->name('privacy.data-request');
Route::post('/privacy/data-request', [\App\Http\Controllers\Public\DataSubjectRequestController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('privacy.data-request.store');
Route::get('/terms', [HomeController::class, 'terms'])->name('terms');
Route::get('/mobile-app', [\App\Http\Controllers\Public\MobileAppPageController::class, 'index'])->name('mobile-app.index');
Route::get('/mobile-app/download/{platform}', [\App\Http\Controllers\Public\MobileAppDownloadController::class, 'platform'])
    ->whereIn('platform', ['android', 'ios'])
    ->middleware('throttle:60,1')
    ->name('mobile-app.download');
Route::get('/e-fundi', [\App\Http\Controllers\Public\EfundiController::class, 'index'])->name('e-fundi.index');
Route::get('/e-fundi/{opportunity}', [\App\Http\Controllers\Public\EfundiController::class, 'show'])->name('e-fundi.show');
Route::get('/programs', [ProgramsController::class, 'index'])->name('programs.index');
Route::get('/programs/{code}', [ProgramsController::class, 'show'])->name('programs.show');
Route::get('/how-to-apply-hef', [HomeController::class, 'hefGuide'])->name('hef.guide');

/*
|--------------------------------------------------------------------------
| Authentication (Web)
|--------------------------------------------------------------------------
*/

Route::get('/mobile/handoff/{token}', [\App\Http\Controllers\Auth\MobileWebHandoffController::class, 'consume'])
    ->middleware('throttle:login')
    ->name('mobile.handoff.consume');

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', fn () => redirect()
        ->route('login')
        ->with('status', 'ERP registration is by invitation only. Contact ICT or HR if you need staff access.'));
    Route::get('/register/invite/{token}', [ErpRegistrationController::class, 'showInvite'])->name('register.invite');
    Route::post('/register/invite/{token}', [ErpRegistrationController::class, 'storeInvite'])
        ->middleware('throttle:login')
        ->name('register.invite.store');
    Route::get('/forgot-password', [WebAuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [WebAuthController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');
    Route::get('/reset-password', [WebAuthController::class, 'showResetPassword'])->name('password.reset');
    Route::get('/reset-password/{token}', [WebAuthController::class, 'showResetPassword'])->name('password.reset.legacy');
    Route::post('/reset-password', [WebAuthController::class, 'resetPassword'])
        ->middleware('throttle:password-reset')
        ->name('password.update');

    Route::get('/portal/activate/{token}', [\App\Http\Controllers\Portal\PortalActivationController::class, 'show'])->name('portal.activate');
    Route::post('/portal/activate/{token}', [\App\Http\Controllers\Portal\PortalActivationController::class, 'store'])
        ->middleware('throttle:login')
        ->name('portal.activate.store');

    Route::get('/onboarding/activate/{token}', [EssOnboardingController::class, 'show'])->name('ess.onboarding.activate');
    Route::post('/onboarding/activate/{token}/draft', [EssOnboardingController::class, 'saveDraft'])->name('ess.onboarding.draft');
    Route::post('/onboarding/activate/{token}', [EssOnboardingController::class, 'store'])
        ->middleware('throttle:login')
        ->name('ess.onboarding.activate.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/mfa/setup', [WebAuthController::class, 'showMfaSetup'])->name('mfa.setup');
    Route::post('/mfa/setup', [WebAuthController::class, 'setupMfa'])->middleware('throttle:mfa');
    Route::get('/mfa/verify', [WebAuthController::class, 'showMfaVerify'])->name('mfa.verify');
    Route::post('/mfa/verify', [WebAuthController::class, 'verifyMfa'])->middleware('throttle:mfa');
    Route::post('/mfa/resend', [WebAuthController::class, 'resendMfaCode'])->middleware('throttle:mfa')->name('mfa.resend');
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Protected application routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'mfa.setup', 'mfa', 'employee.profile.complete', 'employee.unassigned.restrict'])->group(function () {
    Route::get('/start', \App\Http\Controllers\AccountStartController::class)->name('account.start');

        Route::get('/dashboard', DashboardController::class)
            ->name('dashboard');

    Route::prefix('ceo')->middleware([
        'role:CEO,Super Admin,Chief Institution Administrator',
        'executive.read-only',
    ])->group(function () {
        Route::get('/', \App\Http\Controllers\Ceo\DashboardController::class)->name('ceo.dashboard');

        Route::get('/budgets', [\App\Http\Controllers\Ceo\BudgetAuthorizationController::class, 'index'])->name('ceo.budgets.index');
        Route::get('/budgets/{budgetRequest}', [\App\Http\Controllers\Ceo\BudgetAuthorizationController::class, 'show'])->name('ceo.budgets.show');
        Route::post('/budgets/{budgetRequest}/approve', [\App\Http\Controllers\Ceo\BudgetAuthorizationController::class, 'approve'])->name('ceo.budgets.approve');
        Route::post('/budgets/{budgetRequest}/reject', [\App\Http\Controllers\Ceo\BudgetAuthorizationController::class, 'reject'])->name('ceo.budgets.reject');

        Route::get('/approvals', [\App\Http\Controllers\Ceo\ApprovalWorkflowController::class, 'index'])->name('ceo.approvals.index');
        Route::get('/approvals/{budgetRequest}', [\App\Http\Controllers\Ceo\ApprovalWorkflowController::class, 'show'])->name('ceo.approvals.show');
        Route::post('/approvals/{budgetRequest}/review', [\App\Http\Controllers\Ceo\ApprovalWorkflowController::class, 'review'])->name('ceo.approvals.review');
        Route::post('/approvals/{budgetRequest}/route-finance', [\App\Http\Controllers\Ceo\ApprovalWorkflowController::class, 'routeToFinance'])->name('ceo.approvals.route-finance');
        Route::post('/approvals/{budgetRequest}/return', [\App\Http\Controllers\Ceo\ApprovalWorkflowController::class, 'returnToSender'])->name('ceo.approvals.return');
        Route::post('/approvals/{budgetRequest}/reject', [\App\Http\Controllers\Ceo\ApprovalWorkflowController::class, 'reject'])->name('ceo.approvals.reject');

        Route::get('/curriculum', [\App\Http\Controllers\Ceo\CurriculumController::class, 'index'])->name('ceo.curriculum.index');
        Route::get('/curriculum/versions/{version}', [\App\Http\Controllers\Ceo\CurriculumController::class, 'show'])->name('ceo.curriculum.show');
        Route::post('/curriculum/versions/{version}/approve', [\App\Http\Controllers\Ceo\CurriculumController::class, 'approve'])->name('ceo.curriculum.approve');

        Route::get('/academics', \App\Http\Controllers\Ceo\AcademicsOverviewController::class)->name('ceo.academics.index');

        Route::get('/quality', [\App\Http\Controllers\Ceo\QualityReportController::class, 'index'])->name('ceo.quality.index');
        Route::get('/quality/{assessment}', [\App\Http\Controllers\Ceo\QualityReportController::class, 'show'])->name('ceo.quality.show');
        Route::get('/quality/{assessment}/pdf', [\App\Http\Controllers\Ceo\QualityReportController::class, 'pdf'])->name('ceo.quality.pdf');

        Route::get('/monitoring-evaluation', [\App\Http\Controllers\Ceo\MonitoringEvaluationReportController::class, 'index'])->name('ceo.me.index');
        Route::get('/monitoring-evaluation/{report}', [\App\Http\Controllers\Ceo\MonitoringEvaluationReportController::class, 'show'])->name('ceo.me.show');
        Route::post('/monitoring-evaluation/{report}/sign', [\App\Http\Controllers\Ceo\MonitoringEvaluationReportController::class, 'sign'])->name('ceo.me.sign');

        Route::get('/procurement', [\App\Http\Controllers\Ceo\ProcurementRequisitionController::class, 'index'])->name('ceo.procurement.index');
        Route::get('/procurement/{requisition}', [\App\Http\Controllers\Ceo\ProcurementRequisitionController::class, 'show'])->name('ceo.procurement.show');
        Route::post('/procurement/{requisition}/approve', [\App\Http\Controllers\Ceo\ProcurementRequisitionController::class, 'approve'])->name('ceo.procurement.approve');
        Route::post('/procurement/{requisition}/reject', [\App\Http\Controllers\Ceo\ProcurementRequisitionController::class, 'reject'])->name('ceo.procurement.reject');

        Route::get('/waivers', [\App\Http\Controllers\Ceo\StudentWaiverController::class, 'index'])->name('ceo.waivers.index');
        Route::get('/waivers/{waiver}', [\App\Http\Controllers\Ceo\StudentWaiverController::class, 'show'])->name('ceo.waivers.show');
        Route::post('/waivers/{waiver}/approve', [\App\Http\Controllers\Ceo\StudentWaiverController::class, 'approve'])->name('ceo.waivers.approve');
        Route::post('/waivers/{waiver}/reject', [\App\Http\Controllers\Ceo\StudentWaiverController::class, 'reject'])->name('ceo.waivers.reject');

        Route::get('/finance-policy', [\App\Http\Controllers\Ceo\FinancePolicyController::class, 'index'])->name('ceo.finance-policy.index');
        Route::post('/finance-policy/sign', [\App\Http\Controllers\Ceo\FinancePolicyController::class, 'sign'])->name('ceo.finance-policy.sign');
        Route::get('/finance-policy/view', [\App\Http\Controllers\Ceo\FinancePolicyController::class, 'view'])->name('ceo.finance-policy.view');
        Route::get('/finance-policy/download', [\App\Http\Controllers\Ceo\FinancePolicyController::class, 'download'])->name('ceo.finance-policy.download');

        Route::get('/me-policy', [\App\Http\Controllers\Ceo\MePolicyController::class, 'index'])->name('ceo.me-policy.index');
        Route::post('/me-policy/sign', [\App\Http\Controllers\Ceo\MePolicyController::class, 'sign'])->name('ceo.me-policy.sign');
        Route::get('/me-policy/view', [\App\Http\Controllers\Ceo\MePolicyController::class, 'view'])->name('ceo.me-policy.view');
        Route::get('/me-policy/download', [\App\Http\Controllers\Ceo\MePolicyController::class, 'download'])->name('ceo.me-policy.download');

        Route::get('/sidebar-notifications', \App\Http\Controllers\Ceo\SidebarNotificationController::class)->name('ceo.sidebar-notifications');
        Route::get('/search', \App\Http\Controllers\Ceo\SearchController::class)->name('ceo.search');
    });

    Route::prefix('institution-admin')->middleware([
        'role:Chief Institution Administrator,Super Admin',
        'executive.read-only',
    ])->group(function () {
        Route::get('/', \App\Http\Controllers\InstitutionAdmin\DashboardController::class)->name('institution-admin.dashboard');
        Route::get('/sidebar-notifications', \App\Http\Controllers\Ceo\SidebarNotificationController::class)->name('institution-admin.sidebar-notifications');
        Route::get('/search', \App\Http\Controllers\Ceo\SearchController::class)->name('institution-admin.search');
    });

    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::get('/notifications/{notification}/open', [\App\Http\Controllers\NotificationController::class, 'open'])
        ->name('notifications.open');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markRead'])
        ->name('notifications.read');

    Route::get('/departments/{department}', [DepartmentDashboardController::class, 'show'])
        ->where('department', '[0-9]+(-[0-9]+)?')
        ->name('departments.show');

    $registerModuleBudgeting = static function (string $module): void {
        $financePolicyController = \App\Http\Controllers\Finance\FinancialPolicyController::class;

        if ($module === 'finance') {
            Route::get('/budgeting', [ModuleBudgetingController::class, 'index'])->name('finance.budget-requests.index');
            Route::get('/budgeting/create', [ModuleBudgetingController::class, 'create'])->name('finance.budget-requests.create');
            Route::post('/budgeting', [ModuleBudgetingController::class, 'store'])->name('finance.budget-requests.store');
            Route::get('/budgeting/{budgetRequest}/edit', [ModuleBudgetingController::class, 'edit'])->name('finance.budget-requests.edit');
            Route::put('/budgeting/{budgetRequest}', [ModuleBudgetingController::class, 'update'])->name('finance.budget-requests.update');

            Route::get('/technical-plans', [ModuleTechnicalPlanController::class, 'index'])->name('finance.technical-plans.index');
            Route::get('/technical-plans/create', [ModuleTechnicalPlanController::class, 'create'])->name('finance.technical-plans.create');
            Route::post('/technical-plans', [ModuleTechnicalPlanController::class, 'store'])->name('finance.technical-plans.store');
            Route::get('/technical-plans/{plan}', [ModuleTechnicalPlanController::class, 'show'])->name('finance.technical-plans.show');
            Route::get('/technical-plans/{plan}/edit', [ModuleTechnicalPlanController::class, 'edit'])->name('finance.technical-plans.edit');
            Route::put('/technical-plans/{plan}', [ModuleTechnicalPlanController::class, 'update'])->name('finance.technical-plans.update');
            Route::get('/technical-plans/{plan}/print', [ModuleTechnicalPlanController::class, 'print'])->name('finance.technical-plans.print');
            Route::get('/technical-plans/{plan}/pdf', [ModuleTechnicalPlanController::class, 'pdf'])->name('finance.technical-plans.pdf');

            Route::get('/me-policy/sign', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'signForm'])->name('finance.me-policy.sign');
            Route::post('/me-policy/sign', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'sign'])->name('finance.me-policy.sign.store');

            Route::get('/finance-policy/sign', [$financePolicyController, 'signForm'])->name('finance.finance-policy.sign');
            Route::post('/finance-policy/sign', [$financePolicyController, 'sign'])->name('finance.finance-policy.sign.store');

            return;
        }

        Route::get('/budgeting', [ModuleBudgetingController::class, 'index'])->name("{$module}.budgeting.index");
        Route::get('/budgeting/create', [ModuleBudgetingController::class, 'create'])->name("{$module}.budgeting.create");
        Route::post('/budgeting', [ModuleBudgetingController::class, 'store'])->name("{$module}.budgeting.store");
        Route::get('/budgeting/{budgetRequest}/edit', [ModuleBudgetingController::class, 'edit'])->name("{$module}.budgeting.edit");
        Route::put('/budgeting/{budgetRequest}', [ModuleBudgetingController::class, 'update'])->name("{$module}.budgeting.update");

        Route::get('/technical-plans', [ModuleTechnicalPlanController::class, 'index'])->name("{$module}.technical-plans.index");
        Route::get('/technical-plans/create', [ModuleTechnicalPlanController::class, 'create'])->name("{$module}.technical-plans.create");
        Route::post('/technical-plans', [ModuleTechnicalPlanController::class, 'store'])->name("{$module}.technical-plans.store");
        Route::get('/technical-plans/{plan}', [ModuleTechnicalPlanController::class, 'show'])->name("{$module}.technical-plans.show");
        Route::get('/technical-plans/{plan}/edit', [ModuleTechnicalPlanController::class, 'edit'])->name("{$module}.technical-plans.edit");
        Route::put('/technical-plans/{plan}', [ModuleTechnicalPlanController::class, 'update'])->name("{$module}.technical-plans.update");
        Route::get('/technical-plans/{plan}/print', [ModuleTechnicalPlanController::class, 'print'])->name("{$module}.technical-plans.print");
        Route::get('/technical-plans/{plan}/pdf', [ModuleTechnicalPlanController::class, 'pdf'])->name("{$module}.technical-plans.pdf");

        Route::get('/me-policy/sign', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'signForm'])->name("{$module}.me-policy.sign");
        Route::post('/me-policy/sign', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'sign'])->name("{$module}.me-policy.sign.store");

        Route::get('/finance-policy/sign', [$financePolicyController, 'signForm'])->name("{$module}.finance-policy.sign");
        Route::post('/finance-policy/sign', [$financePolicyController, 'sign'])->name("{$module}.finance-policy.sign.store");
    };

    $registerModuleMeReports = static function (string $module, ?string $namePrefix = null): void {
        $namePrefix ??= $module;
        $controller = \App\Http\Controllers\MonitoringEvaluation\DepartmentReportController::class;

        if ($module === 'academics') {
            $base = 'departments.academics.me-reports';
            $academics = true;
        } else {
            $base = "{$namePrefix}.me-reports";
            $academics = false;
        }

        Route::get('/me-reports', [$controller, 'index'])->name($base.'.index');
        Route::get('/me-reports/plans/{plan}/quarters/{quarter}', [$controller, 'open'])
            ->where('quarter', '[1-4]')
            ->name($base.'.open');
        Route::get('/me-reports/plans/{plan}/quarters/{quarter}/print', [$controller, 'planPrint'])
            ->where('quarter', '[1-4]|all')
            ->name($base.'.plan-print');
        Route::get('/me-reports/plans/{plan}/quarters/{quarter}/pdf', [$controller, 'planPdf'])
            ->where('quarter', '[1-4]|all')
            ->name($base.'.plan-pdf');
        Route::get('/me-reports/{report}/print', [$controller, 'print'])->name($base.'.print');
        Route::get('/me-reports/{report}/pdf', [$controller, 'pdf'])->name($base.'.pdf');
        Route::get('/me-reports/{report}/edit', [$controller, 'edit'])->name($base.'.edit');
        Route::put('/me-reports/{report}', [$controller, 'update'])->name($base.'.update');
        Route::post('/me-reports/{report}/submit', [$controller, 'submit'])->name($base.'.submit');

        if ($academics) {
            return;
        }
    };

    Route::prefix('admin')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])
            ->middleware('permission:admin.access')
            ->name('admin.index');

        Route::get('/sidebar-notifications', \App\Http\Controllers\Admin\SidebarNotificationController::class)
            ->middleware('permission:admin.access')
            ->name('admin.sidebar-notifications');

        Route::middleware(['permission:campuses.manage'])->group(function () {
            Route::get('/campuses', [CampusController::class, 'index'])->name('admin.campuses.index');
            Route::post('/campuses', [CampusController::class, 'store'])->name('admin.campuses.store');
            Route::put('/campuses/{campus}', [CampusController::class, 'update'])->name('admin.campuses.update');
        });

        Route::middleware(['permission:departments.manage'])->group(function () {
            Route::get('/department-groups', [DepartmentGroupController::class, 'index'])->name('admin.department-groups.index');
            Route::post('/department-groups', [DepartmentGroupController::class, 'store'])->name('admin.department-groups.store');
            Route::put('/department-groups/{departmentGroup}', [DepartmentGroupController::class, 'update'])->name('admin.department-groups.update');

            Route::get('/departments', [DepartmentController::class, 'index'])->name('admin.departments.index');
            Route::post('/departments', [DepartmentController::class, 'store'])->name('admin.departments.store');
            Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('admin.departments.update');
        });

        Route::middleware(['permission:programs.manage'])->group(function () {
            Route::get('/programs', [ProgramController::class, 'index'])->name('admin.programs.index');
            Route::get('/programs/form-cover-draft', [ProgramController::class, 'formCoverDraft'])->name('admin.programs.form-cover-draft');
            Route::post('/programs', [ProgramController::class, 'store'])->name('admin.programs.store');
            Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('admin.programs.update');
        });

        Route::middleware(['permission:portal.manage_events.manage'])->group(function () {
            Route::get('/events', [EventController::class, 'index'])->name('admin.events.index');
            Route::post('/events', [EventController::class, 'store'])->name('admin.events.store');
            Route::put('/events/{event}', [EventController::class, 'update'])->name('admin.events.update');
            Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('admin.events.destroy');
        });

        Route::middleware(['permission:users.access.manage'])->group(function () {
            Route::get('/users', [UserAccessController::class, 'index'])->name('admin.users.index');
            Route::put('/users/{user}/access', [UserAccessController::class, 'update'])->name('admin.users.update');
            Route::post('/users/{user}/reset-password', [UserAccessController::class, 'resetPassword'])->name('admin.users.reset-password');

            Route::get('/roles', [RoleController::class, 'index'])->name('admin.roles.index');
            Route::post('/roles', [RoleController::class, 'store'])->name('admin.roles.store');
            Route::put('/roles/{role}', [RoleController::class, 'update'])->name('admin.roles.update');
            Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('admin.roles.permissions.update');
            Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('admin.roles.destroy');

            Route::get('/role-categories', [RoleCategoryController::class, 'index'])->name('admin.role-categories.index');
            Route::post('/role-categories/reorder', [RoleCategoryController::class, 'reorder'])->name('admin.role-categories.reorder');
            Route::post('/role-categories', [RoleCategoryController::class, 'store'])->name('admin.role-categories.store');
            Route::put('/role-categories/{roleCategory}', [RoleCategoryController::class, 'update'])->name('admin.role-categories.update');
            Route::delete('/role-categories/{roleCategory}', [RoleCategoryController::class, 'destroy'])->name('admin.role-categories.destroy');
        });

        Route::prefix('audit-logs')->middleware(['permission:audit_logs.read'])->group(function () {
            Route::get('/', [AuditController::class, 'index'])->name('admin.audit-logs.index');
            Route::get('/export', [AuditController::class, 'export'])->name('admin.audit-logs.export');
            Route::get('/verify', AuditVerifyController::class)->name('admin.audit-logs.verify');
            Route::get('/{id}', [AuditController::class, 'show'])->name('admin.audit-logs.show');
        });

        Route::prefix('data-protection')->middleware(['permission:audit_logs.read'])->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\DataProtectionController::class, 'index'])->name('admin.data-protection.index');
            Route::post('/dsr/{dataSubjectRequest}/progress', [\App\Http\Controllers\Admin\DataProtectionController::class, 'progressDsr'])
                ->name('admin.data-protection.dsr.progress');
            Route::post('/dsr/{dataSubjectRequest}/complete', [\App\Http\Controllers\Admin\DataProtectionController::class, 'completeDsr'])
                ->name('admin.data-protection.dsr.complete');
        });
    });

    // Administration Financial Aid Routes
    Route::prefix('administration/financial-aid')->middleware(['permission:administration_financial_aid.manage'])->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\FinancialAidController::class, 'index'])->name('administration.financial-aid.index');
        Route::get('/create', [\App\Http\Controllers\Admin\FinancialAidController::class, 'create'])->name('administration.financial-aid.create');
        Route::post('/', [\App\Http\Controllers\Admin\FinancialAidController::class, 'store'])->name('administration.financial-aid.store');
        Route::get('/{financialAidOpportunity}', [\App\Http\Controllers\Admin\FinancialAidController::class, 'show'])->name('administration.financial-aid.show');
        Route::get('/{financialAidOpportunity}/edit', [\App\Http\Controllers\Admin\FinancialAidController::class, 'edit'])->name('administration.financial-aid.edit');
        Route::put('/{financialAidOpportunity}', [\App\Http\Controllers\Admin\FinancialAidController::class, 'update'])->name('administration.financial-aid.update');
        Route::delete('/{financialAidOpportunity}', [\App\Http\Controllers\Admin\FinancialAidController::class, 'destroy'])->name('administration.financial-aid.destroy');

        Route::get('/{financialAidOpportunity}/applications', [\App\Http\Controllers\Admin\FinancialAidController::class, 'applications'])->name('administration.financial-aid.applications');
        Route::get('/applications/{application}/review', [\App\Http\Controllers\Admin\FinancialAidController::class, 'reviewApplication'])->name('administration.financial-aid.review');
        Route::put('/applications/{application}', [\App\Http\Controllers\Admin\FinancialAidController::class, 'updateApplicationStatus'])->name('administration.financial-aid.update-application');
        Route::post('/applications/{application}/allocate', [\App\Http\Controllers\Admin\FinancialAidController::class, 'allocateFunds'])->name('administration.financial-aid.allocate');
    });

    // Finance Financial Aid Routes
    Route::prefix('finance/financial-aid')->middleware(['permission:finance_financial_aid.manage'])->group(function () {
        Route::get('/applications', [\App\Http\Controllers\Finance\FinancialAidController::class, 'applications'])->name('finance.financial-aid.applications');
        Route::get('/applications/{application}', [\App\Http\Controllers\Finance\FinancialAidController::class, 'showApplication'])->name('finance.financial-aid.applications.show');
        Route::post('/applications/{application}/allocate', [\App\Http\Controllers\Finance\FinancialAidController::class, 'allocateToStudent'])->name('finance.financial-aid.applications.allocate');

        Route::get('/donations', [\App\Http\Controllers\Finance\FinancialAidController::class, 'donations'])->name('finance.financial-aid.donations');
        Route::get('/donations/{donation}', [\App\Http\Controllers\Finance\FinancialAidController::class, 'showDonation'])->name('finance.financial-aid.donations.show');
        Route::post('/donations/{donation}/confirm', [\App\Http\Controllers\Finance\FinancialAidController::class, 'confirmDonation'])->name('finance.financial-aid.donations.confirm');
        Route::get('/sponsorships', [\App\Http\Controllers\Finance\FinancialAidController::class, 'sponsorships'])->name('finance.financial-aid.sponsorships');
        Route::get('/sponsorships/{inquiry}', [\App\Http\Controllers\Finance\FinancialAidController::class, 'showSponsorship'])->name('finance.financial-aid.sponsorships.show');
        Route::put('/sponsorships/{inquiry}', [\App\Http\Controllers\Finance\FinancialAidController::class, 'updateSponsorship'])->name('finance.financial-aid.sponsorships.update');
    });

    Route::prefix('marketing')->middleware(['permission:site_settings.read'])->group(function () use ($registerModuleBudgeting, $registerModuleMeReports) {
        Route::get('/', [\App\Http\Controllers\Marketing\PortalController::class, 'index'])->name('marketing.portal.index');
        Route::get('/about', [\App\Http\Controllers\Marketing\Content\AboutController::class, 'index'])->name('marketing.about.index');
        Route::post('/about', [\App\Http\Controllers\Marketing\Content\AboutController::class, 'store'])->name('marketing.about.store');
        Route::post('/about/reorder', [\App\Http\Controllers\Marketing\Content\AboutController::class, 'reorder'])->name('marketing.about.reorder');
        Route::put('/about/{block}', [\App\Http\Controllers\Marketing\Content\AboutController::class, 'update'])->name('marketing.about.update');
        Route::delete('/about/{block}', [\App\Http\Controllers\Marketing\Content\AboutController::class, 'destroy'])->name('marketing.about.destroy');

        Route::get('/blogs', [\App\Http\Controllers\Marketing\Content\BlogController::class, 'index'])->name('marketing.blogs.index');
        Route::get('/blogs/create', [\App\Http\Controllers\Marketing\Content\BlogController::class, 'create'])->name('marketing.blogs.create');
        Route::post('/blogs', [\App\Http\Controllers\Marketing\Content\BlogController::class, 'store'])->name('marketing.blogs.store');
        Route::post('/blogs/upload-image', [\App\Http\Controllers\Marketing\Content\BlogController::class, 'uploadImage'])->name('marketing.blogs.upload-image');
        Route::get('/blogs/{post}/edit', [\App\Http\Controllers\Marketing\Content\BlogController::class, 'edit'])->name('marketing.blogs.edit');
        Route::put('/blogs/{post}', [\App\Http\Controllers\Marketing\Content\BlogController::class, 'update'])->name('marketing.blogs.update');
        Route::delete('/blogs/{post}', [\App\Http\Controllers\Marketing\Content\BlogController::class, 'destroy'])->name('marketing.blogs.destroy');

        Route::get('/pages', [\App\Http\Controllers\Marketing\Content\PageController::class, 'index'])->name('marketing.pages.index');
        Route::post('/pages/upload-image', [\App\Http\Controllers\Marketing\Content\PageController::class, 'uploadImage'])->name('marketing.pages.upload-image');
        Route::get('/pages/{page}/edit', [\App\Http\Controllers\Marketing\Content\PageController::class, 'edit'])->name('marketing.pages.edit');
        Route::put('/pages/{page}', [\App\Http\Controllers\Marketing\Content\PageController::class, 'update'])->name('marketing.pages.update');
        Route::delete('/pages/{page}', [\App\Http\Controllers\Marketing\Content\PageController::class, 'destroy'])->name('marketing.pages.destroy');

        Route::get('/events', [\App\Http\Controllers\Marketing\Content\EventController::class, 'index'])->name('marketing.events.index');
        Route::post('/events', [\App\Http\Controllers\Marketing\Content\EventController::class, 'store'])->name('marketing.events.store');
        Route::put('/events/{event}', [\App\Http\Controllers\Marketing\Content\EventController::class, 'update'])->name('marketing.events.update');
        Route::delete('/events/{event}', [\App\Http\Controllers\Marketing\Content\EventController::class, 'destroy'])->name('marketing.events.destroy');

        Route::get('/site-settings', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'index'])->name('marketing.site-settings.index');
        Route::put('/site-settings/general', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'updateGeneral'])->name('marketing.site-settings.general.update');
        Route::post('/site-settings/hero-slides', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'storeSlide'])->name('marketing.site-settings.hero-slides.store');
        Route::put('/site-settings/hero-slides/{slide}', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'updateSlide'])->name('marketing.site-settings.hero-slides.update');
        Route::delete('/site-settings/hero-slides/{slide}', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'destroySlide'])->name('marketing.site-settings.hero-slides.destroy');
        Route::post('/site-settings/hero-slides/reorder', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'reorderSlides'])->name('marketing.site-settings.hero-slides.reorder');
        Route::post('/site-settings/contacts', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'storeContact'])->name('marketing.site-settings.contacts.store');
        Route::put('/site-settings/contacts/{contact}', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'updateContact'])->name('marketing.site-settings.contacts.update');
        Route::delete('/site-settings/contacts/{contact}', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'destroyContact'])->name('marketing.site-settings.contacts.destroy');
        Route::post('/site-settings/contacts/reorder', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'reorderContacts'])->name('marketing.site-settings.contacts.reorder');
        Route::post('/site-settings/social-links', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'storeSocialLink'])->name('marketing.site-settings.social-links.store');
        Route::put('/site-settings/social-links/{socialLink}', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'updateSocialLink'])->name('marketing.site-settings.social-links.update');
        Route::delete('/site-settings/social-links/{socialLink}', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'destroySocialLink'])->name('marketing.site-settings.social-links.destroy');
        Route::post('/site-settings/social-links/reorder', [\App\Http\Controllers\Marketing\SiteSettingsController::class, 'reorderSocialLinks'])->name('marketing.site-settings.social-links.reorder');

        Route::get('/enrolled-students', [\App\Http\Controllers\Marketing\EnrolledStudentsController::class, 'index'])->name('marketing.enrolled-students.index');
        Route::get('/enrolled-students/compare', [\App\Http\Controllers\Marketing\EnrolledStudentsController::class, 'compare'])->name('marketing.enrolled-students.compare');

        Route::get('/leads', [\App\Http\Controllers\Marketing\LeadsController::class, 'index'])->name('marketing.leads.index');
        Route::get('/leads/create', [\App\Http\Controllers\Marketing\LeadsController::class, 'create'])->name('marketing.leads.create');
        Route::post('/leads', [\App\Http\Controllers\Marketing\LeadsController::class, 'store'])->name('marketing.leads.store');
        Route::get('/leads/{lead}/edit', [\App\Http\Controllers\Marketing\LeadsController::class, 'edit'])->name('marketing.leads.edit');
        Route::put('/leads/{lead}', [\App\Http\Controllers\Marketing\LeadsController::class, 'update'])->name('marketing.leads.update');
        Route::delete('/leads/{lead}', [\App\Http\Controllers\Marketing\LeadsController::class, 'destroy'])->name('marketing.leads.destroy');

        Route::get('/lead-activities', [\App\Http\Controllers\Marketing\LeadActivitiesController::class, 'index'])->name('marketing.lead-activities.index');
        Route::get('/lead-activities/create', [\App\Http\Controllers\Marketing\LeadActivitiesController::class, 'create'])->name('marketing.lead-activities.create');
        Route::post('/lead-activities', [\App\Http\Controllers\Marketing\LeadActivitiesController::class, 'store'])->name('marketing.lead-activities.store');
        Route::get('/lead-activities/{activity}/edit', [\App\Http\Controllers\Marketing\LeadActivitiesController::class, 'edit'])->name('marketing.lead-activities.edit');
        Route::put('/lead-activities/{activity}', [\App\Http\Controllers\Marketing\LeadActivitiesController::class, 'update'])->name('marketing.lead-activities.update');
        Route::delete('/lead-activities/{activity}', [\App\Http\Controllers\Marketing\LeadActivitiesController::class, 'destroy'])->name('marketing.lead-activities.destroy');

        Route::get('/reports', [\App\Http\Controllers\Marketing\ReportsController::class, 'index'])->name('marketing.reports.index');
        Route::get('/reports/create', [\App\Http\Controllers\Marketing\ReportsController::class, 'create'])->name('marketing.reports.create');
        Route::post('/reports', [\App\Http\Controllers\Marketing\ReportsController::class, 'store'])->name('marketing.reports.store');
        Route::get('/reports/{report}', [\App\Http\Controllers\Marketing\ReportsController::class, 'show'])->name('marketing.reports.show');
        Route::get('/reports/{report}/edit', [\App\Http\Controllers\Marketing\ReportsController::class, 'edit'])->name('marketing.reports.edit');
        Route::put('/reports/{report}', [\App\Http\Controllers\Marketing\ReportsController::class, 'update'])->name('marketing.reports.update');
        Route::post('/reports/{report}/submit', [\App\Http\Controllers\Marketing\ReportsController::class, 'submit'])->name('marketing.reports.submit');
        Route::post('/reports/{report}/approve', [\App\Http\Controllers\Marketing\ReportsController::class, 'approve'])->name('marketing.reports.approve');
        Route::post('/reports/{report}/distribute', [\App\Http\Controllers\Marketing\ReportsController::class, 'distribute'])->name('marketing.reports.distribute');

        Route::get('/analytics', [\App\Http\Controllers\Marketing\AnalyticsController::class, 'index'])->name('marketing.analytics.index');
        Route::get('/analytics/students/pdf', [\App\Http\Controllers\Marketing\AnalyticsController::class, 'downloadStudentAnalytics'])->name('marketing.analytics.students.download');

        Route::get('/efundi', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'index'])->name('marketing.efundi.index');
        Route::get('/efundi/create', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'create'])->name('marketing.efundi.create');
        Route::post('/efundi', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'store'])->name('marketing.efundi.store');
        Route::get('/efundi/{opportunity}/edit', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'edit'])->name('marketing.efundi.edit');
        Route::put('/efundi/{opportunity}', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'update'])->name('marketing.efundi.update');
        Route::delete('/efundi/{opportunity}', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'destroy'])->name('marketing.efundi.destroy');
        Route::post('/efundi/{opportunity}/notify', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'notify'])->name('marketing.efundi.notify');

        $registerModuleBudgeting('marketing');
        $registerModuleMeReports('marketing');
    });

    Route::prefix('site-settings')->middleware(['permission:site_settings.read'])->group(function () {
        Route::get('/', [SiteSettingsController::class, 'index'])->name('site-settings.index');

        Route::middleware(['permission:site_settings.manage'])->group(function () {
            Route::put('/general', [SiteSettingsController::class, 'updateGeneral'])->name('site-settings.general.update');
            Route::post('/hero-slides', [SiteSettingsController::class, 'storeSlide'])->name('site-settings.hero-slides.store');
            Route::put('/hero-slides/{slide}', [SiteSettingsController::class, 'updateSlide'])->name('site-settings.hero-slides.update');
            Route::delete('/hero-slides/{slide}', [SiteSettingsController::class, 'destroySlide'])->name('site-settings.hero-slides.destroy');
            Route::post('/hero-slides/reorder', [SiteSettingsController::class, 'reorderSlides'])->name('site-settings.hero-slides.reorder');
            Route::post('/contacts', [SiteSettingsController::class, 'storeContact'])->name('site-settings.contacts.store');
            Route::put('/contacts/{contact}', [SiteSettingsController::class, 'updateContact'])->name('site-settings.contacts.update');
            Route::delete('/contacts/{contact}', [SiteSettingsController::class, 'destroyContact'])->name('site-settings.contacts.destroy');
            Route::post('/contacts/reorder', [SiteSettingsController::class, 'reorderContacts'])->name('site-settings.contacts.reorder');
            Route::post('/social-links', [SiteSettingsController::class, 'storeSocialLink'])->name('site-settings.social-links.store');
            Route::put('/social-links/{socialLink}', [SiteSettingsController::class, 'updateSocialLink'])->name('site-settings.social-links.update');
            Route::delete('/social-links/{socialLink}', [SiteSettingsController::class, 'destroySocialLink'])->name('site-settings.social-links.destroy');
            Route::post('/social-links/reorder', [SiteSettingsController::class, 'reorderSocialLinks'])->name('site-settings.social-links.reorder');
        });
    });

    Route::redirect('/admissions', '/administration/applications')->name('admissions.dashboard');
    Route::redirect('/admissions/applications', '/administration/applications')->name('admissions.applications.index');
    Route::get('/admissions/applications/{id}', fn (int $id) => redirect()->route('administration.applications.show', $id))
        ->middleware('permission:admin_manage_admissions_view')
        ->name('admissions.applications.show');

    Route::redirect('/sis', '/sis/students')
        ->middleware('permission:students.read')
        ->name('sis.dashboard');

    Route::prefix('sis')->middleware(['permission:students.read'])->group(function () {
        Route::get('/students', [\App\Http\Controllers\Sis\StudentController::class, 'index'])->name('sis.students.index');
        Route::get('/students/{student}', [\App\Http\Controllers\Sis\StudentController::class, 'show'])->name('sis.students.show');
        Route::get('/students/{student}/transcript', [\App\Http\Controllers\Sis\TranscriptController::class, 'show'])->name('sis.students.transcript');
        Route::get('/students/{student}/transcript/pdf', [\App\Http\Controllers\Sis\TranscriptController::class, 'pdf'])->name('sis.students.transcript.pdf');
        Route::get('/students/{student}/transcript/{semester}/pdf', [\App\Http\Controllers\Sis\TranscriptController::class, 'termPdf'])->name('sis.students.transcript.term.pdf');
    });

    Route::prefix('academics')->middleware(['permission:academics.read'])->group(function () {
        Route::get('/alumni', [\App\Http\Controllers\Academics\AlumniController::class, 'index'])->name('academics.alumni.index');
        Route::get('/alumni/{student}', [\App\Http\Controllers\Academics\AlumniController::class, 'show'])->name('academics.alumni.show');
        Route::get('/students', [\App\Http\Controllers\Academics\AcademicStudentController::class, 'index'])->name('academics.students.index');
        Route::get('/students/create', [\App\Http\Controllers\Academics\AcademicStudentController::class, 'create'])->name('academics.students.create');
        Route::get('/students/{student}', [\App\Http\Controllers\Academics\AcademicStudentController::class, 'show'])->name('academics.students.show');
        Route::post('/students', [\App\Http\Controllers\Academics\AcademicStudentController::class, 'store'])->name('academics.students.store');
        Route::get('/students/{student}/transcript', [\App\Http\Controllers\Academics\AcademicsTranscriptController::class, 'show'])->name('academics.students.transcript');
        Route::get('/students/{student}/transcript/pdf', [\App\Http\Controllers\Academics\AcademicsTranscriptController::class, 'pdf'])->name('academics.students.transcript.pdf');
        Route::get('/students/{student}/transcript/{semester}/pdf', [\App\Http\Controllers\Academics\AcademicsTranscriptController::class, 'termPdf'])->name('academics.students.transcript.term.pdf');
    });

    Route::prefix('finance')->middleware(['permission:finance.read'])->group(function () use ($registerModuleBudgeting, $registerModuleMeReports) {
        Route::get('/', [\App\Http\Controllers\Finance\DashboardController::class, '__invoke'])->name('finance.dashboard');
        Route::get('/sidebar-notifications', \App\Http\Controllers\Finance\SidebarNotificationController::class)->name('finance.sidebar-notifications');
        $registerModuleBudgeting('finance');
        $registerModuleMeReports('finance');

        Route::get('/financial-policies', [\App\Http\Controllers\Finance\FinancialPolicyController::class, 'index'])->name('finance.financial-policies.index');
        Route::get('/financial-policies/create', [\App\Http\Controllers\Finance\FinancialPolicyController::class, 'create'])->name('finance.financial-policies.create');
        Route::post('/financial-policies', [\App\Http\Controllers\Finance\FinancialPolicyController::class, 'store'])->name('finance.financial-policies.store');
        Route::get('/financial-policies/sign', [\App\Http\Controllers\Finance\FinancialPolicyController::class, 'signForm'])->name('finance.financial-policies.sign');
        Route::post('/financial-policies/sign', [\App\Http\Controllers\Finance\FinancialPolicyController::class, 'sign'])->name('finance.financial-policies.sign.store');
        Route::get('/financial-policies/{financePolicy}', [\App\Http\Controllers\Finance\FinancialPolicyController::class, 'show'])->name('finance.financial-policies.show');
        Route::post('/financial-policies/{financePolicy}/publish', [\App\Http\Controllers\Finance\FinancialPolicyController::class, 'publish'])->name('finance.financial-policies.publish');
        Route::get('/financial-policies/{financePolicy}/view', [\App\Http\Controllers\Finance\FinancialPolicyController::class, 'view'])->name('finance.financial-policies.view');
        Route::get('/financial-policies/{financePolicy}/download', [\App\Http\Controllers\Finance\FinancialPolicyController::class, 'download'])->name('finance.financial-policies.download');

        Route::get('/records', [\App\Http\Controllers\Finance\FinanceHubController::class, 'records'])->name('finance.records.index');
        Route::get('/employee', [\App\Http\Controllers\Finance\FinanceHubController::class, 'employee'])->name('finance.employee.index');
        Route::get('/students', [\App\Http\Controllers\Finance\StudentDirectoryController::class, 'index'])->name('finance.students.index');
        Route::get('/students/{student}', [\App\Http\Controllers\Finance\StudentDirectoryController::class, 'show'])->name('finance.students.show');
        Route::post('/students/{student}/add-past-record', [\App\Http\Controllers\Finance\StudentDirectoryController::class, 'createPastRecord'])->name('finance.students.add-past-record');

        Route::middleware([\App\Http\Middleware\BindFinanceDepartment::class])->group(function () {
            Route::get('/student-finance', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'index'])->name('finance.student-finance.index');
            Route::get('/student-finance/accounts', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'accounts'])->name('finance.student-finance.accounts.index');
            Route::get('/student-finance/accounts/{id}', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'accountShow'])->name('finance.student-finance.accounts.show');
            Route::get('/student-finance/fee-structures', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'feeStructures'])->name('finance.student-finance.fee-structures.index');
            Route::get('/student-finance/fee-structures/create', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'feeStructureCreate'])->name('finance.student-finance.fee-structures.create');
            Route::post('/student-finance/fee-structures', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'feeStructureStore'])->name('finance.student-finance.fee-structures.store');
            Route::get('/student-finance/fee-structures/{id}', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'feeStructureShow'])->name('finance.student-finance.fee-structures.show');
            Route::get('/student-finance/invoices', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'invoices'])->name('finance.student-finance.invoices.index');
            Route::get('/student-finance/invoices/create', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'invoiceCreate'])->name('finance.student-finance.invoices.create');
            Route::post('/student-finance/invoices', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'invoiceStore'])->name('finance.student-finance.invoices.store');
            Route::post('/student-finance/invoices/bill-all', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'invoiceBulkStore'])->name('finance.student-finance.invoices.bulk-store');
            Route::get('/student-finance/invoices/{id}', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'invoiceShow'])->name('finance.student-finance.invoices.show');
            Route::get('/student-finance/invoices/{id}/download', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'invoiceDownload'])->name('finance.student-finance.invoices.download');
            Route::get('/student-finance/payments', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'payments'])->name('finance.student-finance.payments.index');
            Route::get('/student-finance/payments/{id}', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'paymentShow'])->name('finance.student-finance.payments.show');
            Route::get('/student-finance/receipts', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'receipts'])->name('finance.student-finance.receipts.index');
            Route::get('/student-finance/receipts/{id}', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'receiptShow'])->name('finance.student-finance.receipts.show');
            Route::get('/student-finance/receipts/{id}/download', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'receiptDownload'])->name('finance.student-finance.receipts.download');
            Route::get('/student-finance/adjustments', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'adjustments'])->name('finance.student-finance.adjustments.index');
            Route::get('/student-finance/adjustments/create', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'adjustmentCreate'])->name('finance.student-finance.adjustments.create');
            Route::post('/student-finance/adjustments', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'adjustmentStore'])->name('finance.student-finance.adjustments.store');
            Route::get('/student-finance/adjustments/{id}', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'adjustmentShow'])->name('finance.student-finance.adjustments.show');
            Route::post('/student-finance/adjustments/{id}/approve', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'adjustmentApprove'])->middleware('permission:finance.adjustments.manage')->name('finance.student-finance.adjustments.approve');
            Route::post('/student-finance/adjustments/{id}/reject', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'adjustmentReject'])->middleware('permission:finance.adjustments.manage')->name('finance.student-finance.adjustments.reject');
            Route::get('/student-finance/installment-plans', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'installmentPlans'])->name('finance.student-finance.installment-plans.index');
            Route::get('/student-finance/installment-plans/create', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'installmentPlanCreate'])->name('finance.student-finance.installment-plans.create');
            Route::post('/student-finance/installment-plans', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'installmentPlanStore'])->name('finance.student-finance.installment-plans.store');
            Route::get('/student-finance/installment-plans/{id}', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'installmentPlanShow'])->name('finance.student-finance.installment-plans.show');
            Route::get('/student-finance/clearance', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'clearance'])->name('finance.student-finance.clearance.index');
            Route::post('/student-finance/clearance/{id}/approve', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'clearanceApprove'])->name('finance.student-finance.clearance.approve');
            Route::post('/student-finance/clearance/{id}/reject', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'clearanceReject'])->name('finance.student-finance.clearance.reject');
            Route::get('/student-finance/milestones', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'milestones'])->name('finance.student-finance.milestones.index');
            Route::get('/student-finance/milestones/{id}', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'milestoneShow'])->name('finance.student-finance.milestones.show');

            Route::get('/ar', [\App\Http\Controllers\Finance\AccountsReceivableController::class, 'index'])->name('finance.ar.index');
            Route::get('/ar/aging/export/pdf', [\App\Http\Controllers\Finance\AccountsReceivableController::class, 'exportAgingPdf'])->name('finance.ar.aging.export.pdf');
            Route::post('/ar/remind-bulk', [\App\Http\Controllers\Finance\AccountsReceivableController::class, 'sendBulkReminders'])->name('finance.ar.remind.bulk');
            Route::post('/ar/invoices/{invoice}/remind', [\App\Http\Controllers\Finance\AccountsReceivableController::class, 'sendReminder'])->name('finance.ar.invoices.remind');
            Route::post('/ar/statements/export/pdf', [\App\Http\Controllers\Finance\AccountsReceivableController::class, 'exportStatementsPdf'])->name('finance.ar.statements.export.pdf');
            Route::get('/ar/credit-memos', [\App\Http\Controllers\Finance\AccountsReceivableController::class, 'creditMemosIndex'])->name('finance.ar.credit-memos.index');
            Route::get('/ar/credit-memos/create', [\App\Http\Controllers\Finance\AccountsReceivableController::class, 'creditMemoCreate'])->name('finance.ar.credit-memos.create');
            Route::post('/ar/credit-memos', [\App\Http\Controllers\Finance\AccountsReceivableController::class, 'creditMemoStore'])->name('finance.ar.credit-memos.store');
            Route::get('/ar/credit-memos/{creditMemo}', [\App\Http\Controllers\Finance\AccountsReceivableController::class, 'creditMemoShow'])->name('finance.ar.credit-memos.show');

            Route::get('/ap', [\App\Http\Controllers\Finance\FinanceController::class, 'apIndex'])->name('finance.ap.index');
            Route::get('/ap/create', [\App\Http\Controllers\Finance\FinanceController::class, 'apCreate'])->name('finance.ap.create');
            Route::post('/ap', [\App\Http\Controllers\Finance\FinanceController::class, 'apStore'])->name('finance.ap.store');
            Route::get('/ap/{ap}', [\App\Http\Controllers\Finance\FinanceController::class, 'apShow'])->name('finance.ap.show');
            Route::get('/suppliers', [\App\Http\Controllers\Finance\FinanceController::class, 'suppliersWorkflow'])->name('finance.suppliers.index');

            Route::get('/gl', [\App\Http\Controllers\Finance\FinanceController::class, 'glIndex'])->name('finance.gl.index');
            Route::get('/gl/journal/create', [\App\Http\Controllers\Finance\FinanceController::class, 'glJournalCreate'])->name('finance.gl.journal.create');
            Route::post('/gl/journal', [\App\Http\Controllers\Finance\FinanceController::class, 'glJournalStore'])->name('finance.gl.journal.store');
            Route::get('/gl/{gl}', [\App\Http\Controllers\Finance\FinanceController::class, 'glShow'])->name('finance.gl.show');

            Route::get('/budgeting', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingIndex'])->name('finance.budgeting.index');
            Route::get('/budgeting/create', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingCreate'])->name('finance.budgeting.create');
            Route::post('/budgeting', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingStore'])->name('finance.budgeting.store');
            Route::get('/budgeting/requests', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingRequestsIndex'])->name('finance.budgeting.requests.index');
            Route::get('/budgeting/requests/{id}', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingRequestShow'])->name('finance.budgeting.requests.show');
            Route::post('/budgeting/requests/{id}/review', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingRequestReview'])->name('finance.budgeting.requests.review');
            Route::post('/budgeting/requests/{id}/reject', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingRequestReject'])->name('finance.budgeting.requests.reject');
            Route::post('/budgeting/requests/{id}/ceo-approve', [\App\Http\Controllers\Finance\FinanceController::class, 'ceoApprove'])->name('finance.budgeting.requests.ceo-approve');
            Route::post('/budgeting/requests/{id}/disburse', [\App\Http\Controllers\Finance\FinanceController::class, 'markAsDisbursed'])->name('finance.budgeting.requests.disburse');
            Route::get('/budgeting/{budgeting}', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingShow'])->name('finance.budgeting.show');
            Route::post('/budgeting/{budget}/cycles', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingCycleStore'])->name('finance.budgeting.cycles.store');
            Route::put('/budgeting/{budget}/cycles/{cycle}', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingCycleUpdate'])->name('finance.budgeting.cycles.update');
            Route::delete('/budgeting/{budget}/cycles/{cycle}', [\App\Http\Controllers\Finance\FinanceController::class, 'budgetingCycleDestroy'])->name('finance.budgeting.cycles.destroy');

            Route::get('/projects-donors', [\App\Http\Controllers\Finance\FinanceController::class, 'projectsDonorsIndex'])->name('finance.projects-donors.index');
            Route::get('/projects-donors/create', [\App\Http\Controllers\Finance\FinanceController::class, 'projectsDonorsCreate'])->name('finance.projects-donors.create');
            Route::post('/projects-donors', [\App\Http\Controllers\Finance\FinanceController::class, 'projectsDonorsStore'])->name('finance.projects-donors.store');
            Route::get('/projects-donors/{projectDonor}', [\App\Http\Controllers\Finance\FinanceController::class, 'projectsDonorsShow'])->name('finance.projects-donors.show');

            Route::get('/time-logs', [\App\Http\Controllers\Finance\TimeLogController::class, 'index'])->name('finance.time-logs.index');
            Route::get('/time-logs/{timeLog}', [\App\Http\Controllers\Finance\TimeLogController::class, 'show'])->name('finance.time-logs.show');
            Route::get('/time-logs/{timeLog}/print', [\App\Http\Controllers\Finance\TimeLogController::class, 'printDocument'])->name('finance.time-logs.print');
            Route::get('/time-logs/{timeLog}/pdf', [\App\Http\Controllers\Finance\TimeLogController::class, 'pdf'])->name('finance.time-logs.pdf');

            Route::get('/payroll-integration', [\App\Http\Controllers\Finance\PayrollIntegrationController::class, 'index'])->name('finance.payroll-integration.index');
            Route::get('/payroll-integration/{payrollRun}', [\App\Http\Controllers\Finance\PayrollIntegrationController::class, 'show'])->name('finance.payroll-integration.show');
            Route::post('/payroll-integration/{payrollRun}/post', [\App\Http\Controllers\Finance\PayrollIntegrationController::class, 'post'])->name('finance.payroll-integration.post');
        });

        Route::prefix('employee/payroll')->name('finance.employee.payroll.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Finance\PayrollController::class, 'index'])->name('index');
            Route::get('/report', [\App\Http\Controllers\Finance\PayrollController::class, 'report'])->name('report');
            Route::get('/report/pdf', [\App\Http\Controllers\Finance\PayrollController::class, 'reportPdf'])->name('report.pdf');
            Route::middleware('permission:finance.read')->group(function () {
                Route::get('/runs', [\App\Http\Controllers\Finance\PayrollRunController::class, 'index'])->name('runs.index');
                Route::get('/runs/create', [\App\Http\Controllers\Finance\PayrollRunController::class, 'create'])->name('runs.create');
                Route::post('/runs', [\App\Http\Controllers\Finance\PayrollRunController::class, 'store'])->name('runs.store');
                Route::get('/runs/{payrollRun}', [\App\Http\Controllers\Finance\PayrollRunController::class, 'show'])->name('runs.show');
                Route::post('/runs/{payrollRun}/recalculate', [\App\Http\Controllers\Finance\PayrollRunController::class, 'recalculate'])->name('runs.recalculate');
                Route::post('/runs/{payrollRun}/approve', [\App\Http\Controllers\Finance\PayrollRunController::class, 'approve'])->name('runs.approve');
                Route::post('/runs/{payrollRun}/cancel', [\App\Http\Controllers\Finance\PayrollRunController::class, 'cancel'])->name('runs.cancel');
                Route::get('/runs/{payrollRun}/statutory/{agency}', [\App\Http\Controllers\Finance\PayrollRunController::class, 'exportStatutory'])->name('runs.statutory.export');
                Route::get('/items/{payrollItem}/payslip', [\App\Http\Controllers\Finance\PayrollRunController::class, 'itemPayslip'])->name('runs.item.payslip');
                Route::get('/items/{payrollItem}/payslip/pdf', [\App\Http\Controllers\Finance\PayrollRunController::class, 'itemPayslipPdf'])->name('runs.item.payslip.pdf');
                Route::get('/items/{payrollItem}/payslip/pdf/view', [\App\Http\Controllers\Finance\PayrollRunController::class, 'itemPayslipPdfView'])->name('runs.item.payslip.pdf.view');
                Route::get('/settings', [\App\Http\Controllers\Finance\PayrollController::class, 'settings'])->name('settings');
                Route::put('/settings', [\App\Http\Controllers\Finance\PayrollController::class, 'updateSettings'])->name('settings.update');
            });
        });

        Route::get('/fee-structures', [\App\Http\Controllers\Finance\FeeStructureController::class, 'index'])->name('finance.fee-structures.index');
        Route::middleware('permission:finance.fee_structures.manage')->group(function () {
            Route::get('/fee-structures/create', [\App\Http\Controllers\Finance\FeeStructureController::class, 'create'])->name('finance.fee-structures.create');
            Route::post('/fee-structures', [\App\Http\Controllers\Finance\FeeStructureController::class, 'store'])->name('finance.fee-structures.store');
            Route::get('/fee-structures/{feeStructure}/edit', [\App\Http\Controllers\Finance\FeeStructureController::class, 'edit'])->name('finance.fee-structures.edit');
            Route::put('/fee-structures/{feeStructure}', [\App\Http\Controllers\Finance\FeeStructureController::class, 'update'])->name('finance.fee-structures.update');
            Route::post('/fee-structures/{feeStructure}/approve', [\App\Http\Controllers\Finance\FeeStructureController::class, 'approve'])->name('finance.fee-structures.approve');
        });
        Route::get('/fee-structures/{feeStructure}/pdf', [\App\Http\Controllers\Finance\FeeStructureController::class, 'downloadPdf'])->name('finance.fee-structures.pdf');
        Route::get('/fee-structures/{feeStructure}', [\App\Http\Controllers\Finance\FeeStructureController::class, 'show'])->name('finance.fee-structures.show');

        Route::get('/student-accounts', [\App\Http\Controllers\Finance\StudentAccountController::class, 'index'])->name('finance.student-accounts.index');
        Route::get('/student-accounts/{studentAccount}', [\App\Http\Controllers\Finance\StudentAccountController::class, 'show'])->name('finance.student-accounts.show');

        Route::get('/invoices', [\App\Http\Controllers\Finance\InvoiceController::class, 'index'])->name('finance.invoices.index');
        Route::get('/invoices/{invoice}', [\App\Http\Controllers\Finance\InvoiceController::class, 'show'])->name('finance.invoices.show');
        Route::middleware('permission:finance.invoices.manage')->group(function () {
            Route::get('/invoices/create/new', [\App\Http\Controllers\Finance\InvoiceController::class, 'create'])->name('finance.invoices.create');
            Route::get('/invoices/{invoice}/edit', [\App\Http\Controllers\Finance\InvoiceController::class, 'edit'])->name('finance.invoices.edit');
            Route::put('/invoices/{invoice}', [\App\Http\Controllers\Finance\InvoiceController::class, 'update'])->name('finance.invoices.update');
            Route::post('/invoices', [\App\Http\Controllers\Finance\InvoiceController::class, 'store'])->name('finance.invoices.store');
            Route::post('/invoices/bill-all', [\App\Http\Controllers\Finance\InvoiceController::class, 'bulkStore'])->name('finance.invoices.bulk-store');
            Route::post('/invoices/{invoice}/resend', [\App\Http\Controllers\Finance\InvoiceController::class, 'resend'])->name('finance.invoices.resend');
        });

        Route::get('/payments', [\App\Http\Controllers\Finance\PaymentController::class, 'index'])->name('finance.payments.index');
        Route::get('/mpesa/paybill', [\App\Http\Controllers\Finance\MpesaPaybillController::class, 'index'])->name('finance.mpesa.paybill');
        Route::get('/mpesa/paybill/export', [\App\Http\Controllers\Finance\MpesaPaybillController::class, 'export'])->name('finance.mpesa.paybill.export');
        Route::get('/mpesa/paybill/{c2bTransaction}', [\App\Http\Controllers\Finance\MpesaPaybillController::class, 'show'])->name('finance.mpesa.paybill.show');
        Route::middleware('permission:finance.payments.manage')->group(function () {
            Route::post('/mpesa/paybill/{c2bTransaction}/reconcile', [\App\Http\Controllers\Finance\MpesaPaybillController::class, 'reconcile'])->name('finance.mpesa.paybill.reconcile');
            Route::post('/mpesa/paybill/{c2bTransaction}/note', [\App\Http\Controllers\Finance\MpesaPaybillController::class, 'note'])->name('finance.mpesa.paybill.note');
        });
        Route::middleware('permission:finance.payments.manage')->group(function () {
            Route::get('/payments/create/new', [\App\Http\Controllers\Finance\PaymentController::class, 'create'])->name('finance.payments.create');
            Route::post('/payments', [\App\Http\Controllers\Finance\PaymentController::class, 'store'])->name('finance.payments.store');
            Route::get('/payments/{payment}/edit', [\App\Http\Controllers\Finance\PaymentController::class, 'edit'])->name('finance.payments.edit');
            Route::put('/payments/{payment}', [\App\Http\Controllers\Finance\PaymentController::class, 'update'])->name('finance.payments.update');
            Route::get('/mpesa/settings', [\App\Http\Controllers\Finance\MpesaSettingsController::class, 'edit'])->name('finance.mpesa.settings');
            Route::put('/mpesa/settings', [\App\Http\Controllers\Finance\MpesaSettingsController::class, 'update'])->name('finance.mpesa.settings.update');
            Route::post('/mpesa/settings/register-callbacks', [\App\Http\Controllers\Finance\MpesaSettingsController::class, 'registerCallbacks'])->name('finance.mpesa.settings.register-callbacks');
            Route::post('/mpesa/stk/{stkRequest}/reconcile', [\App\Http\Controllers\Finance\MpesaSettingsController::class, 'reconcile'])->name('finance.mpesa.stk.reconcile');
        });

        Route::middleware('permission:finance.ledger.view')->group(function () {
            $chartOfAccounts = \App\Http\Controllers\Finance\ChartOfAccountController::class;

            Route::get('/chart-of-accounts', [$chartOfAccounts, 'index'])->name('finance.chart-of-accounts.index');
            Route::get('/chart-of-accounts/create', [$chartOfAccounts, 'create'])->name('finance.chart-of-accounts.create');
            Route::get('/chart-of-accounts/import-template', [$chartOfAccounts, 'template'])->name('finance.chart-of-accounts.template');
            Route::get('/chart-of-accounts/export', [$chartOfAccounts, 'export'])->name('finance.chart-of-accounts.export');
            Route::get('/chart-of-accounts/{chartOfAccount}', [$chartOfAccounts, 'show'])->name('finance.chart-of-accounts.show');
            Route::get('/chart-of-accounts/{chartOfAccount}/edit', [$chartOfAccounts, 'edit'])->name('finance.chart-of-accounts.edit');
        });

        Route::middleware('permission:finance.chart_of_accounts.manage')->group(function () {
            $chartOfAccounts = \App\Http\Controllers\Finance\ChartOfAccountController::class;

            Route::post('/chart-of-accounts', [$chartOfAccounts, 'store'])->name('finance.chart-of-accounts.store');
            Route::post('/chart-of-accounts/import', [$chartOfAccounts, 'import'])->name('finance.chart-of-accounts.import');
            Route::post('/chart-of-accounts/{chartOfAccount}/expenses', [$chartOfAccounts, 'storeExpense'])->name('finance.chart-of-accounts.expenses.store');
            Route::put('/chart-of-accounts/{chartOfAccount}', [$chartOfAccounts, 'update'])->name('finance.chart-of-accounts.update');
            // The literal delete-all path must stay above the {chartOfAccount} wildcard.
            Route::delete('/chart-of-accounts/delete-all', [$chartOfAccounts, 'destroyAll'])->name('finance.chart-of-accounts.destroy-all');
            Route::delete('/chart-of-accounts/{chartOfAccount}', [$chartOfAccounts, 'destroy'])->name('finance.chart-of-accounts.destroy');
        });

        Route::get('/ledger', [\App\Http\Controllers\Finance\LedgerController::class, 'index'])->name('finance.ledger.index');
        Route::get('/reports', [\App\Http\Controllers\Finance\LedgerController::class, 'reports'])->name('finance.reports.index');
        Route::post('/reports/profit-loss/snapshots', [\App\Http\Controllers\Finance\LedgerController::class, 'saveProfitLossSnapshot'])
            ->middleware('permission:finance.ledger.view')
            ->name('finance.reports.profit-loss.snapshots.store');
        Route::get('/reports/view/pdf', [\App\Http\Controllers\Finance\LedgerController::class, 'viewPdf'])->name('finance.reports.view.pdf');
        Route::get('/reports/view/excel', [\App\Http\Controllers\Finance\LedgerController::class, 'viewExcel'])->name('finance.reports.view.excel');
        Route::get('/reports/export/pdf', [\App\Http\Controllers\Finance\LedgerController::class, 'exportPdf'])->name('finance.reports.export.pdf');
        Route::get('/reports/export/excel', [\App\Http\Controllers\Finance\LedgerController::class, 'exportExcel'])->name('finance.reports.export.excel');
    });

    Route::prefix('administration')->middleware(['permission:administration.read'])->group(function () use ($registerModuleBudgeting, $registerModuleMeReports) {
        Route::get('/', [\App\Http\Controllers\Administration\DashboardController::class, '__invoke'])->name('administration.dashboard');
        Route::get('/sidebar-notifications', \App\Http\Controllers\Administration\SidebarNotificationController::class)->name('administration.sidebar-notifications');
        $registerModuleBudgeting('administration');
        $registerModuleMeReports('administration');

        Route::get('/planning', [\App\Http\Controllers\Administration\PlanningController::class, 'index'])->name('administration.planning.index');
        Route::post('/planning', [\App\Http\Controllers\Administration\PlanningController::class, 'store'])->name('administration.planning.store');
        Route::post('/planning/{cycle}/lock', [\App\Http\Controllers\Administration\PlanningController::class, 'lock'])->name('administration.planning.lock');

        Route::get('/workflow', [\App\Http\Controllers\Administration\WorkflowController::class, 'index'])->name('administration.workflow.index');
        Route::post('/workflow/calendar-events', [\App\Http\Controllers\Administration\WorkflowController::class, 'storeEvent'])->name('administration.workflow.calendar.store');
        Route::post('/workflow/tasks', [\App\Http\Controllers\Administration\WorkflowController::class, 'storeTask'])->name('administration.workflow.tasks.store');
        Route::post('/workflow/tasks/{task}/complete', [\App\Http\Controllers\Administration\WorkflowController::class, 'completeTask'])->name('administration.workflow.tasks.complete');
        Route::post('/workflow/variances', [\App\Http\Controllers\Administration\WorkflowController::class, 'storeVariance'])->name('administration.workflow.variances.store');

        Route::get('/budget-aggregation', [\App\Http\Controllers\Administration\BudgetAggregationController::class, 'index'])->name('administration.budget-aggregation.index');
        Route::post('/budget-aggregation', [\App\Http\Controllers\Administration\BudgetAggregationController::class, 'store'])->name('administration.budget-aggregation.store');

        Route::get('/approvals', [\App\Http\Controllers\Administration\ApprovalWorkflowController::class, 'index'])->name('administration.approvals.index');
        Route::get('/approvals/{budget_request}', [\App\Http\Controllers\Administration\ApprovalWorkflowController::class, 'show'])->name('administration.approvals.show');
        Route::post('/approvals/{budget_request}/review', [\App\Http\Controllers\Administration\ApprovalWorkflowController::class, 'review'])->name('administration.approvals.review');
        Route::post('/approvals/{budget_request}/route-finance', [\App\Http\Controllers\Administration\ApprovalWorkflowController::class, 'routeToFinance'])->name('administration.approvals.route-finance');
        Route::post('/approvals/{budget_request}/return', [\App\Http\Controllers\Administration\ApprovalWorkflowController::class, 'returnToSender'])->name('administration.approvals.return');
        Route::post('/approvals/{budget_request}/reject', [\App\Http\Controllers\Administration\ApprovalWorkflowController::class, 'reject'])->name('administration.approvals.reject');

        Route::get('/fund-distribution', [\App\Http\Controllers\Administration\FundDistributionController::class, 'index'])->name('administration.fund-distribution.index');
        Route::get('/fund-distribution/budget-requests/{id}', [\App\Http\Controllers\Administration\FundDistributionController::class, 'show'])->name('administration.fund-distribution.budget.show');
        Route::post('/fund-distribution', [\App\Http\Controllers\Administration\FundDistributionController::class, 'store'])->name('administration.fund-distribution.store');
        Route::post('/fund-distribution/budget-requests/{id}/disburse', [\App\Http\Controllers\Administration\FundDistributionController::class, 'markAsDisbursed'])->name('administration.fund-distribution.budget.disburse');
        Route::post('/fund-distribution/allocations/{allocation}/disburse', [\App\Http\Controllers\Administration\FundDistributionController::class, 'markAllocationAsDisbursed'])->name('administration.fund-distribution.disburse');

        Route::get('/applications', [\App\Http\Controllers\Administration\AdmissionsOpsController::class, 'applications'])->name('administration.applications.index');
        Route::get('/applications/existing-student', [\App\Http\Controllers\Administration\ExistingStudentController::class, 'index'])->name('administration.applications.existing-student.index');
        Route::get('/applications/existing-student/create', [\App\Http\Controllers\Administration\ExistingStudentController::class, 'create'])->name('administration.applications.existing-student.create');
        Route::post('/applications/existing-student', [\App\Http\Controllers\Administration\ExistingStudentController::class, 'store'])->name('administration.applications.existing-student.store');
        Route::get('/applications/existing-student/{student}', [\App\Http\Controllers\Administration\ExistingStudentController::class, 'show'])->name('administration.applications.existing-student.show');
        Route::get('/applications/existing-student/{student}/edit', [\App\Http\Controllers\Administration\ExistingStudentController::class, 'edit'])
            ->middleware('role:Super Admin,Admissions Officer,Head of Admission,Head of Admissions')
            ->name('administration.applications.existing-student.edit');
        Route::put('/applications/existing-student/{student}', [\App\Http\Controllers\Administration\ExistingStudentController::class, 'update'])
            ->middleware('role:Super Admin,Admissions Officer,Head of Admission,Head of Admissions')
            ->name('administration.applications.existing-student.update');

        Route::get('/alumni', [\App\Http\Controllers\Administration\AlumniController::class, 'index'])->name('administration.alumni.index');
        Route::get('/alumni/register', [\App\Http\Controllers\Administration\AlumniController::class, 'create'])->name('administration.alumni.create');
        Route::get('/alumni/add', [\App\Http\Controllers\Administration\AlumniController::class, 'createGraduate'])->name('administration.alumni.add');
        Route::post('/alumni', [\App\Http\Controllers\Administration\AlumniController::class, 'store'])->name('administration.alumni.store');
        Route::get('/alumni/{student}/graduate', [\App\Http\Controllers\Administration\AlumniController::class, 'edit'])->name('administration.alumni.edit');
        Route::put('/alumni/{student}', [\App\Http\Controllers\Administration\AlumniController::class, 'update'])->name('administration.alumni.update');
        Route::post('/alumni/{student}/undo', [\App\Http\Controllers\Administration\AlumniController::class, 'undo'])->name('administration.alumni.undo');
        Route::get('/alumni/upload', [\App\Http\Controllers\Administration\AlumniController::class, 'upload'])->name('administration.alumni.upload');
        Route::get('/alumni/upload/template', [\App\Http\Controllers\Administration\AlumniController::class, 'template'])->name('administration.alumni.template');
        Route::post('/alumni/upload/preview', [\App\Http\Controllers\Administration\AlumniController::class, 'preview'])->name('administration.alumni.preview');
        Route::get('/alumni/upload/review', [\App\Http\Controllers\Administration\AlumniController::class, 'showPreview'])->name('administration.alumni.review');
        Route::post('/alumni/upload/import', [\App\Http\Controllers\Administration\AlumniController::class, 'import'])->name('administration.alumni.import');
        // Declared after the static /alumni/* paths so 'register', 'add' and 'upload' never bind as a student.
        Route::get('/alumni/{student}', [\App\Http\Controllers\Administration\AlumniController::class, 'show'])->name('administration.alumni.show');
        Route::get('/applications/{id}', [\App\Http\Controllers\Administration\ApplicationController::class, 'show'])->name('administration.applications.show');
        Route::post('/applications/{id}/handoff-to-academics', [\App\Http\Controllers\Administration\ApplicationController::class, 'handoffToAcademics'])
            ->name('administration.applications.handoff-to-academics');
        Route::post('/applications/{id}/resend-approval-package', [\App\Http\Controllers\Administration\ApplicationController::class, 'resendApprovalPackage'])
            ->name('administration.applications.resend-approval-package');
        Route::post('/applications/{id}/resend-admission-confirmation', [\App\Http\Controllers\Administration\ApplicationController::class, 'resendAdmissionConfirmation'])
            ->name('administration.applications.resend-admission-confirmation');
        Route::get('/applications/{applicationId}/documents/{documentId}', [ApplicationDocumentController::class, 'show'])
            ->name('administration.applications.documents.show');
        Route::get('/applications/{applicationId}/documents/{documentId}/download', [ApplicationDocumentController::class, 'download'])
            ->name('administration.applications.documents.download');
        Route::get('/lifecycle', [\App\Http\Controllers\Administration\AdmissionsOpsController::class, 'lifecycle'])->name('administration.lifecycle.index');
        Route::get('/admission-packages', [\App\Http\Controllers\Administration\AdmissionsOpsController::class, 'packages'])->name('administration.admission-packages.index');
        Route::post('/admission-packages/letter', [\App\Http\Controllers\Administration\AdmissionsOpsController::class, 'storeAdmissionLetter'])->name('administration.admission-packages.letter.store');
        Route::get('/admission-packages/letter/download', [\App\Http\Controllers\Administration\AdmissionsOpsController::class, 'downloadAdmissionLetter'])->name('administration.admission-packages.letter.download');
        Route::delete('/admission-packages/letter', [\App\Http\Controllers\Administration\AdmissionsOpsController::class, 'destroyAdmissionLetter'])->name('administration.admission-packages.letter.destroy');

        Route::get('/statutory', [\App\Http\Controllers\Administration\ComplianceController::class, 'statutory'])->name('administration.statutory.index');
        Route::post('/statutory', [\App\Http\Controllers\Administration\ComplianceController::class, 'storeStatutory'])->name('administration.statutory.store');
        Route::get('/statutory/{certification}/download', [\App\Http\Controllers\Administration\ComplianceController::class, 'downloadStatutory'])->name('administration.statutory.download');
        Route::get('/inspection', fn () => redirect()->route('administration.statutory.index'))->name('administration.inspection.index');
        Route::post('/inspection', fn () => redirect()->route('administration.statutory.index'))->name('administration.inspection.store');
        Route::post('/inspection/{check}/status', fn () => redirect()->route('administration.statutory.index'))->name('administration.inspection.status');

        Route::get('/minutes', [\App\Http\Controllers\Administration\MinutesController::class, 'index'])->name('administration.minutes.index');
        Route::post('/minutes', [\App\Http\Controllers\Administration\MinutesController::class, 'store'])->name('administration.minutes.store');
        Route::delete('/minutes/{minute}', [\App\Http\Controllers\Administration\MinutesController::class, 'destroy'])->name('administration.minutes.destroy');
        Route::get('/minutes/{minute}/view', [\App\Http\Controllers\Administration\MinutesController::class, 'view'])->name('administration.minutes.view');
        Route::get('/minutes/{minute}/download', [\App\Http\Controllers\Administration\MinutesController::class, 'download'])->name('administration.minutes.download');

        Route::get('/procurement-pay', [\App\Http\Controllers\Administration\ProcurementLedgerController::class, 'procurementPay'])->name('administration.procurement-pay.index');
        Route::get('/ledger-sync', [\App\Http\Controllers\Administration\ProcurementLedgerController::class, 'ledgerSync'])->name('administration.ledger-sync.index');
        Route::post('/ledger-sync/run', [\App\Http\Controllers\Administration\ProcurementLedgerController::class, 'runSync'])->name('administration.ledger-sync.run');

        Route::prefix('logistics/trip-requests')->name('administration.logistics.trip-requests.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Administration\LogisticsTripRequestController::class, 'index'])->name('index');
            Route::get('/{tripRequest}', [\App\Http\Controllers\Administration\LogisticsTripRequestController::class, 'show'])->name('show');
            Route::post('/{tripRequest}/approve', [\App\Http\Controllers\Administration\LogisticsTripRequestController::class, 'approve'])->name('approve');
            Route::post('/{tripRequest}/reject', [\App\Http\Controllers\Administration\LogisticsTripRequestController::class, 'reject'])->name('reject');
        });
    });

    Route::prefix('qa')->group(function () use ($registerModuleBudgeting, $registerModuleMeReports) {
        Route::middleware(['permission:qa.read'])->group(function () use ($registerModuleBudgeting) {
            Route::get('/', [\App\Http\Controllers\Qa\DashboardController::class, '__invoke'])->name('qa.dashboard');
            $registerModuleBudgeting('qa');

            Route::get('/assessments', [\App\Http\Controllers\Qa\AssessmentController::class, 'index'])->name('qa.assessments.index');
            Route::post('/assessments', [\App\Http\Controllers\Qa\AssessmentController::class, 'store'])->name('qa.assessments.store');
            Route::get('/assessments/{assessment}', [\App\Http\Controllers\Qa\AssessmentController::class, 'show'])->name('qa.assessments.show');
            Route::get('/assessments/{assessment}/edit/{section}', [\App\Http\Controllers\Qa\AssessmentController::class, 'edit'])->name('qa.assessments.edit')->whereNumber('section');
            Route::put('/assessments/{assessment}/sections/{section}', [\App\Http\Controllers\Qa\AssessmentController::class, 'update'])->name('qa.assessments.update')->whereNumber('section');
            Route::get('/assessments/{assessment}/publish-review/{section?}', [\App\Http\Controllers\Qa\AssessmentController::class, 'publishReview'])->name('qa.assessments.publish-review');
            Route::post('/assessments/{assessment}/publish', [\App\Http\Controllers\Qa\AssessmentController::class, 'publish'])->name('qa.assessments.publish');
            Route::get('/assessments/{assessment}/pdf', [\App\Http\Controllers\Qa\AssessmentController::class, 'pdf'])->name('qa.assessments.pdf');

            Route::get('/lesson-plans', [\App\Http\Controllers\Qa\LessonPlanController::class, 'index'])->name('qa.lesson-plans.index');
            Route::get('/lesson-plans/{plan}', [\App\Http\Controllers\Qa\LessonPlanController::class, 'show'])->name('qa.lesson-plans.show');
            Route::post('/lesson-plans/{plan}/acknowledge', [\App\Http\Controllers\Qa\LessonPlanController::class, 'acknowledge'])->name('qa.lesson-plans.acknowledge');

            Route::get('/workplans', [\App\Http\Controllers\Qa\WorkplanController::class, 'index'])->name('qa.workplans.index');
            Route::get('/workplans/{workplan}', [\App\Http\Controllers\Qa\WorkplanController::class, 'show'])->name('qa.workplans.show');
            Route::post('/workplans/{workplan}/approve', [\App\Http\Controllers\Qa\WorkplanController::class, 'approve'])->name('qa.workplans.approve');
            Route::post('/workplans/{workplan}/reject', [\App\Http\Controllers\Qa\WorkplanController::class, 'reject'])->name('qa.workplans.reject');
            Route::post('/workplans/{workplan}/request-changes', [\App\Http\Controllers\Qa\WorkplanController::class, 'requestChanges'])->name('qa.workplans.request-changes');

            Route::prefix('training-credits')->name('qa.training-credits.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Qa\TrainingCreditsController::class, 'index'])->name('index');
                Route::post('/', [\App\Http\Controllers\Qa\TrainingCreditsController::class, 'store'])->name('store');
                Route::get('/export', [\App\Http\Controllers\Qa\TrainingCreditsController::class, 'export'])->name('export');
            });

            Route::get('/executive-dashboard', [\App\Http\Controllers\Qa\ExecutiveDashboardController::class, 'index'])->name('qa.executive-dashboard');
            Route::get('/executive-dashboard/compliance-hub', [\App\Http\Controllers\Qa\ExecutiveDashboardController::class, 'complianceByHub'])->name('qa.executive-dashboard.compliance-hub');
            Route::get('/executive-dashboard/audit-trail', [\App\Http\Controllers\Qa\ExecutiveDashboardController::class, 'auditTrail'])->name('qa.executive-dashboard.audit-trail');
            Route::get('/executive-dashboard/chart/compliance', [\App\Http\Controllers\Qa\ExecutiveDashboardController::class, 'chartCompliance'])->name('qa.executive-dashboard.chart.compliance');
            Route::get('/executive-dashboard/chart/audit-trail', [\App\Http\Controllers\Qa\ExecutiveDashboardController::class, 'chartAuditTrail'])->name('qa.executive-dashboard.chart.audit-trail');
        });

        // Department respondents (HOD / department staff) - access checked in service.
        Route::get('/sidebar-notifications', \App\Http\Controllers\Qa\SidebarNotificationController::class)->name('qa.sidebar-notifications');
        Route::get('/evidence/{attachment}/view', [\App\Http\Controllers\Qa\EvidenceController::class, 'viewer'])->name('qa.evidence.viewer');
        Route::get('/evidence/{attachment}/file', [\App\Http\Controllers\Qa\EvidenceController::class, 'file'])->name('qa.evidence.file');
        Route::get('/evidence/{attachment}/download', [\App\Http\Controllers\Qa\EvidenceController::class, 'download'])->name('qa.evidence.download');

        // Course Evaluations (QA managed)
        Route::prefix('course-evaluations')->name('qa.course-evaluations.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'store'])->name('store');
            Route::get('/{form}/edit', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'edit'])->name('edit');
            Route::put('/{form}', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'update'])->name('update');
            Route::get('/{form}/respondents', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'respondents'])->name('respondents');
            Route::get('/{form}', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'show'])->name('show');
            Route::post('/{form}/publish', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'publish'])->name('publish');
            Route::post('/{form}/close', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'close'])->name('close');
            Route::post('/{form}/reopen', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'reopen'])->name('reopen');

            // Sections
            Route::post('/{form}/sections', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'storeSection'])->name('sections.store');
            Route::put('/{form}/sections/{section}', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'updateSection'])->name('sections.update');
            Route::delete('/{form}/sections/{section}', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'destroySection'])->name('sections.destroy');
            Route::post('/{form}/sections/reorder', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'reorderSections'])->name('sections.reorder');

            // Questions
            Route::post('/{form}/sections/{section}/questions', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'storeQuestion'])->name('questions.store');
            Route::put('/{form}/questions/{question}', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'updateQuestion'])->name('questions.update');
            Route::delete('/{form}/questions/{question}', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'destroyQuestion'])->name('questions.destroy');
            Route::post('/{form}/sections/{section}/questions/reorder', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'reorderQuestions'])->name('questions.reorder');

            // Reports
            Route::get('/{form}/reports', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'reports'])->name('reports');
            Route::post('/{form}/reports/generate', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'generateReport'])->name('reports.generate');
            Route::get('/{form}/reports/{report}', [\App\Http\Controllers\Qa\CourseEvaluationController::class, 'viewReport'])->name('reports.view');
        });
        $registerModuleMeReports('qa');
    });

    Route::prefix('procurement')->middleware(['permission:procurement.read'])->group(function () use ($registerModuleBudgeting, $registerModuleMeReports) {
        Route::get('/', [\App\Http\Controllers\Procurement\DashboardController::class, '__invoke'])->name('procurement.dashboard');
        Route::get('/sidebar-notifications', \App\Http\Controllers\Procurement\SidebarNotificationController::class)->name('procurement.sidebar-notifications');
        Route::get('/requisitions', [\App\Http\Controllers\Procurement\RequisitionController::class, 'index'])->name('procurement.requisitions.index');
        Route::get('/requisitions/create', [\App\Http\Controllers\Procurement\RequisitionController::class, 'create'])->name('procurement.requisitions.create');
        Route::get('/api/budget-lines', [\App\Http\Controllers\Procurement\RequisitionController::class, 'budgetLines'])->name('procurement.api.budget-lines');
        Route::post('/requisitions', [\App\Http\Controllers\Procurement\RequisitionController::class, 'store'])->name('procurement.requisitions.store');
        Route::get('/requisitions/{requisition}', [\App\Http\Controllers\Procurement\RequisitionController::class, 'show'])->name('procurement.requisitions.show');
        Route::post('/requisitions/{requisition}/approve/{level}', [\App\Http\Controllers\Procurement\RequisitionController::class, 'approve'])->name('procurement.requisitions.approve');
        Route::post('/requisitions/{requisition}/reject/{level}', [\App\Http\Controllers\Procurement\RequisitionController::class, 'reject'])->name('procurement.requisitions.reject');
        Route::post('/requisitions/{requisition}/submit', [\App\Http\Controllers\Procurement\RequisitionController::class, 'submit'])->name('procurement.requisitions.submit');
        Route::post('/requisitions/{requisition}/price', [\App\Http\Controllers\Procurement\RequisitionController::class, 'price'])->name('procurement.requisitions.price');
        Route::post('/requisitions/{requisition}/cancel', [\App\Http\Controllers\Procurement\RequisitionController::class, 'cancel'])->name('procurement.requisitions.cancel');

        Route::resource('suppliers', \App\Http\Controllers\Procurement\SupplierController::class)->only(['index', 'show', 'create', 'store', 'edit', 'update'])->names([
            'index' => 'procurement.suppliers.index',
            'create' => 'procurement.suppliers.create',
            'store' => 'procurement.suppliers.store',
            'show' => 'procurement.suppliers.show',
            'edit' => 'procurement.suppliers.edit',
            'update' => 'procurement.suppliers.update',
        ]);

        Route::post('suppliers/{supplier}/verify', [\App\Http\Controllers\Procurement\SupplierController::class, 'verify'])->name('procurement.suppliers.verify');
        Route::post('suppliers/{supplier}/blacklist', [\App\Http\Controllers\Procurement\SupplierController::class, 'blacklist'])->name('procurement.suppliers.blacklist');
        Route::post('suppliers/{supplier}/remove-blacklist', [\App\Http\Controllers\Procurement\SupplierController::class, 'removeBlacklist'])->name('procurement.suppliers.remove-blacklist');

        Route::resource('rfqs', \App\Http\Controllers\Procurement\RfqController::class)->only(['index', 'show', 'create', 'store'])->names([
            'index' => 'procurement.rfqs.index',
            'create' => 'procurement.rfqs.create',
            'store' => 'procurement.rfqs.store',
            'show' => 'procurement.rfqs.show',
        ]);
        Route::post('rfqs/{rfq}/publish', [\App\Http\Controllers\Procurement\RfqController::class, 'publish'])->name('procurement.rfqs.publish');
        Route::post('rfqs/{rfq}/invite', [\App\Http\Controllers\Procurement\RfqController::class, 'inviteSuppliers'])->name('procurement.rfqs.invite-suppliers');
        Route::post('rfqs/{rfq}/close', [\App\Http\Controllers\Procurement\RfqController::class, 'close'])->name('procurement.rfqs.close');
        Route::post('rfqs/{rfq}/submit-evaluation', [\App\Http\Controllers\Procurement\RfqController::class, 'submitEvaluation'])->name('procurement.rfqs.submit-evaluation');
        Route::post('rfqs/{rfq}/award', [\App\Http\Controllers\Procurement\RfqController::class, 'award'])->name('procurement.rfqs.award');
        Route::post('rfqs/{rfq}/approve-award', [\App\Http\Controllers\Procurement\RfqController::class, 'approveAward'])->name('procurement.rfqs.approve-award');
        Route::post('rfqs/{rfq}/reject-award', [\App\Http\Controllers\Procurement\RfqController::class, 'rejectAward'])->name('procurement.rfqs.reject-award');

        Route::resource('assets', \App\Http\Controllers\Procurement\AssetController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update'])->names([
            'index' => 'procurement.assets.index',
            'create' => 'procurement.assets.create',
            'store' => 'procurement.assets.store',
            'show' => 'procurement.assets.show',
            'edit' => 'procurement.assets.edit',
            'update' => 'procurement.assets.update',
        ]);
        Route::post('assets/{asset}/transfer', [\App\Http\Controllers\Procurement\AssetController::class, 'transfer'])->name('procurement.assets.transfer');
        Route::resource('grns', \App\Http\Controllers\Procurement\GrnController::class)->only(['index', 'create', 'store', 'show'])->names([
            'index' => 'procurement.grns.index',
            'create' => 'procurement.grns.create',
            'store' => 'procurement.grns.store',
            'show' => 'procurement.grns.show',
        ]);
        Route::post('grns/{grn}/complete', [\App\Http\Controllers\Procurement\GrnController::class, 'complete'])->name('procurement.grns.complete');
        Route::resource('inventory-items', \App\Http\Controllers\Procurement\InventoryItemController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update'])->names([
            'index' => 'procurement.inventory-items.index',
            'create' => 'procurement.inventory-items.create',
            'store' => 'procurement.inventory-items.store',
            'show' => 'procurement.inventory-items.show',
            'edit' => 'procurement.inventory-items.edit',
            'update' => 'procurement.inventory-items.update',
            // The controller binds $item, so the URL parameter must be named item;
            // otherwise implicit binding never fires and edit links 404.
        ])->parameters(['inventory-items' => 'item']);
        Route::resource('stock-alerts', \App\Http\Controllers\Procurement\StockAlertController::class)->only(['index', 'show', 'autoReorder'])->names([
            'index' => 'procurement.stock-alerts.index',
            'show' => 'procurement.stock-alerts.show',
            'autoReorder' => 'procurement.stock-alerts.auto-reorder',
        ]);

        Route::resource('asset-disposals', \App\Http\Controllers\Procurement\AssetDisposalController::class)->only(['index', 'create', 'store', 'show'])->names([
            'index' => 'procurement.asset-disposals.index',
            'create' => 'procurement.asset-disposals.create',
            'store' => 'procurement.asset-disposals.store',
            'show' => 'procurement.asset-disposals.show',
        ]);
        Route::post('asset-disposals/{assetDisposal}/approve', [\App\Http\Controllers\Procurement\AssetDisposalController::class, 'approve'])->name('procurement.asset-disposals.approve');
        Route::resource('asset-audits', \App\Http\Controllers\Procurement\AssetAuditController::class)->only(['index', 'create', 'store', 'show'])->names([
            'index' => 'procurement.asset-audits.index',
            'create' => 'procurement.asset-audits.create',
            'store' => 'procurement.asset-audits.store',
            'show' => 'procurement.asset-audits.show',
        ]);
        Route::post('asset-audits/{assetAudit}/review', [\App\Http\Controllers\Procurement\AssetAuditController::class, 'review'])->name('procurement.asset-audits.review');
        Route::resource('stock-issues', \App\Http\Controllers\Procurement\StockIssueController::class)->only(['index', 'create', 'store', 'show'])->names([
            'index' => 'procurement.stock-issues.index',
            'create' => 'procurement.stock-issues.create',
            'store' => 'procurement.stock-issues.store',
            'show' => 'procurement.stock-issues.show',
        ]);
        Route::post('stock-issues/{stockIssue}/approve', [\App\Http\Controllers\Procurement\StockIssueController::class, 'approve'])->name('procurement.stock-issues.approve');

        Route::resource('receipts', \App\Http\Controllers\Procurement\ProcurementReceiptController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update'])->names([
            'index' => 'procurement.receipts.index',
            'create' => 'procurement.receipts.create',
            'store' => 'procurement.receipts.store',
            'show' => 'procurement.receipts.show',
            'edit' => 'procurement.receipts.edit',
            'update' => 'procurement.receipts.update',
        ]);

        Route::prefix('payment-verification')->name('procurement.payment-verification.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'index'])->name('index');
            Route::get('/matching', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'matching'])->name('matching');
            Route::get('/discrepancies', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'discrepancies'])->name('discrepancies');
            Route::get('/payments', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'payments'])->name('payments');
            Route::get('/mpesa-stk', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'mpesaStk'])->name('mpesa-stk');
            Route::get('/audit-trail', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'auditTrail'])->name('audit-trail');

            Route::get('/invoices/create', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'createInvoice'])->name('invoices.create');
            Route::post('/invoices', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'storeInvoice'])->name('invoices.store');
            Route::put('/invoices/{invoice}', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'updateInvoice'])->name('invoices.update');
            Route::post('/invoices/{invoice}/supersede', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'supersedeInvoice'])->name('invoices.supersede');
            Route::post('/matching/{invoice}', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'matchInvoice'])->name('matching.run');
            Route::post('/discrepancies/{discrepancy}/resolve', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'resolveDiscrepancy'])->name('discrepancies.resolve');
            Route::post('/discrepancies/{discrepancy}/flag', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'flagDiscrepancy'])->name('discrepancies.flag');
            Route::post('/discrepancies/{discrepancy}/escalate', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'escalateDiscrepancy'])->name('discrepancies.escalate');
            Route::post('/discrepancies/{discrepancy}/accept', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'acceptDiscrepancy'])->name('discrepancies.accept');
            Route::post('/discrepancies/{discrepancy}/reject', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'rejectDiscrepancy'])->name('discrepancies.reject');
            Route::post('/payments', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'processPayment'])->name('payments.process');
            Route::post('/payments/{payment}/release-holdback', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'releaseHoldback'])->name('payments.holdback');
            Route::post('/mpesa-stk/callback', [\App\Http\Controllers\Procurement\PaymentVerificationController::class, 'mpesaStkCallback'])->name('mpesa-stk.callback');
        });

        $registerModuleBudgeting('procurement');
        $registerModuleMeReports('procurement');
    });

    Route::prefix('logistics')->middleware(['permission:logistics.read'])->group(function () {
        Route::get('/', [\App\Http\Controllers\Logistics\DashboardController::class, '__invoke'])->name('logistics.dashboard');
        Route::get('/sidebar-notifications', \App\Http\Controllers\Logistics\SidebarNotificationController::class)->name('logistics.sidebar-notifications');

        Route::get('/vehicles', [\App\Http\Controllers\Logistics\VehicleController::class, 'index'])->name('logistics.vehicles.index');
        Route::middleware(['permission:logistics.manage'])->group(function () {
            Route::get('/vehicles/create', [\App\Http\Controllers\Logistics\VehicleController::class, 'create'])->name('logistics.vehicles.create');
            Route::post('/vehicles', [\App\Http\Controllers\Logistics\VehicleController::class, 'store'])->name('logistics.vehicles.store');
            Route::get('/vehicles/{vehicle}/edit', [\App\Http\Controllers\Logistics\VehicleController::class, 'edit'])->name('logistics.vehicles.edit');
            Route::put('/vehicles/{vehicle}', [\App\Http\Controllers\Logistics\VehicleController::class, 'update'])->name('logistics.vehicles.update');
        });
        Route::get('/vehicles/{vehicle}', [\App\Http\Controllers\Logistics\VehicleController::class, 'show'])->name('logistics.vehicles.show');

        Route::get('/trip-requests', [\App\Http\Controllers\Logistics\TripRequestController::class, 'index'])->name('logistics.trip-requests.index');
        Route::get('/trip-requests/{tripRequest}', [\App\Http\Controllers\Logistics\TripRequestController::class, 'show'])->name('logistics.trip-requests.show');
        Route::post('/trip-requests/{tripRequest}/driver-approve', [\App\Http\Controllers\Logistics\TripRequestController::class, 'driverApprove'])->name('logistics.trip-requests.driver-approve');
        Route::post('/trip-requests/{tripRequest}/driver-reject', [\App\Http\Controllers\Logistics\TripRequestController::class, 'driverReject'])->name('logistics.trip-requests.driver-reject');
        Route::post('/trip-requests/{tripRequest}/complete', [\App\Http\Controllers\Logistics\TripRequestController::class, 'complete'])->name('logistics.trip-requests.complete');
    });

    Route::prefix('research')->middleware(['permission:research.read'])->group(function () use ($registerModuleBudgeting, $registerModuleMeReports) {
        Route::get('/dashboard', [\App\Http\Controllers\Research\DashboardController::class, '__invoke'])->name('research.dashboard');

        Route::get('/activities', [\App\Http\Controllers\Research\ResearchActivityController::class, 'index'])->name('research.activities.index');
        Route::get('/activities/create', [\App\Http\Controllers\Research\ResearchActivityController::class, 'create'])->name('research.activities.create');
        Route::post('/activities', [\App\Http\Controllers\Research\ResearchActivityController::class, 'store'])->name('research.activities.store');
        Route::post('/activities/upload-image', [\App\Http\Controllers\Research\ResearchActivityController::class, 'uploadImage'])->name('research.activities.upload-image');
        Route::get('/activities/{activity}', [\App\Http\Controllers\Research\ResearchActivityController::class, 'show'])->name('research.activities.show');
        Route::get('/activities/{activity}/edit', [\App\Http\Controllers\Research\ResearchActivityController::class, 'edit'])->name('research.activities.edit');
        Route::put('/activities/{activity}', [\App\Http\Controllers\Research\ResearchActivityController::class, 'update'])->name('research.activities.update');
        Route::delete('/activities/{activity}', [\App\Http\Controllers\Research\ResearchActivityController::class, 'destroy'])->name('research.activities.destroy');
        Route::delete('/activities/{activity}/documents/{document}', [\App\Http\Controllers\Research\ResearchActivityController::class, 'destroyDocument'])->name('research.activities.documents.destroy');

        Route::get('/partnerships', [\App\Http\Controllers\Research\PartnershipRequestController::class, 'index'])->name('research.partnerships.index');
        Route::get('/partnerships/{partnership}', [\App\Http\Controllers\Research\PartnershipRequestController::class, 'show'])->name('research.partnerships.show');
        Route::put('/partnerships/{partnership}/status', [\App\Http\Controllers\Research\PartnershipRequestController::class, 'updateStatus'])->name('research.partnerships.status');
        Route::get('/partnerships/{partnership}/documents/{document}/download', [\App\Http\Controllers\Research\PartnershipRequestController::class, 'downloadDocument'])->name('research.partnerships.documents.download');

        Route::get('/partners', [\App\Http\Controllers\Research\ResearchPartnerController::class, 'index'])->name('research.partners.index');
        Route::get('/partners/create', [\App\Http\Controllers\Research\ResearchPartnerController::class, 'create'])->name('research.partners.create');
        Route::post('/partners', [\App\Http\Controllers\Research\ResearchPartnerController::class, 'store'])->name('research.partners.store');
        Route::get('/partners/{partner}/edit', [\App\Http\Controllers\Research\ResearchPartnerController::class, 'edit'])->name('research.partners.edit');
        Route::put('/partners/{partner}', [\App\Http\Controllers\Research\ResearchPartnerController::class, 'update'])->name('research.partners.update');
        Route::delete('/partners/{partner}', [\App\Http\Controllers\Research\ResearchPartnerController::class, 'destroy'])->name('research.partners.destroy');

        Route::get('/resources', [\App\Http\Controllers\Research\ResearchResourceController::class, 'index'])->name('research.resources.index');
        Route::get('/resources/create', [\App\Http\Controllers\Research\ResearchResourceController::class, 'create'])->name('research.resources.create');
        Route::post('/resources', [\App\Http\Controllers\Research\ResearchResourceController::class, 'store'])->name('research.resources.store');
        Route::get('/resources/{resource}/edit', [\App\Http\Controllers\Research\ResearchResourceController::class, 'edit'])->name('research.resources.edit');
        Route::put('/resources/{resource}', [\App\Http\Controllers\Research\ResearchResourceController::class, 'update'])->name('research.resources.update');
        Route::delete('/resources/{resource}', [\App\Http\Controllers\Research\ResearchResourceController::class, 'destroy'])->name('research.resources.destroy');

        $registerModuleBudgeting('research');
        $registerModuleMeReports('research');
    });

    Route::prefix('monitoring-evaluation')->group(function () use ($registerModuleBudgeting, $registerModuleMeReports) {
        Route::middleware(['permission:monitoring_evaluation.read'])->group(function () use ($registerModuleBudgeting) {
            Route::get('/dashboard', [\App\Http\Controllers\MonitoringEvaluation\DashboardController::class, '__invoke'])->name('monitoring_evaluation.dashboard');
            $registerModuleBudgeting('monitoring_evaluation');

            Route::get('/policies', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'index'])->name('monitoring_evaluation.policies.index');
            Route::get('/policies/create', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'create'])->name('monitoring_evaluation.policies.create');
            Route::post('/policies', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'store'])->name('monitoring_evaluation.policies.store');
            Route::get('/policies/{policy}', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'show'])->name('monitoring_evaluation.policies.show');
            Route::post('/policies/{policy}/publish', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'publish'])->name('monitoring_evaluation.policies.publish');

            Route::get('/plans', [\App\Http\Controllers\MonitoringEvaluation\TechnicalPlanController::class, 'index'])->name('monitoring_evaluation.plans.index');
            Route::get('/plans/{plan}', [\App\Http\Controllers\MonitoringEvaluation\TechnicalPlanController::class, 'show'])->name('monitoring_evaluation.plans.show');
            Route::get('/plans/{plan}/print', [\App\Http\Controllers\MonitoringEvaluation\TechnicalPlanController::class, 'print'])->name('monitoring_evaluation.plans.print');
            Route::get('/plans/{plan}/pdf', [\App\Http\Controllers\MonitoringEvaluation\TechnicalPlanController::class, 'pdf'])->name('monitoring_evaluation.plans.pdf');
            Route::post('/plans/{plan}/approve', [\App\Http\Controllers\MonitoringEvaluation\TechnicalPlanController::class, 'approve'])->name('monitoring_evaluation.plans.approve');
            Route::post('/plans/{plan}/return', [\App\Http\Controllers\MonitoringEvaluation\TechnicalPlanController::class, 'returnPlan'])->name('monitoring_evaluation.plans.return');
            Route::post('/plans/{plan}/lock-baseline', [\App\Http\Controllers\MonitoringEvaluation\TechnicalPlanController::class, 'lockBaseline'])->name('monitoring_evaluation.plans.lock');

            Route::get('/reports', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'index'])->name('monitoring_evaluation.reports.index');
            Route::get('/reports/{report}/edit', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'edit'])->name('monitoring_evaluation.reports.edit');
            Route::put('/reports/{report}', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'update'])->name('monitoring_evaluation.reports.update');
            Route::post('/reports/{report}/complete', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'complete'])->name('monitoring_evaluation.reports.complete');
            Route::get('/reports/{report}', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'show'])->name('monitoring_evaluation.reports.show');
            Route::get('/reports/{report}/print', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'print'])->name('monitoring_evaluation.reports.print');
            Route::get('/reports/{report}/pdf', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'pdf'])->name('monitoring_evaluation.reports.pdf');
            Route::post('/reports/{report}/verify', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'verify'])->name('monitoring_evaluation.reports.verify');
            Route::post('/reports/{report}/return', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'returnReport'])->name('monitoring_evaluation.reports.return');
            Route::get('/plans/{plan}/quarters/{quarter}/open', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'openQuarter'])->name('monitoring_evaluation.plans.open-quarter');
            Route::get('/plans/{plan}/quarters/{quarter}/report-pdf', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'planPdf'])
                ->where('quarter', '[1-4]|all')
                ->name('monitoring_evaluation.plans.quarters.report-pdf');
            Route::get('/plans/{plan}/quarters/{quarter}/report-print', [\App\Http\Controllers\MonitoringEvaluation\ReportController::class, 'planPrint'])
                ->where('quarter', '[1-4]|all')
                ->name('monitoring_evaluation.plans.quarters.report-print');
            Route::post('/plans/{plan}/quarters/{quarter}/approve', [\App\Http\Controllers\MonitoringEvaluation\TechnicalPlanController::class, 'approveQuarter'])->where('quarter', '[1-4]')->name('monitoring_evaluation.plans.quarters.approve');
            Route::post('/plans/{plan}/quarters/{quarter}/return', [\App\Http\Controllers\MonitoringEvaluation\TechnicalPlanController::class, 'returnQuarter'])->where('quarter', '[1-4]')->name('monitoring_evaluation.plans.quarters.return');

            Route::get('/pime', [\App\Http\Controllers\MonitoringEvaluation\PimeController::class, 'index'])->name('monitoring_evaluation.pime.index');
            Route::post('/pime/recalculate-health', [\App\Http\Controllers\MonitoringEvaluation\PimeController::class, 'recalculateHealth'])->name('monitoring_evaluation.pime.recalculate');
        });

        // HOD / department respondents - policy sign-off + quarterly reports
        Route::get('/sidebar-notifications', \App\Http\Controllers\MonitoringEvaluation\SidebarNotificationController::class)->name('monitoring_evaluation.sidebar-notifications');
        $registerModuleMeReports('monitoring_evaluation');
        Route::get('/policy/sign', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'signForm'])->name('monitoring_evaluation.policy.sign');
        Route::post('/policy/sign', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'sign'])->name('monitoring_evaluation.policy.sign.store');
        Route::get('/policies/{policy}/view', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'view'])->name('monitoring_evaluation.policies.view');
        Route::get('/policies/{policy}/download', [\App\Http\Controllers\MonitoringEvaluation\PolicyController::class, 'download'])->name('monitoring_evaluation.policies.download');

        // Legacy aliases (same controller, scoped to M&E department).
        Route::get('/department-reports', [\App\Http\Controllers\MonitoringEvaluation\DepartmentReportController::class, 'index'])->name('monitoring_evaluation.department.index');
        Route::get('/department-reports/plans/{plan}/quarters/{quarter}', [\App\Http\Controllers\MonitoringEvaluation\DepartmentReportController::class, 'open'])->name('monitoring_evaluation.department.open');
        Route::get('/department-reports/{report}/edit', [\App\Http\Controllers\MonitoringEvaluation\DepartmentReportController::class, 'edit'])->name('monitoring_evaluation.department.reports.edit');
        Route::put('/department-reports/{report}', [\App\Http\Controllers\MonitoringEvaluation\DepartmentReportController::class, 'update'])->name('monitoring_evaluation.department.reports.update');
        Route::post('/department-reports/{report}/submit', [\App\Http\Controllers\MonitoringEvaluation\DepartmentReportController::class, 'submit'])->name('monitoring_evaluation.department.reports.submit');
    });

    Route::prefix('ict')->middleware(['permission:ict.read'])->group(function () use ($registerModuleBudgeting, $registerModuleMeReports) {
        Route::get('/', [\App\Http\Controllers\Ict\DashboardController::class, '__invoke'])->name('ict.dashboard');
        Route::get('/platform-performance', [\App\Http\Controllers\Ict\PlatformPerformanceController::class, 'index'])->name('ict.platform-performance.index');
        Route::get('/platform-performance/metrics', [\App\Http\Controllers\Ict\PlatformPerformanceController::class, 'metrics'])->name('ict.platform-performance.metrics');
        Route::get('/php-runtime', \App\Http\Controllers\Ict\PhpRuntimeController::class)->name('ict.php-runtime');
        Route::get('/sidebar-notifications', \App\Http\Controllers\Ict\SidebarNotificationController::class)->name('ict.sidebar-notifications');
        $registerModuleBudgeting('ict');
        $registerModuleMeReports('ict');
        Route::get('/registration-invites', [\App\Http\Controllers\Ict\RegistrationInviteController::class, 'index'])->name('ict.registration-invites.index');
        Route::post('/registration-invites', [\App\Http\Controllers\Ict\RegistrationInviteController::class, 'store'])->name('ict.registration-invites.store');
        Route::post('/registration-invites/{invitation}/resend', [\App\Http\Controllers\Ict\RegistrationInviteController::class, 'resend'])->name('ict.registration-invites.resend');
        Route::get('/student-invites', [\App\Http\Controllers\Ict\StudentInviteController::class, 'index'])->name('ict.student-invites.index');
        Route::post('/student-invites', [\App\Http\Controllers\Ict\StudentInviteController::class, 'store'])->name('ict.student-invites.store');
        Route::post('/student-invites/{student}/resend', [\App\Http\Controllers\Ict\StudentInviteController::class, 'resend'])->name('ict.student-invites.resend');

        Route::get('/mobile-app', [\App\Http\Controllers\Ict\MobileAppReleaseController::class, 'index'])->name('ict.mobile-app.index');
        Route::post('/mobile-app', [\App\Http\Controllers\Ict\MobileAppReleaseController::class, 'store'])->name('ict.mobile-app.store');
        Route::delete('/mobile-app/{release}', [\App\Http\Controllers\Ict\MobileAppReleaseController::class, 'destroy'])->name('ict.mobile-app.destroy');

        Route::get('/efundi', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'index'])->name('ict.efundi.index');
        Route::get('/efundi/create', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'create'])->name('ict.efundi.create');
        Route::post('/efundi', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'store'])->name('ict.efundi.store');
        Route::get('/efundi/{opportunity}/edit', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'edit'])->name('ict.efundi.edit');
        Route::put('/efundi/{opportunity}', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'update'])->name('ict.efundi.update');
        Route::delete('/efundi/{opportunity}', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'destroy'])->name('ict.efundi.destroy');
        Route::post('/efundi/{opportunity}/notify', [\App\Http\Controllers\EfundiOpportunityAdminController::class, 'notify'])->name('ict.efundi.notify');

        Route::prefix('content')->name('ict.content.')->group(function () {
            Route::get('/about', [\App\Http\Controllers\Ict\Content\AboutController::class, 'index'])->name('about.index');
            Route::post('/about', [\App\Http\Controllers\Ict\Content\AboutController::class, 'store'])->name('about.store');
            Route::post('/about/reorder', [\App\Http\Controllers\Ict\Content\AboutController::class, 'reorder'])->name('about.reorder');
            Route::put('/about/{block}', [\App\Http\Controllers\Ict\Content\AboutController::class, 'update'])->name('about.update');
            Route::delete('/about/{block}', [\App\Http\Controllers\Ict\Content\AboutController::class, 'destroy'])->name('about.destroy');

            Route::get('/blogs', [\App\Http\Controllers\Ict\Content\BlogController::class, 'index'])->name('blogs.index');
            Route::get('/blogs/create', [\App\Http\Controllers\Ict\Content\BlogController::class, 'create'])->name('blogs.create');
            Route::post('/blogs', [\App\Http\Controllers\Ict\Content\BlogController::class, 'store'])->name('blogs.store');
            Route::post('/blogs/upload-image', [\App\Http\Controllers\Ict\Content\BlogController::class, 'uploadImage'])->name('blogs.upload-image');
            Route::get('/blogs/{post}/edit', [\App\Http\Controllers\Ict\Content\BlogController::class, 'edit'])->name('blogs.edit');
            Route::put('/blogs/{post}', [\App\Http\Controllers\Ict\Content\BlogController::class, 'update'])->name('blogs.update');
            Route::delete('/blogs/{post}', [\App\Http\Controllers\Ict\Content\BlogController::class, 'destroy'])->name('blogs.destroy');

            Route::get('/pages', [\App\Http\Controllers\Ict\Content\PageController::class, 'index'])->name('pages.index');
            Route::post('/pages/upload-image', [\App\Http\Controllers\Ict\Content\PageController::class, 'uploadImage'])->name('pages.upload-image');
            Route::get('/pages/{page}/edit', [\App\Http\Controllers\Ict\Content\PageController::class, 'edit'])->name('pages.edit');
            Route::put('/pages/{page}', [\App\Http\Controllers\Ict\Content\PageController::class, 'update'])->name('pages.update');

            Route::get('/events', [\App\Http\Controllers\Ict\Content\EventController::class, 'index'])->name('events.index');
            Route::post('/events', [\App\Http\Controllers\Ict\Content\EventController::class, 'store'])->name('events.store');
            Route::put('/events/{event}', [\App\Http\Controllers\Ict\Content\EventController::class, 'update'])->name('events.update');
            Route::delete('/events/{event}', [\App\Http\Controllers\Ict\Content\EventController::class, 'destroy'])->name('events.destroy');

            Route::get('/courses', [\App\Http\Controllers\Ict\Content\CourseController::class, 'index'])->name('courses.index');
            Route::post('/courses', [\App\Http\Controllers\Ict\Content\CourseController::class, 'store'])->name('courses.store');
            Route::put('/courses/{program}', [\App\Http\Controllers\Ict\Content\CourseController::class, 'update'])->name('courses.update');
        });

        Route::middleware(['permission:users.access.manage'])->group(function () {
            Route::get('/users', [\App\Http\Controllers\Ict\UserAccessController::class, 'index'])->name('ict.users.index');
            Route::get('/users/{user}', [\App\Http\Controllers\Ict\UserAccessController::class, 'show'])->name('ict.users.show');
            Route::put('/users/{user}/access', [\App\Http\Controllers\Ict\UserAccessController::class, 'update'])->name('ict.users.update');
            Route::post('/users/{user}/reset-password', [\App\Http\Controllers\Ict\UserAccessController::class, 'resetPassword'])->name('ict.users.reset-password');
            Route::post('/staff/{staff}/profile-update-prompt', [\App\Http\Controllers\Ict\StaffProfileUpdatePromptController::class, 'store'])->name('ict.staff.profile-update-prompt.store');
            Route::put('/staff/{staff}/organisation-email', [\App\Http\Controllers\Ict\StaffOrganisationEmailController::class, 'update'])->name('ict.staff.organisation-email.update');

            Route::get('/roles', [\App\Http\Controllers\Ict\RoleController::class, 'index'])->name('ict.roles.index');
            Route::post('/roles', [\App\Http\Controllers\Ict\RoleController::class, 'store'])->name('ict.roles.store');
            Route::put('/roles/{role}', [\App\Http\Controllers\Ict\RoleController::class, 'update'])->name('ict.roles.update');
            Route::put('/roles/{role}/permissions', [\App\Http\Controllers\Ict\RoleController::class, 'updatePermissions'])->name('ict.roles.permissions.update');
            Route::delete('/roles/{role}', [\App\Http\Controllers\Ict\RoleController::class, 'destroy'])->name('ict.roles.destroy');

            Route::get('/role-categories', [\App\Http\Controllers\Ict\RoleCategoryController::class, 'index'])->name('ict.role-categories.index');
            Route::post('/role-categories/reorder', [\App\Http\Controllers\Ict\RoleCategoryController::class, 'reorder'])->name('ict.role-categories.reorder');
            Route::post('/role-categories', [\App\Http\Controllers\Ict\RoleCategoryController::class, 'store'])->name('ict.role-categories.store');
            Route::put('/role-categories/{roleCategory}', [\App\Http\Controllers\Ict\RoleCategoryController::class, 'update'])->name('ict.role-categories.update');
            Route::delete('/role-categories/{roleCategory}', [\App\Http\Controllers\Ict\RoleCategoryController::class, 'destroy'])->name('ict.role-categories.destroy');
        });
    });

    Route::prefix('hr')->middleware(['permission:hr.staff.view'])->group(function () use ($registerModuleBudgeting, $registerModuleMeReports) {
        Route::get('/', [\App\Http\Controllers\HR\DashboardController::class, '__invoke'])->name('hr.dashboard');
        Route::get('/calendar', [\App\Http\Controllers\HR\HrCalendarController::class, 'index'])->name('hr.calendar.index');
        Route::post('/calendar/gazette-holidays', [\App\Http\Controllers\HR\HrCalendarController::class, 'storeGazetteHoliday'])
            ->middleware('permission:hr.manage_leave')
            ->name('hr.calendar.gazette-holidays.store');
        Route::delete('/calendar/gazette-holidays', [\App\Http\Controllers\HR\HrCalendarController::class, 'destroyGazetteHoliday'])
            ->middleware('permission:hr.manage_leave')
            ->name('hr.calendar.gazette-holidays.destroy');
        Route::get('/sidebar-notifications', \App\Http\Controllers\HR\SidebarNotificationController::class)->name('hr.sidebar-notifications');
        $registerModuleBudgeting('hr');
        $registerModuleMeReports('hr');
        Route::post('/registration-invites', [\App\Http\Controllers\HR\RegistrationInviteController::class, 'store'])->name('hr.registration-invites.store');
        Route::post('/profile-update-prompts', [\App\Http\Controllers\HR\StaffProfileUpdatePromptController::class, 'storeByEmail'])->name('hr.profile-update-prompts.store');

        Route::middleware('permission:hr.staff.view')->group(function () {
            Route::get('/staff', [\App\Http\Controllers\HR\StaffViewController::class, 'index'])->name('hr.staff.index');
            Route::get('/staff/create', [\App\Http\Controllers\HR\StaffViewController::class, 'create'])->name('hr.staff.create');
            Route::get('/staff/check-email', [\App\Http\Controllers\HR\StaffViewController::class, 'checkEmail'])->name('hr.staff.check-email');
            Route::post('/staff', [\App\Http\Controllers\HR\StaffViewController::class, 'store'])->name('hr.staff.store');
            Route::get('/staff/{staff}', [\App\Http\Controllers\HR\StaffViewController::class, 'show'])->name('hr.staff.show');
            Route::post('/staff/{staff}/onboarding/steps', [\App\Http\Controllers\HR\StaffViewController::class, 'markOnboardingStep'])->name('hr.staff.onboarding.step');
            Route::post('/staff/{staff}/onboarding/complete', [\App\Http\Controllers\HR\StaffViewController::class, 'completeOnboarding'])->name('hr.staff.onboarding.complete');
            Route::post('/staff/{staff}/invite', [\App\Http\Controllers\HR\RegistrationInviteController::class, 'inviteStaff'])->name('hr.staff.invite');
            Route::get('/staff/{staff}/profile-update-prompt', [\App\Http\Controllers\HR\StaffProfileUpdatePromptController::class, 'create'])->name('hr.staff.profile-update-prompt.create');
            Route::post('/staff/{staff}/profile-update-prompt', [\App\Http\Controllers\HR\StaffProfileUpdatePromptController::class, 'store'])->name('hr.staff.profile-update-prompt.store');
            Route::get('/profile-changes', [\App\Http\Controllers\HR\StaffProfileChangeController::class, 'index'])->name('hr.profile-changes.index');
            Route::get('/profile-changes/{profileChange}', [\App\Http\Controllers\HR\StaffProfileChangeController::class, 'show'])->name('hr.profile-changes.show');
            Route::post('/profile-changes/{profileChange}/approve', [\App\Http\Controllers\HR\StaffProfileChangeController::class, 'approve'])->name('hr.profile-changes.approve');
            Route::post('/profile-changes/{profileChange}/reject', [\App\Http\Controllers\HR\StaffProfileChangeController::class, 'reject'])->name('hr.profile-changes.reject');
            Route::get('/staff/{staff}/edit', [\App\Http\Controllers\HR\StaffViewController::class, 'edit'])->name('hr.staff.edit');
            Route::put('/staff/{staff}', [\App\Http\Controllers\HR\StaffViewController::class, 'update'])->name('hr.staff.update');
            // There is no delete route for a staff record. Adding somebody is a permanent act here:
            // marks, allocations, payroll and files point at the row, so HR archives or deactivates.
            Route::get('/onboarding', [\App\Http\Controllers\HR\OnboardingViewController::class, 'index'])->name('hr.onboarding.index');
            Route::get('/onboarding/create', [\App\Http\Controllers\HR\OnboardingViewController::class, 'create'])->name('hr.onboarding.create');
            Route::post('/onboarding', [\App\Http\Controllers\HR\OnboardingViewController::class, 'store'])->name('hr.onboarding.store');
            Route::get('/onboarding/{onboarding}/review', [\App\Http\Controllers\HR\EssOnboardingController::class, 'review'])->name('hr.onboarding.review');
            Route::post('/onboarding/{onboarding}/approve', [\App\Http\Controllers\HR\EssOnboardingController::class, 'approve'])->name('hr.onboarding.approve');
            Route::post('/onboarding/{onboarding}/reject', [\App\Http\Controllers\HR\EssOnboardingController::class, 'reject'])->name('hr.onboarding.reject');
            Route::get('/contracts', [\App\Http\Controllers\HR\ContractViewController::class, 'index'])->name('hr.contracts.index');
            Route::get('/contracts/create', [\App\Http\Controllers\HR\ContractViewController::class, 'create'])->name('hr.contracts.create');
            Route::post('/contracts', [\App\Http\Controllers\HR\ContractViewController::class, 'store'])->name('hr.contracts.store');
            Route::get('/contracts/{contract}', [\App\Http\Controllers\HR\ContractViewController::class, 'show'])->name('hr.contracts.show');
            Route::get('/contracts/{contract}/edit', [\App\Http\Controllers\HR\ContractViewController::class, 'edit'])->name('hr.contracts.edit');
            Route::put('/contracts/{contract}', [\App\Http\Controllers\HR\ContractViewController::class, 'update'])->name('hr.contracts.update');
            Route::delete('/contracts/{contract}', [\App\Http\Controllers\HR\ContractViewController::class, 'destroy'])->name('hr.contracts.destroy');
            Route::post('/contracts/{contract}/renew', [\App\Http\Controllers\HR\ContractController::class, 'renew'])->name('hr.contracts.renew');
            Route::post('/contracts/{contract}/convert-permanent', [\App\Http\Controllers\HR\ContractController::class, 'convertToPermanent'])->name('hr.contracts.convert-permanent');
            Route::post('/contracts/{contract}/sign', [\App\Http\Controllers\HR\ContractController::class, 'sign'])->name('hr.contracts.sign');
            Route::get('/vacancies', [\App\Http\Controllers\HR\VacancyViewController::class, 'index'])->name('hr.vacancies.index');
            Route::get('/vacancies/create', [\App\Http\Controllers\HR\VacancyViewController::class, 'create'])->name('hr.vacancies.create');
            Route::post('/vacancies', [\App\Http\Controllers\HR\VacancyViewController::class, 'store'])->name('hr.vacancies.store');
            Route::get('/vacancies/{vacancy}', [\App\Http\Controllers\HR\VacancyViewController::class, 'show'])->name('hr.vacancies.show');
            Route::get('/vacancies/{vacancy}/edit', [\App\Http\Controllers\HR\VacancyViewController::class, 'edit'])->name('hr.vacancies.edit');
            Route::put('/vacancies/{vacancy}', [\App\Http\Controllers\HR\VacancyViewController::class, 'update'])->name('hr.vacancies.update');
            Route::delete('/vacancies/{vacancy}', [\App\Http\Controllers\HR\VacancyViewController::class, 'destroy'])->name('hr.vacancies.destroy');
            Route::post('/vacancies/{vacancy}/toggle-publish', [\App\Http\Controllers\HR\VacancyController::class, 'togglePublish'])->name('hr.vacancies.toggle-publish');
            Route::get('/recruitment', [\App\Http\Controllers\HR\RecruitmentController::class, 'index'])->name('hr.recruitment.index');
            Route::get('/recruitment/{application}', [\App\Http\Controllers\HR\RecruitmentController::class, 'show'])->name('hr.recruitment.show');
            Route::get('/recruitment/{application}/documents/{documentKey}', [\App\Http\Controllers\HR\RecruitmentApplicationDocumentController::class, 'show'])
                ->name('hr.recruitment.documents.show');
            Route::get('/recruitment/{application}/documents/{documentKey}/download', [\App\Http\Controllers\HR\RecruitmentApplicationDocumentController::class, 'download'])
                ->name('hr.recruitment.documents.download');
            Route::get('/recruitment/{application}/documents/{documentKey}/viewer', [\App\Http\Controllers\HR\RecruitmentApplicationDocumentController::class, 'viewer'])
                ->name('hr.recruitment.documents.viewer');
            Route::put('/recruitment/{application}', [\App\Http\Controllers\HR\RecruitmentController::class, 'update'])->name('hr.recruitment.update');
            Route::post('/recruitment/{application}/shortlist', [\App\Http\Controllers\HR\RecruitmentController::class, 'shortlist'])->name('hr.recruitment.shortlist');
            Route::post('/recruitment/{application}/reject', [\App\Http\Controllers\HR\RecruitmentController::class, 'reject'])->name('hr.recruitment.reject');
            Route::post('/recruitment/{application}/approve', [\App\Http\Controllers\HR\RecruitmentController::class, 'approve'])->name('hr.recruitment.approve');
            Route::post('/recruitment/{application}/send-qualified-email', [\App\Http\Controllers\HR\RecruitmentController::class, 'sendQualifiedEmail'])->name('hr.recruitment.send-qualified-email');
            Route::get('/leave/overview', [\App\Http\Controllers\HR\LeaveRequestController::class, 'overview'])->name('hr.leave.overview');
            Route::get('/leave/employees', [\App\Http\Controllers\HR\LeaveRequestController::class, 'employees'])->name('hr.leave.employees');
            Route::get('/leave/apply', [\App\Http\Controllers\HR\LeaveRequestController::class, 'createOnBehalf'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.apply.create');
            Route::post('/leave/apply', [\App\Http\Controllers\HR\LeaveRequestController::class, 'storeOnBehalf'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.apply.store');
            Route::get('/leave/employees/{staff}/balances', [\App\Http\Controllers\HR\LeaveRequestController::class, 'editBalances'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.balances.edit');
            Route::post('/leave/employees/{staff}/balances', [\App\Http\Controllers\HR\LeaveRequestController::class, 'updateBalances'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.balances.update');
            Route::get('/leave', [\App\Http\Controllers\HR\LeaveRequestController::class, 'index'])->name('hr.leave.index');
            Route::get('/leave/carry-forward', [\App\Http\Controllers\HR\LeaveCarryForwardController::class, 'index'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.carry-forward.index');
            Route::post('/leave/carry-forward/{carryForwardRequest}/approve', [\App\Http\Controllers\HR\LeaveCarryForwardController::class, 'approve'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.carry-forward.approve');
            Route::post('/leave/carry-forward/{carryForwardRequest}/reject', [\App\Http\Controllers\HR\LeaveCarryForwardController::class, 'reject'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.carry-forward.reject');
            Route::get('/leave/{leaveRequest}/document', [\App\Http\Controllers\HR\LeaveRequestController::class, 'downloadDocument'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.document');
            Route::get('/leave/{leaveRequest}', [\App\Http\Controllers\HR\LeaveRequestController::class, 'show'])->name('hr.leave.show');
            Route::post('/leave/{leaveRequest}/approve-ceo-proxy', [\App\Http\Controllers\HR\LeaveRequestController::class, 'approveCeoProxy'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.approve-ceo-proxy');
            Route::post('/leave/{leaveRequest}/reject-ceo-proxy', [\App\Http\Controllers\HR\LeaveRequestController::class, 'rejectCeoProxy'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.reject-ceo-proxy');
            Route::post('/leave/{leaveRequest}/approve', [\App\Http\Controllers\HR\LeaveRequestController::class, 'approve'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.approve');
            Route::post('/leave/{leaveRequest}/reject', [\App\Http\Controllers\HR\LeaveRequestController::class, 'reject'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.reject');
            Route::post('/leave/{leaveRequest}/return', [\App\Http\Controllers\HR\LeaveRequestController::class, 'returnForChanges'])
                ->middleware('permission:hr.manage_leave')
                ->name('hr.leave.return');
            Route::get('/payroll', [\App\Http\Controllers\HR\PayrollController::class, 'index'])->name('hr.payroll.index');
            Route::get('/payroll/master-payroll', [\App\Http\Controllers\HR\MasterPayrollController::class, 'index'])->name('hr.payroll.master-payroll.index');
            Route::get('/payroll/master-payroll/{payrollRun}', [\App\Http\Controllers\HR\MasterPayrollController::class, 'show'])->name('hr.payroll.master-payroll.show');
            Route::get('/payroll/master-payroll/{payrollRun}/download', [\App\Http\Controllers\HR\MasterPayrollController::class, 'download'])->name('hr.payroll.master-payroll.download');
            Route::get('/payroll/report', [\App\Http\Controllers\HR\PayrollController::class, 'report'])->name('hr.payroll.report');
            Route::get('/payroll/report/pdf', [\App\Http\Controllers\HR\PayrollController::class, 'reportPdf'])->name('hr.payroll.report.pdf');
            Route::get('/payroll/runs', [\App\Http\Controllers\HR\PayrollRunController::class, 'index'])->name('hr.payroll.runs.index');
            Route::get('/payroll/runs/create', [\App\Http\Controllers\HR\PayrollRunController::class, 'create'])->name('hr.payroll.runs.create');
            Route::post('/payroll/runs', [\App\Http\Controllers\HR\PayrollRunController::class, 'store'])->name('hr.payroll.runs.store');
            Route::get('/payroll/runs/{payrollRun}', [\App\Http\Controllers\HR\PayrollRunController::class, 'show'])->name('hr.payroll.runs.show');
            Route::post('/payroll/runs/{payrollRun}/recalculate', [\App\Http\Controllers\HR\PayrollRunController::class, 'recalculate'])->name('hr.payroll.runs.recalculate');
            Route::post('/payroll/runs/{payrollRun}/approve', [\App\Http\Controllers\HR\PayrollRunController::class, 'approve'])->middleware('permission:hr.manage_contracts')->name('hr.payroll.runs.approve');
            Route::post('/payroll/runs/{payrollRun}/cancel', [\App\Http\Controllers\HR\PayrollRunController::class, 'cancel'])->name('hr.payroll.runs.cancel');
            Route::get('/payroll/runs/{payrollRun}/statutory/{agency}', [\App\Http\Controllers\HR\PayrollRunController::class, 'exportStatutory'])->name('hr.payroll.runs.statutory.export');
            Route::get('/payroll/items/{payrollItem}/payslip', [\App\Http\Controllers\HR\PayrollRunController::class, 'itemPayslip'])->name('hr.payroll.runs.item.payslip');
            Route::get('/payroll/items/{payrollItem}/payslip/pdf', [\App\Http\Controllers\HR\PayrollRunController::class, 'itemPayslipPdf'])->name('hr.payroll.runs.item.payslip.pdf');
            Route::get('/payroll/items/{payrollItem}/payslip/pdf/view', [\App\Http\Controllers\HR\PayrollRunController::class, 'itemPayslipPdfView'])->name('hr.payroll.runs.item.payslip.pdf.view');
            Route::redirect('payroll/tax', 'payroll');
            Route::redirect('payroll/tax/settings', 'payroll/settings');
            Route::middleware('permission:hr.manage_contracts')->group(function () {
                Route::get('/payroll/settings', [\App\Http\Controllers\HR\PayrollController::class, 'settings'])->name('hr.payroll.settings');
                Route::put('/payroll/settings', [\App\Http\Controllers\HR\PayrollController::class, 'updateSettings'])->name('hr.payroll.settings.update');
            });
            Route::get('/p9-forms', [\App\Http\Controllers\HR\P9FormController::class, 'index'])->name('hr.p9-forms.index');
            Route::get('/p9-forms/{staff}', [\App\Http\Controllers\HR\P9FormController::class, 'show'])->name('hr.p9-forms.show');
            Route::get('/p9-forms/{staff}/download', [\App\Http\Controllers\HR\P9FormController::class, 'download'])->name('hr.p9-forms.download');
            Route::get('/policies', [\App\Http\Controllers\HR\HrPolicyController::class, 'index'])->name('hr.policies.index');
        Route::get('/policies/create', [\App\Http\Controllers\HR\HrPolicyController::class, 'create'])->name('hr.policies.create');
        Route::post('/policies', [\App\Http\Controllers\HR\HrPolicyController::class, 'store'])->name('hr.policies.store');
        Route::get('/policies/{policy}', [\App\Http\Controllers\HR\HrPolicyController::class, 'show'])->name('hr.policies.show');
        Route::get('/policies/{policy}/edit', [\App\Http\Controllers\HR\HrPolicyController::class, 'edit'])->name('hr.policies.edit');
        Route::put('/policies/{policy}', [\App\Http\Controllers\HR\HrPolicyController::class, 'update'])->name('hr.policies.update');
        Route::delete('/policies/{policy}', [\App\Http\Controllers\HR\HrPolicyController::class, 'destroy'])->name('hr.policies.destroy');
        Route::get('/policies/{policy}/download', [\App\Http\Controllers\HR\HrPolicyController::class, 'download'])->name('hr.policies.download');
        Route::get('/policies/{policy}/view', [\App\Http\Controllers\HR\HrPolicyController::class, 'view'])->name('hr.policies.view');
        Route::get('/policies/{policy}/send', [\App\Http\Controllers\HR\HrPolicyController::class, 'sendForm'])->name('hr.policies.send');
        Route::post('/policies/{policy}/send', [\App\Http\Controllers\HR\HrPolicyController::class, 'sendToStaff'])->name('hr.policies.send.store');
        Route::get('/policies/{policy}/acknowledgements', [\App\Http\Controllers\HR\HrPolicyController::class, 'acknowledgements'])->name('hr.policies.acknowledgements');
        Route::get('/policies/acknowledgements', [\App\Http\Controllers\HR\HrPolicyController::class, 'acknowledgementsIndex'])->name('hr.policies.acknowledgements.index');

        Route::get('/policies/assigned', [\App\Http\Controllers\HR\HrPolicyController::class, 'assigned'])->name('hr.policies.assigned');
            Route::get('/staff/{staff}/documents/create', [\App\Http\Controllers\HR\StaffDocumentController::class, 'create'])->name('hr.staff.documents.create');
            Route::post('/staff/{staff}/documents', [\App\Http\Controllers\HR\StaffDocumentController::class, 'store'])->name('hr.staff.documents.store');
            Route::get('/staff/{staff}/documents/send', [\App\Http\Controllers\HR\StaffDocumentController::class, 'sendForm'])->name('hr.staff.documents.send');
            Route::post('/staff/{staff}/documents/send', [\App\Http\Controllers\HR\StaffDocumentController::class, 'sendToStaff'])->name('hr.staff.documents.send.store');
            Route::delete('/staff/{staff}/documents/{document}', [\App\Http\Controllers\HR\StaffDocumentController::class, 'destroy'])->name('hr.staff.documents.destroy');
            Route::get('/staff/{staff}/documents/{document}/download', [\App\Http\Controllers\HR\StaffDocumentController::class, 'download'])->name('hr.staff.documents.download');
            Route::get('/staff/{staff}/documents/{document}/preview', [\App\Http\Controllers\HR\StaffDocumentController::class, 'preview'])->name('hr.staff.documents.preview');
            Route::get('/staff/{staff}/documents/{document}/read', [\App\Http\Controllers\HR\StaffDocumentController::class, 'read'])->name('hr.staff.documents.read');
            Route::post('/staff/{staff}/documents/{document}/approve', [\App\Http\Controllers\HR\StaffDocumentController::class, 'approve'])->name('hr.staff.documents.approve');
            Route::post('/staff/{staff}/documents/{document}/reject', [\App\Http\Controllers\HR\StaffDocumentController::class, 'reject'])->name('hr.staff.documents.reject');
            Route::get('/documents', [\App\Http\Controllers\HR\StaffDocumentController::class, 'index'])->name('hr.documents.index');
            Route::get('/documents/staff/{staff}', [\App\Http\Controllers\HR\StaffDocumentController::class, 'show'])->name('hr.documents.show');
            Route::get('/documents/templates', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'index'])->name('hr.documents.templates.index');
            Route::get('/documents/templates/create', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'create'])->name('hr.documents.templates.create');
            Route::post('/documents/templates', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'store'])->name('hr.documents.templates.store');
            Route::get('/documents/templates/{template}/edit', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'edit'])->name('hr.documents.templates.edit');
            Route::put('/documents/templates/{template}', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'update'])->name('hr.documents.templates.update');
            Route::delete('/documents/templates/{template}', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'destroy'])->name('hr.documents.templates.destroy');
            Route::get('/documents/templates/{template}/preview', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'preview'])->name('hr.documents.templates.preview');
            Route::get('/documents/templates/{template}/generate', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'generate'])->name('hr.documents.templates.generate');
            Route::get('/documents/templates/{template}/download', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'download'])->name('hr.documents.templates.download');
            Route::get('/documents/quick/{type}', [\App\Http\Controllers\HR\DocumentGenerationController::class, 'quickDownload'])->name('hr.documents.quick.download');
            Route::get('/training', [\App\Http\Controllers\HR\TrainingController::class, 'index'])->name('hr.training.index');
            Route::get('/training/create', [\App\Http\Controllers\HR\TrainingController::class, 'create'])->name('hr.training.create');
            Route::post('/training', [\App\Http\Controllers\HR\TrainingController::class, 'store'])->name('hr.training.store');
            Route::get('/training/{training}/edit', [\App\Http\Controllers\HR\TrainingController::class, 'edit'])->name('hr.training.edit');
            Route::put('/training/{training}', [\App\Http\Controllers\HR\TrainingController::class, 'update'])->name('hr.training.update');
            Route::delete('/training/{training}', [\App\Http\Controllers\HR\TrainingController::class, 'destroy'])->name('hr.training.destroy');
            Route::prefix('offboarding/questionnaires')->name('hr.offboarding.questionnaires.')->group(function () {
                Route::get('/templates', [\App\Http\Controllers\HR\OffboardingQuestionnaireTemplateController::class, 'index'])->name('templates.index');
                Route::get('/templates/create', [\App\Http\Controllers\HR\OffboardingQuestionnaireTemplateController::class, 'create'])->name('templates.create');
                Route::post('/templates', [\App\Http\Controllers\HR\OffboardingQuestionnaireTemplateController::class, 'store'])->name('templates.store');
                Route::get('/templates/{template}/edit', [\App\Http\Controllers\HR\OffboardingQuestionnaireTemplateController::class, 'edit'])->name('templates.edit');
                Route::put('/templates/{template}', [\App\Http\Controllers\HR\OffboardingQuestionnaireTemplateController::class, 'update'])->name('templates.update');
                Route::delete('/templates/{template}', [\App\Http\Controllers\HR\OffboardingQuestionnaireTemplateController::class, 'destroy'])->name('templates.destroy');

                Route::get('/invitations', [\App\Http\Controllers\HR\OffboardingQuestionnaireInvitationController::class, 'index'])->name('invitations.index');
                Route::get('/invitations/create', [\App\Http\Controllers\HR\OffboardingQuestionnaireInvitationController::class, 'create'])->name('invitations.create');
                Route::post('/invitations', [\App\Http\Controllers\HR\OffboardingQuestionnaireInvitationController::class, 'store'])->name('invitations.store');
                Route::post('/invitations/paper', [\App\Http\Controllers\HR\OffboardingQuestionnaireInvitationController::class, 'storePaper'])->name('invitations.store-paper');
                Route::get('/invitations/{invitation}', [\App\Http\Controllers\HR\OffboardingQuestionnaireInvitationController::class, 'show'])->name('invitations.show');
                Route::post('/invitations/{invitation}/paper', [\App\Http\Controllers\HR\OffboardingQuestionnaireInvitationController::class, 'uploadPaper'])->name('invitations.upload-paper');
                Route::get('/invitations/{invitation}/paper', [\App\Http\Controllers\HR\OffboardingQuestionnaireInvitationController::class, 'downloadPaper'])->name('invitations.download-paper');
                Route::get('/invitations/{invitation}/paper/preview', [\App\Http\Controllers\HR\OffboardingQuestionnaireInvitationController::class, 'previewPaper'])->name('invitations.preview-paper');
            });

            Route::get('/offboarding', [\App\Http\Controllers\HR\OffboardingController::class, 'index'])->name('hr.offboarding.index');
            Route::get('/offboarding/create', [\App\Http\Controllers\HR\OffboardingController::class, 'create'])->name('hr.offboarding.create');
            Route::post('/offboarding', [\App\Http\Controllers\HR\OffboardingController::class, 'store'])->name('hr.offboarding.store');
            Route::get('/offboarding/{offboarding}', [\App\Http\Controllers\HR\OffboardingController::class, 'show'])->name('hr.offboarding.show');
            Route::post('/offboarding/{offboarding}/approve', [\App\Http\Controllers\HR\OffboardingController::class, 'approve'])->name('hr.offboarding.approve');
            Route::post('/offboarding/{offboarding}/reject', [\App\Http\Controllers\HR\OffboardingController::class, 'reject'])->name('hr.offboarding.reject');
            Route::post('/offboarding/{offboarding}/start-clearance', [\App\Http\Controllers\HR\OffboardingController::class, 'startClearance'])->name('hr.offboarding.start-clearance');
            Route::post('/offboarding/{offboarding}/complete-clearance', [\App\Http\Controllers\HR\OffboardingController::class, 'completeClearance'])->name('hr.offboarding.complete-clearance');
            Route::post('/offboarding/{offboarding}/items/{item}/complete', [\App\Http\Controllers\HR\OffboardingController::class, 'completeClearanceItem'])->name('hr.offboarding.complete-item');
            Route::get('/attendance', [\App\Http\Controllers\HR\AttendanceReviewController::class, 'index'])->name('hr.attendance.index');
            Route::post('/attendance/approve-all', [\App\Http\Controllers\HR\AttendanceReviewController::class, 'approveAllPending'])->name('hr.attendance.approve-all');
            Route::get('/attendance/{attendance}', [\App\Http\Controllers\HR\AttendanceReviewController::class, 'show'])->name('hr.attendance.show');
            Route::post('/attendance/{attendance}/approve', [\App\Http\Controllers\HR\AttendanceReviewController::class, 'approve'])->name('hr.attendance.approve');
            Route::post('/attendance/{attendance}/reject', [\App\Http\Controllers\HR\AttendanceReviewController::class, 'reject'])->name('hr.attendance.reject');

            Route::get('/time-logs', [\App\Http\Controllers\HR\WeeklyTimeLogReviewController::class, 'index'])->name('hr.time-logs.index');
            Route::post('/time-logs/approve-reviewed', [\App\Http\Controllers\HR\WeeklyTimeLogReviewController::class, 'approveAllReviewed'])->name('hr.time-logs.approve-reviewed');
            Route::get('/time-logs/submissions', [\App\Http\Controllers\HR\WeeklyTimeLogReviewController::class, 'submissions'])->name('hr.time-logs.submissions');
            Route::get('/time-logs/{timeLog}', [\App\Http\Controllers\HR\WeeklyTimeLogReviewController::class, 'show'])->name('hr.time-logs.show');
            Route::get('/time-logs/{timeLog}/print', [\App\Http\Controllers\HR\WeeklyTimeLogReviewController::class, 'printDocument'])->name('hr.time-logs.print');
            Route::get('/time-logs/{timeLog}/pdf', [\App\Http\Controllers\HR\WeeklyTimeLogReviewController::class, 'pdf'])->name('hr.time-logs.pdf');
            Route::post('/time-logs/{timeLog}/approve', [\App\Http\Controllers\HR\WeeklyTimeLogReviewController::class, 'approve'])->name('hr.time-logs.approve');
            Route::post('/time-logs/{timeLog}/reject', [\App\Http\Controllers\HR\WeeklyTimeLogReviewController::class, 'reject'])->name('hr.time-logs.reject');
            Route::post('/time-logs/{timeLog}/return', [\App\Http\Controllers\HR\WeeklyTimeLogReviewController::class, 'returnLog'])->name('hr.time-logs.return');

            Route::get('/wfh', [\App\Http\Controllers\HR\WfhRequestController::class, 'index'])->name('hr.wfh.index');
            Route::get('/wfh/{wfh}', [\App\Http\Controllers\HR\WfhRequestController::class, 'show'])->name('hr.wfh.show');
            Route::post('/wfh/{wfh}/approve', [\App\Http\Controllers\HR\WfhRequestController::class, 'approve'])->name('hr.wfh.approve');
            Route::post('/wfh/{wfh}/reject', [\App\Http\Controllers\HR\WfhRequestController::class, 'reject'])->name('hr.wfh.reject');
            Route::post('/wfh/{wfh}/return', [\App\Http\Controllers\HR\WfhRequestController::class, 'returnRequest'])->name('hr.wfh.return');

            Route::middleware('permission:hr.manage_performance')->prefix('appraisals')->name('hr.appraisals.')->group(function () {
                Route::get('/', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'index'])->name('index');
                Route::get('/cycles', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'cycles'])->name('cycles');
                Route::post('/cycles', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'storeCycle'])->name('cycles.store');
                Route::post('/cycles/{cycle}/open', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'openCycle'])->name('cycles.open');
                Route::post('/cycles/{cycle}/calibration', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'startCalibration'])->name('cycles.calibration');
                Route::post('/cycles/{cycle}/close', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'closeCycle'])->name('cycles.close');
                Route::get('/corporate-goals', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'corporateGoals'])->name('corporate-goals');
                Route::get('/corporate-goals/create', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'createCorporateGoal'])->name('corporate-goals.create');
                Route::post('/corporate-goals', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'storeCorporateGoal'])->name('corporate-goals.store');
                Route::put('/corporate-goals/{goal}', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'updateCorporateGoal'])->name('corporate-goals.update');
                Route::get('/{appraisal}', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'show'])->name('show');
                Route::post('/{appraisal}/calibrate', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'calibrate'])->name('calibrate');
                Route::post('/{appraisal}/sign-off', [\App\Http\Controllers\HR\PerformanceAppraisalController::class, 'signOff'])->name('sign-off');
            });

            Route::prefix('employee-relations')->name('hr.employee-relations.')->group(function () {
                Route::get('/disciplinary', [\App\Http\Controllers\HR\DisciplinaryController::class, 'index'])->name('disciplinary.index');
                Route::get('/disciplinary/create', [\App\Http\Controllers\HR\DisciplinaryController::class, 'create'])->name('disciplinary.create');
                Route::post('/disciplinary', [\App\Http\Controllers\HR\DisciplinaryController::class, 'store'])->name('disciplinary.store');
                Route::get('/disciplinary/{disciplinaryCase}', [\App\Http\Controllers\HR\DisciplinaryController::class, 'show'])->name('disciplinary.show');
                Route::post('/disciplinary/{disciplinaryCase}/correspondence', [\App\Http\Controllers\HR\DisciplinaryController::class, 'sendCorrespondence'])->name('disciplinary.correspondence.send');
                Route::get('/disciplinary/{disciplinaryCase}/documents/{document}/download', [\App\Http\Controllers\HR\DisciplinaryController::class, 'downloadDocument'])->name('disciplinary.documents.download');
                Route::get('/disciplinary/{disciplinaryCase}/edit', [\App\Http\Controllers\HR\DisciplinaryController::class, 'edit'])->name('disciplinary.edit');
                Route::put('/disciplinary/{disciplinaryCase}', [\App\Http\Controllers\HR\DisciplinaryController::class, 'update'])->name('disciplinary.update');
                Route::delete('/disciplinary/{disciplinaryCase}', [\App\Http\Controllers\HR\DisciplinaryController::class, 'destroy'])->name('disciplinary.destroy');

                Route::get('/grievances', [\App\Http\Controllers\HR\GrievanceController::class, 'index'])->name('grievances.index');
                Route::get('/grievances/create', [\App\Http\Controllers\HR\GrievanceController::class, 'create'])->name('grievances.create');
                Route::post('/grievances', [\App\Http\Controllers\HR\GrievanceController::class, 'store'])->name('grievances.store');
                Route::get('/grievances/{grievance}', [\App\Http\Controllers\HR\GrievanceController::class, 'show'])->name('grievances.show');
                Route::get('/grievances/{grievance}/edit', [\App\Http\Controllers\HR\GrievanceController::class, 'edit'])->name('grievances.edit');
                Route::put('/grievances/{grievance}', [\App\Http\Controllers\HR\GrievanceController::class, 'update'])->name('grievances.update');
                Route::delete('/grievances/{grievance}', [\App\Http\Controllers\HR\GrievanceController::class, 'destroy'])->name('grievances.destroy');

                Route::get('/feedback', [\App\Http\Controllers\HR\FeedbackController::class, 'index'])->name('feedback.index');
                Route::get('/feedback/create', [\App\Http\Controllers\HR\FeedbackController::class, 'create'])->name('feedback.create');
                Route::post('/feedback', [\App\Http\Controllers\HR\FeedbackController::class, 'store'])->name('feedback.store');
                Route::get('/feedback/{feedback}', [\App\Http\Controllers\HR\FeedbackController::class, 'show'])->name('feedback.show');
                Route::get('/feedback/{feedback}/edit', [\App\Http\Controllers\HR\FeedbackController::class, 'edit'])->name('feedback.edit');
                Route::put('/feedback/{feedback}', [\App\Http\Controllers\HR\FeedbackController::class, 'update'])->name('feedback.update');
                Route::delete('/feedback/{feedback}', [\App\Http\Controllers\HR\FeedbackController::class, 'destroy'])->name('feedback.destroy');
            });

            Route::prefix('archive')->name('hr.archive.')->group(function () {
            Route::get('/', [\App\Http\Controllers\HR\ArchiveController::class, 'index'])->name('index');
            Route::post('/{staff}/archive', [\App\Http\Controllers\HR\ArchiveController::class, 'archive'])->name('store');
            Route::post('/{staff}/restore', [\App\Http\Controllers\HR\ArchiveController::class, 'restore'])->name('restore');
            Route::post('/{staff}/deactivate', [\App\Http\Controllers\HR\ArchiveController::class, 'deactivate'])->name('deactivate');
            });
        });
    });

    Route::prefix('finance/api')
        ->middleware(['permission:finance.read'])
        ->name('finance.api.')
        ->group(function () {
            Route::get('/programs', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'apiPrograms'])->name('programs');
            Route::get('/academic-years', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'apiAcademicYears'])->name('academic-years');
            Route::get('/students', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'apiStudents'])->name('students');
            Route::get('/invoices', [\App\Http\Controllers\Finance\StudentFinance\StudentFinanceController::class, 'apiInvoices'])->name('invoices');
            Route::get('/suppliers', [\App\Http\Controllers\Finance\FinanceController::class, 'apiSuppliers'])->name('suppliers');
        });

    // Legacy department-scoped finance URLs → /finance/...
    Route::prefix('departments/{department}/finance')
        ->where(['department' => '[0-9]+(-[0-9]+)?'])
        ->middleware(['permission:finance.read'])
        ->group(function () {
            Route::any('{path?}', function (string $path = '') {
                $target = '/finance'.($path !== '' ? '/'.$path : '');
                $query = request()->getQueryString();

                return redirect()->to($target.($query ? '?'.$query : ''), 301);
            })->where('path', '.*');
        });

    $registerAcademicsRoutes = require __DIR__.'/includes/academics.php';

    Route::prefix('academics')
        ->middleware('resolve.academics.hub')
        ->group(function () use ($registerAcademicsRoutes, $registerModuleBudgeting, $registerModuleMeReports) {
            $registerAcademicsRoutes(true);
            Route::middleware('academics.budgeting')->group(function () use ($registerModuleBudgeting) {
                $registerModuleBudgeting('academics');
            });
            $registerModuleMeReports('academics');
        });

    Route::prefix('departments/{department}/academics')
        ->where(['department' => '[0-9]+(-[0-9]+)?'])
        ->middleware('redirect.legacy.academics')
        ->group(function () use ($registerAcademicsRoutes) {
            $registerAcademicsRoutes(false);
        });

    Route::get('/portal', [\App\Http\Controllers\Portal\PortalDashboardController::class, '__invoke'])
        ->middleware('student.portal')
        ->name('portal.dashboard');
    Route::middleware('student.portal')->prefix('portal')->group(function () {
        Route::get('/sidebar-notifications', \App\Http\Controllers\Portal\SidebarNotificationController::class)->name('portal.sidebar-notifications');

        Route::get('/learning-content/{content}', [\App\Http\Controllers\Portal\PortalUnitContentController::class, 'read'])
            ->name('portal.learning-content.read');
        Route::get('/learning-content/{content}/view', [\App\Http\Controllers\Portal\PortalUnitContentController::class, 'view'])
            ->name('portal.learning-content.view');
        Route::get('/learning-content/{content}/download', [\App\Http\Controllers\Portal\PortalUnitContentController::class, 'download'])
            ->name('portal.learning-content.download');

        Route::get('/documents/{document}', [\App\Http\Controllers\Portal\PortalDocumentController::class, 'show'])
            ->name('portal.documents.show');
        Route::get('/documents/{document}/download', [\App\Http\Controllers\Portal\PortalDocumentController::class, 'download'])
            ->name('portal.documents.download');
        Route::get('/timetables/{timetable}/print', [\App\Http\Controllers\Portal\PortalTimetableController::class, 'print'])
            ->name('portal.timetable.print');
        Route::get('/timetables/{timetable}/pdf', [\App\Http\Controllers\Portal\PortalTimetableController::class, 'pdf'])
            ->name('portal.timetable.pdf');
        Route::get('/transcript/print', [\App\Http\Controllers\Portal\PortalTranscriptController::class, 'print'])
            ->name('portal.transcript.print');
        Route::get('/transcript/pdf', [\App\Http\Controllers\Portal\PortalTranscriptController::class, 'pdf'])
            ->name('portal.transcript.pdf');
        Route::get('/profile/edit', [\App\Http\Controllers\Portal\PortalProfileController::class, 'edit'])
            ->name('portal.profile.edit');
        Route::post('/profile', [\App\Http\Controllers\Portal\PortalProfileController::class, 'update'])
            ->name('portal.profile.update');
        Route::post('/lifecycle-requests', [\App\Http\Controllers\Portal\PortalLifecycleRequestController::class, 'store'])
            ->name('portal.lifecycle-requests.store');
        Route::get('/lifecycle-requests/{lifecycleRequest}/attachments/{index}', [\App\Http\Controllers\Portal\PortalLifecycleRequestController::class, 'downloadAttachment'])
            ->name('portal.lifecycle-requests.attachment');
        Route::post('/transcript-requests', [\App\Http\Controllers\Portal\PortalTranscriptRequestController::class, 'store'])
            ->name('portal.transcript-requests.store');
        Route::get('/evaluations', [\App\Http\Controllers\Portal\PortalEvaluationController::class, 'index'])
            ->name('portal.evaluations.index');
        Route::post('/evaluations', [\App\Http\Controllers\Portal\PortalEvaluationController::class, 'store'])
            ->name('portal.evaluations.store');

        // QA Course Evaluations (new system)
        Route::prefix('qa-evaluations')->name('portal.qa-evaluations.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Portal\QaCourseEvaluationPortalController::class, 'index'])
                ->name('index');
            Route::get('/{form}/fill', [\App\Http\Controllers\Portal\QaCourseEvaluationPortalController::class, 'showForm'])
                ->name('fill');
            Route::post('/{form}/fill', [\App\Http\Controllers\Portal\QaCourseEvaluationPortalController::class, 'submitForm'])
                ->name('fill.submit');
            Route::get('/{form}', [\App\Http\Controllers\Portal\QaCourseEvaluationPortalController::class, 'show'])
                ->name('show');
            Route::post('/{form}/start', [\App\Http\Controllers\Portal\QaCourseEvaluationPortalController::class, 'start'])
                ->name('start');
            Route::post('/{form}/save-response', [\App\Http\Controllers\Portal\QaCourseEvaluationPortalController::class, 'saveResponse'])
                ->name('save-response');
            Route::post('/{form}/submit', [\App\Http\Controllers\Portal\QaCourseEvaluationPortalController::class, 'submit'])
                ->name('submit');
        });
        Route::post('/notifications/{notification}/read', [\App\Http\Controllers\Portal\PortalNotificationController::class, 'markRead'])
            ->name('portal.notifications.read');
        Route::post('/clearance/ensure', [\App\Http\Controllers\Portal\PortalClearanceController::class, 'ensure'])
            ->name('portal.clearance.ensure');
        Route::get('/fee-statement/print', [\App\Http\Controllers\Portal\PortalFeeStatementController::class, 'print'])
            ->name('portal.fee-statement.print');
        Route::get('/fee-statement/pdf', [\App\Http\Controllers\Portal\PortalFeeStatementController::class, 'pdf'])
            ->name('portal.fee-statement.pdf');
        Route::post('/document-requests', [\App\Http\Controllers\Portal\PortalDocumentRequestController::class, 'store'])
            ->name('portal.document-requests.store');
        Route::post('/documents/upload', [\App\Http\Controllers\Portal\PortalDocumentUploadController::class, 'store'])
            ->name('portal.documents.upload');
        Route::get('/documents/submissions/{submission}', [\App\Http\Controllers\Portal\PortalDocumentSubmissionController::class, 'show'])
            ->name('portal.documents.submission.show');
        Route::post('/exam-sitting-requests', [\App\Http\Controllers\Portal\PortalExamSittingRequestController::class, 'store'])
            ->name('portal.exam-sitting-requests.store');
        Route::get('/exam-card/print', [\App\Http\Controllers\Portal\PortalExamCardController::class, 'print'])
            ->name('portal.exam-card.print');
        Route::get('/exam-card/pdf', [\App\Http\Controllers\Portal\PortalExamCardController::class, 'pdf'])
            ->name('portal.exam-card.pdf');
        Route::get('/assessments', [\App\Http\Controllers\Portal\StudentAssessmentController::class, 'index'])
            ->name('portal.assessments.index');
        Route::get('/assessments/{assessment}/take', [\App\Http\Controllers\Portal\StudentAssessmentController::class, 'take'])
            ->name('portal.assessments.take');
        Route::post('/assessments/{assessment}/progress', [\App\Http\Controllers\Portal\StudentAssessmentController::class, 'saveProgress'])
            ->name('portal.assessments.progress');
        Route::post('/assessments/{assessment}/submit', [\App\Http\Controllers\Portal\StudentAssessmentController::class, 'submit'])
            ->name('portal.assessments.submit');
        Route::get('/assessments/{assessment}/result', [\App\Http\Controllers\Portal\StudentAssessmentController::class, 'result'])
            ->name('portal.assessments.result');
        Route::get('/fee-structure/pdf', [\App\Http\Controllers\Portal\PortalFeeStructureController::class, 'pdf'])
            ->name('portal.fee-structure.pdf');
        Route::post('/suggestions', [\App\Http\Controllers\Portal\PortalSuggestionController::class, 'store'])
            ->name('portal.suggestions.store');
    });

    Route::get('/lesson-plans/{plan}/print', [StaffLessonPlanDocumentController::class, 'print'])->name('lesson-plans.print');
    Route::get('/lesson-plans/{plan}/pdf', [StaffLessonPlanDocumentController::class, 'pdf'])->name('lesson-plans.pdf');
    Route::get('/lesson-plans/{plan}/upload', [StaffLessonPlanDocumentController::class, 'showUpload'])->name('lesson-plans.upload.show');
    Route::get('/lesson-plans/{plan}/upload/download', [StaffLessonPlanDocumentController::class, 'downloadUpload'])->name('lesson-plans.upload.download');

    Route::get('/employee', [\App\Http\Controllers\Employee\EmployeePortalController::class, '__invoke'])
        ->middleware(['employee.portal', 'employee.time-logs.complete'])
        ->name('employee.dashboard');

    Route::middleware(['employee.portal', 'employee.time-logs.complete'])->prefix('employee')->group(function () use ($registerModuleMeReports) {
        Route::get('/sidebar-notifications', \App\Http\Controllers\Employee\SidebarNotificationController::class)->name('employee.sidebar-notifications');
        $registerModuleMeReports('employee');

        Route::get('/profile/edit', [\App\Http\Controllers\Employee\EmployeeProfileController::class, 'edit'])->name('employee.profile.edit');
        Route::post('/profile', [\App\Http\Controllers\Employee\EmployeeProfileController::class, 'update'])->name('employee.profile.update');

        Route::get('/leave', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'index'])->name('employee.leave.index');
        Route::post('/leave', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'store'])->name('employee.leave.store');
        Route::put('/leave/{leaveRequest}', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'update'])->name('employee.leave.update');
        Route::post('/leave/{leaveRequest}/cancel', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'cancel'])->name('employee.leave.cancel');
        Route::post('/leave/{leaveRequest}/line-manager/approve', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'managerApprove'])->name('employee.leave.manager-approve');
        Route::get('/leave/{leaveRequest}/review', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'review'])->name('employee.leave.review');
        Route::get('/leave/{leaveRequest}/review/document', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'reviewDocument'])->name('employee.leave.review.document');
        Route::post('/leave/{leaveRequest}/line-manager/reject', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'managerReject'])->name('employee.leave.manager-reject');
        Route::post('/leave/{leaveRequest}/coverages', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'updateCoverages'])->name('employee.leave.coverages.update');
        Route::post('/leave/coverages/{coverage}/accept', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'acceptCoverage'])->name('employee.leave.coverages.accept');
        Route::post('/leave/coverages/{coverage}/decline', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'declineCoverage'])->name('employee.leave.coverages.decline');
        Route::get('/leave/carry-forward', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'carryForwardForm'])->name('employee.leave.carry-forward');
        Route::post('/leave/carry-forward', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'carryForwardStore'])->name('employee.leave.carry-forward.store');
        Route::post('/leave/carry-forward/{carryForwardRequest}/manager-approve', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'carryForwardApproveAsManager'])->name('employee.leave.carry-forward.manager-approve');
        Route::post('/leave/carry-forward/{carryForwardRequest}/manager-reject', [\App\Http\Controllers\Employee\EmployeeLeaveController::class, 'carryForwardRejectAsManager'])->name('employee.leave.carry-forward.manager-reject');

        Route::get('/attendance', [\App\Http\Controllers\Employee\EmployeeAttendanceController::class, 'index'])->name('employee.attendance.index');
        Route::post('/attendance/clock-in', [\App\Http\Controllers\Employee\EmployeeAttendanceController::class, 'clockIn'])->name('employee.attendance.clock-in');
        Route::post('/attendance/clock-out', [\App\Http\Controllers\Employee\EmployeeAttendanceController::class, 'clockOut'])->name('employee.attendance.clock-out');

        Route::get('/time-logs', [\App\Http\Controllers\Employee\EmployeeWeeklyTimeLogController::class, 'index'])->name('employee.time-logs.index');
        Route::get('/time-logs/weeks', [\App\Http\Controllers\Employee\EmployeeWeeklyTimeLogController::class, 'weeks'])->name('employee.time-logs.weeks');
        Route::post('/time-logs', [\App\Http\Controllers\Employee\EmployeeWeeklyTimeLogController::class, 'create'])->name('employee.time-logs.create');
        Route::get('/time-logs/{timeLog}', [\App\Http\Controllers\Employee\EmployeeWeeklyTimeLogController::class, 'show'])->name('employee.time-logs.show');
        Route::get('/time-logs/{timeLog}/print', [\App\Http\Controllers\Employee\EmployeeWeeklyTimeLogController::class, 'printDocument'])->name('employee.time-logs.print');
        Route::get('/time-logs/{timeLog}/pdf', [\App\Http\Controllers\Employee\EmployeeWeeklyTimeLogController::class, 'pdf'])->name('employee.time-logs.pdf');
        Route::put('/time-logs/{timeLog}', [\App\Http\Controllers\Employee\EmployeeWeeklyTimeLogController::class, 'update'])->name('employee.time-logs.update');
        Route::post('/time-logs/{timeLog}/submit', [\App\Http\Controllers\Employee\EmployeeWeeklyTimeLogController::class, 'submit'])->name('employee.time-logs.submit');
        Route::post('/time-logs/{timeLog}/endorse', [\App\Http\Controllers\Employee\EmployeeWeeklyTimeLogController::class, 'endorse'])->name('employee.time-logs.endorse');

        Route::get('/offboarding-questionnaires', [\App\Http\Controllers\Employee\EmployeeOffboardingQuestionnaireController::class, 'index'])->name('employee.offboarding-questionnaires.index');
        Route::get('/offboarding-questionnaires/{invitation}', [\App\Http\Controllers\Employee\EmployeeOffboardingQuestionnaireController::class, 'show'])->name('employee.offboarding-questionnaires.show');
        Route::post('/offboarding-questionnaires/{invitation}', [\App\Http\Controllers\Employee\EmployeeOffboardingQuestionnaireController::class, 'submit'])->name('employee.offboarding-questionnaires.submit');

        Route::get('/wfh', [\App\Http\Controllers\Employee\EmployeeWfhController::class, 'index'])->name('employee.wfh.index');
        Route::get('/wfh/create', [\App\Http\Controllers\Employee\EmployeeWfhController::class, 'create'])->name('employee.wfh.create');
        Route::post('/wfh', [\App\Http\Controllers\Employee\EmployeeWfhController::class, 'store'])->name('employee.wfh.store');
        Route::get('/wfh/{wfh}', [\App\Http\Controllers\Employee\EmployeeWfhController::class, 'show'])->name('employee.wfh.show');
        Route::post('/wfh/{wfh}/cancel', [\App\Http\Controllers\Employee\EmployeeWfhController::class, 'cancel'])->name('employee.wfh.cancel');

        Route::prefix('appraisals')->name('employee.appraisals.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'index'])->name('index');
            Route::get('/team/{appraisal}', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'teamShow'])->name('team.show');
            Route::post('/team/{appraisal}/goals/approve', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'approveGoals'])->name('team.goals.approve');
            Route::post('/team/{appraisal}/goals/return', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'returnGoals'])->name('team.goals.return');
            Route::post('/team/{appraisal}/review', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'saveManagerReview'])->name('team.review.save');
            Route::post('/team/{appraisal}/review/submit', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'submitManagerReview'])->name('team.review.submit');
            Route::get('/{appraisal}', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'show'])->name('show');
            Route::post('/{appraisal}/goals', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'storeGoal'])->name('goals.store');
            Route::post('/{appraisal}/corporate-goals/{corporateGoal}/accept', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'acceptCascadingGoal'])->name('corporate-goals.accept');
            Route::put('/{appraisal}/goals/{goal}', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'updateGoal'])->name('goals.update');
            Route::delete('/{appraisal}/goals/{goal}', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'destroyGoal'])->name('goals.destroy');
            Route::post('/{appraisal}/goals/submit', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'submitGoals'])->name('goals.submit');
            Route::post('/{appraisal}/self', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'saveSelfAssessment'])->name('self.save');
            Route::post('/{appraisal}/self/submit', [\App\Http\Controllers\Employee\EmployeeAppraisalController::class, 'submitSelfAssessment'])->name('self.submit');
        });

        Route::get('/policies/assigned', [\App\Http\Controllers\HR\HrPolicyController::class, 'assigned'])->name('policies.assigned');
        Route::get('/policies/{policy}/acknowledge', [\App\Http\Controllers\HR\HrPolicyController::class, 'acknowledgeForm'])->name('policies.acknowledge');
        Route::post('/policies/{policy}/acknowledge', [\App\Http\Controllers\HR\HrPolicyController::class, 'acknowledge'])->name('policies.acknowledge.store');
        Route::get('/policies/{policy}/view', [\App\Http\Controllers\HR\HrPolicyController::class, 'view'])->name('policies.view');
        Route::get('/policies/{policy}/download', [\App\Http\Controllers\HR\HrPolicyController::class, 'download'])->name('policies.download');

        Route::get('/documents', [\App\Http\Controllers\HR\StaffDocumentController::class, 'employeeIndex'])->name('employee.documents.index');
        Route::get('/documents/create', [\App\Http\Controllers\HR\StaffDocumentController::class, 'employeeCreate'])->name('employee.documents.create');
        Route::post('/documents', [\App\Http\Controllers\HR\StaffDocumentController::class, 'employeeStore'])->name('employee.documents.store');
        Route::get('/documents/{document}/download', [\App\Http\Controllers\HR\StaffDocumentController::class, 'employeeDownload'])->name('employee.documents.download');

        Route::get('/finances', [\App\Http\Controllers\Employee\EmployeePayslipController::class, 'index'])->name('employee.finances.index');
        Route::get('/finances/payslips/{payrollItem}', [\App\Http\Controllers\Employee\EmployeePayslipController::class, 'show'])->name('employee.finances.payslips.show');
        Route::get('/finances/payslips/{payrollItem}/pdf', [\App\Http\Controllers\Employee\EmployeePayslipController::class, 'pdf'])->name('employee.finances.payslips.pdf');
        Route::get('/finances/payslips/{payrollItem}/pdf/view', [\App\Http\Controllers\Employee\EmployeePayslipController::class, 'pdfView'])->name('employee.finances.payslips.pdf.view');

        Route::prefix('logistics/trip-requests')->name('employee.logistics.trip-requests.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Employee\EmployeeLogisticsTripRequestController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Employee\EmployeeLogisticsTripRequestController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Employee\EmployeeLogisticsTripRequestController::class, 'store'])->name('store');
            Route::get('/{tripRequest}', [\App\Http\Controllers\Employee\EmployeeLogisticsTripRequestController::class, 'show'])->name('show');
            Route::post('/{tripRequest}/cancel', [\App\Http\Controllers\Employee\EmployeeLogisticsTripRequestController::class, 'cancel'])->name('cancel');
        });

        Route::get('/concerns', [\App\Http\Controllers\Employee\EmployeeConcernController::class, 'index'])->name('employee.concerns.index');
        Route::get('/concerns/create', [\App\Http\Controllers\Employee\EmployeeConcernController::class, 'create'])->name('employee.concerns.create');
        Route::post('/concerns', [\App\Http\Controllers\Employee\EmployeeConcernController::class, 'store'])->name('employee.concerns.store');
        Route::get('/concerns/{grievance}', [\App\Http\Controllers\Employee\EmployeeConcernController::class, 'show'])->name('employee.concerns.show');

        Route::prefix('relations')->name('employee.relations.')->group(function () {
            Route::redirect('/grievances', '/employee/concerns');
            Route::redirect('/grievances/create', '/employee/concerns/create');
            Route::get('/grievances/{grievance}', fn (\App\Models\Grievance $grievance) => redirect()->route('employee.concerns.show', $grievance))->name('grievances.show');

            Route::get('/feedback', [\App\Http\Controllers\Employee\EmployeeRelationController::class, 'feedback'])->name('feedback.index');
            Route::get('/feedback/create', [\App\Http\Controllers\Employee\EmployeeRelationController::class, 'feedbackCreate'])->name('feedback.create');
            Route::post('/feedback', [\App\Http\Controllers\Employee\EmployeeRelationController::class, 'feedbackStore'])->name('feedback.store');
            Route::get('/feedback/{feedback}', [\App\Http\Controllers\Employee\EmployeeRelationController::class, 'feedbackShow'])->name('feedback.show');
        });
    });

    Route::middleware('staff.portal')->prefix('staff')->group(function () {
        Route::get('/sidebar-notifications', \App\Http\Controllers\Staff\SidebarNotificationController::class)->name('staff.sidebar-notifications');

        Route::get('/', StaffPortalDashboardController::class)->name('staff.dashboard');
        Route::get('/timetables/{timetable}/print', [StaffPortalTimetableController::class, 'print'])
            ->name('staff.timetable.print');
        Route::get('/timetables/{timetable}/pdf', [StaffPortalTimetableController::class, 'pdf'])
            ->name('staff.timetable.pdf');
        Route::post('/lesson-plans', [StaffPortalActionController::class, 'storeLessonPlan'])->name('staff.lesson-plans.store');
        Route::get('/lesson-plans/context', [StaffPortalActionController::class, 'lessonPlanContext'])->name('staff.lesson-plans.context');
        Route::put('/lesson-plans/{plan}', [StaffPortalActionController::class, 'updateLessonPlan'])->name('staff.lesson-plans.update');
        Route::post('/lesson-plans/{plan}/submit', [StaffPortalActionController::class, 'submitLessonPlan'])->name('staff.lesson-plans.submit');
        Route::post('/lesson-plans/{plan}/verify', [StaffPortalActionController::class, 'verifyLessonPlan'])->name('staff.lesson-plans.verify');

        Route::post('/unit-allocations/units', [StaffUnitAllocationController::class, 'mapUnit'])->name('staff.unit-allocations.map-unit');
        Route::post('/unit-allocations', [StaffUnitAllocationController::class, 'store'])->name('staff.unit-allocations.store');
        Route::delete('/unit-allocations/{unitAllocation}', [StaffUnitAllocationController::class, 'withdraw'])->name('staff.unit-allocations.withdraw');

        Route::get('/workplans', [\App\Http\Controllers\Staff\StaffWorkplanController::class, 'index'])->name('staff.workplans.index');
        Route::get('/workplans/create', [\App\Http\Controllers\Staff\StaffWorkplanController::class, 'create'])->name('staff.workplans.create');
        Route::post('/workplans', [\App\Http\Controllers\Staff\StaffWorkplanController::class, 'store'])->name('staff.workplans.store');
        Route::get('/workplans/{workplan}', [\App\Http\Controllers\Staff\StaffWorkplanController::class, 'show'])->name('staff.workplans.show');
        Route::get('/workplans/{workplan}/edit', [\App\Http\Controllers\Staff\StaffWorkplanController::class, 'edit'])->name('staff.workplans.edit');
        Route::put('/workplans/{workplan}', [\App\Http\Controllers\Staff\StaffWorkplanController::class, 'update'])->name('staff.workplans.update');
        Route::post('/workplans/{workplan}/submit', [\App\Http\Controllers\Staff\StaffWorkplanController::class, 'submit'])->name('staff.workplans.submit');

        Route::post('/attendance', [StaffPortalActionController::class, 'storeAttendanceSession'])->name('staff.attendance.store');
        Route::post('/attendance/sync-timetable', [StaffPortalActionController::class, 'syncAttendanceFromTimetable'])->name('staff.attendance.sync-timetable');
        Route::post('/attendance/{session}/submit-roster', [StaffPortalActionController::class, 'submitForRosterVerification'])->name('staff.attendance.submit-roster');
        Route::post('/attendance/{session}', [StaffPortalActionController::class, 'saveAttendance'])->name('staff.attendance.save');
        Route::post('/attendance/{session}/sheet', [StaffPortalActionController::class, 'uploadAttendanceSheet'])->name('staff.attendance.sheet.upload');
        Route::post('/attendance/{session}/class-photo', [StaffPortalActionController::class, 'uploadClassPhoto'])->name('staff.attendance.class-photo.upload');
        Route::post('/attendance/{department}/{session}/verify-roster', [AttendanceLedgerController::class, 'verifyRoster'])->name('departments.academics.attendance-ledger.verify-roster');
        Route::post('/attendance/{department}/{session}/exam-eligibility', [AttendanceLedgerController::class, 'examEligibilityCheck'])->name('departments.academics.attendance-ledger.exam-eligibility');
        Route::get('/attendance/{session}/sheet', [AttendanceSheetController::class, 'show'])->name('staff.attendance.sheet');
        Route::post('/grading', [StaffPortalActionController::class, 'storeCatScore'])->name('staff.grading.store');
        Route::post('/grading/grid', [StaffPortalActionController::class, 'saveGradingGrid'])->name('staff.grading.grid');
        Route::post('/grading/column', [StaffPortalActionController::class, 'addGradingColumn'])->name('staff.grading.column.store');
        Route::post('/grading/exams', [StaffPortalActionController::class, 'saveExamMarks'])->name('staff.grading.exams');
        Route::post('/grading/objective', [StaffPortalActionController::class, 'storeObjectiveAssessment'])->name('staff.grading.objective.store');
        Route::post('/grading/objective/responses', [StaffPortalActionController::class, 'saveObjectiveResponses'])->name('staff.grading.objective.responses');
        Route::post('/grading/objective/grade', [StaffPortalActionController::class, 'runObjectiveAutoGrade'])->name('staff.grading.objective.grade');
        Route::post('/grading/objective/manual-grade', [StaffPortalActionController::class, 'manualGradeObjectiveSubmission'])->name('staff.grading.objective.manual-grade');
        Route::patch('/grading/objective/{assessment}/availability', [StaffPortalActionController::class, 'updateObjectiveAvailability'])->name('staff.grading.objective.availability');
        Route::patch('/grading/objective/{assessment}/questions', [StaffPortalActionController::class, 'saveObjectiveQuestions'])->name('staff.grading.objective.questions');
        Route::patch('/grading/objective/{assessment}/publish', [StaffPortalActionController::class, 'publishObjectiveAssessment'])->name('staff.grading.objective.publish');
        Route::patch('/grading/objective/{assessment}/makeup', [StaffPortalActionController::class, 'openObjectiveMakeup'])->name('staff.grading.objective.makeup');
        Route::patch('/grading/objective/{assessment}/answers', [StaffPortalActionController::class, 'updateObjectiveAnswers'])->name('staff.grading.objective.answers.update');
        Route::get('/grading/objective/{assessment}/print', [StaffPortalActionController::class, 'printObjectivePaper'])->name('staff.grading.objective.print');
        Route::get('/grading/objective/{assessment}/pdf', [StaffPortalActionController::class, 'downloadObjectivePaperPdf'])->name('staff.grading.objective.pdf');
        Route::post('/content', [StaffPortalActionController::class, 'storeContent'])->name('staff.content.store');
        Route::get('/content/{content}/view', [StaffPortalActionController::class, 'viewContent'])->name('staff.content.view');
        Route::get('/content/{content}/download', [StaffPortalActionController::class, 'downloadContent'])->name('staff.content.download');
        Route::post('/exam-papers', [StaffPortalActionController::class, 'storeExamPaper'])->name('staff.exam-papers.store');
        Route::post('/exam-papers/{examinationPaper}/table', [StaffPortalActionController::class, 'tableExamPaper'])->name('staff.exam-papers.table');
        Route::post('/exam-papers/{examinationPaper}/moderate', [StaffPortalActionController::class, 'moderateExamPaper'])->name('staff.exam-papers.moderate');
        Route::get('/exam-papers/{examinationPaper}/download/{kind?}', [StaffPortalActionController::class, 'downloadExamPaper'])->name('staff.exam-papers.download');
        Route::post('/documents', [\App\Http\Controllers\HR\StaffDocumentController::class, 'staffStore'])->name('staff.documents.store');
            Route::get('/documents/create', [\App\Http\Controllers\HR\StaffDocumentController::class, 'staffCreate'])->name('staff.documents.create');
            Route::get('/documents/{document}/download', [\App\Http\Controllers\HR\StaffDocumentController::class, 'staffDownload'])->name('staff.documents.download');
    });
});

/*
|--------------------------------------------------------------------------
| Public Application Portal
|--------------------------------------------------------------------------
*/

Route::prefix('apply')->group(function () {
    Route::get('/', [ApplicationController::class, 'index'])->name('apply.index');
    Route::post('/step/{step}', [ApplicationController::class, 'handleStep'])->name('apply.step');
    Route::get('/confirmation/{number}', [ApplicationController::class, 'confirmation'])->name('apply.confirmation');
    Route::match(['get', 'post'], '/check-status', [ApplicationController::class, 'checkStatus'])->name('apply.status');
    Route::get('/pay', [ApplicationPaymentController::class, 'show'])->name('apply.pay');
    Route::post('/pay', [ApplicationPaymentController::class, 'store'])->name('apply.pay.store');
    Route::post('/reset', [ApplicationController::class, 'reset'])->name('apply.reset');
});

Route::get('/careers', [\App\Http\Controllers\Public\CareerController::class, 'index'])->name('careers.index');
Route::get('/careers/{vacancy}', [\App\Http\Controllers\Public\CareerController::class, 'show'])->name('careers.show');

Route::post('/webhooks/mpesa/stk-callback', \App\Http\Controllers\Webhooks\MpesaStkCallbackController::class)
    ->name('webhooks.mpesa.stk-callback');

Route::post('/webhooks/mpesa/c2b/validation', [\App\Http\Controllers\Webhooks\MpesaC2bController::class, 'validation'])
    ->middleware('throttle:120,1')
    ->name('webhooks.mpesa.c2b-validation');

Route::post('/webhooks/mpesa/c2b/confirmation', [\App\Http\Controllers\Webhooks\MpesaC2bController::class, 'confirmation'])
    ->middleware('throttle:120,1')
    ->name('webhooks.mpesa.c2b-confirmation');

Route::prefix('vacancies')->group(function () {
    Route::get('/apply/{vacancy}', [\App\Http\Controllers\Public\VacancyApplicationController::class, 'create'])->name('vacancies.apply.create');
    Route::post('/apply/{vacancy}', [\App\Http\Controllers\Public\VacancyApplicationController::class, 'store'])->name('vacancies.apply.store');
    Route::get('/apply/confirmation/{application}', [\App\Http\Controllers\Public\VacancyApplicationController::class, 'confirmation'])->name('vacancies.apply.confirmation');
    Route::match(['get', 'post'], '/track', [\App\Http\Controllers\Public\VacancyApplicationController::class, 'track'])->name('vacancies.track');
});
