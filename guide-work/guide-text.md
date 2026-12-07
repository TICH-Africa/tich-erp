[Normal] 
Tropical Institute of Community Health and Development in Africa
[Normal] Enterprise Resource Planning Platform User Guide
[Normal] Platform: https://tich.africa
[Normal] Prepared by: Evans Osumba
[Heading 1] Purpose and how to use this guide
[Normal] This guide describes every major user type on the TICH ERP platform. For each audience, it states what they can access (menus and modules), what they can see (screens and data), and what they can do (create, approve, export, etc.).
[Normal] Important access rules
[List Bullet] Access is role-based (RBAC). Having an active user account is not enough; users need assigned roles in Users & access by either ICT or Human Resources.
[List Bullet] Department tools are unlocked by a combination of role permissions and department module assignments.
[List Bullet] Peer roles inside a department (e.g., Finance Officer and Assistant Finance Officer or HR Manager and Assistant HR Manager) normally share the same privilege set.
[List Bullet] Baseline Staff role only opens My Employee Portal. It does not open HR, Finance, or other department modules.
[List Bullet] Operational notification emails go only to users who hold the relevant roles, not to every user who can open a screen via department membership alone.
[Heading 1] Platform map (how users land after sign-in)
[Normal] All users sign in at the same login page with their email and password. Post-login destination depends on user type and roles:
[List Bullet] Enrolled student - Student portal
[List Bullet] Users with incomplete profiles - Lands at the employee portal, but will be required to update their profile details (Employee portal)
[List Bullet] Users who are unassigned to a department or a role - Land at My Employee Portal
[List Bullet] Teaching staff (Lecturer/Tutor or teaching flag) - Staff workspace also available
[List Bullet] Users with assigned Departments and roles - their module dashboards (Finance, Academics, HR, ICT, Administration, Marketing, QA, Research, Procurement, M&E, etc.)
[List Bullet] CEO / Chief Institution Administrator - Land at Executive office and related oversight
[Normal] Authentication and account creation
[List Bullet] Staff ERP accounts are invitation-only (ICT Registration invites or HR staff invite). Self-registration is disabled to limit and control the people using and accessing the ERP modules.
[List Bullet] The invitee completes registration with a password and accepts terms, then may be prompted for multi-factor authentication via their email addresses. This adds an extra security layer
[List Bullet] Student portal accounts are activated with an admissions/enrolment activation token.
[List Bullet] Password reset uses one-time passwords (OTP) email flow. 
[Heading 1] Permission model (what access means)
[Normal] Permissions are organized by department/module and category. 
[TABLE 10x2 style=Plain Table 1]
   | view/read | Open screens and view records
   | create | Add new records
   | edit/update | Change existing records
   | delete | Remove records where allowed
   | approve | Approve workflows (leave, budgets, curriculum, etc.)
   | reject | Reject or return workflow items
   | export | Download PDF/Excel/reports
   | import | Upload bulk data (e.g. Chart of Accounts)
   | manage (full) | Operational control of a submodule
   | audit | Audit/oversight visibility
[Normal] Department membership can grant module user interface access for some screens, but role-based permissions control approvals and operational email alerts. Users with no assigned roles should not receive operational alert emails.
[Heading 1] Institution-wide roles
[Heading 2] Chief Executive Officer (CEO)
[Normal] This is the Executive oversight role. The user with this role is not tied to a single or specific department.
[Heading 3] What they can access
[List Bullet] Executive office Dashboard: Overview, Budget authorizations, Approval workflow, Procurement, Curriculum sign-off, Academics hub, Quality reports, M&E reports, financial policy, M&E policy
[List Bullet] Broad cross-module visibility (core, admin, academics, finance, hr, portal, qa, administration, procurement, research, ict)
[List Bullet] Institution dashboard tabs inside Executive office: Overview, Workforce, Students, Finance
[Heading 3] What they can see
[List Bullet] Curriculum versions awaiting executive sign-off
[List Bullet] QA and M&E report packages
[List Bullet] Institutional financial and M&E policies
[List Bullet] Workforce: active staff, headcount, onboarding, on leave today, pending leave, open vacancies/slots, contract alerts (as shown)
[List Bullet] Students/academics: active students, totals, admissions/pipeline stats
[List Bullet] Finance: revenue, net income, and other finance KPI cards on the CEO dashboard, Pending budget and approval queues
[List Bullet] Procurement queue counts on the dashboard, Procurement requisitions requiring CEO decision
[List Bullet] Detail pages for each item (budget request detail, requisition detail, curriculum version detail, QA assessment detail, M&E report detail)
[List Bullet] Policy documents (financial policy and M&E policy) with view/download, plus unsigned vs already signed status
[Heading 3] What they can do
[List Bullet] Budget authorization with notes (approve/reject on the budget detail form)
[List Bullet] Route/return/reject approval workflow items
[List Bullet] Approve/reject procurement requisitions
[List Bullet] Review and approve curriculum versions
[List Bullet] Review and sign financial policy and M&E reports and policies
[List Bullet] View and download executive PDFs
[List Bullet] Search across executive content
[List Bullet] View and download QA report PDFs
[List Bullet] Explore workforce/students/finance domains from the dashboard (navigation into those analytical panels)
[Heading 3] What they typically cannot do 
[List Bullet] Do not create staff, run payroll, post journals, mark attendance, or manage day-to-day HR/Finance/Academics operations from CEO screens
[List Bullet] Do not replace department Maker roles; CEO is authoriser/signatory/oversight
[List Bullet] Default CEO permission template emphasizes on view / manage/approve / audit/export, the ceo does not create/edit/delete of departmental master data
[Heading 2] Chief Institution Administrator
[Normal] This is the Institution-wide oversight of the executive portal.
[Heading 3] What they can access
[List Bullet] Institution Administrator dashboard and the same executive navigation the CEO sees
[List Bullet] Cross-module view/audit/export categories
[Heading 3] What they can see
[List Bullet] Curriculum versions awaiting executive sign-off
[List Bullet] QA and M&E report packages
[List Bullet] Institutional financial and M&E policies
[List Bullet] Workforce: active staff, headcount, onboarding, on leave today, pending leave, open vacancies/slots, contract alerts (as shown)
[List Bullet] Students/academics: active students, totals, admissions/pipeline stats
[List Bullet] Finance: revenue, net income, and other finance KPI cards on the CEO dashboard, Pending budget and approval queues
[List Bullet] Procurement queue counts on the dashboard, Procurement requisitions requiring CEO decision
[List Bullet] Detail pages for each item (budget request detail, requisition detail, curriculum version detail, QA assessment detail, M&E report detail)
[List Bullet] Policy documents (financial policy and M&E policy) with view/download, plus unsigned vs already signed status
[Heading 3] What they can do
[Normal] View screens and open detail records
[Normal] View / download policy documents and QA PDFs
[Normal] Export where the UI allows export for viewers
[Normal] Use search and browse analytical tabs
[Heading 3] What they cannot do
[Normal] Cannot approve or reject budgets
[Normal] Cannot review/route to Finance/return/reject approval-workflow items
[Normal] Cannot approve or reject procurement requisitions
[Normal] Cannot approve/publish curriculum versions
[Normal] Cannot sign M&E reports
[Normal] Cannot sign the financial policy or M&E policy
[Normal] Catalog permissions are view/audit/export only (no approve/manage in the default template)
[Normal] Not a substitute for department managers or for the CEO
[Heading 2] Staff (baseline identity)
[Normal] This is the default role assigned on invite registration for staff accounts. It is uniform to each and every user, and they can all access the My Employee Portal
[Normal] Adding a department role later (Finance Manager, Lecturer, etc.) keeps Employee Portal and unlocks that specific module/department
[Normal] Having the “staff” role alone will not give you access to any department/modules
[Heading 3] What they can access
[Normal] My Employee Portal: Complete/Update profile, My profile (dashboard), Apply for leave, Apply for Work from home, view My Documents, Clock in/out, fill in Weekly Time Log, raise Concerns & issues, My feedback, view and review HR Policies
[Normal] M&E reports link when exposed on the employee sidebar
[Normal] Main dashboard launcher (usually only when assigned a department and role)
[Normal] If the staff is part of the teaching staff, they also get access to the Staff portal, which is the teaching workspace
[Normal] Until their profile is complete, the menu is largely locked to Complete profile only
[Heading 3] What they can see 
[Normal] Own employment summary on dashboard (employee number, job title, etc., as loaded)
[Normal] Own leave history/balances; returned leave badges
[Normal] Own Work From Home requests with dates, period, days, status; status emails on submit/approve/reject/return
[Normal] Own attendance/clock history
[Normal] Own weekly time logs and statuses
[Normal] Documents they uploaded and documents HR sent them
[Normal] Own concerns and HR replies/status
[Normal] Own feedback/suggestions
[Normal] Assigned policies and acknowledgment status
[Normal] Profile-change request status (pending/approved/rejected)
[Normal] Own allowances, next of kin, professional licenses when shown on profile/dashboard
[Heading 3] What they can do
[Normal] Complete first-time profile/Employee Self Service biodata; set preferred ERP email where allowed
[Normal] Submit profile-change requests (and qualifications uploads) for HR approval, no unverified edits to maintain proper workplace integrity
[Normal] Leave: apply, edit/resubmit returned, cancel pending; carry-forward request
[Normal] If they are a line manager: approve/reject team leave carry-forward from the employee leave screen
[Normal] Work From Home: apply, view, cancel pending/returned
[Normal] Clock in/out
[Normal] Weekly time logs: create, edit, submit; endorse a log when asked as manager
[Normal] Upload/download own documents
[Normal] Raise concerns; share feedback/suggestions
[Normal] View/download/acknowledge assigned HR policies
[Heading 3] What they cannot do
[Normal] Cannot open any given department without being allocated that department
[Normal] Cannot see other employees’ leave, payroll, contracts, or staff directory
[Heading 3] Notes
[Normal] Unassigned staff are intentionally restricted to Employee Portal
[Normal] Incomplete profile blocks the rest of the portal until completed
[Heading 2] Student
[Normal] This account is created via a portal activation token sent to their emails after admissions/enrolment. Lands on the Student portal after login
[Normal] They are able to see their own academic and financial data only.
[Normal] Catalog permissions are essentially view on academics/finance/portal self-service
[Heading 3] What they can access
[No Spacing] Top level
[Normal] Overview
[Normal] My profile
[Normal] Enrolment
[Normal] Documents
[Normal] Clearance
[Normal] Course evaluations
[Normal] Finance
[Normal] Suggestion box
[Normal] Deferment
[Normal] Security & account
[Normal] Notifications (in-portal)
[No Spacing] Academics (tabs)
[Normal] My Units
[Normal] Learning Content
[Normal] Assessments
[Normal] Exams & Grades
[Normal] Supplementary & Special Exams
[Normal] Academic progress
[Normal] Exam eligibility
[Normal] Academic calendar
[Normal] Unit registration
[Normal] Attendance
[No Spacing] Timetable (tabs)
[Normal] Lesson Timetable
[Normal] Exam Timetable
[No Spacing] Before login
[Normal] Portal activation – the user is allowed to set a password and activate their portal
[Heading 3] What they can see
[Normal] Registration number and programme in the sidebar
[Normal] Overview cards: enrolment/academics/finance snapshot
[Normal] Own biodata and contact details
[Normal] Enrolment: campus, intake, admission date, fee clearance info
[Normal] Application/issued documents and request history
[Normal] Clearance status by office (e.g. finance, library, hostel, academics)
[Normal] Units, learning materials, grades, exam results, progress, eligibility, calendar, attendance
[Normal] Lesson and exam timetables
[Normal] Open evaluation windows
[Normal] Fee balance, invoices, payment history, fee statements
[Normal] Own suggestions and deferment request status
[Normal] In-portal notifications
[Heading 3] What they can do
[Normal] Limited profile update (permitted fields only)
[Normal] View/download documents; request additional documents
[Normal] Ensure/start clearance tracking
[Normal] Take assessments; view results
[Normal] Request transcript; print/PDF when available
[Normal] Request supplementary/special exam sittings
[Normal] Print/PDF exam card, timetable, fee statement
[Normal] Pay invoices via M-Pesa (STK); poll payment status
[Normal] Submit course evaluations when windows are open
[Normal] Submit suggestion-box items
[Normal] Submit deferment requests, with attachments where supported
[Normal] Manage Security & account (Multifactor Authentication/sign-out options)
[Heading 3] What they cannot do
[Normal] Cannot access institution dashboards e.g. HR, Finance ops, Academics staff hub, ICT, CEO, etc.
[Normal] Cannot edit institutional records, grades, fee structures, or other students’ data
[Normal] Cannot approve clearance, transcripts, or exam requests (Academics/Finance/Admin do that)
[Normal] Unit registration may be view/plan-oriented; full self-service registration can still be limited depending on intake rules
[Heading 3] Notes
[Normal] The pages Public, Apply, careers, donate are for guests/applicants, not the enrolled Student role
[Normal] After graduation, they may move to Alumni (they get a portal view only), this is separate from Student
[Normal] Finance aid impact appears as fee/balance changes after Finance allocates aid; students don’t run the aid module
[Heading 2] Alumni
[Normal] This is a former or graduated learner classified with the Alumni role. This user sits in the student-side role family with Student and Applicant. Their catalog intent is alumni engagement and records access, with a portal which is view only. They do not belong to any department
[Heading 3] What they can access
[Normal] They have no dedicated Alumni workspace
[Normal] Access is effectively:
[Normal] Portal view permissions (read-only portal category)
[Normal] If their login is still linked to a student record, student-portal middleware can still admit them to/portal based on that link but will not be able to do much, only view their history
[Normal] Public site content that is general to everyone
[Heading 3] What they can see
[Normal] Whatever limited alumni/portal-facing records their account is permitted to view (view-only)
[Normal] Historically own academic identity if still attached to a student profile 
[Heading 3] What they can do
[Normal] View permitted records only
[Normal] Manage own login/security like any user (password/MFA where enabled)
[Heading 3] What they cannot do
[Normal] There is no rich Alumni engagement module
[Normal] Do not describe it as equal to the Student portal feature set
[Heading 3] Note
[Normal] Alumni is the post-graduation identity role with view-oriented portal access. A full alumni engagement suite is not a separate operational module yet; access remains limited and read-focused, with no departmental privileges.
[Heading 1] Human Resources department
[Normal] The module responsible for managing the entire employee lifecycle, bridging the gap between company leadership and staff.
[Heading 2] HR Manager/Assistant HR Manager
[Normal] HR Manager and Assistant HR Manager share the same privilege set
[Heading 3] What they can access
[No Spacing] Leave:
[Normal] Leave requests from employee
[Normal] Leave overview
[Normal] All employees leave history and days remaining
[Normal] Carry-forward approvals (HR)
[No Spacing] Payroll & tax:
[Normal] Payroll (runs, reports, settings, statutory exports, payslips)
[Normal] P9 Forms
[No Spacing] Other tools:
[Normal] Profile changes from employees
[Normal] Employee attendance reviews
[Normal] Review weekly time logs
[Normal] Receive review and manage employee work from home requests, leave requests
[Normal] Onboarding, offboarding and recruitment of employees
[Normal] Assigning, renewing and extending employees contracts.
[Normal] Posting and reviewing workplace HR policie
[Normal] Managing, employee profile information, data and documents
[Normal] Receive workplace grievances, feedback
[Normal] Link back to Employee Portal
[Normal] Cross-module: budgeting, technical plan, finance-policy sign, M&E reports when department tools are assigned
[Heading 3] What they can see
[Normal] HR dashboard lifecycle overview and contract/leave/onboarding alerts
[Normal] Staff profile 360°: biodata, employment, banking, pension, kin, allowances, qualifications, licenses, documents, contracts history, onboarding progress, status history
[Normal] Platform operators excluded from normal staff directory lists
[Normal] Leave documents attached to requests
[Normal] Recruitment application documents (view/download/viewer)
[Normal] Policy acknowledgement registers (who has/hasn’t acknowledged)
[Normal] Archive of inactive/archived staff
[Normal] Payroll reports/PDFs and statutory agency exports
[Heading 3] What they can do
[No Spacing] Staff & access
[Normal] Create/edit/delete staff; check email uniqueness
[Normal] Invite staff to ERP/registration invites
[Normal] Send profile-update prompts (ask employee to update specific fields)
[Normal] Mark onboarding steps; complete onboarding; approve/reject Employee Self Service onboarding biodata
[Normal] Approve/reject profile-change requests
[Normal] Archive/restore/deactivate via Staff Archive
[No Spacing] Contracts
[Normal] Create/edit/update/delete
[Normal] Renew
[Normal] Convert to permanent
[Normal] Sign
[Normal] Contracts index - one current contract per employee at any given time, a full contract history is available on staff profile
[No Spacing] Leave/attendance/time/Work from home
[Normal] Approve/reject/return leave
[Normal] Approve/reject leave carry-forward
[Normal] View leave overview and all-employees leave board
[Normal] Approve/reject attendance reviews
[Normal] Approve/reject/return weekly time logs
[Normal] Approve/reject/return WFH (emails applicant with dates/days/status)
[No Spacing] Recruitment
[Normal] Post and edit and publish vacancies
[Normal] Shortlist, review, reject and approve applications
[Normal] Send qualified email
[Normal] View/download applicant documents
[No Spacing] Payroll
[Normal] Create/recalculate/approve/cancel runs
[Normal] Download payslip as pdfs
[Normal] Export statutory files by agency
[Normal] Payroll report/PDF
[Normal] Maintain payroll settings
[Normal] Generate and download P9A
[No Spacing] Policies/docs / ER / exit
[Normal] Create, Read, Update and Delete policies; send to staff; track acknowledgements
[Normal] Upload/send/delete staff documents (including professional licenses)
[Normal] Disciplinary/grievances/feedback case management
[Normal] Manage training records 
[Normal] Offboarding create and clearance, approve/reject
[No Spacing] What they cannot/should not do
[Normal] Do not manage ERP platform roles for the whole institution (that is ICT Users & access), HR invites staff accounts, ICT governs deep access assignment when used that way
[Normal] Operational HR alert emails go to HR Manager / Assistant HR Manager role holders, not every user who can merely open an HR screen via department membership
[Heading 2] HR screens, detailed inventory
[TABLE 19x2 style=Plain Table 1]
   | Area | Key capabilities
   | Dashboard | Lifecycle overview, contract expiry alerts, HR counters
   | Staff directory | CRUD(create, read, update, delete) staff; show profile (biod
   | Onboarding | Create tracks; mark steps; approve/reject ESS biodata
   | Profile changes | Approve/reject employee-submitted field updates and qualific
   | Profile update prompts | Ask employee to update specific fields
   | Contracts | CRUD (create, read, update, delete); renew; convert permanen
   | Vacancies & Recruitment | Publish job vacancies; review applications; documents; decis
   | Leave | All requests; overview; per-employee; approve/reject/return;
   | Attendance reviews | Approve/reject clock records
   | Weekly time logs | Approve/reject/return submitted logs
   | Work from home | Approve/reject/return with notes; email applicant rich statu
   | Payroll & P9 | Runs, statutory export, payslip PDF, P9A cards, settings
   | Policies | CRUD; assign; track acknowledgements
   | Documents | Staff document library upload/send/download/delete
   | Offboarding | Create; approve/reject; clearance
   | Training | Training records CRUD
   | Employee relations | Disciplinary, grievances, feedback CRUD (create, read, updat
   | Archive | Archive/restore/deactivate staff
[Heading 1] My Employee Portal (all staff)
[Normal] Available to any authenticated staff user with an employee profile. Teaching staff also see a link to the Staff teaching workspace.
[TABLE 12x3 style=Plain Table 1]
   | Screen | What they see | What they can do
   | Dashboard | Personal overview, notices, summaries | Navigate to self-service tools
   | My profile | Biodata, contacts, primary email, secondary email, next of k | Complete profile, submit change requests for HR approval, ch
   | Leave | Own leave requests and balances | Apply, edit pending, cancel leave. / Request carry-forward i
   | Work from home | Own Work From Home requests with dates and day counts | Create, view, cancel;  / receive email on submit/approve/rej
   | Attendance | Clock status | Clock in/clock out (geofenced where configured)
   | Weekly time logs | Own weekly logs | Create/edit/submit; digitally endorse as manager when asked
   | My documents | Own uploaded/HR-sent documents | Upload and download
   | Concerns & issues | Own grievance/concern tickets | Raise and view concerns. / View actions taken if any
   | My feedback | Feedback assigned to them | View
   | Assigned HR policies | Policies sent by HR | View/download/acknowledge
   | M&E reports (if linked) | Department quarterly ME contribution forms | Submit where assigned
[Heading 1] Finance department
[Normal] Module gate: finance.read. Typical roles: Finance Manager, Assistant Finance Manager. Finance Financial Aid Officer handles aid allocation/donations/sponsorships. CEO participates in budget authorisations.
[Heading 2] Finance Manager/Assistant Finance Manager
[Normal] Finance Manager and Assistant Finance Manager share the same privilege set
[Heading 3] What they can access
[No Spacing] Student Finance
[Normal] Overview
[Normal] Student accounts
[Normal] Fee structures for all programs
[Normal] Invoices
[Normal] Payments
[Normal] Receipts
[Normal] Adjustments
[Normal] Installment plans
[Normal] Clearance
[Normal] Also, the Finance student directory/past financial records, where available
[Normal] Billing milestones were exposed in the student-finance area
[No Spacing] Finance Records
[Normal] Overview
[Normal] General ledger
[Normal] Financial reports
[Normal] Accounts receivable
[Normal] Credit memos
[Normal] Accounts payable
[Normal] Suppliers
[Normal] Chart of accounts/GL
[Normal] Budgeting
[Normal] Projects & donors
[Normal] M-Pesa / treasury
[No Spacing] Financial Aid
[Normal] Approved applications
[Normal] Donations
[Normal] Sponsorships
[No Spacing] Employee Finance
[Normal] Overview
[Normal] Payroll preview
[Normal] Payroll runs
[Normal] Payslip calculator
[Normal] Payroll settings
[Normal] Payroll to GL integration
[No Spacing] Other tools
[Normal] Financial policies (publish/sign/view/download as permitted)
[Normal] Sidebar badges (overdue AR, pending AP, budgeting, aid, payroll integration, etc.)
[Heading 3] What they can see
[Normal] Student account balances, invoice/payment/receipt history, installment schedules, clearance queues
[Normal] AR overdue / ageing; AP pending; supplier ledger
[Normal] CoA with posted balances and balance adjustments (import does not overwrite historical posted balances blindly)
[Normal] Journals and ledger enquiry
[Normal] Reports: Trial Balance, P&L (Standard/Full, period presets e.g. MTD, live + snapshots), Balance Sheet, Cash Flow, AR/AP ageing, payroll summary, audit/reconciliation packs as offered
[Normal] Budget requests moving through multi-tier approval
[Normal] Donor/project profiles, disbursements, FX (USD–KES) accountability views
[Normal] HR-approved payroll awaiting posting to the General Ledger
[Normal] Aid applications awaiting fee allocation; donation/sponsorship queues
[Heading 3] What they can do
[No Spacing] Student finance
[Normal] Create/manage fee structures, invoices (including download), record/view payments, issue/download receipts
[Normal] Create adjustments and approve them
[Normal] Create installment plans
[Normal] Approve/reject finance clearance
[Normal] Add past financial records to the student finance directory where available
[No Spacing] Accounts Receivable, AR / Accounts Payable, AP
[Normal] Work AR queues; send reminders; manage credit memos
[Normal] Drive AP invoice verification/approval/payment flow (three-way match visibility)
[Normal] Maintain supplier views/workflows
[No Spacing] General Ledger, GL / reports
[Normal] CRUD (create, read, update, delete) Chart of Accounts; Excel template/import/export; create journal entries
[Normal] View and export reports (PDF/Excel); store Profit & Loss period snapshots where available
[No Spacing] Budgeting/donors
[Normal] Create/manage budgets; review/reject budget requests; support CEO budget approvals, then disburse funds on requested approvals
[Normal] Create/manage project & donor profiles and related transactions
[No Spacing] Treasury/payroll/policy/aid
[Normal] Configure M-Pesa settings; reconcile STK payments 
[Normal] Run employee payroll preview/runs/calculator from the Finance side (alongside HR payroll)
[Normal] Post approved payroll to GL
[Normal] Publish/sign financial policies where permitted
[Normal] If using Finance aid lane: allocate approved aid to student fees; confirm donations; update sponsorships
[Heading 3] What they cannot do
[Normal] Do not do budget authorisation or curriculum/executive sign-off; this is done by the CEO
[Heading 2] Finance submodule inventory
[TABLE 11x2 style=Plain Table 1]
   | Submodule | Capabilities
   | Student Finance | Student Accounts, fee structures, invoices, payments, receip
   | Accounts Receivable | Outstanding/overdue invoices, allocation, ageing, reminders,
   | Accounts Payable | Supplier accounts/invoices, verification, approval, payment,
   | General Ledger | CoA, journals, balances, trial balance, P&L, BS, cash flow
   | Budgeting | Annual/dept/project budgets, multi-tier approvals, budget vs
   | Projects & Donors | Donor/project profiles, budgets, invoices, disbursements, US
   | Employee Finance | Payroll preview/runs/reports/settings from the finance side
   | Payroll Integration | Consume HR-approved payroll and post accounting entries
   | Financial Aid (Finance) | View approved applications; allocate to fees; confirm donati
   | Treasury / M-Pesa | Payment channel settings; STK status; reconcile
[Heading 1] Academic Department
[Heading 2] Head of Academics
[Normal] Institution-wide academic leadership (not limited to one learning department like HOD)
[Heading 3] What they can access
[No Spacing] Core hub
[Normal] Overview
[Normal] Application review
[Normal] Learning Departments
[No Spacing] Assessment & Exams
[Normal] Attendance ledger
[Normal] Academic clearance
[Normal] Performance terminal
[Normal] Special exam requests from students
[Normal] Supplementary requests from students
[No Spacing] Student voice
[Normal] Suggestion box
[Normal] Deferment requests
[No Spacing] Student services (role-gated; Head of Academics is included)
[Normal] Student Directory
[Normal] Profile approvals
[Normal] Transcript requests
[Normal] Document requests
[Normal] Evaluations (evaluation windows)
[No Spacing] Planning
[Normal] Academic calendar
[Normal] Workplans (review queue; Head of Academics can open this)
[No Spacing] Curriculum/delivery tools (via overview, programs, units, lesson-plan approval screens, and learning department context)
[Normal] Unit catalog
[Normal] Programme curriculum (intakes, versions, unit maps, timetable, exam schedules/papers)
[Normal] Lesson plan approval
[No Spacing] Cross-links when assigned
[Normal] Budgeting, technical plan, finance-policy sign, M&E reports
[Heading 3] What they can see
[Normal] Curriculum stats and quick links on Overview
[Normal] Pending applications forwarded from Administration
[Normal] Learning-department profiles
[Normal] Units awaiting approval; program versions and intake status
[Normal] Submitted lesson plans and semester workplans
[Normal] Attendance verification / exam-eligibility signals
[Normal] Clearance queue; performance terminal results
[Normal] Special & supplementary request queues
[Normal] Exam papers for moderation
[Normal] Suggestions; deferment requests
[Normal] Student profile-change, transcript, and document request queues
[Normal] Open/closed course-evaluation windows
[Normal] Academic calendar years/terms
[Normal] Sidebar badges (applications, attendance, exam requests, suggestions, deferments, etc.)
[Heading 3] What they can do
[Normal] Review academic applications; approve/reject
[Normal] Maintain/view learning department curriculum profiles
[Normal] Create/submit pathway for units; approve units
[Normal] Configure programme curriculum; submit/reopen versions; participate in registry approval path (CEO does executive publish/sign-off)
[Normal] Manage academic calendar
[Normal] Approve/reject/request modification on lesson plans
[Normal] Approve/reject/request changes on workplans
[Normal] Verify attendance ledger / eligibility-related reviews
[Normal] Approve/reject academic clearance
[Normal] Decide special & supplementary sittings (approve/reject/hold)
[Normal] Moderate/approve examination papers
[Normal] Student services: approve profile changes; issue/reject transcripts & documents; manage evaluation windows
[Normal] Update/respond on the suggestion box; review deferments
[Normal] View performance terminal
[Heading 3] What they typically do not do
[Normal] Do not do day-to-day lecturing markup as their primary role (that is Staff portal/Lecturer); they govern and approve
[Heading 2] Academic Registrar
[Normal] Executive-category academic role: records, registry, and curriculum governance
[Normal] Often treated as a senior registry authority in with regards to the ERP platform helpers (alongside CEO/Admissions for some institutional checks)
[Normal] Also has My Employee Portal; Staff portal access is allowed for this teaching-family role set
[Heading 3] What they can access
[Normal] Same Academics hub structure as Head of Academics, with emphasis on:
[Normal] Overview; Application review; Learning Departments
[Normal] Assessment & Exams: attendance ledger, academic clearance, performance terminal, special & supplementary requests
[Normal] Student voice: suggestions; deferment requests
[Normal] Student services: student directory, profile approvals, transcripts, documents, evaluations
[Normal] Planning: academic calendar; workplans
[Normal] Programme curriculum/unit catalog/lesson-plan approval screens
[Normal] Cross-links: budgeting, technical plan, finance-policy sign, M&E reports when assigned
[Normal] Admin-tinged admissions quality/certificate-validation oversight where Administration lifecycle references Registrar
[Heading 3] What they can see
[Normal] Full student academic records and directory
[Normal] Applications pending academic review
[Normal] Units/curriculum versions awaiting registry approval
[Normal] Attendance sessions needing Registrar verification
[Normal] Clearance, performance, special/supplementary queues
[Normal] Lesson plans and workplans in registry/QA pipelines
[Normal] Student profile-change requests (especially protected fields: name, ID, Date of Birth, photo)
[Normal] Transcript and document request queues
[Normal] Evaluation windows
[Normal] Deferment requests awaiting Registrar and Dean review
[Normal] Badges, including registrar-specific attendance badge where applicable
[Heading 3] What they can do
[No Spacing] Registry & curriculum
[Normal] Approve units (registry message: “approved by Academic Registrar”)
[Normal] Approve registry curriculum version steps (approve-registry); CEO handles executive publish thereafter
[Normal] Govern academic calendar
[No Spacing] Records & student services
[Normal] Approve/reject student profile changes (Registrar is a primary gate for sensitive biodata)
[Normal] Issue/reject transcripts and academic document requests
[Normal] Create/manage evaluation windows
[Normal] Maintain/view student directory records
[No Spacing] Assessment governance
[Normal] Registrar-verify attendance sessions
[Normal] Approve/reject academic clearance
[Normal] Review special & supplementary exam requests
[Normal] Moderate/approve examination papers
[No Spacing] Planning & quality path
[Normal] Approve/reject/request changes on workplans (paired with QA approval)
[Normal] Participate in lesson-plan approval/verification chain with HOD/QA as configured
[No Spacing] Applications & lifecycle
[Normal] Academic application approval/rejection
[Normal] Registrar review on deferments (dual with Dean of Students)
[Normal] Oversight of admissions certificate validation/quality control where that Administration workflow applies
[Heading 2] Dean of Students
[Normal] Campus life, counseling posture, student discipline/response, and student-voice handling
[Normal] Still has My Employee Portal; Staff portal is allowed for this role 
[Heading 3] What they can access
[Normal] Academics - Student voice
[Normal] Suggestion box
[Normal] Deferment requests
[Normal] Employee Portal (personal)
[Normal] Staff portal entry if used for oversight tools tied to the role
[Heading 3] What they can do
[Normal] Update/respond on suggestion box items
[Normal] Act as Dean on deferment requests (approve/reject in the Dean step)
[Normal] Support student-issue response/campus-life handling in the scoped Academics area
[Normal] Use the Employee Portal like any staff member
[Heading 3] Notes
[Normal] Deferment is a dual approval: Registrar and Dean
[Normal] Counseling/discipline wording in the role description is institutional intent; the concrete Academics screens for Dean-only are the student-voice tools above
[Heading 2] Head of Department - Learning (HOD)
[Normal] A senior faculty member responsible for leading, managing, and representing a specific academic discipline within the ERP platform.
[Normal] Also uses My Employee Portal
[Heading 3] What they can access
[No Spacing] Academics
[Normal] Lands in/is filtered to their learning department
[Normal] Department programmes, curriculum tools, units, timetable, exam schedules in scope
[Normal] Attendance ledger (verified by them, the HOD)
[Normal] Special & supplementary exam request review
[Normal] Lesson plan review/approval path
[Normal] Performance terminal (where role-gated)
[Normal] Department sidebar tools (budgeting/technical plan/finance-policy sign/M&E reports when assigned)
[No Spacing] Staff portal - Teaching
[Normal] Overview, My units, Timetable, Attendance, Marks & assessments, Lesson plans, Learning content, Exam papers
[No Spacing] Staff portal - HOD management
[Normal] Overview
[Normal] Lesson plans (HOD queue)
[Normal] Unit allocations
[Normal] Workload matrix
[Normal] Semester workplans
[Normal] Attendance review
[Normal] Department leave
[Normal] Performance
[Heading 3] What they can see
[Normal] Only (or primarily) their learning department’s programmes, tutors, allocations, timetables, exams
[Normal] Tutor workload vs limits (e.g. max contact hours/max units) and overload flags
[Normal] Pending lesson plans for department staff
[Normal] Attendance sessions awaiting HOD verification; exam-eligibility/low-attendance flags involving tutor and HOD
[Normal] Department leave picture for staff in scope
[Normal] Special/supplementary requests for their scope
[Normal] Workplans moving from the department and submit to Registrar/QA
[Normal] Finance/M&E policy sign-off status (HODs must sign before some budget/plan submissions)
[Heading 3] What they can do
[Normal] Configure department academic delivery: programmes/units/timetable/exam setup in scope
[Normal] Allocate units to lecturers; monitor workload matrix
[Normal] Create/submit semester workplans; drive HOD workplan actions before Registrar/QA
[Normal] Verify attendance as HOD (Registrar verification is a later/separate step)
[Normal] Review/approve department lesson plans
[Normal] Review special & supplementary exam requests (with Registrar/Head of Academics as co-authorised roles)
[Normal] Moderate exam papers where HOD is included in the moderation role set
[Normal] Oversee department performance views
[Normal] View department leave
[Normal] Sign published financial/M&E policies when required for department budgeting/planning
[Normal] If teaching: deliver like a lecturer (marks, sessions, content, own lesson plans)
[Heading 3] Notes
[Normal] Workplans still need approval/review from the Academic Registrar and QA after departmental submission
[Heading 2] Lecturer/Tutor
[Normal] Teaching delivery role for allocated units
[Normal] Teaching-only users (Lecturer/Tutor) are sent to Staff portal, not the Academics hub
[Normal] Also has My Employee Portal for personal HR self-service
[Heading 3] What they can access
[No Spacing] Staff teaching workspace
[Normal] Overview
[Normal] My units
[Normal] Timetable
[Normal] Attendance
[Normal] Marks & assessments
[Normal] Lesson plans
[Normal] Learning content
[Normal] Exam papers
[Heading 3] My Employee Portal
[Normal] Profile, leave, Work From Home, clock, time logs, documents, concerns, policies, etc.
[Heading 3] What they can see
[Normal] Only units/allocations assigned to them
[Normal] Own teaching timetable (lesson/exam as exposed); print/PDF
[Normal] Class lists/rosters for those units
[Normal] Own attendance sessions and verification status (pending HOD/Registrar)
[Normal] Marks grids: CATs, exams, competency/continuous assessment, objective tests, finals as configured
[Normal] Own lesson plans and approval/modification status
[Normal] Learning content they uploaded/manage for their units
[Normal] Exam papers they submitted and the moderation status
[Normal] Own semester workplans if they use that Staff path
[Normal] Student exam-eligibility warnings that loop tutor and HOD when attendance is low
[Heading 3] What they can do
[No Spacing] Attendance
[Normal] Create sessions (often from the generated timetable)
[Normal] Save roster/mark present-absent
[Normal] Upload attendance sheet or photo evidence
[Normal] Submit session attendance for HOD review (then Registrar) verification, lecturer does not final-verify as Registrar
[No Spacing] Assessment & grading
[Normal] Enter CAT/continuous/competency spreadsheet marks
[Normal] Enter exam marks and update finals
[Normal] Create/run objective assessments; auto-grade and/or manual grade
[Normal] View the grading terminal for the allocation
[No Spacing] Lesson plans
[Normal] Create/edit lesson plans (form and/or upload)
[Normal] Preview/print/PDF
[Normal] Submit to the approval chain (HOD/Academic Registrar/QA as configured)
[Normal] Revise when modification is requested
[No Spacing] Content & papers
[Normal] Upload/manage learning content for allocated units
[Normal] Upload exam papers for moderation/approval (cannot self-approve as institutional moderator)
[No Spacing] Workplans
[Normal] Create/edit/submit own semester workplans where the Staff workplan UI is available
[Normal] After submit, Registrar/QA review apply; editing a pending plan can reset those approvals
[No Spacing] Timetable
[Normal] View and print/PDF own timetable
[No Spacing] Employee Portal
[Normal] All baseline Staff self-service actions
[Heading 3] What they cannot do
[Normal] Cannot approve other lecturers’ lesson plans, verify attendance as HOD/Registrar, or allocate units
[Normal] Cannot issue transcripts, manage evaluation windows, or run Student services
[Normal] Cannot open institutional curriculum registry/CEO sign-off
[Heading 2] Academics hub inventory
[TABLE 17x2 style=Plain Table 1]
   | Area | Capabilities
   | Curriculum overview | Statistics and quick links
   | Learning department profiles | School curriculum profiles
   | Unit catalog | Create/submit/approve units
   | Programme curriculum | Length, intakes, semester mapping, versioning, unit maps, ti
   | Academic calendar | Years and intake terms
   | Lesson plans | Audit/approve/reject/request modification
   | Workplans | Review/approve/reject/request changes
   | Attendance ledger | Verification and exam eligibility
   | Clearance | Academic clearance approval/rejection
   | Performance terminal | Terminal results view
   | Special/supplementary exams | Approve/reject/hold
   | Exam papers | Download/moderate/approve
   | Student voice | Suggestion box; deferment/lifecycle requests
   | Student services | Profile approvals; transcripts; documents; evaluation window
   | Student Information System | 360° student biodata and enrolment (students.read)
   | Unit registrations/Competencies | 
[Heading 2] Staff teaching workspace
[Normal] Same login as everyone else; workspace opens at /staff
[Normal] Primary home for Lecturer/Tutor and teaching staff
[Normal] Teaching-only users are steered here instead of the full Academics hub
[Heading 3] Who sees what
[TABLE 4x2 style=Plain Table 1]
   | Audience | Sees
   | Lecturer/teaching staff | Teaching block only (own allocations)
   | HOD | Teaching block (if teaching) plus HOD management
   | Non-teaching staff without teaching role | No Staff portal (Employee Portal only)
[Heading 3] Teaching menu
[No Spacing] Overview
[Normal] Snapshot of allocated units, upcoming sessions, and pending teaching tasks
[No Spacing] My units
[Normal] Units allocated to the signed-in tutor for the active semester/intake
[No Spacing] Timetable
[Normal] Lesson (and related) schedule for own units
[Normal] Print/PDF export
[No Spacing] Attendance
[Normal] Create sessions (often from timetable)
[Normal] Mark roster; upload sheet/photo evidence
[Normal] Submit for HOD to Registrar verification (tutor submits; does not final-verify as Registrar)
[Normal] Visibility of verification/exam-eligibility warnings tied to low attendance
[No Spacing] Marks & assessments
[Normal] Grading terminal per allocation
[Normal] CAT/continuous/competency spreadsheet entry
[Normal] Exam marks and final grade updates
[Normal] Objective assessments: create/take flow, auto-grade and manual grade
[No Spacing] Lesson plans
[Normal] Draft (form fields and/or file upload)
[Normal] Preview/print/PDF
[Normal] Submit into approval chain (HOD/Academic Registrar/QA as configured)
[Normal] Revise when modification is requested
[Normal] Verify the document before submitting, where that step is shown
[No Spacing] Learning content
[Normal] Upload/manage materials for allocated units
[No Spacing] Examination papers
[Normal] Upload papers for moderation
[Normal] Track moderation/approval status (cannot self-approve institutionally)
[No Spacing] Workplans (Staff path)
[Normal] Create/edit/submit semester workplans
[Normal] After submit: Academic Registrar (+ QA) review; editing pending plans can reset those approvals
[Heading 1] Student portal
[Normal] A secure, web-based digital hub where students log in to access and manage their academic records, course materials, and administrative services in one centralized place.
[TABLE 15x3 style=Plain Table 1]
   | Section/feature | What students can see | What students can do
   | Overview | Personal academic/finance snapshot and notices | Navigate sections; mark notifications read
   | My profile | Biodata and contacts | Edit permitted profile fields
   | Enrolment | Program/enrolment status | View enrolment details
   | Documents | Issued/requested documents | View/download; request documents
   | Clearance | Clearance status across offices | Ensure/initiate clearance record
   | Academics | Units, content, assessments, exams & grades, progress, eligi | Take assessments; view grades; request special/supplementary
   | Timetable | Lesson and exam timetables | Print/PDF
   | Course evaluations | Open evaluation windows | Submit evaluations
   | Finance | Invoices, balances, statements | Pay via M-Pesa; print fee statement PDF
   | Suggestion box | Own suggestions | Submit suggestions
   | Deferment | Lifecycle/deferment status | Submit a deferment request
   | Transcripts | Transcript requests/status | Request transcript; print/PDF when available
   | Security & account | Account security options | Manage password/MFA as exposed
   | Activation (guest) | Activation form | Set password and activate account
[Heading 1] Administration department
[Heading 2] Administration Manager/Assistant Administrator
[Normal] Display name in catalog: Chief Administrator (role name: Administration Manager). Manages, directs, or organizes the daily operations, business affairs, or policies for the institution
[Normal] Also has My Employee Portal
[Heading 3] What they can access
[No Spacing] Dashboard
[Normal] Administration overview
[No Spacing] Planning & funds
[Normal] Multi-tier planning
[Normal] Budget aggregation
[Normal] Approval workflow
[Normal] Fund distribution
[Normal] Annual plan workflow
[No Spacing] Admissions ops
[Normal] Application framework
[Normal] Automated lifecycle
[Normal] Admission packages
[No Spacing] Compliance
[Normal] Statutory tracking (KRA/TVETA/MoE style repository)
[Normal] Inspection readiness may exist as a module tool even if the live sidebar currently emphasizes statutory under Compliance
[No Spacing] Procurement & ledger
[Normal] Procurement-to-pay
[Normal] QuickBooks sync 
[No Spacing] Financial Aid
[Normal] Opportunities (CRUD (create, read, update, delete) /review/allocate depending on administration permissions)
[Normal] Clarify: full aid allocation depth may prefer the Administration Financial Aid Officer; Manager still sees the Administration Financial Aid menu when the module is enabled
[No Spacing] Cross-links
[Normal] Department budgeting/technical plan/M&E report links when assigned
[Heading 3] What they can see
[Normal] Annual to quarterly to monthly to weekly planning cycles and requisition deadlines
[Normal] Cross-department budget consolidations/CBE-style aggregation views
[Normal] Approval queue: department to finance to executive/CEO routing status
[Normal] Approved allocations awaiting monthly fund release
[Normal] Annual plan calendar events, tasks, variances
[Normal] Application intake: bio-data, documents, payment/M-Pesa stage in the 5-step lifecycle
[Normal] Existing-student intake records (where that admissions sub-flow exists)
[Normal] Admission letters/registration-number package status
[Normal] Statutory certificate repository and expiry/compliance signals
[Normal] Procurement-to-pay and three-way-match visibility
[Normal] Ledger/QuickBooks sync health
[Normal] Financial aid opportunities and applications under Administration
[Heading 3] What they can do
[No Spacing] Planning & funds
[Normal] Create/lock planning cycles
[Normal] Aggregate departmental budgets
[Normal] Drive/monitor approval workflow routing
[Normal] Facilitate the release of monthly fund distributions
[Normal] Annual plan workflow: add calendar events, tasks, complete tasks, log variances
[No Spacing] Admissions ops
[Normal] Oversee application framework (document intake, biodata)
[Normal] Handoff/forward student applications to Academics
[Normal] Resend approval package/admission confirmation where available
[Normal] View/download application documents
[Normal] Run automated lifecycle stages (including M-Pesa payment integration)
[Normal] Manage admission packages (registration numbers, digital letters)
[Normal] Register/maintain existing student records via the admissions ops path
[No Spacing] Compliance
[Normal] Maintain statutory tracking repository
[Normal] Track inspection/compliance readiness
[No Spacing] Procurement & ledger
[Normal] Monitor procurement-to-pay and sync, typically oversight/visibility, while Procurement/Finance own deep transaction posting
[No Spacing] Financial Aid
[Normal] Create/edit opportunities; review applications; update status; allocate funds where permission allows
[Heading 2] Admissions Officer/Assistant Admissions Officer
[Normal] Admissions Officer and Assistant Admissions Officer have the same privilege set
[Normal] Specialist for applicant intake to screening to admissions lifecycle to packages, not the full institutional planning/compliance suite of Administration Manager
[Normal] Also has My Employee Portal
[Normal] Distinct from: Administration Manager
[Heading 3] What they can access 
[No Spacing] Primary
[Normal] Administration Admissions ops:
[Normal] Application framework
[Normal] Automated lifecycle
[Normal] Admission packages
[Normal] Application detail/documents
[Normal] Existing-student admissions path (create/view/edit where enabled)
[Normal] Related applicant tools and status lookups used in admissions ops
[Heading 3] What they can see
[Normal] Submitted applications: biodata, programme choice, contacts
[Normal] Uploaded supporting documents
[Normal] Application status/screening state
[Normal] Lifecycle stage through the configured admissions steps (often including application fee/M-Pesa payment stage)
[Normal] Whether payment settled; package/letter/registration-number status
[Normal] Handoff state to Academics (pending academic review vs returned/approved)
[Normal] Existing students brought into admissions ops
[Normal] Sidebar badges for applications/lifecycle where shown
[Heading 3] What they can do
[Normal] Open and process application records
[Normal] Screen/update application status within admissions permissions
[Normal] View/download applicant documents
[Normal] Handoff/forward to Academics for academic qualification review
[Normal] Resend approval package/admission confirmation communications where available
[Normal] Advance/monitor automated lifecycle stages
[Normal] Manage admission packages (registration numbers, digital admission letters/tracking)
[Normal] Create/maintain existing-student admissions records
[Normal] Export admissions lists where permitted
[Normal] Support onboarding into student portal activation after admission/enrolment (operationally; activation token is used by the student)
[Heading 3] What they cannot
[Normal] Do not perform academic approve/reject of qualifications as Academic Registrar/Head of Academics
[Normal] Do not own student fee ledgers/GL
[Heading 1] ICT department
[Heading 2] Head of ICT/System Administrator/Technician
[Normal] Head of ICT, System Administrator, Technician have the same permissions
[Normal] Also access My Employee Portal
[Heading 3] What they can access
[No Spacing] ICT module
[Normal] Dashboard
[Normal] Platform performance (live metrics)
[Normal] Website content: About Us, Blogs, Legal pages, Events, Courses
[Normal] ERP registration invites
[Normal] Users & acces
[Normal] User roles (plus role categories)
[Normal] Site settings (identity, hero, contacts, social)
[Normal] Shared dept tools: budgeting, technical plan, finance-policy sign, M&E reports
[Normal] Platform admin when they have admin organisation-structure permissions: campuses, department groups, departments, programmes, events, audit logs (parallel users/roles UIs may exist under /admin too)
[Heading 3] What they can see
[Normal] Active/inactive users; linked staff/student identities
[Normal] Role assignments, department scoping
[Normal] Department module assignments that unlock tools
[Normal] Invite list: pending/used/expired; inviter; email
[Normal] Who completed signup
[Normal] Platform performance metrics
[Normal] CMS drafts/published website content
[Normal] Branding/site-settings state
[Normal] Audit log visibility where audit log permissions apply
[Heading 3] What they can do
[No Spacing] Identity & access
[Normal] Create/resend ERP registration invites
[Normal] Assign/revoke roles and department/module access
[Normal] Reset passwords
[Normal] Set/update organisation email
[Normal] Send profile-update prompts
[Normal] CRUD (create, read, update, delete) roles; manage role categories; sync permission catalogs from code-owned templates
[Normal] Retire/replace obsolete roles per catalog rules
[No Spacing] Platform health
[Normal] Monitor live performance
[No Spacing] Public web
[Normal] CRUD/publish About, blogs, legal pages, events, courses
[Normal] Update site identity, hero slides, contacts, social links
[No Spacing] Org structure
[Normal] Maintain campuses, departments/groups, and related admin catalogue items
[Normal] View/export/verify audit logs where allowed
[Heading 3] What they cannot do/Notes
[Normal] ICT should use least privilege in practice even though the template is broad
[Normal] Does not replace department Managers for HR/Finance/Academics operational approvals
[Normal] Marketing may edit the same website content/site settings; coordinate ownership
[Heading 1] Marketing & public website
[Heading 2] Chief Marketing Officer/Marketing Officer
[Normal] Chief Marketing Officer and Marketing Officer have the same privilege set
[Normal] Also, access My Employee Portal
[Heading 3] What they can access
[No Spacing] Website content
[Normal] About Us
[Normal] Blogs
[Normal] Legal pages
[Normal] Events
[No Spacing] Site settings
[Normal] Identity & logo
[Normal] Hero slides
[Normal] Contact details
[Normal] Social links
[No Spacing] Marketing tools
[Normal] Leads
[Normal] Lead Activities
[Normal] Enrolled Students
[Normal] Reports
[Normal] Analytics
[No Spacing] Department
[Normal] Budgeting, technical plan, finance-policy sign, M&E policy sign, M&E reports when assigned
[Heading 3] What they can see
[Normal] About sections (order, active/inactive, images)
[Normal] Blog posts and legal page content (draft/published as implemented)
[Normal] Events calendar/listings for the public site
[Normal] Brand identity: name, logo, favicon, colours
[Normal] Homepage hero carousel slides and order
[Normal] Public contact channels and office locations
[Normal] Social profile links
[Normal] Lead pipeline: stages, sources, activities
[Normal] Enrolled students marketing view/comparison
[Normal] Analytics: totals by stage/source, content counts, recent leads
[Normal] Marketing report statuses (draft → submitted → approved → distributed)
[Heading 3] What they can do
[No Spacing] CMS/branding
[Normal] Create/edit/delete/reorder About sections; toggle active on public page
[Normal] Create/edit/delete blogs (including image upload where supported)
[Normal] Edit legal/policy pages
[Normal] Create/edit/delete events
[Normal] Update identity & logo, hero slides, contacts, social links
[No Spacing] CRM/insights
[Normal] CRUD (create, read, update, delete) leads; track pipeline
[Normal] Log/view lead activities
[Normal] Review enrolled students marketing lists; use compare
[Normal] Create marketing reports; submit/approve/distribute as workflow allows
[Normal] Use Analytics dashboard for funnel and content metrics
[No Spacing] Department planning
[Normal] Use shared budgeting/technical plan/policy sign/M&E report links when assigned
[Heading 3] What they cannot / Notes
[Normal] Do not manage ERP users/roles/invites (ICT)
[Normal] Do not process admissions applications or academic reviews
[Normal] Coordinate with ICT if both edit the same public content/site settings
[Normal] Public pages like; Apply/Careers/Donate pages are visitor-facing; Marketing influences content/branding.
[Heading 2] Public (unauthenticated) surfaces
[No Spacing] Public website
[List Bullet] Home with hero slides and brand settings
[List Bullet] About
[List Bullet] Blog list and post detail (plus PDF where offered)
[List Bullet] Events list plus event detail
[List Bullet] Programs/courses catalogue (/programs, programme detail)
[List Bullet] Research portal pages, activity detail, public document view/stream
[List Bullet] Research partnership inquiry form submit
[List Bullet] Support
[List Bullet] Contact
[List Bullet] Privacy and Terms (legal pages)
[List Bullet] Sitemap/favicon (technical public endpoints)
[No Spacing] Admissions apply
[List Bullet] Multi-step application wizard
[List Bullet] Document upload
[List Bullet] Confirmation page by application number
[List Bullet] Check application status
[List Bullet] Pay application fee (M-Pesa STK + status poll) where configured
[List Bullet] Reset/restart flow where offered
[No Spacing] Financial aid & giving
[List Bullet] Public Financial Aid Catalog
[List Bullet] Opportunity detail and apply for aid
[List Bullet] Donate
[List Bullet] Sponsor/sponsorship inquiry
[No Spacing] Careers
[List Bullet] Careers/vacancies listing and vacancy detail
[List Bullet] Job application form plus confirmation
[List Bullet] Track job application status
[No Spacing] Account entry
[List Bullet] Login (single form for staff/students)
[List Bullet] Forgot/reset password (OTP email flow)
[List Bullet] Register redirects: staff self-registration disabled; invite-only
[List Bullet] ERP invite registration /register/invite
[List Bullet] Student portal activation /portal/activate
[List Bullet] ESS (Employee Self Service) onboarding activation/onboarding/activate
[List Bullet] Notes worth one short paragraph
[List Bullet] No login required for browsing/applying/donating/careers
[List Bullet] Submitted items land in back-office queues: Admissions, Academics, HR Recruitment, Finance, Financial Aid/donations
[List Bullet] After activation/invite, users leave the “public” surface and enter Student portal/Employee portal
[Heading 1] Procurement department
[Heading 2] Procurement Manager/Assistant Procurement Officer
[Normal] Procurement Manager (display: Chief Procurement Officer), Assistant Procurement Officer, Driver
[Heading 3] What they can access 
[No Spacing] Procurement module
[Normal] Dashboard
[Normal] Requisitions
[Normal] Suppliers
[Normal] Request For Quotationss (tenders/quotations)
[Normal] Assets
[Normal] GRNs (goods received notes)
[Normal] Inventory
[Normal] Stock alerts
[Normal] Disposals
[Normal] Audits (asset audits)
[Normal] Stock issues
[Normal] Payment & verification (matching, discrepancies, payments, audit trail, invoices)
[No Spacing] Cross-links
[Normal] Department budgeting/technical plan/finance-policy sign/M&E reports
[Normal] Escalated requisitions appear on CEO Procurement for executive decision
[Normal] Administration procurement-to-pay/ledger sync is oversight visibility, not the Procurement home
[No Spacing] What they can see
[Normal] Requisition pipeline and pending approvals (including multi-level approve/reject)
[Normal] Supplier register: pending verification, blacklisted, active
[Normal] RFQs: invitations, evaluations, awards awaiting approval
[Normal] Asset register and transfers
[Normal] GRNs awaiting processing
[Normal] Inventory balances; stock alerts; stock issues
[Normal] Asset disposal and audit queues
[Normal] Budget lines available when creating requisitions
[Heading 3] What they can do
[No Spacing] Requisitions
[Normal] Create/submit/cancel requisitions
[Normal] Approve/reject at configured levels
[Normal] Link to budget lines
[No Spacing] Suppliers
[Normal] Create/edit suppliers
[Normal] Verify; blacklist/remove blacklist
[No Spacing] Request For Quotations/Awards
[Normal] Create RFQs; publish; invite suppliers (email invitation)
[Normal] Close; submit evaluation; award
[Normal] Approve/reject award
[No Spacing] Assets/inventory/logistics
[Normal] Register assets; transfer assets
[Normal] Create GRNs
[Normal] Create inventory items
[Normal] Work stock alerts (incl. auto-reorder where offered)
[Normal] Create/approve stock issues
[Normal] Create/approve asset disposals
[Normal] Create/review asset audits
[No Spacing] Payment & verification
[Normal] Create/update/supersede supplier invoices in this lane
[Normal] Run matching engine
[Normal] Resolve/flag/escalate/accept/reject discrepancies
[Normal] Process payments; release holdback
[Normal] Use M-Pesa STK payment-verification views/callbacks as implemented
[No Spacing] Driver note
[Normal] In the catalog, Driver has the same privilege template as Procurement Manager/Assistant.
[Normal] Practically, treat Driver as logistics/transport under Procurement, but document that the system does not currently enforce a narrower Driver permission
[Heading 1] Quality Assurance
[Heading 2] QA Officer/Assistant QA Officer
[Normal] Ensures that an institution’s products, services, or internal processes meet established quality standards and regulatory compliance requirements
[Heading 3] What they can access
[No Spacing] Sidebar/primary
[Normal] Command center (QA dashboard)
[Normal] IQA assessments
[Normal] Lesson plans (QA review queue)
[Normal] Workplans (QA approval queue)
[Normal] Shared dept tools: budgeting, technical plan, finance-policy sign, M&E reports
[No Spacing] Also available in a module
[Normal] QA executive dashboard (compliance by hub, audit trail, charts)
[Normal] Training credits (list/create/export)
[Normal] Evidence viewer/download for assessment attachments
[Normal] Tasks/corrective actions tied to assessments (department respondents may also hit evidence/task routes)
[No Spacing] Cross-portal
[Normal] Published/packaged assessments appear under CEO to Quality reports
[Heading 3] What they can see
[Normal] IQA assessment list and sectioned criteria/checklists
[Normal] Sampling tables, section scores/remarks, publish-review state
[Normal] Evidence attachments linked to criteria
[Normal] Lesson plans awaiting QA acknowledgement in the quality chain
[Normal] Semester workplans awaiting QA approve/reject/request-changes (alongside Academic Registrar path)
[Normal] Compliance hub summaries and QA audit-trail views on the executive dashboard
[Normal] Training-credit records
[Normal] Sidebar badges for assessments in progress
[Heading 3] What they can do
[No Spacing] IQA assessments
[Normal] Create assessments
[Normal] Work section wizard/edit per section
[Normal] Attach/review evidence
[Normal] Publish-review and publish assessment packages
[Normal] Download assessment PDF
[No Spacing] Academic quality co-review
[Normal] Review lesson plans; acknowledge
[Normal] Approve/reject/request changes on workplans
[Normal] Oversight & credits
[Normal] Use QA executive dashboard (compliance hub, audit trail, charts)
[Normal] Record/export training credits
[Normal] View/download evidence files
[Normal] Department planning
[Normal] Use shared budgeting/technical plan/policy/M&E links when assigned
[Heading 1] Research department
[Heading 2] Chief Research Officer/Research Officer
[Normal] Plans, conducts, and manages projects, collects and analyzes data, and writes reports to support the organization's goals
[Heading 3] What they can access
[Normal] Research module
[Normal] Dashboard (“Research command center”)
[Normal] Research activities
[Normal] Partnership inquiries
[Normal] Shared dept tools: budgeting, technical plan, finance-policy sign, M&E reports
[Normal] Related public surfaces they influence
[Normal] Public /research, activity pages, document view/stream
[Normal] Public partnership inquiry form submissions land in Partnership inquiries
[Heading 3] What they can see
[Normal] Activity counts: total, ongoing, upcoming, published; partnership pending
[Normal] Research activities: title, lifecycle status, visibility (e.g. draft/public), schedule, expected end
[Normal] Activity body/CMS content, cover image, featured flag
[Normal] Attached research documents (read-only on public portal when published)
[Normal] Partnership inquiries: applicant, type (organisation/individual), area, status (pending review, under evaluation, approved/declined), attachments
[Heading 3] What they can do
[Normal] Research activities
[Normal] Create/edit/delete activities
[Normal] Set visibility and feature on public Research portal
[Normal] Manage schedule (start date, duration, lifecycle status; status lock where used)
[Normal] Upload cover images and inline images
[Normal] Attach/manage activity documents
[Normal] Publish content that appears on the public Research portal
[Normal] Partnership inquiries
[Normal] Review public partnership submissions
[Normal] Update status through evaluation workflow
[Normal] Download inquiry documents
[Normal] Department
[Normal] Use the budgeting sub module, can also submit a technical plan, they can sign policies & M&E links when assigned
[Heading 1] Monitoring & Evaluation
[Heading 2] Monitoring and Evaluation Officer/Assistant
[Normal] They track project progress, collects and analyzes data, and measures the overall impact of programs within the organization
[Normal] Also access My Employee Portal
[Heading 3] What they can access
[Normal] M&E command center
[Normal] Command center (dashboard)
[Normal] M&E policy portal
[Normal] Technical plans
[Normal] Quarterly reports
[Normal] PIME workspace (Planning, Implementation, Monitoring, Evaluation)
[Normal] Department budgeting/technical-plan links
[Normal] Sign M&E policy (sign-off surface; used across departments)
[Normal] My department reports (embedded department contribution path)
[Normal] Across the ERP
[Normal] Every department sidebar’s M&E reports/technical-plan/policy-sign links feed this cycle
[Normal] CEO executive portal
[Normal] M&E reports queue for CEO sign (after M&E preparation/delivery)
[Normal] M&E policy view/sign for CEO separately
[Heading 3] What they can see
[Normal] Command-center KPIs: plans in review, baselines locked, reports to verify, delivered to CEO
[Normal] Current Standard M&E Policy (title, fiscal year, version) and HOD sign-off progress (signed/total departments)
[Normal] Technical plans awaiting approval/return; locked baselines
[Normal] Quarterly report queue and department submissions by plan/quarter
[Normal] PIME health scores/planned vs achieved by fiscal year and quarter
[Normal] Policy documents (view/download)
[Normal] Status of reports on the path toward CEO delivery
[Heading 3] What they can do
[Normal] Policy
[Normal] Create/upload M&E policies
[Normal] Publish policy (triggers HOD sign-off expectations before budgets/plans)
[Normal] View/download policy files
[Normal] Track institutional sign-off completion
[Normal] Technical plans
[Normal] Review department technical plans
[Normal] Approve/return
[Normal] Quarterly reports
[Normal] Open plan/quarter reporting windows
[Normal] Review department quarterly reports
[Normal] Verify or return reports
[Normal] Advance packages toward CEO delivery
[Normal] PIME
[Normal] Use PIME meeting workspace (planned vs achieved)
[Normal] Recalculate health scores for selected fiscal year/quarter
[Normal] Coordination
[Normal] Use department-embedded report links so departments submit; M&E verifies
[Normal] Prepare packages that CEO later signs (M&E does not replace CEO signature)
[Heading 3] What departments do in relation to M&E
[Normal] Departments/HODs: draft/submit technical plans & quarterly reports; sign M&E policy
[Normal] CEO: signs delivered M&E reports (and executive M&E policy where applicable)
[Normal] M&E Officer: owns the framework, verification, PIME, and delivery pipeline
[Heading 1] Financial Aid roles
[TABLE 5x3 style=Plain Table 1]
   | Role | Home lane | Can do
   | Financial Aid Officer / Manager | Financial aid module | Manage opportunities, applications, disbursements
   | Administration Financial Aid Officer | Administration | Opportunities and application review/allocation in the admin
   | Public applicants/donors | Public site | Apply for aid; donate; sponsor
   | Students | Student portal | See fee impact after allocation; pay remaining balances
[Heading 1] Cross-cutting workflows every user should know
[Heading 2] Notifications and email
[List Bullet] In-app notifications appear in module sidebars/notification centres
[List Bullet] Registration completion emails go only to the new registrant and the inviting user (login emails)
[List Bullet] User receives email supporting notifications in their email address, the email address receiving notifications can be changed via their employee portal
[List Bullet] Department operational alerts email the respective department role holders, not users without those roles
[Heading 1] Master role directory (catalog)
[Normal] Complete predefined role catalog from platform configuration:
[TABLE 37x3 style=Plain Table 1]
   | Department/module | Role | Privilege summary
   | Academics | Head of Academics | core, academics, portal - full operations
   | Academics | Academic Registrar | core, admin, academics - full operations
   | Academics | Dean of Students | core, academics, portal, admin - view and export
   | Academics | HOD | core, academics, hr - view and manage
   | Academics | Lecturer/Tutor | Academics - view/create/edit/manage
   | Finance | Finance Manager | core, finance - full operations
   | Finance | Assistant Finance Manager | same as Finance Manager
   | HR | HR Manager | core, hr - full operations
   | HR | Assistant HR Manager | same as HR Manager
   | Procurement | Procurement Manager | core, procurement - full operations
   | Procurement | Assistant Procurement Officer | same
   | Procurement | Driver | same procurement privileges
   | QA | QA Officer | core, qa - full ops
   | QA | Assistant QA Officer | same
   | Administration | Administration Manager | core, administration - full operations
   | Administration | Assistant Administrator | core, administration - full operations
   | Research | Chief Research Officer | core, research, portal - full operations
   | Research | Research Officer | core, research, portal - full operations
   | ICT | Head of ICT | core, ict, site_settings + staff manage extras
   | ICT | System Administrator | core, ict, site settings + staff manage extras
   | ICT | Technician | core, ict, site settings + staff manage extras
   | Marketing | Chief Marketing Officer | core, portal, site settings - full operations
   | Marketing | Marketing Officer | same
   | Admissions | Admissions Officer | admin – view and export
   | Admissions | Assistant Admissions Officer | same
   | Financial Aid | Financial Aid Officer | core, financial aid - full operations
   | Financial Aid | Financial Aid Manager | same
   | Admin Financial Aid | Administration Financial Aid Officer | administration plus administration financial aid
   | M&E | Monitoring and Evaluation Officer | core, monitoring and evaluation - full operations
   | M&E | Assistant Monitoring and Evaluation Officer | same
   | Institution | Super Admin | grants_all
   | Institution | CEO | broad view/manage/approve/audit/export
   | Institution | Chief Institution Administrator | view/audit/export; executive read-only
   | Institution | Staff | Employee portal identity only
   | Institution | Student | portal view (academics/finance/portal)
   | Institution | Alumni | portal view
[Heading 1] Quick reference, who uses which portal
[TABLE 18x3 style=Plain Table 1]
   | Portal / workspace | URL idea | Primary users
   | Login | /login | Everyone
   | Main dashboard launcher | /dashboard | Staff with module tiles
   | My Employee Portal | /employee | All staff
   | Staff teaching workspace | /staff | Lecturers/Tutors, HODs, teaching staff
   | Student portal | /portal | Students
   | HR Module | /hr | HR roles
   | Finance Module | /finance | Finance roles
   | Academics hub | /departments/academics (and related) | Academic roles
   | Administration | /administration | Admin/Admissions roles
   | ICT | /ict | ICT roles
   | Marketing / Site settings | /marketing, /site-settings | Marketing / ICT
   | CEO Executive office | /ceo | CEO, Super Admin, Chief Institution Admin
   | Institution Admin | /institution-admin | Chief Institution Admin, Super Admin
   | Platform admin | /admin | Super Admin / ICT platform operators
   | M&E | /monitoring-evaluation | M&E officers
   | QA | /qa | QA officers
   | Public apply / careers / donate | /apply, /careers, /donate | Public